<?php

namespace Tests\Unit;

use App\Support\Documento;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DocumentoTest extends TestCase
{
    public static function cpfsValidos(): array
    {
        return [
            'com máscara' => ['529.982.247-25'],
            'só dígitos' => ['52998224725'],
            'com espaços' => [' 529 982 247 25 '],
            'dv zero' => ['111.444.777-35'],
        ];
    }

    #[DataProvider('cpfsValidos')]
    public function test_cpf_valido(string $cpf): void
    {
        $this->assertTrue(Documento::cpfValido($cpf));
    }

    public static function cpfsInvalidos(): array
    {
        return [
            'dígito verificador errado' => ['529.982.247-24'],
            'todos iguais (passa na conta, mas é inválido)' => ['111.111.111-11'],
            'curto' => ['5299822472'],
            'longo' => ['529982247251'],
            'vazio' => [''],
            'letras' => ['abc.def.ghi-jk'],
        ];
    }

    #[DataProvider('cpfsInvalidos')]
    public function test_cpf_invalido(string $cpf): void
    {
        $this->assertFalse(Documento::cpfValido($cpf));
    }

    public static function cnpjsValidos(): array
    {
        return [
            'numérico com máscara' => ['11.222.333/0001-81'],
            'numérico só dígitos' => ['11222333000181'],
            // Desde julho de 2026 a Receita emite CNPJ com letras nas 12 primeiras posições.
            'alfanumérico (exemplo da Receita)' => ['12.ABC.345/01DE-35'],
            'alfanumérico minúsculo' => ['12abc34501de35'],
        ];
    }

    #[DataProvider('cnpjsValidos')]
    public function test_cnpj_valido(string $cnpj): void
    {
        $this->assertTrue(Documento::cnpjValido($cnpj));
    }

    public static function cnpjsInvalidos(): array
    {
        return [
            'dígito errado' => ['11.222.333/0001-82'],
            'todos iguais' => ['00.000.000/0000-00'],
            'curto' => ['1122233300018'],
            'letra no dígito verificador' => ['12ABC34501DE3A'],
            'vazio' => [''],
        ];
    }

    #[DataProvider('cnpjsInvalidos')]
    public function test_cnpj_invalido(string $cnpj): void
    {
        $this->assertFalse(Documento::cnpjValido($cnpj));
    }

    public function test_normalizar_tira_mascara_e_poe_maiusculo(): void
    {
        $this->assertSame('52998224725', Documento::normalizar('529.982.247-25'));
        $this->assertSame('12ABC34501DE35', Documento::normalizar('12.abc.345/01de-35'));
    }

    public function test_normalizar_devolve_null_se_invalido(): void
    {
        $this->assertNull(Documento::normalizar('529.982.247-24'));
    }
}
