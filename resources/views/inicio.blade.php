@extends('layouts.app')

@section('conteudo')
    <p>Antes de fazer um Pix, confira se o número, a chave Pix ou o perfil é mesmo do vendedor.</p>

    <form method="POST" action="{{ route('confere') }}">
        @csrf
        <label for="entrada">Cole aqui o telefone, a chave Pix ou o @</label>
        <input id="entrada" name="entrada" required maxlength="200" autocomplete="off">
        <button type="submit">Conferir</button>
    </form>

    <form method="GET" action="{{ route('buscar') }}" style="margin-top:32px">
        <label for="nome">Ou procure o vendedor pelo nome</label>
        <input id="nome" name="nome" minlength="3">
        <button type="submit">Buscar</button>
    </form>
@endsection
