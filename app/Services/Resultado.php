<?php

namespace App\Services;

use App\Models\Vendedor;

/**
 * A resposta de uma consulta. O texto para o cidadão está em mensagem().
 *
 * Regra de ouro: "não consta" NÃO é "é golpe". Um vendedor honesto pode
 * simplesmente não ter se cadastrado, e a plataforma não pode acusá-lo.
 */
final class Resultado
{
    public const OFICIAL = 'oficial';
    public const PARECIDO = 'parecido';
    public const NAO_CONSTA = 'nao_consta';
    public const SUSPENSO = 'suspenso';
    public const INVALIDO = 'invalido';

    private function __construct(
        public readonly string $status,
        public readonly ?Vendedor $vendedor = null,
        public readonly bool $canalNovo = false,
        public readonly ?string $perfilOficial = null,
    ) {}

    public static function oficial(Vendedor $vendedor, bool $canalNovo = false): self
    {
        return new self(self::OFICIAL, $vendedor, $canalNovo);
    }

    /** O @ consultado imita o perfil oficial $perfilOficial (sem @). */
    public static function parecido(Vendedor $vendedor, string $perfilOficial): self
    {
        return new self(self::PARECIDO, $vendedor, perfilOficial: $perfilOficial);
    }

    public static function naoConsta(): self
    {
        return new self(self::NAO_CONSTA);
    }

    public static function suspenso(Vendedor $vendedor): self
    {
        return new self(self::SUSPENSO, $vendedor);
    }

    public static function invalido(): self
    {
        return new self(self::INVALIDO);
    }

    public function mensagem(): string
    {
        return match ($this->status) {
            self::OFICIAL => $this->canalNovo
                ? "Esse dado é de {$this->vendedor->nome}, vendedor verificado. Atenção: é um canal novo, adicionado há poucos dias. Na dúvida, confirme por outro canal oficial."
                : "Esse dado é de {$this->vendedor->nome}, vendedor verificado.",
            self::PARECIDO => "Esse perfil NÃO é o oficial. O perfil verdadeiro de {$this->vendedor->nome} é @{$this->perfilOficial}.",
            self::SUSPENSO => "{$this->vendedor->nome} está com o selo suspenso. Não faça pagamentos.",
            self::NAO_CONSTA => 'Esse dado não está cadastrado. Não pague antes de confirmar com o vendedor pessoalmente ou por um canal oficial.',
            self::INVALIDO => 'Não entendi o que foi digitado. Cole um telefone, uma chave Pix ou um @ de Instagram/TikTok.',
        };
    }
}
