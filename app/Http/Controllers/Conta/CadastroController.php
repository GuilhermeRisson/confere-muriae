<?php

namespace App\Http\Controllers\Conta;

use App\Http\Controllers\Controller;
use App\Models\DocumentoVerificacao;
use App\Models\RegistroAuditoria;
use App\Services\ArmazemDocumentos;
use App\Services\CadastroVendedor;
use App\Services\DocumentoRecusado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Área do vendedor: dados da loja, documentos e andamento da análise. */
class CadastroController extends Controller
{
    public const NOMES_DOCUMENTOS = [
        'documento_frente' => 'Documento com foto (frente)',
        'documento_verso' => 'Documento com foto (verso)',
        'selfie_com_documento' => 'Selfie segurando o documento',
        'comprovante_endereco' => 'Comprovante de endereço',
        'alvara' => 'Alvará de funcionamento',
        'contrato_social' => 'Contrato social ou cartão CNPJ',
    ];

    public function inicio(Request $request): View
    {
        $vendedor = $request->user()->vendedor;

        if ($vendedor === null) {
            return view('conta.loja');
        }

        return view('conta.inicio', [
            'vendedor' => $vendedor->load('canais'),
            'documentos' => $vendedor->documentos()->whereNull('apagado_em')->orderBy('created_at')->get(),
            'faltam' => $vendedor->documentosQueFaltam(),
            'nomes' => self::NOMES_DOCUMENTOS,
        ]);
    }

    public function criarLoja(Request $request, CadastroVendedor $cadastro): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'documento' => ['required', 'string', 'max:30'],
            'telefone' => ['required', 'string', 'max:30'],
            'pix' => ['nullable', 'string', 'max:120'],
            'instagram' => ['nullable', 'string', 'max:120'],
            'tiktok' => ['nullable', 'string', 'max:120'],
            'declaracao' => ['accepted'],
        ], [
            'declaracao.accepted' => 'Confirme que os dados são seus.',
        ]);

        $cadastro->criar($request->user(), $dados);

        return redirect()->route('conta.inicio')->with('aviso', 'Loja cadastrada. Agora envie os documentos.');
    }

    public function enviarDocumento(Request $request, ArmazemDocumentos $armazem): RedirectResponse
    {
        $vendedor = $request->user()->vendedor;
        abort_if($vendedor === null || ! $vendedor->estaPreenchendo(), 403);

        $request->validate([
            'tipo' => ['required', 'in:'.implode(',', DocumentoVerificacao::TIPOS)],
            'arquivo' => ['required', 'file', 'max:'.config('confere.documentos_tamanho_maximo_kb')],
        ]);

        try {
            $novo = $armazem->guardar($vendedor, $request->input('tipo'), $request->file('arquivo'), $request->user()->comoAtor());
        } catch (DocumentoRecusado $e) {
            throw ValidationException::withMessages(['arquivo' => $e->getMessage()]);
        }

        // Reenviar o mesmo tipo substitui o anterior. Só apaga depois que o
        // novo foi guardado, para um envio recusado não sumir com o antigo.
        $vendedor->documentos()
            ->where('tipo', $novo->tipo)
            ->whereKeyNot($novo->getKey())
            ->whereNull('apagado_em')
            ->get()
            ->each(fn ($antigo) => $armazem->apagar($antigo, $request->user()->comoAtor(), 'substituído pelo vendedor'));

        return back()->with('aviso', 'Documento recebido e guardado cifrado.');
    }

    public function enviarParaAnalise(Request $request): RedirectResponse
    {
        $vendedor = $request->user()->vendedor;
        abort_if($vendedor === null || ! $vendedor->estaPreenchendo(), 403);

        if ($faltam = $vendedor->documentosQueFaltam()) {
            $nomes = array_map(fn ($t) => self::NOMES_DOCUMENTOS[$t], $faltam);

            return back()->withErrors(['analise' => 'Ainda falta enviar: '.implode(', ', $nomes).'.']);
        }

        $vendedor->forceFill(['enviado_em' => now()])->save();
        RegistroAuditoria::registrar('vendedor.enviado_para_analise', $request->user()->comoAtor(), $vendedor);

        return back()->with('aviso', 'Pronto! Seu cadastro foi para análise.');
    }

    /** Depois de uma recusa, o vendedor corrige e manda de novo. */
    public function recomecar(Request $request): RedirectResponse
    {
        $vendedor = $request->user()->vendedor;
        abort_if($vendedor === null || ! $vendedor->estaRecusado(), 403);

        $vendedor->forceFill(['status' => 'pendente', 'enviado_em' => null])->save();
        RegistroAuditoria::registrar('vendedor.reabriu_cadastro', $request->user()->comoAtor(), $vendedor);

        return back()->with('aviso', 'Cadastro reaberto. Envie os documentos de novo.');
    }
}
