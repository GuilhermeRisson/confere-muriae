<?php

namespace App\Providers;

use App\Support\Cofre\Cofre;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // A chave mestra só é lida quando alguém precisa do cofre.
        $this->app->singleton(Cofre::class, fn () => Cofre::doConfig());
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
