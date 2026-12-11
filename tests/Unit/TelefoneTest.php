<?php

namespace Tests\Unit;

use App\Support\Telefone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TelefoneTest extends TestCase
{
    public static function celulares(): array
    {
        // Todos são o MESMO celular, escrito do jeito que as pessoas escrevem.
        return [
            'formatado' => ['(32) 99999-1234'],
            'só dígitos' => ['32999991234'],
            'com +55' => ['+55 32 99999-1234'],
            '55 sem +' => ['5532999991234'],
            'com 0 de operadora/DDD' => ['032 99999-1234'],
            'com pontos' => ['32.99999.1234'],
            'sem o nono dígito (cadastro antigo)' => ['(32) 9999-1234'],
        ];
    }

    #[DataProvider('celulares')]
    public function test_varias_escritas_viram_o_mesmo_numero(string $entrada): void
    {
        $this->assertSame('+5532999991234', Telefone::normalizar($entrada));
    }

    public function test_fixo_continua_com_8_digitos(): void
    {
        $this->assertSame('+553237211234', Telefone::normalizar('(32) 3721-1234'));
    }

    public function test_sem_ddd_usa_o_ddd_padrao_quando_informado(): void
    {
        $this->assertSame('+5532999991234', Telefone::normalizar('99999-1234', '32'));
    }

    public function test_sem_ddd_e_sem_padrao_nao_da_pra_saber(): void
    {
        $this->assertNull(Telefone::normalizar('99999-1234'));
    }

    public function test_outro_ddd(): void
    {
        $this->assertSame('+5521988887777', Telefone::normalizar('(21) 98888-7777'));
    }

    public static function invalidos(): array
    {
        return [
            'vazio' => [''],
            'curto demais' => ['1234'],
            'longo demais' => ['329999912345678'],
            'ddd terminado em zero' => ['(10) 99999-1234'],
            'celular de 9 dígitos sem começar com 9' => ['(32) 89999-1234'],
            'tem letras' => ['32 9999 abcd'],
            'é um e-mail' => ['fulano@gmail.com'],
        ];
    }

    #[DataProvider('invalidos')]
    public function test_entradas_invalidas_devolvem_null(string $entrada): void
    {
        $this->assertNull(Telefone::normalizar($entrada));
    }
}
