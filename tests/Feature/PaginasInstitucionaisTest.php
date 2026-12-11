<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaginasInstitucionaisTest extends TestCase
{
    use RefreshDatabase;

    public static function paginas(): array
    {
        return [
            'início' => ['/', 'Antes de fazer um Pix, confira.'],
            'como funciona' => ['/como-funciona', 'Golpe da intermediação'],
            'para vendedores' => ['/para-vendedores', 'Como é a verificação'],
            'segurança' => ['/seguranca', 'Conferimos sem mostrar'],
        ];
    }

    #[DataProvider('paginas')]
    public function test_pagina_abre(string $url, string $texto): void
    {
        $this->get($url)->assertOk()->assertSee($texto);
    }

    public function test_menu_aparece_em_todas(): void
    {
        $this->get('/seguranca')
            ->assertSee('Como funciona')
            ->assertSee('Para vendedores')
            ->assertSee('Segurança e privacidade');
    }
}
