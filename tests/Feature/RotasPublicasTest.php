<?php

namespace Tests\Feature;

use App\Models\Canal;
use App\Models\Vendedor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RotasPublicasTest extends TestCase
{
    use RefreshDatabase;

    private Vendedor $fulano;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fulano = Vendedor::factory()->create(['nome' => 'Fulano Veículos', 'slug' => 'fulano-veiculos']);
        Canal::factory()->for($this->fulano)->telefone('+5532999991234')->create();
        Canal::factory()->for($this->fulano)->pix('cnpj', '11222333000181')->create();
        Canal::factory()->for($this->fulano)->instagram('fulanoveiculos')->create();
    }

    public function test_pagina_inicial_abre(): void
    {
        $this->get('/')->assertOk()->assertSee('Conferir');
    }

    public function test_confere_mostra_vendedor_oficial(): void
    {
        $this->post('/confere', ['entrada' => '(32) 99999-1234'])
            ->assertOk()
            ->assertSee('Fulano Veículos')
            ->assertSee('vendedor verificado');
    }

    public function test_confere_em_json(): void
    {
        $this->postJson('/confere', ['entrada' => '@fulano.veiculos'])
            ->assertOk()
            ->assertJsonPath('status', 'parecido')
            ->assertJsonPath('vendedor.nome', 'Fulano Veículos');
    }

    public function test_resposta_nao_vaza_os_outros_canais(): void
    {
        // Quem consulta o telefone não pode receber o Pix nem o hash de nada.
        $resposta = $this->postJson('/confere', ['entrada' => '(32) 99999-1234'])->getContent();

        $this->assertStringNotContainsString('11222333000181', $resposta);
        $this->assertStringNotContainsString('impressao', $resposta);
        $this->assertStringNotContainsString('documento', $resposta);
    }

    public function test_entrada_obrigatoria(): void
    {
        $this->postJson('/confere', ['entrada' => ''])->assertUnprocessable();
    }

    public function test_limite_de_consultas_por_minuto(): void
    {
        $limite = config('confere.consultas_por_minuto');

        for ($i = 0; $i < $limite; $i++) {
            $this->postJson('/confere', ['entrada' => '(32) 9'.str_pad((string) $i, 4, '0', STR_PAD_LEFT).'-0000'])->assertOk();
        }

        $this->postJson('/confere', ['entrada' => '(32) 99999-1234'])->assertTooManyRequests();
    }

    public function test_perfil_publico(): void
    {
        $this->get('/vendedor/fulano-veiculos')
            ->assertOk()
            ->assertSee('Fulano Veículos')
            ->assertSee('@fulanoveiculos')
            ->assertDontSee('11222333000181')
            ->assertDontSee('99999-1234');
    }

    public function test_perfil_em_analise_nao_aparece(): void
    {
        $pendente = Vendedor::factory()->pendente()->create(['slug' => 'em-analise']);

        $this->get('/vendedor/em-analise')->assertNotFound();
    }

    public function test_busca_por_nome_so_traz_verificados(): void
    {
        Vendedor::factory()->pendente()->create(['nome' => 'Fulano Motos']);

        $this->get('/buscar?nome=fulano')
            ->assertOk()
            ->assertSee('Fulano Veículos')
            ->assertDontSee('Fulano Motos');
    }
}
