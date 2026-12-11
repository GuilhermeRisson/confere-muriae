@extends('layouts.app')

@section('titulo', $vendedor->nome)

@section('conteudo')
    <section class="pagina-topo">
        <div class="conteudo estreito">
            <p class="sobretitulo">Perfil oficial</p>
            <h1>{{ $vendedor->nome }}</h1>
            <p class="suave" style="margin:0">{{ $vendedor->cidade }}</p>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo estreito">
            @if ($vendedor->estaSuspenso())
                <div class="resposta suspenso">
                    <span class="selo perigo">Selo suspenso</span><br>
                    <strong>Não faça pagamentos para este vendedor.</strong>
                </div>
            @else
                <div class="resposta oficial">
                    <span class="selo ok">Vendedor verificado · nível {{ $vendedor->nivel }} de 3</span><br>
                    Última verificação em {{ $vendedor->verificado_em?->format('d/m/Y') }}.
                </div>
            @endif

            <h2 style="margin-top:32px">Canais oficiais</h2>
            <div class="tabela">
                <table>
                    <tbody>
                        @foreach ($canais as $canal)
                            <tr>
                                <td style="width:160px">{{ ucfirst($canal->tipo) }}</td>
                                <td>{{ $canal->exibicao }}@if ($canal->eNovo()) <span class="selo atencao">canal novo</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="aviso">
                <p>Pague somente numa chave Pix que a consulta mostre como oficial, em nome de {{ $vendedor->nome }}.</p>
            </div>
        </div>
    </section>
@endsection
