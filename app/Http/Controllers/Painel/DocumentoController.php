<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Models\DocumentoVerificacao;
use App\Services\ArmazemDocumentos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrega um documento decifrado para o analista, sem nunca gravar a
 * versão aberta em disco. Toda abertura passa por ArmazemDocumentos::abrir,
 * que registra quem abriu e por quê.
 */
class DocumentoController extends Controller
{
    /** Gerada dentro do painel (que já exigiu senha + 2FA). */
    public static function urlPara(DocumentoVerificacao $documento, int $analistaId, string $motivo): string
    {
        return URL::temporarySignedRoute('painel.documento', now()->addMinutes(5), [
            'documento' => $documento->getKey(),
            'analista' => $analistaId,
            'motivo' => $motivo,
        ]);
    }

    public function mostrar(Request $request, DocumentoVerificacao $documento, ArmazemDocumentos $armazem): Response
    {
        $usuario = $request->user();

        // Link vazado não serve para outra pessoa, nem para vendedor logado.
        abort_unless($usuario->eAnalista() && (int) $request->query('analista') === $usuario->id, 403);
        abort_if($documento->estaApagado(), 410, 'Este documento já foi apagado.');

        $conteudo = $armazem->abrir($documento, $usuario->comoAtor(), (string) $request->query('motivo'));

        $cabecalhos = [
            'Content-Type' => $documento->mime,
            'Content-Disposition' => 'inline; filename="documento"',
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ];

        if (str_starts_with($documento->mime, 'image/')) {
            $cabecalhos['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; sandbox";
        }

        return response($conteudo, 200, $cabecalhos);
    }
}
