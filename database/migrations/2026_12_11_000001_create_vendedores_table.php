<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Vendedores: pessoas (autônomos) ou empresas que passaram pela verificação.
     *
     * Repare no que NÃO tem aqui: o CPF/CNPJ em texto puro. Guardamos só a
     * impressão (hash com segredo) do documento, para saber se ele já foi
     * usado em outro cadastro sem precisar guardar o número em si (LGPD).
     */
    public function up(): void
    {
        Schema::create('vendedores', function (Blueprint $table) {
            $table->id();
            $table->string('nome');                         // nome ou nome fantasia, é público
            $table->string('slug')->unique();               // usado na URL do perfil: /vendedor/{slug}
            $table->enum('tipo_pessoa', ['pf', 'pj']);
            $table->string('documento_impressao')->unique(); // hash do CPF/CNPJ, nunca o número
            $table->string('cidade')->default('Muriaé');
            $table->enum('status', ['pendente', 'verificado', 'suspenso'])->default('pendente');
            $table->unsignedTinyInteger('nivel')->default(0); // 0 a 3, ver docs do projeto
            $table->timestamp('verificado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendedores');
    }
};
