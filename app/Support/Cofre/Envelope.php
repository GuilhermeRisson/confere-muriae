<?php

namespace App\Support\Cofre;

/** O que o Cofre devolve: o conteúdo cifrado (vai pro disco) e a chave cifrada (vai pro banco). */
final class Envelope
{
    public function __construct(
        public readonly string $conteudoCifrado,
        public readonly string $chaveCifrada,
        public readonly int $versaoChave,
    ) {}
}
