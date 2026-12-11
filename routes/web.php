<?php

use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ConsultaController::class, 'inicio'])->name('inicio');

Route::post('/confere', [ConsultaController::class, 'confere'])
    ->middleware('throttle:confere')
    ->name('confere');

Route::get('/buscar', [ConsultaController::class, 'buscar'])->name('buscar');

Route::get('/vendedor/{vendedor}', [PerfilController::class, 'mostrar'])->name('vendedor.perfil');
