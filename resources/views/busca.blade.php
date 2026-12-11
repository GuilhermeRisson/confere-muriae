@extends('layouts.app')

@section('titulo', 'Busca')

@section('conteudo')
    <section class="faixa">
        <div class="conteudo estreito">
            <p class="sobretitulo">Busca por nome</p>
            <h1>Resultados para "{{ $nome }}"</h1>
            <p class="suave">Aparecem só vendedores verificados.</p>

            @forelse ($vendedores as $vendedor)
                <div class="legenda" style="margin-bottom:10px">
                    <div class="linha" style="grid-template-columns:1fr auto">
                        <div><strong>{{ $vendedor->nome }}</strong><br><span class="pequeno">{{ $vendedor->cidade }}</span></div>
                        <a href="{{ route('vendedor.perfil', $vendedor) }}">Ver perfil</a>
                    </div>
                </div>
            @empty
                <div class="aviso"><p>Nenhum vendedor verificado com esse nome. Isso não quer dizer que seja golpe: o vendedor pode não estar cadastrado.</p></div>
            @endforelse

            <p><a href="{{ route('inicio') }}#consulta">Voltar para a consulta</a></p>
        </div>
    </section>
@endsection
