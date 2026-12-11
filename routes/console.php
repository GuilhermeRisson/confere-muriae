<?php

use App\Services\ArmazemDocumentos;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('documentos:expurgar', function (ArmazemDocumentos $armazem) {
    $total = $armazem->expurgarVencidos();
    $this->info("{$total} documento(s) apagado(s) por prazo de retenção.");
})->purpose('Apaga documentos de verificação que passaram do prazo de retenção');

Artisan::command('documentos:rotacionar-chave', function (ArmazemDocumentos $armazem) {
    $total = $armazem->rotacionarChave();
    $this->info("{$total} documento(s) passaram para a chave mestra atual.");
})->purpose('Recifra as chaves dos documentos com a chave mestra atual');

// Em produção, o cron do servidor precisa chamar `php artisan schedule:run` a cada minuto.
Schedule::command('documentos:expurgar')->dailyAt('03:00');

// Analista só nasce por aqui, nunca pelo site. No primeiro acesso ao /painel
// ele é obrigado a configurar o 2FA (app autenticador).
Artisan::command('confere:criar-analista {email} {--nome=Analista}', function (string $email) {
    $senha = $this->secret('Senha (mínimo 12 caracteres)');

    if (mb_strlen((string) $senha) < 12) {
        $this->error('Senha curta demais.');

        return 1;
    }

    $usuario = \App\Models\User::firstOrNew(['email' => mb_strtolower($email)]);
    $usuario->name = $this->option('nome');
    $usuario->password = $senha;
    $usuario->papel = 'analista';
    $usuario->save();

    $this->info("Analista {$usuario->email} pronto. Entre em /painel e configure o 2FA.");
})->purpose('Cria (ou promove) um usuário analista do painel');
