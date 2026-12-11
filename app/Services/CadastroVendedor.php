<?php

namespace App\Services;

use App\Models\Canal;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Models\Vendedor;
use App\Support\ChavePix;
use App\Support\Documento;
use App\Support\Impressao;
use App\Support\Perfil;
use App\Support\Telefone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Transforma o formulário "Cadastro da loja" em vendedor + canais.
 *
 * Nada do que é sensível é guardado em texto: CPF/CNPJ, telefone e Pix viram
 * impressão (HMAC). O que aparece no perfil público é só a versão mascarada.
 * Todo canal nasce SEM verificado_em: só conta na consulta depois da análise.
 */
final class CadastroVendedor
{
    /**
     * @param  array{nome:string, documento:string, telefone:string, pix?:?string, instagram?:?string, tiktok?:?string}  $dados
     */
    public function criar(User $usuario, array $dados): Vendedor
    {
        if ($usuario->vendedor()->exists()) {
            throw ValidationException::withMessages(['nome' => 'Esta conta já tem um cadastro de loja.']);
        }

        $documento = Documento::normalizar($dados['documento']);

        if ($documento === null) {
            throw ValidationException::withMessages(['documento' => 'CPF ou CNPJ inválido. Confira os números.']);
        }

        $impressaoDocumento = Impressao::de('documento', $documento);

        if (Vendedor::where('documento_impressao', $impressaoDocumento)->exists()) {
            throw ValidationException::withMessages([
                'documento' => 'Este CPF/CNPJ já tem cadastro. Se ele é seu, fale com a gente pelo contato do site.',
            ]);
        }

        $canais = $this->montarCanais($dados);

        return DB::transaction(function () use ($usuario, $dados, $documento, $impressaoDocumento, $canais) {
            $vendedor = new Vendedor([
                'nome' => trim($dados['nome']),
                'slug' => $this->slugLivre($dados['nome']),
                'tipo_pessoa' => strlen($documento) === 11 ? 'pf' : 'pj',
                'documento_impressao' => $impressaoDocumento,
                'status' => 'pendente',
                'nivel' => 0,
            ]);
            $vendedor->user_id = $usuario->id;
            $vendedor->save();

            foreach ($canais as $canal) {
                $vendedor->canais()->create($canal);
            }

            RegistroAuditoria::registrar('vendedor.cadastrado', $usuario->comoAtor(), $vendedor);

            return $vendedor;
        });
    }

    /** @return list<array{tipo:string, impressao:string, handle:?string, exibicao:string}> */
    private function montarCanais(array $dados): array
    {
        $canais = [];

        $telefone = Telefone::normalizar((string) $dados['telefone'], config('confere.ddd_padrao'));
        if ($telefone === null) {
            throw ValidationException::withMessages(['telefone' => 'Telefone inválido. Use DDD + número, ex.: (32) 99999-1234.']);
        }
        $canais['telefone'] = [
            'tipo' => 'telefone',
            'impressao' => Impressao::de('telefone', $telefone),
            'handle' => null,
            'exibicao' => '('.substr($telefone, 3, 2).') '.substr($telefone, 5, 1).'****-'.substr($telefone, -4),
        ];

        if (filled($dados['pix'] ?? null)) {
            $pix = ChavePix::normalizar((string) $dados['pix']);
            if ($pix === null) {
                throw ValidationException::withMessages(['pix' => 'Chave Pix inválida. Telefone precisa vir com +55.']);
            }
            $canais['pix'] = [
                'tipo' => 'pix',
                'impressao' => Impressao::de('pix', $pix['tipo'].':'.$pix['valor']),
                'handle' => null,
                'exibicao' => 'Pix ('.$pix['tipo'].') final '.substr($pix['valor'], -4),
            ];
        }

        foreach (['instagram', 'tiktok'] as $rede) {
            if (blank($dados[$rede] ?? null)) {
                continue;
            }
            $handle = Perfil::normalizar((string) $dados[$rede]);
            if ($handle === null) {
                throw ValidationException::withMessages([$rede => 'Perfil inválido. Use só o @, ex.: @minhaloja.']);
            }
            $canais[$rede] = [
                'tipo' => $rede,
                'impressao' => Impressao::de($rede, $handle),
                'handle' => $handle,
                'exibicao' => '@'.$handle,
            ];
        }

        // Um canal só pode pertencer a um cadastro. Se já existe, alguém
        // (o dono ou um golpista) chegou antes: a equipe precisa olhar.
        foreach ($canais as $campo => $canal) {
            if (Canal::where('tipo', $canal['tipo'])->where('impressao', $canal['impressao'])->exists()) {
                throw ValidationException::withMessages([
                    $campo => 'Este contato já está ligado a outro cadastro. Se ele é seu, fale com a gente.',
                ]);
            }
        }

        return array_values($canais);
    }

    private function slugLivre(string $nome): string
    {
        $base = Str::slug($nome) ?: 'vendedor';
        $slug = $base;
        $n = 2;

        while (Vendedor::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
