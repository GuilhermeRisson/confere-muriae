<?php

namespace App\Http\Controllers;

use App\Models\Vendedor;
use App\Services\Verificador;
use Illuminate\Http\Request;

class ConsultaController extends Controller
{
    public function inicio()
    {
        return view('inicio');
    }

    /** POST /confere — o coração da plataforma. */
    public function confere(Request $request, Verificador $verificador)
    {
        $dados = $request->validate([
            'entrada' => ['required', 'string', 'max:200'],
        ]);

        $resultado = $verificador->consultar($dados['entrada']);

        if ($request->expectsJson()) {
            // Só o necessário: status, mensagem e quem é o vendedor.
            // Nunca devolva os outros canais dele aqui.
            return response()->json([
                'status' => $resultado->status,
                'mensagem' => $resultado->mensagem(),
                'vendedor' => $resultado->vendedor ? [
                    'nome' => $resultado->vendedor->nome,
                    'perfil' => route('vendedor.perfil', $resultado->vendedor),
                ] : null,
            ]);
        }

        return view('resultado', ['resultado' => $resultado]);
    }

    /** GET /buscar?nome= — busca pelo nome, só vendedores verificados. */
    public function buscar(Request $request)
    {
        $nome = trim((string) $request->query('nome', ''));

        $vendedores = mb_strlen($nome) < 3 ? collect() : Vendedor::query()
            ->where('status', 'verificado')
            ->where('nome', 'like', '%'.$nome.'%')
            ->orderBy('nome')
            ->limit(20)
            ->get();

        return view('busca', ['nome' => $nome, 'vendedores' => $vendedores]);
    }
}
