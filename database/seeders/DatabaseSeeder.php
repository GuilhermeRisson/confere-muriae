<?php

namespace Database\Seeders;

use App\Models\Canal;
use App\Models\Vendedor;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração. Depois de `php artisan migrate --seed`, teste no navegador:
 *   (32) 99999-1234        → oficial
 *   11.222.333/0001-81     → oficial (Pix CNPJ)
 *   @fulano.veiculos       → parecido, aponta @fulanoveiculos
 *   (32) 91111-2222        → não consta
 *   (32) 98888-7777        → suspenso
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $fulano = Vendedor::factory()->create([
            'nome' => 'Fulano Veículos',
            'slug' => 'fulano-veiculos',
            'nivel' => 3,
        ]);
        Canal::factory()->for($fulano)->telefone('+5532999991234')->create(['exibicao' => '(32) 9****-1234']);
        Canal::factory()->for($fulano)->pix('cnpj', '11222333000181')->create(['exibicao' => 'Pix CNPJ 11.222.***/****-81']);
        Canal::factory()->for($fulano)->instagram('fulanoveiculos')->create();
        Canal::factory()->for($fulano)->tiktok('fulanoveiculos')->novo()->create();

        $suspenso = Vendedor::factory()->suspenso()->create([
            'nome' => 'Beltrano Motos',
            'slug' => 'beltrano-motos',
        ]);
        Canal::factory()->for($suspenso)->telefone('+5532988887777')->create(['exibicao' => '(32) 9****-7777']);

        Vendedor::factory()->pendente()->create([
            'nome' => 'Ciclano Automóveis',
            'slug' => 'ciclano-automoveis',
        ]);
    }
}
