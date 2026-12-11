<?php

namespace App\Support\Cofre;

/**
 * Criptografia dos documentos de verificação.
 *
 * Desenho (criptografia em envelope, o mesmo padrão de AWS KMS e Google Cloud KMS):
 *
 *   arquivo ──AES-256-GCM com chave aleatória do arquivo──► arquivo cifrado (vai pro disco)
 *   chave do arquivo ──AES-256-GCM com a chave mestra──► chave cifrada (vai pro banco)
 *
 * Por que não cifrar tudo direto com a chave mestra?
 *  - Cada arquivo tem chave própria: descobrir uma não abre os outros.
 *  - Trocar a chave mestra só exige recifrar as chaves pequenas do banco,
 *    não reprocessar todos os arquivos.
 *  - Vazou o disco? Sem o banco não há chave. Vazou o banco? Sem a chave
 *    mestra (que fica só no .env do servidor) as chaves não abrem.
 *
 * GCM é criptografia autenticada: se alguém alterar 1 byte do arquivo,
 * decifrar falha em vez de devolver lixo.
 *
 * O "contexto" (AAD) amarra o arquivo ao registro dele no banco, normalmente
 * o id do documento. Trocar o arquivo de um vendedor pelo de outro no disco
 * faz a decifragem falhar, mesmo com as chaves certas.
 */
final class Cofre
{
    private const CIFRA = 'aes-256-gcm';
    private const TAMANHO_IV = 12;
    private const TAMANHO_TAG = 16;

    /** @param array<int, string> $chavesMestras versão => chave crua de 32 bytes */
    public function __construct(
        private readonly array $chavesMestras,
        private readonly int $versaoAtual,
    ) {
        foreach ($chavesMestras as $versao => $chave) {
            if (strlen($chave) !== 32) {
                throw new CofreException("A chave mestra versão {$versao} precisa ter 32 bytes.");
            }
        }

        if (! isset($chavesMestras[$versaoAtual])) {
            throw new CofreException('Chave mestra atual não configurada. Defina CONFERE_CHAVE_DOCUMENTOS no .env.');
        }
    }

    /** Monta o cofre a partir do config/confere.php e do .env. */
    public static function doConfig(): self
    {
        $atual = (int) config('confere.versao_chave_documentos');
        $chaves = [];

        // Chaves antigas (só existem durante uma troca de chave).
        foreach ((array) config('confere.chaves_documentos_antigas') as $versao => $base64) {
            $chaves[(int) $versao] = (string) base64_decode((string) $base64, true);
        }

        $chaveAtual = config('confere.chave_documentos');
        if (! empty($chaveAtual)) {
            $chaves[$atual] = (string) base64_decode($chaveAtual, true);
        }

        return new self($chaves, $atual);
    }

    public function cifrar(string $conteudo, string $contexto): Envelope
    {
        $chaveArquivo = random_bytes(32);

        $conteudoCifrado = $this->selar($conteudo, $chaveArquivo, 'arquivo|'.$contexto);
        $chaveCifrada = $this->selar($chaveArquivo, $this->chavesMestras[$this->versaoAtual], 'chave|'.$contexto);

        self::apagarDaMemoria($chaveArquivo);

        return new Envelope($conteudoCifrado, base64_encode($chaveCifrada), $this->versaoAtual);
    }

    public function decifrar(Envelope $envelope, string $contexto): string
    {
        $mestra = $this->chavesMestras[$envelope->versaoChave]
            ?? throw new CofreException("Chave mestra versão {$envelope->versaoChave} não está configurada.");

        $chaveCifrada = base64_decode($envelope->chaveCifrada, true);
        if ($chaveCifrada === false) {
            throw new CofreException('Chave do arquivo corrompida.');
        }

        $chaveArquivo = $this->abrir($chaveCifrada, $mestra, 'chave|'.$contexto);
        $conteudo = $this->abrir($envelope->conteudoCifrado, $chaveArquivo, 'arquivo|'.$contexto);

        self::apagarDaMemoria($chaveArquivo);

        return $conteudo;
    }

    /** Recifra só a chave do arquivo com a chave mestra atual (rotação). */
    public function reembrulhar(Envelope $envelope, string $contexto): Envelope
    {
        if ($envelope->versaoChave === $this->versaoAtual) {
            return $envelope;
        }

        $mestraAntiga = $this->chavesMestras[$envelope->versaoChave]
            ?? throw new CofreException("Chave mestra versão {$envelope->versaoChave} não está configurada.");

        $chaveArquivo = $this->abrir((string) base64_decode($envelope->chaveCifrada, true), $mestraAntiga, 'chave|'.$contexto);
        $nova = $this->selar($chaveArquivo, $this->chavesMestras[$this->versaoAtual], 'chave|'.$contexto);

        self::apagarDaMemoria($chaveArquivo);

        return new Envelope($envelope->conteudoCifrado, base64_encode($nova), $this->versaoAtual);
    }

    /** Formato: IV (12 bytes) | TAG (16 bytes) | texto cifrado */
    private function selar(string $texto, string $chave, string $aad): string
    {
        $iv = random_bytes(self::TAMANHO_IV);
        $tag = '';

        $cifrado = openssl_encrypt($texto, self::CIFRA, $chave, OPENSSL_RAW_DATA, $iv, $tag, $aad, self::TAMANHO_TAG);

        if ($cifrado === false) {
            throw new CofreException('Falha ao cifrar.');
        }

        return $iv.$tag.$cifrado;
    }

    private function abrir(string $pacote, string $chave, string $aad): string
    {
        if (strlen($pacote) < self::TAMANHO_IV + self::TAMANHO_TAG) {
            throw new CofreException('Conteúdo cifrado incompleto.');
        }

        $iv = substr($pacote, 0, self::TAMANHO_IV);
        $tag = substr($pacote, self::TAMANHO_IV, self::TAMANHO_TAG);
        $cifrado = substr($pacote, self::TAMANHO_IV + self::TAMANHO_TAG);

        $texto = openssl_decrypt($cifrado, self::CIFRA, $chave, OPENSSL_RAW_DATA, $iv, $tag, $aad);

        if ($texto === false) {
            // Mensagem genérica de propósito: não dizemos se foi chave errada,
            // arquivo adulterado ou contexto trocado.
            throw new CofreException('Não foi possível abrir o documento: chave errada ou conteúdo adulterado.');
        }

        return $texto;
    }

    /** Apaga a chave da memória assim que ela não é mais necessária. */
    private static function apagarDaMemoria(string &$valor): void
    {
        if (function_exists('sodium_memzero')) {
            sodium_memzero($valor);
        } else {
            $valor = str_repeat("\0", strlen($valor));
        }
    }
}
