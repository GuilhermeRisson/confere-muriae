<?php

namespace Tests\Unit;

use App\Support\Perfil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PerfilTest extends TestCase
{
    public static function escritas(): array
    {
        return [
            'com @' => ['@FulanoVeiculos'],
            'sem @' => ['fulanoveiculos'],
            'com espaços' => ['  @fulanoveiculos  '],
            'link do instagram' => ['https://www.instagram.com/fulanoveiculos/'],
            'link com parâmetros' => ['https://instagram.com/fulanoveiculos?igsh=abc123'],
            'link do tiktok' => ['https://www.tiktok.com/@fulanoveiculos'],
        ];
    }

    #[DataProvider('escritas')]
    public function test_normalizar(string $entrada): void
    {
        $this->assertSame('fulanoveiculos', Perfil::normalizar($entrada));
    }

    public function test_normalizar_mantem_ponto_e_sublinhado(): void
    {
        $this->assertSame('fulano.veiculos_mg', Perfil::normalizar('@Fulano.Veiculos_MG'));
    }

    public function test_normalizar_recusa_caracteres_invalidos(): void
    {
        $this->assertNull(Perfil::normalizar('@fulano veiculos'));
        $this->assertNull(Perfil::normalizar('@'));
        $this->assertNull(Perfil::normalizar('@fulano!'));
    }

    public function test_parece_handle(): void
    {
        $this->assertTrue(Perfil::pareceHandle('@fulano'));
        $this->assertTrue(Perfil::pareceHandle('https://instagram.com/fulano'));
        $this->assertTrue(Perfil::pareceHandle('tiktok.com/@fulano'));
        $this->assertFalse(Perfil::pareceHandle('fulano@gmail.com'));
        $this->assertFalse(Perfil::pareceHandle('(32) 99999-1234'));
    }

    public static function imitacoes(): array
    {
        // [handle do golpista, handle oficial]
        return [
            'ponto a mais' => ['fulano.veiculos', 'fulanoveiculos'],
            'sublinhado a mais' => ['fulano_veiculos', 'fulanoveiculos'],
            'l no lugar de i' => ['fulanovelculos', 'fulanoveiculos'],
            'zero no lugar de o' => ['fulan0veiculos', 'fulanoveiculos'],
            'rn no lugar de m' => ['carrosrnuriae', 'carrosmuriae'],
            'letra repetida' => ['fulanoveiculoss', 'fulanoveiculos'],
            'letra faltando' => ['fulanoveculos', 'fulanoveiculos'],
            'oficial com ponto, golpista sem' => ['fulanoveiculos', 'fulano.veiculos'],
        ];
    }

    #[DataProvider('imitacoes')]
    public function test_detecta_imitacao(string $suspeito, string $oficial): void
    {
        $this->assertTrue(Perfil::parecido($suspeito, $oficial));
    }

    public function test_o_proprio_oficial_nao_e_parecido_e_sim_igual(): void
    {
        $this->assertFalse(Perfil::parecido('fulanoveiculos', 'fulanoveiculos'));
    }

    public static function diferentes(): array
    {
        return [
            'outra loja' => ['beltranomotos', 'fulanoveiculos'],
            'nomes curtos com 1 letra de diferença não contam' => ['jose', 'josi'],
            'duas letras de diferença' => ['fulanoveiculox9', 'fulanoveiculos'],
        ];
    }

    #[DataProvider('diferentes')]
    public function test_nao_acusa_perfis_diferentes(string $a, string $b): void
    {
        $this->assertFalse(Perfil::parecido($a, $b));
    }

    public function test_esqueleto(): void
    {
        $this->assertSame('fulanovelculos', Perfil::esqueleto('Fulan0.ve1culos'));
    }
}
