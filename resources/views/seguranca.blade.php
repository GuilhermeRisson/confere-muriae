@extends('layouts.app')

@section('titulo', 'Segurança e privacidade')

@section('conteudo')
    <section class="pagina-topo">
        <div class="conteudo">
            <p class="sobretitulo">Segurança e privacidade</p>
            <h1>Como cuidamos dos dados</h1>
            <p class="chamada">Um site que guarda telefones e chaves Pix de vendedores precisa ser o primeiro a proteger esses dados. Aqui explicamos como.</p>
        </div>
    </section>

    <section class="faixa">
        <div class="conteudo grade-2">
            <div class="item">
                <h3>Conferimos sem mostrar</h3>
                <p>A consulta só responde se um dado bate ou não com um vendedor verificado. Nenhuma página lista as chaves Pix ou os telefones cadastrados. No perfil público, telefone e Pix aparecem só pelo final.</p>
            </div>
            <div class="item">
                <h3>Os dados não ficam guardados em texto</h3>
                <p>Telefones, chaves Pix e documentos viram um código calculado com uma chave secreta que fica fora do banco de dados. Mesmo com uma cópia do banco, não dá para ler as chaves Pix nem os CPFs.</p>
            </div>
            <div class="item">
                <h3>O mesmo dado, escrito de qualquer jeito</h3>
                <p>"(32) 99999-1234", "+55 32 99999-1234" e "32999991234" são o mesmo número. Antes de comparar, o site coloca tudo num formato único.</p>
            </div>
            <div class="item">
                <h3>Perfis que imitam o oficial</h3>
                <p>@fulano.veiculos, @fulan0veiculos e @fulanovelculos imitam @fulanoveiculos. O site compara ignorando esses truques e avisa quando um perfil é parecido, mas não é o verdadeiro.</p>
            </div>
            <div class="item">
                <h3>Documentos cifrados e com prazo para sumir</h3>
                <p>Fotos de documento e selfie são cifradas com AES-256 antes de tocar o disco, cada arquivo com uma chave própria. Todo acesso exige um motivo e fica registrado, e tudo é apagado quando a análise termina, com a chave destruída junto.</p>
            </div>
            <div class="item">
                <h3>Limite de consultas</h3>
                <p>Cada pessoa tem um limite de consultas por minuto. Isso impede que alguém use programas para testar milhares de números e descobrir quem está cadastrado.</p>
            </div>
            <div class="item">
                <h3>"Não cadastrado" não é acusação</h3>
                <p>Um vendedor honesto pode não estar no cadastro. A resposta nunca diz "é golpe": diz que o dado não consta e orienta a confirmar antes de pagar.</p>
            </div>
        </div>
    </section>

    <section class="faixa cinza">
        <div class="conteudo grade-2">
            <div>
                <h2>O que guardamos dos vendedores</h2>
                <p class="suave">Seguimos a Lei Geral de Proteção de Dados (LGPD): só o necessário, pelo tempo necessário.</p>
            </div>
            <div class="texto">
                <ul>
                    <li>Fotos de documento e selfie são usadas só na análise e apagadas quando ela termina, ou no máximo em 30 dias. Fica apenas o registro de quem verificou e quando.</li>
                    <li>CPF, documentos e endereço residencial nunca aparecem no site.</li>
                    <li>O vendedor pode pedir a exclusão do cadastro a qualquer momento.</li>
                    <li>Toda aprovação, troca de canal e suspensão fica registrada, para podermos explicar cada decisão.</li>
                </ul>
                {{-- AJUSTE: confira o link do repositório. --}}
                <p class="pequeno">O código do Confere Muriaé é aberto e pode ser auditado por qualquer pessoa: <a href="https://github.com/GuilhermeRisson/confere-muriae">ver no GitHub</a>.</p>
            </div>
        </div>
    </section>
@endsection
