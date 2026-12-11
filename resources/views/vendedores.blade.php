@extends('layouts.app')

@section('titulo', 'Para vendedores')

@section('conteudo')
    <section class="pagina-topo">
        <div class="conteudo">
            <p class="sobretitulo">Para vendedores</p>
            <h1>Seus clientes sabendo que é você</h1>
            <p class="chamada">Se você tem uma loja ou vende em Muriaé e divulga pelas redes, o selo de vendedor verificado ajuda seus clientes a separar você de quem copiou seus vídeos.</p>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo">
            <div class="cabeca-secao">
                <h2>O que você ganha</h2>
            </div>
            <div class="grade-3">
                <div class="item">
                    <h3>Perfil oficial</h3>
                    <p>Uma página no Confere Muriaé com seu nome, seus canais e a data da última verificação.</p>
                </div>
                <div class="item">
                    <h3>Clientes mais seguros</h3>
                    <p>Quem confere seu número ou Pix antes de pagar fecha negócio com confiança, e desconfia de quem usa seu nome.</p>
                </div>
                <div class="item">
                    <h3>Proteção contra imitação</h3>
                    <p>Quando alguém consulta um perfil parecido com o seu, a resposta já aponta o seu @ verdadeiro.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="faixa cinza">
        <div class="conteudo">
            <div class="cabeca-secao">
                <h2>Como é a verificação</h2>
                <p class="suave">O selo tem níveis. Nem todo vendedor tem loja com CNPJ, e tudo bem.</p>
            </div>
            <div class="tabela">
                <table>
                    <thead>
                        <tr><th>Nível</th><th>O que comprovamos</th><th>Como</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>1</strong></td>
                            <td>Quem é você ou a sua empresa</td>
                            <td>CNPJ ativo com você no quadro de sócios, ou documento com foto e selfie para quem é autônomo</td>
                        </tr>
                        <tr>
                            <td><strong>2</strong></td>
                            <td>Que cada canal é seu</td>
                            <td>Código enviado para o telefone, código colocado por alguns minutos na bio do perfil e Pix de um centavo para conferir o nome do titular</td>
                        </tr>
                        <tr>
                            <td><strong>3</strong></td>
                            <td>Que a loja existe no endereço</td>
                            <td>Endereço, foto da fachada e alvará de funcionamento</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo grade-2">
            <div>
                <h2>Depois de aprovado</h2>
                <p class="suave">O selo só vale enquanto continua verdadeiro.</p>
            </div>
            <div class="texto">
                <ul>
                    <li>Todo canal novo passa pela verificação de novo, e avisamos nos canais antigos. Se alguém invadir sua conta e trocar o Pix, você fica sabendo.</li>
                    <li>A cada seis meses pedimos uma nova confirmação dos canais.</li>
                    <li>Se houver denúncia, o selo pode ser suspenso enquanto analisamos.</li>
                </ul>
                <p>Dica: coloque "confira no Confere Muriaé" na bio e nos seus vídeos. Quanto mais seus clientes conhecerem a consulta, menos espaço o golpista tem.</p>
            </div>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo">
            <div class="chamada-vendedor">
                <div>
                    <h2>Quero participar</h2>
                    {{-- AJUSTE: troque pelo contato real e, se quiser, pelas condições do piloto. --}}
                    <p>Estamos começando com um grupo pequeno de vendedores da cidade. Fale com a gente pelo e-mail contato@exemplo.com.</p>
                </div>
                <a class="botao" href="mailto:contato@exemplo.com">Entrar em contato</a>
            </div>
        </div>
    </section>
@endsection
