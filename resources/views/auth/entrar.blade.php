@extends('layouts.app')

@section('titulo', 'Entrar')

@section('conteudo')
    <section class="area-conta">
        <div class="conteudo estreito">
            <h1>Entrar</h1>
            <p class="chamada">Acesso para vendedores acompanharem o cadastro.</p>

            <form method="POST" action="{{ route('login') }}" class="cartao formulario">
                @csrf
                <div class="campo">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
                    @error('email')<p class="erro">{{ $message }}</p>@enderror
                </div>
                <div class="campo">
                    <label for="password">Senha</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                </div>
                <label class="marcar"><input type="checkbox" name="lembrar" value="1"> <span>Manter conectado neste aparelho</span></label>
                <button type="submit" class="botao">Entrar</button>
                <p class="pequeno" style="margin-top:16px">Ainda não tem conta? <a href="{{ route('criar-conta') }}">Criar conta</a></p>
            </form>
        </div>
    </section>
@endsection
