<?php

namespace Tests\Feature;

use App\Filament\Resources\Vendedores\Pages\ListVendedores;
use App\Filament\Resources\Vendedores\Pages\ViewVendedor;
use App\Filament\Resources\Vendedores\RelationManagers\DocumentosRelationManager;
use App\Http\Controllers\Painel\DocumentoController;
use App\Models\Canal;
use App\Models\DocumentoVerificacao;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Models\Vendedor;
use App\Services\AnaliseVendedor;
use App\Services\ArmazemDocumentos;
use App\Services\ConsultaCnpj;
use App\Support\Impressao;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class PainelAnaliseTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private User $analista;

    private Vendedor $vendedor;

    private Canal $telefone;

    private DocumentoVerificacao $documento;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->analista = User::factory()->analista()->create();
        $this->vendedor = Vendedor::factory()->emAnalise()->create(['nome' => 'Loja da Maria', 'slug' => 'loja-da-maria']);
        $this->telefone = Canal::factory()->for($this->vendedor)->telefone('+5532998765432')->naoVerificado()->create();

        $png = UploadedFile::fake()->createWithContent('rg.png', base64_decode(self::PNG_BASE64));
        $this->documento = app(ArmazemDocumentos::class)->guardar($this->vendedor, 'documento_frente', $png, 'vendedor:1');

        Filament::setCurrentPanel(Filament::getPanel('painel'));
    }

    // --- Acesso ---------------------------------------------------------

    public function test_visitante_vai_para_o_login_do_painel(): void
    {
        $this->get('/painel')->assertRedirect('/painel/login');
    }

    public function test_vendedor_logado_nao_entra_no_painel(): void
    {
        $this->actingAs(User::factory()->create())->get('/painel')->assertForbidden();
    }

    public function test_analista_sem_2fa_e_obrigado_a_configurar(): void
    {
        $semDoisFatores = User::factory()->create();
        $semDoisFatores->papel = 'analista';
        $semDoisFatores->save();

        $resposta = $this->actingAs($semDoisFatores)->get('/painel');

        $resposta->assertRedirect();
        $this->assertStringContainsString('multi-factor', $resposta->headers->get('Location'));
    }

    public function test_segredo_do_2fa_fica_cifrado_no_banco(): void
    {
        $bruto = \DB::table('users')->where('id', $this->analista->id)->value('app_authentication_secret');

        $this->assertNotSame('JBSWY3DPEHPK3PXP', $bruto);
        $this->assertSame('JBSWY3DPEHPK3PXP', $this->analista->fresh()->app_authentication_secret);
    }

    // --- Regras da análise ------------------------------------------------

    public function test_aprovar_verifica_canais_e_apaga_documentos(): void
    {
        app(AnaliseVendedor::class)->aprovar($this->vendedor, $this->analista, 2, [$this->telefone->id]);

        $this->vendedor->refresh();
        $this->assertSame('verificado', $this->vendedor->status);
        $this->assertSame(2, $this->vendedor->nivel);
        $this->assertNotNull($this->telefone->fresh()->verificado_em);

        $this->assertTrue($this->documento->fresh()->estaApagado());
        $this->assertNull($this->documento->fresh()->chave_cifrada);
        Storage::disk('local')->assertMissing($this->documento->caminho);

        $this->assertTrue(RegistroAuditoria::where('acao', 'vendedor.aprovado')->where('ator', 'analista:'.$this->analista->id)->exists());
    }

    public function test_depois_de_aprovado_a_consulta_responde_oficial(): void
    {
        $this->postJson('/confere', ['entrada' => '(32) 99876-5432'])->assertJsonPath('status', 'nao_consta');

        app(AnaliseVendedor::class)->aprovar($this->vendedor, $this->analista, 2, [$this->telefone->id]);

        $this->postJson('/confere', ['entrada' => '(32) 99876-5432'])->assertJsonPath('status', 'oficial');
    }

    public function test_canal_de_outro_vendedor_nao_e_confirmado_junto(): void
    {
        $alheio = Canal::factory()->for(Vendedor::factory())->naoVerificado()->create();

        app(AnaliseVendedor::class)->aprovar($this->vendedor, $this->analista, 1, [$this->telefone->id, $alheio->id]);

        $this->assertNull($alheio->fresh()->verificado_em);
    }

    public function test_nao_aprova_sem_canal_confirmado(): void
    {
        $this->expectException(LogicException::class);
        app(AnaliseVendedor::class)->aprovar($this->vendedor, $this->analista, 2, []);
    }

    public function test_nao_aprova_cadastro_que_nao_foi_enviado(): void
    {
        $preenchendo = Vendedor::factory()->pendente()->create();

        $this->expectException(LogicException::class);
        app(AnaliseVendedor::class)->aprovar($preenchendo, $this->analista, 2, []);
    }

    public function test_vendedor_nao_pode_aprovar(): void
    {
        $this->expectException(LogicException::class);
        app(AnaliseVendedor::class)->aprovar($this->vendedor, User::factory()->create(), 2, [$this->telefone->id]);
    }

    public function test_recusar_guarda_motivo_e_apaga_documentos(): void
    {
        app(AnaliseVendedor::class)->recusar($this->vendedor, $this->analista, 'Foto do documento ilegível');

        $this->assertSame('recusado', $this->vendedor->fresh()->status);
        $this->assertSame('Foto do documento ilegível', $this->vendedor->fresh()->motivo_recusa);
        $this->assertTrue($this->documento->fresh()->estaApagado());
    }

    public function test_suspender_e_reativar(): void
    {
        $analise = app(AnaliseVendedor::class);
        $analise->aprovar($this->vendedor, $this->analista, 2, [$this->telefone->id]);

        $analise->suspender($this->vendedor->fresh(), $this->analista, 'Denúncia confirmada');
        $this->postJson('/confere', ['entrada' => '(32) 99876-5432'])->assertJsonPath('status', 'suspenso');

        $analise->reativar($this->vendedor->fresh(), $this->analista, 'Situação resolvida');
        $this->postJson('/confere', ['entrada' => '(32) 99876-5432'])->assertJsonPath('status', 'oficial');
    }

    // --- Telas do painel ------------------------------------------------

    public function test_fila_mostra_quem_esta_em_analise(): void
    {
        $preenchendo = Vendedor::factory()->pendente()->create(['nome' => 'Ainda Preenchendo']);

        $this->actingAs($this->analista);
        Livewire::test(ListVendedores::class)
            ->assertCanSeeTableRecords([$this->vendedor])
            ->assertCanNotSeeTableRecords([$preenchendo]);
    }

    public function test_aprovar_pela_tela(): void
    {
        $this->actingAs($this->analista);

        Livewire::test(ViewVendedor::class, ['record' => $this->vendedor->getRouteKey()])
            ->callAction('aprovar', data: ['nivel' => 3, 'canais' => [$this->telefone->id]])
            ->assertHasNoActionErrors();

        $this->assertSame('verificado', $this->vendedor->fresh()->status);
        $this->assertSame(3, $this->vendedor->fresh()->nivel);
    }

    public function test_recusar_pela_tela_exige_motivo(): void
    {
        $this->actingAs($this->analista);

        Livewire::test(ViewVendedor::class, ['record' => $this->vendedor->getRouteKey()])
            ->callAction('recusar', data: ['motivo' => ''])
            ->assertHasActionErrors(['motivo' => 'required']);

        $this->assertTrue($this->vendedor->fresh()->estaEmAnalise());
    }

    public function test_abrir_documento_pela_tela_gera_link_temporario(): void
    {
        $this->actingAs($this->analista);

        Livewire::test(DocumentosRelationManager::class, [
            'ownerRecord' => $this->vendedor,
            'pageClass' => ViewVendedor::class,
        ])
            ->callTableAction('abrir', $this->documento, data: ['motivo' => 'análise do cadastro'])
            ->assertHasNoTableActionErrors();
    }

    // --- Link do documento ---------------------------------------------

    public function test_link_assinado_entrega_o_arquivo_e_registra_o_acesso(): void
    {
        $url = DocumentoController::urlPara($this->documento, $this->analista->id, 'análise do cadastro');

        $resposta = $this->actingAs($this->analista)->get($url);

        $resposta->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $resposta->headers->get('Cache-Control'));
        $this->assertSame(base64_decode(self::PNG_BASE64), $resposta->getContent());

        $this->assertTrue(RegistroAuditoria::where('acao', 'documento.visualizado')
            ->where('motivo', 'análise do cadastro')
            ->where('ator', 'analista:'.$this->analista->id)
            ->exists());
    }

    public function test_link_sem_assinatura_e_recusado(): void
    {
        $this->actingAs($this->analista)
            ->get('/painel-documentos/'.$this->documento->id.'?analista='.$this->analista->id.'&motivo=x')
            ->assertForbidden();
    }

    public function test_link_vencido_e_recusado(): void
    {
        $url = DocumentoController::urlPara($this->documento, $this->analista->id, 'análise do cadastro');
        $this->travel(6)->minutes();

        $this->actingAs($this->analista)->get($url)->assertForbidden();
    }

    public function test_link_de_outro_analista_nao_serve(): void
    {
        $url = DocumentoController::urlPara($this->documento, $this->analista->id, 'análise do cadastro');
        $outro = User::factory()->analista()->create();

        $this->actingAs($outro)->get($url)->assertForbidden();
        $this->assertFalse(RegistroAuditoria::where('acao', 'documento.visualizado')->exists());
    }

    public function test_documento_apagado_nao_abre(): void
    {
        $url = DocumentoController::urlPara($this->documento, $this->analista->id, 'análise do cadastro');
        app(ArmazemDocumentos::class)->apagar($this->documento, 'sistema', 'teste');

        $this->actingAs($this->analista)->get($url)->assertStatus(410);
    }

    // --- Consulta de CNPJ ----------------------------------------------

    public function test_consulta_cnpj_so_aceita_o_cnpj_do_cadastro(): void
    {
        Http::fake();
        $empresa = Vendedor::factory()->emAnalise()->create([
            'documento_impressao' => Impressao::de('documento', '11222333000181'),
        ]);

        try {
            app(ConsultaCnpj::class)->consultar($empresa, '45.723.174/0001-10');
            $this->fail('Deveria recusar CNPJ diferente.');
        } catch (RuntimeException $e) {
            $this->assertSame('Este CNPJ não é o mesmo do cadastro.', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_consulta_cnpj_traz_dados_da_receita(): void
    {
        Http::fake([ConsultaCnpj::URL.'*' => Http::response([
            'razao_social' => 'FULANO COMERCIO LTDA',
            'nome_fantasia' => 'FULANO VARIEDADES',
            'descricao_situacao_cadastral' => 'ATIVA',
            'data_inicio_atividade' => '2015-03-02',
            'municipio' => 'MURIAE',
            'uf' => 'MG',
            'qsa' => [['nome_socio' => 'FULANO DE TAL']],
        ])]);
        $empresa = Vendedor::factory()->emAnalise()->create([
            'documento_impressao' => Impressao::de('documento', '11222333000181'),
        ]);

        $dados = app(ConsultaCnpj::class)->consultar($empresa, '11.222.333/0001-81');

        $this->assertSame('ATIVA', $dados['situacao']);
        $this->assertSame(['FULANO DE TAL'], $dados['socios']);
    }
}
