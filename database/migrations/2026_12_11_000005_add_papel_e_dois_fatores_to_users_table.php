<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Uma tabela de usuários para os dois lados:
     *  - vendedor: cria conta pelo site e manda o cadastro para análise;
     *  - analista: entra no painel. Só nasce pelo comando confere:criar-analista,
     *    nunca pelo site, e é obrigado a usar 2FA.
     *
     * O segredo do 2FA e os códigos de recuperação ficam cifrados (cast encrypted).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('papel', ['vendedor', 'analista'])->default('vendedor')->after('email');
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['papel', 'app_authentication_secret', 'app_authentication_recovery_codes']);
        });
    }
};
