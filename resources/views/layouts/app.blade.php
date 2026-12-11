<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('titulo')@yield('titulo') · @endif Confere Muriaé</title>
    <meta name="description" content="Confira se um telefone, chave Pix ou perfil é mesmo de um vendedor verificado de Muriaé antes de fazer um pagamento.">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
    <header class="topo">
        <div class="conteudo">
            <a class="marca" href="{{ route('inicio') }}">
                <svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true">
                    <rect width="34" height="34" rx="8" fill="#0f5132"/>
                    <path d="M10 17.5l4.5 4.5L24 12.5" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Confere Muriaé<small>Verificação de vendedores</small></span>
            </a>
            <nav class="menu" aria-label="Menu principal">
                <a href="{{ route('como-funciona') }}" @class(['ativo' => request()->routeIs('como-funciona')])>Como funciona</a>
                <a href="{{ route('vendedores') }}" @class(['ativo' => request()->routeIs('vendedores')])>Para vendedores</a>
                <a href="{{ route('seguranca') }}" @class(['ativo' => request()->routeIs('seguranca')])>Segurança e privacidade</a>
                @auth
                    <a href="{{ route('conta.inicio') }}" @class(['ativo' => request()->routeIs('conta.*')])>Minha conta</a>
                    <form method="POST" action="{{ route('sair') }}">@csrf<button type="submit" class="link">Sair</button></form>
                @else
                    <a href="{{ route('login') }}" @class(['ativo' => request()->routeIs('login')])>Entrar</a>
                @endauth
                <a href="{{ route('inicio') }}#consulta" class="botao-menu">Conferir agora</a>
            </nav>
        </div>
    </header>

    <main>
        @yield('conteudo')
    </main>

    <footer class="rodape">
        <div class="conteudo">
            <div class="rodape-grade">
                <div>
                    <h3>Confere Muriaé</h3>
                    <p>Projeto independente, feito em Muriaé (MG), para ajudar compradores a confirmar com quem estão negociando antes de pagar.</p>
                </div>
                <div>
                    <h3>O site</h3>
                    <ul>
                        <li><a href="{{ route('inicio') }}#consulta">Fazer uma consulta</a></li>
                        <li><a href="{{ route('como-funciona') }}">Como funciona</a></li>
                        <li><a href="{{ route('vendedores') }}">Para vendedores</a></li>
                        <li><a href="{{ route('seguranca') }}">Segurança e privacidade</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Contato</h3>
                    {{-- AJUSTE: coloque aqui o contato real do projeto. --}}
                    <ul>
                        <li><a href="mailto:contato@exemplo.com">contato@exemplo.com</a></li>
                        <li><a href="https://github.com/GuilhermeRisson/confere-muriae">Código aberto no GitHub</a></li>
                    </ul>
                </div>
            </div>
            <p class="final">A consulta é gratuita. O Confere Muriaé não intermedeia pagamentos e nunca pede Pix, senha ou código.</p>
        </div>
    </footer>
</body>
</html>
