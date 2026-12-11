<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro de auditoria: quem fez o quê, quando e por quê.
     * Só recebe inserções. O model RegistroAuditoria bloqueia update e delete.
     * Em produção, vale também tirar UPDATE/DELETE desta tabela do usuário do banco.
     */
    public function up(): void
    {
        Schema::create('registros_auditoria', function (Blueprint $table) {
            $table->id();
            $table->string('acao', 60);           // ex: documento.visualizado
            $table->string('ator');               // quem fez: admin:email, sistema...
            $table->string('alvo_tipo', 60);
            $table->string('alvo_id', 64);
            $table->text('motivo')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('criado_em')->useCurrent();

            $table->index(['alvo_tipo', 'alvo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_auditoria');
    }
};
