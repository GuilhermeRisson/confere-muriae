<?php

namespace Tests\Feature;

use App\Models\DocumentoVerificacao;
use App\Models\RegistroAuditoria;
use App\Models\Vendedor;
use App\Services\ArmazemDocumentos;
use App\Services\DocumentoRecusado;
use App\Support\Cofre\CofreException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class ArmazemDocumentosTest extends TestCase
{
    use RefreshDatabase;

    // PNG real de 1x1 pixel, para o finfo reconhecer como image/png.
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private ArmazemDocumentos $armazem;
    private Vendedor $vendedor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->armazem = app(ArmazemDocumentos::class);
        $this->vendedor = Vendedor::factory()->pendente()->create(['slug' => 'fulano-variedades']);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('rg-frente.png', base64_decode(self::PNG_BASE64));
    }

    private function guardar(string $tipo = 'documento_frente'): DocumentoVerificacao
    {
        return $this->armazem->guardar($this->vendedor, $tipo, $this->png(), 'vendedor:'.$this->vendedor->id);
    }

    public function test_arquivo_no_disco_esta_cifrado(): void
    {
        $doc = $this->guardar();
        $noDisco = Storage::disk('local')->get($doc->caminho);

        $this->assertNotSame(base64_decode(self::PNG_BASE64), $noDisco);
        $this->assertStringNotContainsString('PNG', $noDisco);
        $this->assertStringNotContainsString('IHDR', $noDisco);
    }

    public function test_nome_do_arquivo_nao_revela_dono_nem_tipo(): void
    {
        $doc = $this->guardar();

        $this->assertStringNotContainsString('fulano', $doc->caminho);
        $this->assertStringNotContainsString('documento', basename($doc->caminho));
        $this->assertStringNotContainsString('.png', $doc->caminho);
        // O caminho é só "documentos/<2 primeiros do uuid>/<uuid>", nada do vendedor.
        $this->assertSame('documentos/'.substr($doc->id, 0, 2).'/'.$doc->id, $doc->caminho);
    }

    public function test_banco_nao_guarda_conteudo_e_json_nao_vaza_chave(): void
    {
        $doc = $this->guardar();
        $json = $doc->toJson();

        $this->assertStringNotContainsString('chave_cifrada', $json);
        $this->assertStringNotContainsString('caminho', $json);
        $this->assertSame('image/png', $doc->mime);
    }

    public function test_abrir_devolve_o_original_e_registra_quem_abriu(): void
    {
        $doc = $this->guardar();

        $conteudo = $this->armazem->abrir($doc, 'admin:guilherme', 'análise do cadastro');

        $this->assertSame(base64_decode(self::PNG_BASE64), $conteudo);
        $this->assertDatabaseHas('registros_auditoria', [
            'acao' => 'documento.visualizado',
            'ator' => 'admin:guilherme',
            'alvo_id' => $doc->id,
            'motivo' => 'análise do cadastro',
        ]);
    }

    public function test_abrir_sem_motivo_nao_pode(): void
    {
        $doc = $this->guardar();

        $this->expectException(LogicException::class);
        $this->armazem->abrir($doc, 'admin:guilherme', '  ');
    }

    public function test_envio_tambem_fica_registrado(): void
    {
        $doc = $this->guardar();

        $this->assertDatabaseHas('registros_auditoria', ['acao' => 'documento.enviado', 'alvo_id' => $doc->id]);
    }

    public function test_arquivo_trocado_no_disco_nao_abre(): void
    {
        $a = $this->guardar('documento_frente');
        $b = $this->guardar('selfie_com_documento');

        // Alguém com acesso ao disco copia o arquivo de A por cima do de B.
        Storage::disk('local')->put($b->caminho, Storage::disk('local')->get($a->caminho));

        $this->expectException(CofreException::class);
        $this->armazem->abrir($b, 'admin:guilherme', 'teste');
    }

    public function test_recusa_formato_pelo_conteudo_e_nao_pela_extensao(): void
    {
        // Um executável renomeado para .jpg continua sendo executável.
        $falso = UploadedFile::fake()->createWithContent('rg.jpg', "MZ\x90\x00 isto é um programa, não uma foto");

        $this->expectException(DocumentoRecusado::class);
        $this->armazem->guardar($this->vendedor, 'documento_frente', $falso, 'teste');
    }

    public function test_recusa_arquivo_grande_demais(): void
    {
        config(['confere.documentos_tamanho_maximo_kb' => 1]);
        $grande = UploadedFile::fake()->create('rg.pdf', 50, 'application/pdf');

        $this->expectException(DocumentoRecusado::class);
        $this->armazem->guardar($this->vendedor, 'documento_frente', $grande, 'teste');
    }

    public function test_recusa_tipo_de_documento_desconhecido(): void
    {
        $this->expectException(DocumentoRecusado::class);
        $this->armazem->guardar($this->vendedor, 'foto_do_cachorro', $this->png(), 'teste');
    }

    public function test_apagar_remove_arquivo_e_destroi_a_chave(): void
    {
        $doc = $this->guardar();
        $caminho = $doc->caminho;

        $this->armazem->apagar($doc, 'admin:guilherme', 'cadastro aprovado');
        $doc->refresh();

        Storage::disk('local')->assertMissing($caminho);
        $this->assertNull($doc->chave_cifrada);
        $this->assertTrue($doc->estaApagado());
        $this->assertDatabaseHas('registros_auditoria', ['acao' => 'documento.apagado', 'motivo' => 'cadastro aprovado']);
    }

    public function test_documento_apagado_nao_abre_mais(): void
    {
        $doc = $this->guardar();
        $this->armazem->apagar($doc, 'admin:guilherme', 'cadastro aprovado');

        $this->expectException(LogicException::class);
        $this->armazem->abrir($doc->refresh(), 'admin:guilherme', 'curiosidade');
    }

    public function test_apagar_todos_os_documentos_do_vendedor(): void
    {
        $this->guardar('documento_frente');
        $this->guardar('documento_verso');
        $this->guardar('selfie_com_documento');

        $total = $this->armazem->apagarTodosDoVendedor($this->vendedor, 'admin:guilherme', 'análise concluída');

        $this->assertSame(3, $total);
        $this->assertSame(0, $this->vendedor->documentos()->whereNull('apagado_em')->count());
    }

    public function test_expurgo_apaga_so_o_que_venceu(): void
    {
        $vencido = $this->guardar('documento_frente');
        $this->travel(config('confere.dias_retencao_documentos') + 1)->days();
        $recente = $this->guardar('documento_verso');

        $this->artisan('documentos:expurgar')->assertSuccessful();

        $this->assertTrue($vencido->refresh()->estaApagado());
        $this->assertFalse($recente->refresh()->estaApagado());
    }

    public function test_auditoria_nao_pode_ser_alterada_nem_apagada(): void
    {
        $this->guardar();
        $registro = RegistroAuditoria::first();

        try {
            $registro->update(['motivo' => 'apagando rastros']);
            $this->fail('Deveria ter bloqueado a alteração.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $registro->delete();
    }

    public function test_rotacao_de_chave_mestra_mantem_documentos_abrindo(): void
    {
        $doc = $this->guardar();
        $chaveV1 = config('confere.chave_documentos');

        // Nova chave mestra entra como versão 2; a antiga fica como V1 até a rotação.
        config([
            'confere.versao_chave_documentos' => 2,
            'confere.chave_documentos' => base64_encode(str_repeat('N', 32)),
            'confere.chaves_documentos_antigas' => [1 => $chaveV1],
        ]);
        $this->app->forgetInstance(\App\Support\Cofre\Cofre::class);
        $armazem = app(ArmazemDocumentos::class);

        $this->artisan('documentos:rotacionar-chave')->assertSuccessful();
        $this->assertSame(2, $doc->refresh()->versao_chave);

        // Sem a chave antiga, o documento continua abrindo.
        config(['confere.chaves_documentos_antigas' => []]);
        $this->app->forgetInstance(\App\Support\Cofre\Cofre::class);

        $this->assertSame(base64_decode(self::PNG_BASE64), app(ArmazemDocumentos::class)->abrir($doc, 'admin', 'teste'));
    }
}
