<?php

namespace App\Services;

use App\Models\Canal;
use App\Support\ChavePix;
use App\Support\Impressao;
use App\Support\Perfil;
use App\Support\Telefone;

/**
 * GUIA 5 de 5 — O Verificador (junta tudo)
 * Testes: php artisan test --filter=VerificadorTest
 * Faça este por último: ele usa as 4 classes de app/Support.
 *
 * Recebe o que o cidadão colou e devolve um Resultado
 * (veja app/Services/Resultado.php: oficial, parecido, naoConsta, suspenso, invalido).
 */
final class Verificador
{
    /**
     * GUIA:
     *
     * 1. trim(). Vazio → Resultado::invalido().
     * 2. Se Perfil::pareceHandle($entrada) → return $this->consultarPerfil($entrada).
     * 3. Monte uma lista de impressões candidatas (o mesmo dado pode estar
     *    cadastrado como telefone OU como Pix-telefone):
     *      $tel = Telefone::normalizar($entrada, config('confere.ddd_padrao'))
     *        se deu certo: Impressao::de('telefone', $tel)
     *                      Impressao::de('pix', 'telefone:'.$tel)
     *      $pix = ChavePix::normalizar($entrada)
     *        se deu certo: Impressao::de('pix', $pix['tipo'].':'.$pix['valor'])
     * 4. Nenhuma impressão → Resultado::invalido().
     * 5. Busque o primeiro Canal com impressao na lista E verificado_em não nulo
     *    (canal que o vendedor ainda não provou ser dele NÃO conta).
     *    Use ->with('vendedor') para não fazer outra consulta depois.
     * 6. return $this->resultadoDoCanal($canal)
     */
    public function consultar(string $entrada): Resultado
    {
        $padraoLink = '/\b(?:https?:\/\/|www\.|[a-z0-9-]+\.(?:com|net|org|br|io|gov|edu|me|xyz|info|biz))\S*/i';

        if(!trim($entrada)){
            return Resultado::invalido();
        }

        if (preg_match($padraoLink, $entrada)) {
            return Resultado::invalido();
        }

        $tel = Telefone::normalizar($entrada, config('confere.ddd_padrao'));

        dd($tel);

        return Resultado::invalido();
    }

    /**
     * GUIA:
     *
     * 1. $handle = Perfil::normalizar($entrada). null → Resultado::invalido().
     * 2. Procure Canal de tipo instagram ou tiktok, com handle == $handle,
     *    verificado. Achou → return $this->resultadoDoCanal($canal).
     * 3. Não achou: pegue todos os canais instagram/tiktok verificados cujo
     *    vendedor esteja com status 'verificado' (whereHas). Para cada um,
     *    se Perfil::parecido($handle, $canal->handle) →
     *    return Resultado::parecido($canal->vendedor, $canal->handle).
     *    (Por que só vendedores verificados? Veja o último teste do VerificadorTest.)
     * 4. Senão → Resultado::naoConsta().
     *
     * Para pensar depois: carregar todos os perfis funciona para uma cidade.
     * Com 100 mil vendedores, como você faria? (Dica: guardar o esqueleto numa coluna.)
     */
    private function consultarPerfil(string $entrada): Resultado
    {
        // TODO
        return Resultado::naoConsta();
    }

    /**
     * GUIA:
     *   canal null, ou vendedor com status 'pendente' → naoConsta()
     *   vendedor suspenso                              → suspenso($vendedor)
     *   senão                                          → oficial($vendedor, $canal->eNovo())
     */
    private function resultadoDoCanal(?Canal $canal): Resultado
    {
        // TODO
        return Resultado::naoConsta();
    }
}
