<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Liga o vendedor à conta que fez o cadastro e guarda o andamento da análise.
     *
     * Ciclo: pendente (preenchendo) → pendente + enviado_em (em análise)
     *        → verificado | recusado. Verificado pode virar suspenso.
     */
    public function up(): void
    {
        Schema::table('vendedores', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pendente', 'verificado', 'recusado', 'suspenso'])->default('pendente')->change();
            $table->timestamp('enviado_em')->nullable();   // quando o vendedor mandou para análise
            $table->timestamp('analisado_em')->nullable();
            $table->text('motivo_recusa')->nullable();     // o vendedor vê esse texto, escreva pensando nele
        });
    }

    public function down(): void
    {
        Schema::table('vendedores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['enviado_em', 'analisado_em', 'motivo_recusa']);
        });
    }
};
