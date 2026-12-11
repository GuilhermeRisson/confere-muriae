<?php

namespace Tests\Feature;

use App\Models\Canal;
use App\Models\Vendedor;
use App\Services\Resultado;
use App\Services\Verificador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificadorTest extends TestCase
{
    use RefreshDatabase;

    private Verificador $verificador;
    private Vendedor $fulano;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verificador = new Verificador();

        // Um vendedor verificado com os canais de sempre.
        $this->fulano = Vendedor::factory()->create(['nome' => 'Fulano Veículos']);
        Canal::factory()->for($this->fulano)->telefone('+5532999991234')->create();
        Canal::factory()->for($this->fulano)->pix('cnpj', '11222333000181')->create();
        Canal::factory()->for($this->fulano)->pix('email', 'financeiro@fulano.com.br')->create();
        Canal::factory()->for($this->fulano)->instagram('fulanoveiculos')->create();
    }

    public function test_telefone_oficial_escrito_de_qualquer_jeito(): void
    {
        foreach (['(32) 99999-1234', '+55 32 99999-1234', '32999991234', '99999-1234'] as $entrada) {
            $r = $this->verificador->consultar($entrada);

            $this->assertSame(Resultado::OFICIAL, $r->status, "Falhou para: {$entrada}");
            $this->assertTrue($r->vendedor->is($this->fulano));
        }
    }

    public function test_pix_cnpj_oficial(): void
    {
        $r = $this->verificador->consultar('11.222.333/0001-81');

        $this->assertSame(Resultado::OFICIAL, $r->status);
        $this->assertTrue($r->vendedor->is($this->fulano));
    }

    public function test_pix_email_oficial_com_maiusculas(): void
    {
        $r = $this->verificador->consultar('Financeiro@Fulano.com.br');

        $this->assertSame(Resultado::OFICIAL, $r->status);
    }

    public function test_pix_telefone_cadastrado_so_como_pix_tambem_e_achado(): void
    {
        $outro = Vendedor::factory()->create();
        Canal::factory()->for($outro)->pix('telefone', '+5532988887777')->create();

        $r = $this->verificador->consultar('(32) 98888-7777');

        $this->assertSame(Resultado::OFICIAL, $r->status);
        $this->assertTrue($r->vendedor->is($outro));
    }

    public function test_instagram_oficial(): void
    {
        $r = $this->verificador->consultar('https://www.instagram.com/fulanoveiculos/');

        $this->assertSame(Resultado::OFICIAL, $r->status);
    }

    public function test_instagram_parecido_aponta_o_oficial(): void
    {
        $r = $this->verificador->consultar('@fulano.veiculos');

        $this->assertSame(Resultado::PARECIDO, $r->status);
        $this->assertSame('fulanoveiculos', $r->perfilOficial);
        $this->assertTrue($r->vendedor->is($this->fulano));
    }

    public function test_dado_desconhecido_nao_consta(): void
    {
        $this->assertSame(Resultado::NAO_CONSTA, $this->verificador->consultar('(32) 91111-2222')->status);
        $this->assertSame(Resultado::NAO_CONSTA, $this->verificador->consultar('golpista@gmail.com')->status);
        $this->assertSame(Resultado::NAO_CONSTA, $this->verificador->consultar('@beltranomotos')->status);
    }

    public function test_entrada_sem_sentido_e_invalida(): void
    {
        $this->assertSame(Resultado::INVALIDO, $this->verificador->consultar('')->status);
        $this->assertSame(Resultado::INVALIDO, $this->verificador->consultar('me manda o pix')->status);
    }

    public function test_canal_ainda_nao_verificado_nao_conta(): void
    {
        // O vendedor cadastrou, mas ainda não provou que o número é dele.
        Canal::factory()->for($this->fulano)->telefone('+5532977776666')->naoVerificado()->create();

        $this->assertSame(Resultado::NAO_CONSTA, $this->verificador->consultar('(32) 97777-6666')->status);
    }

    public function test_vendedor_em_analise_nao_conta(): void
    {
        $pendente = Vendedor::factory()->pendente()->create();
        Canal::factory()->for($pendente)->telefone('+5532966665555')->create();

        $this->assertSame(Resultado::NAO_CONSTA, $this->verificador->consultar('(32) 96666-5555')->status);
    }

    public function test_vendedor_suspenso_avisa_para_nao_pagar(): void
    {
        $this->fulano->update(['status' => 'suspenso']);

        $r = $this->verificador->consultar('(32) 99999-1234');

        $this->assertSame(Resultado::SUSPENSO, $r->status);
        $this->assertStringContainsString('Não faça pagamentos', $r->mensagem());
    }

    public function test_canal_novo_e_avisado(): void
    {
        Canal::factory()->for($this->fulano)->pix('aleatoria', '123e4567-e89b-12d3-a456-426614174000')->novo()->create();

        $r = $this->verificador->consultar('123E4567-E89B-12D3-A456-426614174000');

        $this->assertSame(Resultado::OFICIAL, $r->status);
        $this->assertTrue($r->canalNovo);
        $this->assertStringContainsString('canal novo', $r->mensagem());
    }

    public function test_perfil_parecido_de_vendedor_suspenso_nao_e_indicado_como_oficial(): void
    {
        $this->fulano->update(['status' => 'suspenso']);

        // Não podemos mandar o cidadão para o perfil de um vendedor suspenso.
        $this->assertSame(Resultado::NAO_CONSTA, $this->verificador->consultar('@fulano.veiculos')->status);
    }
}
