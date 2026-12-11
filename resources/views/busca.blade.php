@extends('layouts.app')

@section('conteudo')
    <h2>Resultado para "{{ $nome }}"</h2>

    @forelse ($vendedores as $vendedor)
        <p><a href="{{ route('vendedor.perfil', $vendedor) }}">{{ $vendedor->nome }}</a> ({{ $vendedor->cidade }})</p>
    @empty
        <p>Nenhum vendedor verificado com esse nome.</p>
    @endforelse

    <p><a href="{{ route('inicio') }}">Voltar</a></p>
@endsection
