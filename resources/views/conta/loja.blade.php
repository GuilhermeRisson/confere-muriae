@extends('layouts.app')

@section('titulo', 'Cadastrar loja')

@section('conteudo')
    <section class="area-conta">
        <div class="conteudo estreito">
            <p class="sobretitulo">Passo 1 de 2</p>
            <h1>Dados da loja</h1>
            <p class="chamada">Informe os contatos que você usa para vender. São eles que o comprador vai conferir.</p>

            <form method="POST" action="{{ route('conta.loja') }}" class="cartao formulario">
                @csrf
                <div class="campo">
                    <label for="nome">Nome da loja ou como você é conhecido</label>
                    <input id="nome" name="nome" value="{{ old('nome') }}" required maxlength="120">
                    <p class="dica">Esse nome aparece no seu perfil público.</p>
                    @error('nome')<p class="erro">{{ $message }}</p>@enderror
                </div>
                <div class="campo">
                    <label for="documento">CPF ou CNPJ</label>
                    <input id="documento" name="documento" value="{{ old('documento') }}" required maxlength="30" inputmode="text" autocomplete="off">
                    <p class="dica">Não guardamos o número: guardamos só uma impressão cifrada para evitar cadastro duplicado.</p>
                    @error('documento')<p class="erro">{{ $message }}</p>@enderror
                </div>

                <h2 style="margin-top:28px">Contatos de venda</h2>
                <div class="grade-campos">
                    <div class="campo">
                        <label for="telefone">WhatsApp ou telefone</label>
                        <input id="telefone" name="telefone" value="{{ old('telefone') }}" required placeholder="(32) 99999-1234" inputmode="tel">
                        @error('telefone')<p class="erro">{{ $message }}</p>@enderror
                    </div>
                    <div class="campo">
                        <label for="pix">Chave Pix (opcional)</label>
                        <input id="pix" name="pix" value="{{ old('pix') }}" autocomplete="off">
                        <p class="dica">Telefone como chave: use +55 na frente.</p>
                        @error('pix')<p class="erro">{{ $message }}</p>@enderror
                    </div>
                    <div class="campo">
                        <label for="instagram">Instagram (opcional)</label>
                        <input id="instagram" name="instagram" value="{{ old('instagram') }}" placeholder="@minhaloja">
                        @error('instagram')<p class="erro">{{ $message }}</p>@enderror
                    </div>
                    <div class="campo">
                        <label for="tiktok">TikTok (opcional)</label>
                        <input id="tiktok" name="tiktok" value="{{ old('tiktok') }}" placeholder="@minhaloja">
                        @error('tiktok')<p class="erro">{{ $message }}</p>@enderror
                    </div>
                </div>

                <label class="marcar">
                    <input type="checkbox" name="declaracao" value="1" @checked(old('declaracao'))>
                    <span>Declaro que o documento e os contatos acima são meus ou da minha empresa.</span>
                </label>
                @error('declaracao')<p class="erro">{{ $message }}</p>@enderror
                <button type="submit" class="botao">Continuar</button>
            </form>
        </div>
    </section>
@endsection
