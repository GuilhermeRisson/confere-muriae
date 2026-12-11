<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Limite da consulta pública: impede alguém de testar milhares de
        // telefones/Pix por minuto para descobrir quem está cadastrado.
        RateLimiter::for('confere', function (Request $request) {
            return Limit::perMinute(config('confere.consultas_por_minuto'))->by($request->ip());
        });
    }
}
