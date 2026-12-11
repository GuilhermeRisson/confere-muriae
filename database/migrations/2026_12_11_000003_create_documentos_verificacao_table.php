<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documentos enviados para verificação (foto do documento, selfie, alvará...).
     *
     * O arquivo em si fica no disco PRIVADO, cifrado, com nome aleatório.
     * Aqui fica só o que é preciso para achar e abrir o arquivo:
     *  - caminho: não revela de quem é nem o que é (é o próprio uuid)
     *  - chave_cifrada: a chave do arquivo, cifrada com a chave mestra
     * Nenhuma coluna guarda o conteúdo nem um hash dele.
     */
    public function up(): void
    {
        Schema::create('documentos_verificacao', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('vendedor_id')->constrained('vendedores'); // sem cascade: apagar passa pelo ArmazemDocumentos
            $table->string('tipo', 40);
            $table->string('caminho');
            $table->text('chave_cifrada')->nullable();       // null depois de apagado (crypto-shredding)
            $table->unsignedSmallInteger('versao_chave');
            $table->string('mime', 60);
            $table->unsignedInteger('tamanho_bytes');
            $table->timestamp('apagar_em');                   // prazo máximo de retenção
            $table->timestamp('apagado_em')->nullable();
            $table->timestamps();

            $table->index(['apagado_em', 'apagar_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_verificacao');
    }
};
