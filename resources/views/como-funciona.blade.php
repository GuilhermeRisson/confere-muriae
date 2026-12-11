@extends('layouts.app')

@section('titulo', 'Como funciona')

@section('conteudo')
    <section class="pagina-topo">
        <div class="conteudo">
            <p class="sobretitulo">Como funciona</p>
            <h1>Como funciona a consulta</h1>
            <p class="chamada">Você cola o dado que recebeu e o site compara com o cadastro dos vendedores verificados. Leva poucos segundos.</p>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo">
            <div class="cabeca-secao">
                <h2>O que dá para conferir</h2>
            </div>
            <div class="grade-2">
                <div class="item">
                    <h3>Telefone ou WhatsApp</h3>
                    <p>Do jeito que você recebeu: com ou sem DDD, com ou sem +55, com ou sem traço.</p>
                </div>
                <div class="item">
                    <h3>Chave Pix</h3>
                    <p>CPF, CNPJ, e-mail, telefone ou chave aleatória.</p>
                </div>
                <div class="item">
                    <h3>Perfil do Instagram ou TikTok</h3>
                    <p>O @ ou o link do perfil que entrou em contato com você.</p>
                </div>
                <div class="item">
                    <h3>Nome do vendedor ou da loja</h3>
                    <p>Pela busca, para encontrar o perfil oficial e os canais verdadeiros.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="faixa cinza">
        <div class="conteudo">
            <div class="cabeca-secao">
                <h2>O que cada resposta quer dizer</h2>
            </div>
            <div class="legenda">
                <div class="linha">
                    <div><span class="selo ok">Vendedor verificado</span></div>
                    <p>O dado pertence ao vendedor mostrado. Mesmo assim, confira se é a pessoa com quem você está conversando.</p>
                </div>
                <div class="linha">
                    <div><span class="selo atencao">Canal novo</span></div>
                    <p>O vendedor adicionou esse dado há poucos dias. Na dúvida, confirme por outro canal oficial dele antes de pagar.</p>
                </div>
                <div class="linha">
                    <div><span class="selo perigo">Perfil parecido</span></div>
                    <p>Alguém está imitando o perfil de um vendedor. Não pague e procure o perfil verdadeiro que aparece na resposta.</p>
                </div>
                <div class="linha">
                    <div><span class="selo atencao">Não cadastrado</span></div>
                    <p>Não quer dizer que é golpe: o vendedor pode só não ter se cadastrado. Não pague antes de confirmar pessoalmente.</p>
                </div>
                <div class="linha">
                    <div><span class="selo perigo">Selo suspenso</span></div>
                    <p>O cadastro desse vendedor está em análise por algum problema. Não faça pagamentos.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo">
            <div class="cabeca-secao">
                <h2>Golpes mais comuns em vendas pelas redes</h2>
            </div>
            <div class="grade-3">
                <div class="item">
                    <h3>Perfil falso com vídeos copiados</h3>
                    <p>O golpista baixa os vídeos de um vendedor de verdade, cria um perfil com nome quase igual (um ponto a mais, um "l" no lugar do "i") e pede um sinal por Pix para "reservar" o produto.</p>
                </div>
                <div class="item">
                    <h3>Golpe da intermediação</h3>
                    <p>O golpista anuncia o produto de um vendedor real abaixo do preço e se apresenta ao vendedor como parente do comprador. Você paga o Pix ao golpista, e o vendedor entrega o produto achando que recebeu.</p>
                </div>
                <div class="item">
                    <h3>Conta do vendedor invadida</h3>
                    <p>O golpista toma o perfil verdadeiro e troca o WhatsApp ou a chave Pix. Por isso a consulta avisa quando um canal é novo.</p>
                </div>
            </div>
            <div class="aviso">
                <p><strong>Regra que vale sempre:</strong> pague somente numa chave Pix em nome do vendedor ou da loja com quem você negociou. Se pedirem para pagar no nome de outra pessoa, desconfie.</p>
            </div>
        </div>
    </section>

    <section class="faixa cinza">
        <div class="conteudo estreito">
            <h2>Perguntas frequentes</h2>
            <details>
                <summary>Preciso me cadastrar para consultar?</summary>
                <p>Não. A consulta é aberta e gratuita.</p>
            </details>
            <details>
                <summary>O site guarda o que eu pesquisei?</summary>
                <p>Não guardamos o que você digita ligado ao seu nome. Mantemos só um limite de consultas por minuto para impedir uso automatizado.</p>
            </details>
            <details>
                <summary>O Confere Muriaé recebe ou intermedeia pagamentos?</summary>
                <p>Não. Nunca pedimos Pix, senha ou código. Se alguém pedir em nosso nome, é golpe.</p>
            </details>
            <details>
                <summary>Encontrei um perfil falso. O que faço?</summary>
                {{-- AJUSTE: troque pelo canal de denúncia que vocês forem usar. --}}
                <p>Denuncie o perfil na própria rede social e nos avise pelo contato no rodapé. Se você pagou a um golpista, registre um boletim de ocorrência e fale com o seu banco o quanto antes.</p>
            </details>
        </div>
    </section>
@endsection
