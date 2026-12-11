<?php

namespace Database\Factories;

use App\Models\Canal;
use App\Models\Vendedor;
use App\Support\Impressao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Os estados abaixo recebem valores JÁ NORMALIZADOS, do jeito que o
 * sistema guarda depois de passar pelas classes de app/Support.
 * Assim os testes de banco não dependem do seu código de normalização.
 *
 * @extends Factory<Canal>
 */
class CanalFactory extends Factory
{
    public function definition(): array
    {
        $telefone = '+5532'.fake()->unique()->numerify('9########');

        return [
            'vendedor_id' => Vendedor::factory(),
            'tipo' => 'telefone',
            'impressao' => Impressao::de('telefone', $telefone),
            'handle' => null,
            'exibicao' => '(32) 9****-'.substr($telefone, -4),
            'verificado_em' => now()->subMonths(2),
        ];
    }

    /** @param string $e164 ex: +5532999991234 */
    public function telefone(string $e164): static
    {
        return $this->state([
            'tipo' => 'telefone',
            'impressao' => Impressao::de('telefone', $e164),
            'exibicao' => '(**) *****-'.substr($e164, -4),
        ]);
    }

    /**
     * @param string $tipoChave cpf | cnpj | email | telefone | aleatoria
     * @param string $valor     já normalizado (ex: cpf só dígitos, email minúsculo)
     */
    public function pix(string $tipoChave, string $valor): static
    {
        return $this->state([
            'tipo' => 'pix',
            'impressao' => Impressao::de('pix', $tipoChave.':'.$valor),
            'exibicao' => 'Pix ('.$tipoChave.') final '.substr($valor, -4),
        ]);
    }

    /** @param string $handle sem @, minúsculo */
    public function instagram(string $handle): static
    {
        return $this->state([
            'tipo' => 'instagram',
            'impressao' => Impressao::de('instagram', $handle),
            'handle' => $handle,
            'exibicao' => '@'.$handle,
        ]);
    }

    public function tiktok(string $handle): static
    {
        return $this->state([
            'tipo' => 'tiktok',
            'impressao' => Impressao::de('tiktok', $handle),
            'handle' => $handle,
            'exibicao' => '@'.$handle,
        ]);
    }

    public function naoVerificado(): static
    {
        return $this->state(['verificado_em' => null]);
    }

    public function novo(): static
    {
        return $this->state(['verificado_em' => now()->subDays(2)]);
    }
}
