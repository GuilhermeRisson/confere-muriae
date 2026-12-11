@extends('layouts.app')

@section('conteudo')
    <div class="caixa {{ $resultado->status }}">
        <strong>{{ $resultado->mensagem() }}</strong>
    </div>

    @if ($resultado->vendedor && $resultado->status !== 'suspenso')
        <p><a href="{{ route('vendedor.perfil', $resultado->vendedor) }}">Ver o perfil oficial de {{ $resultado->vendedor->nome }}</a></p>
    @endif

    <p><a href="{{ route('inicio') }}">Fazer outra consulta</a></p>
@endsection
