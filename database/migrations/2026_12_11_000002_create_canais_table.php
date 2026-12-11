<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Canais oficiais de um vendedor: telefone, chave Pix, Instagram, TikTok.
     *
     * A busca pública NUNCA lista essa tabela. Ela só responde "bate ou não bate":
     * a entrada do cidadão é normalizada, vira uma impressão (hash com segredo)
     * e procuramos a impressão aqui. Quem copiar o banco não consegue ler as chaves Pix.
     *
     * Exceção: perfis de rede social guardam o @ em `handle`, porque o @ já é
     * público e precisamos dele em texto para detectar perfis PARECIDOS.
     */
    public function up(): void
    {
        Schema::create('canais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendedor_id')->constrained('vendedores')->cascadeOnDelete();
            $table->enum('tipo', ['telefone', 'pix', 'instagram', 'tiktok']);
            $table->string('impressao');              // Impressao::de(tipo, valor normalizado)
            $table->string('handle')->nullable();     // só para instagram/tiktok, sem @, minúsculo
            $table->string('exibicao');               // versão mascarada para o perfil: (32) 9****-1234
            $table->timestamp('verificado_em')->nullable(); // null = ainda não provou que é dele
            $table->timestamps();

            $table->unique(['tipo', 'impressao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canais');
    }
};
