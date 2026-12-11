@extends('layouts.app')

@section('conteudo')
    <section class="destaque">
        <div class="conteudo destaque-grade">
            <div>
                <p class="sobretitulo">Compras seguras em Muriaé</p>
                <h1>Antes de fazer um Pix, confira.</h1>
                <p class="chamada">Recebeu um número, uma chave Pix ou um perfil dizendo ser de um vendedor da cidade? Confira em segundos se é mesmo dele.</p>
                <ul class="garantias">
                    <li>Consulta gratuita e sem cadastro</li>
                    <li>Vendedores com identidade e canais comprovados</li>
                    <li>Aviso quando um perfil imita o de outro vendedor</li>
                </ul>
            </div>

            <div class="cartao-consulta" id="consulta">
                <h2>Conferir um contato</h2>
                <p class="pequeno">Cole exatamente o que você recebeu.</p>
                <form method="POST" action="{{ route('confere') }}">
                    @csrf
                    <div class="campo">
                        <label for="entrada">Telefone, chave Pix ou @ do Instagram/TikTok</label>
                        <input id="entrada" name="entrada" required maxlength="200" autocomplete="off" placeholder="Ex.: (32) 99999-1234">
                    </div>
                    <button type="submit" class="botao bloco">Conferir</button>
                </form>

                <div class="separador">ou procure pelo nome</div>

                <form method="GET" action="{{ route('buscar') }}" class="busca-nome">
                    <label for="nome" class="pequeno" style="position:absolute;left:-9999px">Nome do vendedor</label>
                    <input id="nome" name="nome" minlength="3" placeholder="Nome do vendedor ou da loja">
                    <button type="submit" class="botao contorno">Buscar</button>
                </form>
            </div>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo historia">
            <div>
                <p class="sobretitulo">Por que existe</p>
                <h2>O golpista copia o vídeo. Não consegue copiar o cadastro.</h2>
            </div>
            <div>
                <p>Lojas e vendedores de Muriaé divulgam o que vendem em fotos e vídeos no Instagram, no TikTok e no WhatsApp. Golpistas passaram a copiar esse conteúdo, criar perfis com nomes quase iguais e pedir Pix para quem quer comprar.</p>
                <p>Quem paga perde o dinheiro, e o vendedor de verdade fica com o nome queimado. O Confere Muriaé reúne os contatos comprovados de cada vendedor num lugar só, para que qualquer pessoa consiga checar antes de pagar.</p>
            </div>
        </div>
    </section>

    <section class="faixa cinza">
        <div class="conteudo">
            <div class="cabeca-secao">
                <p class="sobretitulo">Como funciona</p>
                <h2>Três passos, poucos segundos</h2>
            </div>
            <div class="grade-3">
                <div class="passo">
                    <span class="numero">1</span>
                    <h3>O vendedor comprova quem é</h3>
                    <p>Documento ou CNPJ, e prova de que cada telefone, chave Pix e perfil é mesmo dele.</p>
                </div>
                <div class="passo">
                    <span class="numero">2</span>
                    <h3>Você cola o que recebeu</h3>
                    <p>O número do WhatsApp, a chave Pix ou o link do perfil, do jeito que chegou para você.</p>
                </div>
                <div class="passo">
                    <span class="numero">3</span>
                    <h3>O site responde na hora</h3>
                    <p>Se o dado é de um vendedor verificado, se não está cadastrado ou se é um perfil imitando outro.</p>
                </div>
            </div>
            <p style="margin-top:28px"><a href="{{ route('como-funciona') }}">Veja o que cada resposta quer dizer e os golpes mais comuns</a></p>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo">
            <div class="chamada-vendedor">
                <div>
                    <h2>Você vende em Muriaé?</h2>
                    <p>Com o selo de vendedor verificado, seus clientes confirmam em segundos que estão falando com você.</p>
                </div>
                <a class="botao" href="{{ route('vendedores') }}">Quero participar</a>
            </div>
        </div>
    </section>
@endsection
