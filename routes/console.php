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
