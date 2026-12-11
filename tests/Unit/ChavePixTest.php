<?php

namespace Tests\Unit;

use App\Support\ChavePix;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ChavePixTest extends TestCase
{
    public static function chaves(): array
    {
        return [
            'cpf com máscara' => ['529.982.247-25', 'cpf', '52998224725'],
            'cpf só dígitos' => ['52998224725', 'cpf', '52998224725'],
            'cnpj' => ['11.222.333/0001-81', 'cnpj', '11222333000181'],
            'cnpj alfanumérico' => ['12.abc.345/01de-35', 'cnpj', '12ABC34501DE35'],
            'email vira minúsculo' => ['  Fulano.Veiculos@Gmail.com ', 'email', 'fulano.veiculos@gmail.com'],
            'telefone com +55' => ['+55 32 99999-1234', 'telefone', '+5532999991234'],
            'telefone sem +55' => ['(32) 99999-1234', 'telefone', '+5532999991234'],
            'aleatória (EVP) vira minúscula' => ['123E4567-E89B-12D3-A456-426614174000', 'aleatoria', '123e4567-e89b-12d3-a456-426614174000'],
        ];
    }

    #[DataProvider('chaves')]
    public function test_detecta_tipo_e_normaliza(string $entrada, string $tipo, string $valor): void
    {
        $this->assertSame(['tipo' => $tipo, 'valor' => $valor], ChavePix::normalizar($entrada));
    }

    public function test_11_digitos_que_sao_cpf_valido_viram_cpf(): void
    {
        // Ambiguidade real do Pix: 11 dígitos podem ser CPF ou celular.
        // Regra deste projeto: se for CPF válido, é CPF.
        $this->assertSame('cpf', ChavePix::normalizar('52998224725')['tipo']);
    }

    public static function invalidas(): array
    {
        return [
            'vazio' => [''],
            'email quebrado' => ['fulano@'],
            'cpf com dígito errado e que também não é telefone' => ['123.456.789-00'],
            'texto qualquer' => ['me manda o pix'],
            'uuid incompleto' => ['123e4567-e89b-12d3-a456'],
        ];
    }

    #[DataProvider('invalidas')]
    public function test_invalidas_devolvem_null(string $entrada): void
    {
        $this->assertNull(ChavePix::normalizar($entrada));
    }
}
