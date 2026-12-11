<?php

namespace Database\Factories;

use App\Models\Vendedor;
use App\Support\Impressao;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendedor>
 */
class VendedorFactory extends Factory
{
    public function definition(): array
    {
        $nome = fake()->unique()->company().' Veículos';

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome),
            'tipo_pessoa' => 'pj',
            'documento_impressao' => Impressao::de('documento', fake()->unique()->numerify('##############')),
            'cidade' => 'Muriaé',
            'status' => 'verificado',
            'nivel' => 2,
            'verificado_em' => now()->subMonths(3),
        ];
    }

    public function pendente(): static
    {
        return $this->state(['status' => 'pendente', 'nivel' => 0, 'verificado_em' => null]);
    }

    public function suspenso(): static
    {
        return $this->state(['status' => 'suspenso']);
    }

    /** Pendente e já enviado para análise. */
    public function emAnalise(): static
    {
        return $this->pendente()->state(['enviado_em' => now()->subHour()]);
    }
}
