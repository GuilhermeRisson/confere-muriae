@extends('layouts.app')

@section('titulo', 'Resultado da consulta')

@section('conteudo')
    <section class="faixa">
        <div class="conteudo estreito">
            <p class="sobretitulo">Resultado da consulta</p>

            <div class="resposta {{ $resultado->status }}">
                @php
                    $selo = match ($resultado->status) {
                        'oficial' => ['ok', $resultado->canalNovo ? 'Vendedor verificado · canal novo' : 'Vendedor verificado'],
                        'parecido' => ['perigo', 'Perfil parecido'],
                        'suspenso' => ['perigo', 'Selo suspenso'],
                        'nao_consta' => ['atencao', 'Não cadastrado'],
                        default => ['atencao', 'Não reconhecido'],
                    };
                @endphp
                <span class="selo {{ $selo[0] }}">{{ $selo[1] }}</span><br>
                <strong>{{ $resultado->mensagem() }}</strong>
            </div>

            @if ($resultado->vendedor && $resultado->status !== 'suspenso')
                <p><a class="botao" href="{{ route('vendedor.perfil', $resultado->vendedor) }}">Ver o perfil oficial de {{ $resultado->vendedor->nome }}</a></p>
            @endif

            <p><a href="{{ route('inicio') }}#consulta">Fazer outra consulta</a> · <a href="{{ route('como-funciona') }}">O que essa resposta quer dizer?</a></p>
        </div>
    </section>
@endsection
