<?php

namespace App\Services;

use App\Models\Canal;
use App\Support\ChavePix;
use App\Support\Impressao;
use App\Support\Perfil;
use App\Support\Telefone;

final class Verificador
{
    public function consultar(string $entrada): Resultado
    {
        $entrada = trim($entrada);

        if ($entrada === '') {
            return Resultado::invalido();
        }

        if (Perfil::pareceHandle($entrada)) {
            return $this->consultarPerfil($entrada);
        }

        // O mesmo número pode estar cadastrado como telefone ou como Pix-telefone.
        $impressoes = [];

        $tel = Telefone::normalizar($entrada, config('confere.ddd_padrao'));
        if ($tel !== null) {
            $impressoes[] = Impressao::de('telefone', $tel);
            $impressoes[] = Impressao::de('pix', 'telefone:'.$tel);
        }

        $pix = ChavePix::normalizar($entrada);
        if ($pix !== null) {
            $impressoes[] = Impressao::de('pix', $pix['tipo'].':'.$pix['valor']);
        }

        if ($impressoes === []) {
            return Resultado::invalido();
        }

        // Canal que o vendedor ainda não provou ser dele não conta.
        $canal = Canal::query()
            ->with('vendedor')
            ->whereIn('impressao', array_unique($impressoes))
            ->whereNotNull('verificado_em')
            ->first();

        return $this->resultadoDoCanal($canal);
    }

    private function consultarPerfil(string $entrada): Resultado
    {
        $handle = Perfil::normalizar($entrada);

        if ($handle === null) {
            return Resultado::invalido();
        }

        $canal = Canal::query()
            ->with('vendedor')
            ->whereIn('tipo', ['instagram', 'tiktok'])
            ->where('handle', $handle)
            ->whereNotNull('verificado_em')
            ->first();

        if ($canal !== null) {
            return $this->resultadoDoCanal($canal);
        }

        // Não é oficial: será que imita algum perfil oficial?
        // Só de vendedores verificados, para nunca indicar o perfil de um suspenso.
        $oficiais = Canal::query()
            ->with('vendedor')
            ->whereIn('tipo', ['instagram', 'tiktok'])
            ->whereNotNull('verificado_em')
            ->whereHas('vendedor', fn ($q) => $q->where('status', 'verificado'))
            ->get();

        foreach ($oficiais as $oficial) {
            if (Perfil::parecido($handle, $oficial->handle)) {
                return Resultado::parecido($oficial->vendedor, $oficial->handle);
            }
        }

        return Resultado::naoConsta();
    }

    private function resultadoDoCanal(?Canal $canal): Resultado
    {
        if ($canal === null || $canal->vendedor->status === 'pendente') {
            return Resultado::naoConsta();
        }

        if ($canal->vendedor->estaSuspenso()) {
            return Resultado::suspenso($canal->vendedor);
        }

        return Resultado::oficial($canal->vendedor, $canal->eNovo());
    }
}
