<?php

namespace App\Services;

use App\Models\DocumentoVerificacao;
use App\Models\RegistroAuditoria;
use App\Models\Vendedor;
use App\Support\Cofre\Cofre;
use App\Support\Cofre\Envelope;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;

/**
 * Único caminho para guardar, abrir e apagar documentos de verificação.
 *
 * Regras:
 *  1. O arquivo nunca toca o disco sem estar cifrado.
 *  2. Fica no disco privado (storage/app/private), fora da pasta public.
 *  3. O nome do arquivo é um uuid: não revela vendedor nem tipo.
 *  4. Toda abertura exige um motivo e fica no registro de auditoria.
 *  5. Todo documento tem prazo para ser apagado. Ao apagar, a chave do
 *     arquivo é destruída também, então nem um backup antigo do disco abre.
 */
final class ArmazemDocumentos
{
    public function __construct(private readonly Cofre $cofre) {}

    public function guardar(Vendedor $vendedor, string $tipo, UploadedFile $arquivo, string $ator): DocumentoVerificacao
    {
        $this->validar($tipo, $arquivo);

        $mime = $this->tipoReal($arquivo);
        $conteudo = (string) file_get_contents($arquivo->getRealPath());

        $id = (string) Str::uuid();
        $caminho = 'documentos/'.substr($id, 0, 2).'/'.$id;

        $envelope = $this->cofre->cifrar($conteudo, $id);
        unset($conteudo);

        $this->disco()->put($caminho, $envelope->conteudoCifrado);

        try {
            $documento = DB::transaction(function () use ($id, $vendedor, $tipo, $caminho, $envelope, $mime, $arquivo, $ator) {
                $documento = DocumentoVerificacao::create([
                    'id' => $id,
                    'vendedor_id' => $vendedor->id,
                    'tipo' => $tipo,
                    'caminho' => $caminho,
                    'chave_cifrada' => $envelope->chaveCifrada,
                    'versao_chave' => $envelope->versaoChave,
                    'mime' => $mime,
                    'tamanho_bytes' => $arquivo->getSize(),
                    'apagar_em' => now()->addDays(config('confere.dias_retencao_documentos')),
                ]);

                RegistroAuditoria::registrar('documento.enviado', $ator, $documento);

                return $documento;
            });
        } catch (\Throwable $e) {
            // Não deixa arquivo órfão no disco se o banco falhar.
            $this->disco()->delete($caminho);
            throw $e;
        }

        return $documento;
    }

    /** Devolve o conteúdo original. Exige motivo e registra o acesso. */
    public function abrir(DocumentoVerificacao $documento, string $ator, string $motivo): string
    {
        if (trim($motivo) === '') {
            throw new LogicException('Informe o motivo para abrir um documento.');
        }

        if ($documento->estaApagado()) {
            throw new LogicException('Este documento já foi apagado.');
        }

        // Registra antes de abrir: até uma tentativa que falhe fica no histórico.
        RegistroAuditoria::registrar('documento.visualizado', $ator, $documento, $motivo);

        $envelope = new Envelope(
            (string) $this->disco()->get($documento->caminho),
            (string) $documento->chave_cifrada,
            $documento->versao_chave,
        );

        return $this->cofre->decifrar($envelope, $documento->id);
    }

    public function apagar(DocumentoVerificacao $documento, string $ator, string $motivo): void
    {
        if ($documento->estaApagado()) {
            return;
        }

        $this->disco()->delete($documento->caminho);

        DB::transaction(function () use ($documento, $ator, $motivo) {
            // Crypto-shredding: sem a chave, qualquer cópia do arquivo vira lixo.
            $documento->forceFill(['chave_cifrada' => null, 'apagado_em' => now()])->save();

            RegistroAuditoria::registrar('documento.apagado', $ator, $documento, $motivo);
        });
    }

    /** Ex: depois que a análise do vendedor termina. */
    public function apagarTodosDoVendedor(Vendedor $vendedor, string $ator, string $motivo): int
    {
        $documentos = $vendedor->documentos()->whereNull('apagado_em')->get();

        foreach ($documentos as $documento) {
            $this->apagar($documento, $ator, $motivo);
        }

        return $documentos->count();
    }

    /** Apaga tudo que passou do prazo de retenção. Roda todo dia pelo agendador. */
    public function expurgarVencidos(): int
    {
        $total = 0;

        DocumentoVerificacao::query()
            ->whereNull('apagado_em')
            ->where('apagar_em', '<=', now())
            ->each(function (DocumentoVerificacao $documento) use (&$total) {
                $this->apagar($documento, 'sistema', 'prazo de retenção vencido');
                $total++;
            });

        return $total;
    }

    /** Passa as chaves dos arquivos para a chave mestra atual. */
    public function rotacionarChave(): int
    {
        $total = 0;
        $atual = (int) config('confere.versao_chave_documentos');

        DocumentoVerificacao::query()
            ->whereNull('apagado_em')
            ->where('versao_chave', '!=', $atual)
            ->each(function (DocumentoVerificacao $documento) use (&$total) {
                $novo = $this->cofre->reembrulhar(
                    new Envelope('', (string) $documento->chave_cifrada, $documento->versao_chave),
                    $documento->id,
                );

                $documento->forceFill([
                    'chave_cifrada' => $novo->chaveCifrada,
                    'versao_chave' => $novo->versaoChave,
                ])->save();

                $total++;
            });

        return $total;
    }

    private function validar(string $tipo, UploadedFile $arquivo): void
    {
        if (! in_array($tipo, DocumentoVerificacao::TIPOS, true)) {
            throw new DocumentoRecusado('Tipo de documento desconhecido.');
        }

        if (! $arquivo->isValid()) {
            throw new DocumentoRecusado('O envio do arquivo falhou.');
        }

        if ($arquivo->getSize() > config('confere.documentos_tamanho_maximo_kb') * 1024) {
            throw new DocumentoRecusado('Arquivo maior que o permitido.');
        }

        if (! in_array($this->tipoReal($arquivo), config('confere.documentos_tipos_aceitos'), true)) {
            throw new DocumentoRecusado('Formato não aceito. Envie JPG, PNG ou PDF.');
        }
    }

    /**
     * O tipo vem dos primeiros bytes do arquivo (finfo), nunca da extensão
     * nem do Content-Type que o navegador mandou: os dois o atacante controla.
     */
    private function tipoReal(UploadedFile $arquivo): string
    {
        return (string) (new \finfo(FILEINFO_MIME_TYPE))->file($arquivo->getRealPath());
    }

    private function disco(): Filesystem
    {
        return Storage::disk('local');
    }
}
