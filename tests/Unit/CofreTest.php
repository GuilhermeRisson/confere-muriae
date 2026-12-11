<?php

namespace Tests\Unit;

use App\Support\Cofre\Cofre;
use App\Support\Cofre\CofreException;
use App\Support\Cofre\Envelope;
use PHPUnit\Framework\TestCase;

class CofreTest extends TestCase
{
    private const FOTO = "\x89PNG\r\n\x1a\nconteudo de uma foto de documento: RG 12.345.678 FULANO DE TAL";

    private function cofre(int $versao = 1, ?array $chaves = null): Cofre
    {
        return new Cofre($chaves ?? [1 => str_repeat('A', 32)], $versao);
    }

    public function test_cifra_e_decifra(): void
    {
        $cofre = $this->cofre();
        $envelope = $cofre->cifrar(self::FOTO, 'doc-1');

        $this->assertSame(self::FOTO, $cofre->decifrar($envelope, 'doc-1'));
    }

    public function test_conteudo_cifrado_nao_contem_nada_do_original(): void
    {
        $envelope = $this->cofre()->cifrar(self::FOTO, 'doc-1');

        $this->assertStringNotContainsString('PNG', $envelope->conteudoCifrado);
        $this->assertStringNotContainsString('FULANO', $envelope->conteudoCifrado);
        $this->assertStringNotContainsString('12.345.678', $envelope->conteudoCifrado);
    }

    public function test_mesmo_arquivo_gera_cifrados_e_chaves_diferentes(): void
    {
        $cofre = $this->cofre();
        $a = $cofre->cifrar(self::FOTO, 'doc-1');
        $b = $cofre->cifrar(self::FOTO, 'doc-1');

        $this->assertNotSame($a->conteudoCifrado, $b->conteudoCifrado);
        $this->assertNotSame($a->chaveCifrada, $b->chaveCifrada);
    }

    public function test_um_byte_adulterado_impede_abrir(): void
    {
        $cofre = $this->cofre();
        $envelope = $cofre->cifrar(self::FOTO, 'doc-1');

        $bytes = $envelope->conteudoCifrado;
        $bytes[40] = chr(ord($bytes[40]) ^ 1);

        $this->expectException(CofreException::class);
        $cofre->decifrar(new Envelope($bytes, $envelope->chaveCifrada, 1), 'doc-1');
    }

    public function test_arquivo_trocado_de_documento_nao_abre(): void
    {
        // Mesmo com as chaves certas, o arquivo só abre no documento dele.
        $cofre = $this->cofre();
        $envelope = $cofre->cifrar(self::FOTO, 'doc-1');

        $this->expectException(CofreException::class);
        $cofre->decifrar($envelope, 'doc-2');
    }

    public function test_vazamento_do_banco_e_do_disco_sem_a_chave_mestra_nao_abre(): void
    {
        $envelope = $this->cofre()->cifrar(self::FOTO, 'doc-1');

        $atacante = new Cofre([1 => str_repeat('B', 32)], 1);

        $this->expectException(CofreException::class);
        $atacante->decifrar($envelope, 'doc-1');
    }

    public function test_chave_mestra_precisa_ter_32_bytes(): void
    {
        $this->expectException(CofreException::class);
        new Cofre([1 => 'curta'], 1);
    }

    public function test_sem_chave_mestra_configurada_nao_funciona(): void
    {
        $this->expectException(CofreException::class);
        new Cofre([], 1);
    }

    public function test_rotacao_de_chave_mestra(): void
    {
        $antigo = $this->cofre(1, [1 => str_repeat('A', 32)]);
        $envelope = $antigo->cifrar(self::FOTO, 'doc-1');

        $durante = new Cofre([1 => str_repeat('A', 32), 2 => str_repeat('C', 32)], 2);
        $novo = $durante->reembrulhar($envelope, 'doc-1');

        $this->assertSame(2, $novo->versaoChave);
        $this->assertSame($envelope->conteudoCifrado, $novo->conteudoCifrado, 'o arquivo em si não precisa ser recifrado');

        // Depois da rotação, a chave antiga pode ser descartada.
        $depois = new Cofre([2 => str_repeat('C', 32)], 2);
        $this->assertSame(self::FOTO, $depois->decifrar($novo, 'doc-1'));
    }
}
