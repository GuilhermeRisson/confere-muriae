@extends('layouts.app')

@section('titulo', 'Criar conta')

@section('conteudo')
    <section class="area-conta">
        <div class="conteudo estreito">
            <p class="sobretitulo">Para vendedores</p>
            <h1>Criar conta</h1>
            <p class="chamada">Primeiro a conta de acesso. Depois você cadastra a loja e envia os documentos.</p>

            <form method="POST" action="{{ route('criar-conta') }}" class="cartao formulario">
                @csrf
                <div class="campo">
                    <label for="name">Seu nome</label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">
                    @error('name')<p class="erro">{{ $message }}</p>@enderror
                </div>
                <div class="campo">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
                    @error('email')<p class="erro">{{ $message }}</p>@enderror
                </div>
                <div class="grade-campos">
                    <div class="campo">
                        <label for="password">Senha</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password">
                        <p class="dica">Mínimo de 10 caracteres, com letras e números.</p>
                        @error('password')<p class="erro">{{ $message }}</p>@enderror
                    </div>
                    <div class="campo">
                        <label for="password_confirmation">Repita a senha</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                    </div>
                </div>
                <label class="marcar">
                    <input type="checkbox" name="aceite" value="1" @checked(old('aceite'))>
                    <span>Li a página de <a href="{{ route('seguranca') }}">segurança e privacidade</a> e concordo com o uso dos meus dados para a verificação.</span>
                </label>
                @error('aceite')<p class="erro">{{ $message }}</p>@enderror
                <button type="submit" class="botao">Criar conta</button>
                <p class="pequeno" style="margin-top:16px">Já tem conta? <a href="{{ route('login') }}">Entrar</a></p>
            </form>
        </div>
    </section>
@endsection
