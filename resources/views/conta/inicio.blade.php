@extends('layouts.app')

@section('titulo', 'Minha conta')

@section('conteudo')
    <section class="area-conta">
        <div class="conteudo estreito">
            <div class="linha-topo">
                <h1>{{ $vendedor->nome }}</h1>
                @switch($vendedor->status)
                    @case('verificado') <span class="selo ok">Verificado</span> @break
                    @case('suspenso') <span class="selo perigo">Suspenso</span> @break
                    @case('recusado') <span class="selo perigo">Não aprovado</span> @break
                    @default <span class="selo atencao">{{ $vendedor->estaEmAnalise() ? 'Em análise' : 'Cadastro incompleto' }}</span>
                @endswitch
            </div>

            @if (session('aviso'))
                <div class="mensagem">{{ session('aviso') }}</div>
            @endif
            @error('analise')<div class="mensagem erro">{{ $message }}</div>@enderror

            @if ($vendedor->estaVerificado())
                <div class="cartao">
                    <h2>Seu cadastro está verificado</h2>
                    <p>Quem conferir seus contatos vai ver que eles são oficiais. Divulgue o link do seu perfil:</p>
                    <p><a href="{{ route('vendedor.perfil', $vendedor) }}">{{ route('vendedor.perfil', $vendedor) }}</a></p>
                    <p class="pequeno">Os documentos que você enviou já foram apagados.</p>
                </div>
            @elseif ($vendedor->estaSuspenso())
                <div class="cartao">
                    <h2>Cadastro suspenso</h2>
                    <p>Recebemos uma denúncia ou encontramos um problema. Fale com a gente pelo contato no rodapé.</p>
                </div>
            @elseif ($vendedor->estaRecusado())
                <div class="cartao">
                    <h2>Não conseguimos aprovar desta vez</h2>
                    <p><strong>Motivo:</strong> {{ $vendedor->motivo_recusa }}</p>
                    <p class="pequeno">Por segurança, os documentos enviados já foram apagados.</p>
                    <form method="POST" action="{{ route('conta.recomecar') }}">
                        @csrf
                        <button type="submit" class="botao">Corrigir e enviar de novo</button>
                    </form>
                </div>
            @elseif ($vendedor->estaEmAnalise())
                <div class="cartao">
                    <h2>Recebemos tudo</h2>
                    <p>Seu cadastro está na fila de análise desde {{ $vendedor->enviado_em->format('d/m/Y \à\s H:i') }}. Podemos entrar em contato pelo telefone informado para confirmar que ele é seu.</p>
                </div>
            @else
                <div class="cartao formulario">
                    <p class="sobretitulo">Passo 2 de 2</p>
                    <h2>Documentos</h2>
                    <p>Envie fotos nítidas (JPG, PNG ou PDF, até {{ intdiv(config('confere.documentos_tamanho_maximo_kb'), 1024) }} MB). Cada arquivo é cifrado no momento em que chega e apagado quando a análise termina.</p>

                    @if ($documentos->isNotEmpty())
                        <ul class="lista-docs">
                            @foreach ($documentos as $doc)
                                <li><span>{{ $nomes[$doc->tipo] }}</span> <span class="pequeno">recebido {{ $doc->created_at->format('d/m H:i') }}</span></li>
                            @endforeach
                        </ul>
                    @endif

                    <form method="POST" action="{{ route('conta.documentos') }}" enctype="multipart/form-data" class="envio-doc">
                        @csrf
                        <div class="campo">
                            <label for="tipo">Qual documento</label>
                            <select id="tipo" name="tipo" required>
                                @foreach ($nomes as $tipo => $nome)
                                    <option value="{{ $tipo }}" @selected(old('tipo', $faltam[0] ?? null) === $tipo)>
                                        {{ $nome }}{{ in_array($tipo, $vendedor->documentosObrigatorios(), true) ? ' *' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="campo">
                            <label for="arquivo">Arquivo</label>
                            <input id="arquivo" name="arquivo" type="file" required accept="image/jpeg,image/png,application/pdf">
                        </div>
                        <div class="campo"><button type="submit" class="botao contorno">Enviar</button></div>
                    </form>
                    @error('arquivo')<p class="erro">{{ $message }}</p>@enderror
                    <p class="dica pequeno">* obrigatório</p>

                    <form method="POST" action="{{ route('conta.enviar') }}" style="margin-top:20px">
                        @csrf
                        <button type="submit" class="botao" @disabled($faltam)>Enviar para análise</button>
                        @if ($faltam)
                            <p class="pequeno" style="margin-top:8px">Falta: {{ implode(', ', array_map(fn ($t) => $nomes[$t], $faltam)) }}.</p>
                        @endif
                    </form>
                </div>
            @endif

            <div class="cartao">
                <h2>Contatos cadastrados</h2>
                <ul class="lista-docs">
                    @foreach ($vendedor->canais as $canal)
                        <li>
                            <span>{{ ucfirst($canal->tipo) }}: {{ $canal->exibicao }}</span>
                            @if ($canal->verificado_em)
                                <span class="selo ok">Confirmado</span>
                            @else
                                <span class="selo atencao">Aguardando</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endsection
