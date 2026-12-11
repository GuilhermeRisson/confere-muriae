@extends('layouts.app')

@section('conteudo')
    <h2>{{ $vendedor->nome }}</h2>

    @if ($vendedor->estaSuspenso())
        <div class="caixa suspenso"><strong>Selo suspenso. Não faça pagamentos para este vendedor.</strong></div>
    @else
        <div class="caixa oficial">
            Vendedor verificado, nível {{ $vendedor->nivel }}.
            Última verificação: {{ $vendedor->verificado_em?->format('d/m/Y') }}.
        </div>
    @endif

    <h3>Canais oficiais</h3>
    <ul>
        @foreach ($canais as $canal)
            <li>{{ ucfirst($canal->tipo) }}: {{ $canal->exibicao }}@if ($canal->eNovo()) (canal novo)@endif</li>
        @endforeach
    </ul>

    <p>Pague somente em uma chave Pix que apareça como oficial na consulta, em nome de {{ $vendedor->nome }}.</p>
@endsection
