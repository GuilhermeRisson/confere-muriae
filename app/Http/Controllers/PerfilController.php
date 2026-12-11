<?php

namespace App\Http\Controllers;

use App\Models\Vendedor;

class PerfilController extends Controller
{
    /** GET /vendedor/{slug} — perfil público oficial. */
    public function mostrar(Vendedor $vendedor)
    {
        // Cadastro em análise não aparece para o público.
        abort_if($vendedor->status === 'pendente', 404);

        return view('perfil', [
            'vendedor' => $vendedor,
            // No perfil mostramos só os @ (já são públicos). Telefone e Pix
            // aparecem mascarados, para o cidadão reconhecer, não copiar.
            'canais' => $vendedor->canaisVerificados()->orderBy('tipo')->get(),
        ]);
    }
}
