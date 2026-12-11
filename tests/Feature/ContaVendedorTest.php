<?php

namespace Tests\Feature;

use App\Models\Canal;
use App\Models\DocumentoVerificacao;
use App\Models\User;
use App\Models\Vendedor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContaVendedorTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function png(string $nome = 'doc.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, base64_decode(self::PNG_BASE64));
    }

    private function dadosLoja(array $troca = []): array
    {
        return array_merge([
            'nome' => 'Loja da Maria',
            'documento' => '529.982.247-25',
            'telefone' => '(32) 99876-5432',
            'pix' => 'maria@exemplo.com',
            'instagram' => '@lojadamaria',
            'tiktok' => '',
            'declaracao' => '1',
        ], $troca);
    }

    public function test_cria_conta_e_entra_logado(): void
    {
        $this->post('/criar-conta', [
            'name' => 'Maria',
            'email' => 'maria@exemplo.com',
            'password' => 'senhaforte123',
            'password_confirmation' => 'senhaforte123',
            'aceite' => '1',
        ])->assertRedirect(route('conta.inicio'));

        $this->assertAuthenticated();
        $this->assertSame('vendedor', User::first()->papel);
    }

    public function test_formulario_nao_deixa_virar_analista(): void
    {
        $this->post('/criar-conta', [
            'name' => 'Esperto',
            'email' => 'esperto@exemplo.com',
            'password' => 'senhaforte123',
            'password_confirmation' => 'senhaforte123',
            'aceite' => '1',
            'papel' => 'analista',
        ]);

        $this->assertSame('vendedor', User::first()->papel);
    }

    public function test_senha_fraca_e_recusada(): void
    {
        $this->post('/criar-conta', [
            'name' => 'Maria',
            'email' => 'maria@exemplo.com',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'aceite' => '1',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_login_bloqueia_depois_de_5_tentativas_erradas(): void
    {
        User::factory()->create(['email' => 'maria@exemplo.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', ['email' => 'maria@exemplo.com', 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        }

        // Mesmo com a senha certa, agora tem que esperar.
        $this->post('/entrar', ['email' => 'maria@exemplo.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_minha_conta_exige_login(): void
    {
        $this->get('/minha-conta')->assertRedirect('/entrar');
    }

    public function test_cadastra_loja_sem_guardar_dados_em_texto(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->post('/minha-conta/loja', $this->dadosLoja())
            ->assertRedirect(route('conta.inicio'));

        $vendedor = $usuario->vendedor;
        $this->assertSame('pendente', $vendedor->status);
        $this->assertSame('pf', $vendedor->tipo_pessoa);
        $this->assertSame('loja-da-maria', $vendedor->slug);
        $this->assertCount(3, $vendedor->canais);
        $this->assertSame(0, $vendedor->canais()->whereNotNull('verificado_em')->count());

        // Nenhuma tabela pode ter o CPF, o telefone ou o e-mail do Pix em texto.
        $despejo = json_encode([
            Vendedor::query()->get()->makeVisible('documento_impressao')->toArray(),
            Canal::query()->get()->makeVisible('impressao')->toArray(),
        ]);
        $this->assertStringNotContainsString('52998224725', $despejo);
        $this->assertStringNotContainsString('998765432', $despejo);
        $this->assertStringNotContainsString('maria@exemplo.com', $despejo);
    }

    public function test_cpf_invalido_e_recusado(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/minha-conta/loja', $this->dadosLoja(['documento' => '123.456.789-00']))
            ->assertSessionHasErrors('documento');

        $this->assertSame(0, Vendedor::count());
    }

    public function test_documento_ja_cadastrado_e_recusado(): void
    {
        $this->actingAs(User::factory()->create())->post('/minha-conta/loja', $this->dadosLoja());

        $this->actingAs(User::factory()->create())
            ->post('/minha-conta/loja', $this->dadosLoja(['telefone' => '(32) 91234-0000', 'pix' => '', 'instagram' => '']))
            ->assertSessionHasErrors('documento');
    }

    public function test_telefone_de_outro_cadastro_e_recusado(): void
    {
        $outro = Vendedor::factory()->create();
        Canal::factory()->for($outro)->telefone('+5532998765432')->create();

        $this->actingAs(User::factory()->create())
            ->post('/minha-conta/loja', $this->dadosLoja())
            ->assertSessionHasErrors('telefone');

        $this->assertSame(1, Vendedor::count());
    }

    public function test_canal_pendente_nao_aparece_como_oficial_na_consulta(): void
    {
        $this->actingAs(User::factory()->create())->post('/minha-conta/loja', $this->dadosLoja());

        $this->postJson('/confere', ['entrada' => '(32) 99876-5432'])
            ->assertJsonPath('status', 'nao_consta');
    }

    public function test_envia_documento_cifrado_e_manda_para_analise(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->post('/minha-conta/loja', $this->dadosLoja());

        // Sem documentos ainda: não deixa mandar.
        $this->post('/minha-conta/enviar')->assertSessionHasErrors('analise');

        $this->post('/minha-conta/documentos', ['tipo' => 'documento_frente', 'arquivo' => $this->png()])
            ->assertSessionHasNoErrors();
        $this->post('/minha-conta/documentos', ['tipo' => 'selfie_com_documento', 'arquivo' => $this->png()])
            ->assertSessionHasNoErrors();

        $doc = DocumentoVerificacao::first();
        $noDisco = Storage::disk('local')->get($doc->caminho);
        $this->assertStringNotContainsString(base64_decode(self::PNG_BASE64), $noDisco);

        $this->post('/minha-conta/enviar')->assertSessionHasNoErrors();
        $this->assertTrue($usuario->vendedor->fresh()->estaEmAnalise());

        // Em análise, não aceita mais arquivo.
        $this->post('/minha-conta/documentos', ['tipo' => 'alvara', 'arquivo' => $this->png()])->assertForbidden();
    }

    public function test_reenviar_mesmo_tipo_substitui_e_apaga_o_antigo(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->post('/minha-conta/loja', $this->dadosLoja());

        $this->post('/minha-conta/documentos', ['tipo' => 'documento_frente', 'arquivo' => $this->png()]);
        $antigo = DocumentoVerificacao::first();
        $this->post('/minha-conta/documentos', ['tipo' => 'documento_frente', 'arquivo' => $this->png()]);

        $this->assertTrue($antigo->fresh()->estaApagado());
        $this->assertNull($antigo->fresh()->chave_cifrada);
        $this->assertSame(1, DocumentoVerificacao::whereNull('apagado_em')->count());
    }

    public function test_arquivo_que_nao_e_imagem_e_recusado_sem_apagar_o_anterior(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->post('/minha-conta/loja', $this->dadosLoja());
        $this->post('/minha-conta/documentos', ['tipo' => 'documento_frente', 'arquivo' => $this->png()]);

        $falso = UploadedFile::fake()->createWithContent('foto.png', '<?php echo "oi";');
        $this->post('/minha-conta/documentos', ['tipo' => 'documento_frente', 'arquivo' => $falso])
            ->assertSessionHasErrors('arquivo');

        $this->assertSame(1, DocumentoVerificacao::whereNull('apagado_em')->count());
    }

    public function test_empresa_precisa_do_contrato_social(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->post('/minha-conta/loja', $this->dadosLoja(['documento' => '11.222.333/0001-81']));

        $this->post('/minha-conta/documentos', ['tipo' => 'documento_frente', 'arquivo' => $this->png()]);
        $this->post('/minha-conta/documentos', ['tipo' => 'selfie_com_documento', 'arquivo' => $this->png()]);

        $this->post('/minha-conta/enviar')->assertSessionHasErrors('analise');
        $this->assertSame(['contrato_social'], $usuario->vendedor->documentosQueFaltam());
    }

    public function test_paginas_da_conta_abrem(): void
    {
        $this->get('/criar-conta')->assertOk()->assertSee('Criar conta');
        $this->get('/entrar')->assertOk();

        $usuario = User::factory()->create();
        $this->actingAs($usuario)->get('/minha-conta')->assertOk()->assertSee('Dados da loja');

        $this->post('/minha-conta/loja', $this->dadosLoja());
        $this->actingAs($usuario->fresh())->get('/minha-conta')->assertOk()->assertSee('Loja da Maria')->assertSee('Cadastro incompleto');
    }
}
