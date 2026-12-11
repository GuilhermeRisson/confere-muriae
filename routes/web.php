<?php

use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\Conta\AcessoController;
use App\Http\Controllers\Conta\CadastroController;
use App\Http\Controllers\Painel\DocumentoController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ConsultaController::class, 'inicio'])->name('inicio');

Route::post('/confere', [ConsultaController::class, 'confere'])
    ->middleware('throttle:confere')
    ->name('confere');

Route::get('/buscar', [ConsultaController::class, 'buscar'])->name('buscar');

Route::get('/vendedor/{vendedor}', [PerfilController::class, 'mostrar'])->name('vendedor.perfil');

// Páginas institucionais
Route::view('/como-funciona', 'como-funciona')->name('como-funciona');
Route::view('/para-vendedores', 'vendedores')->name('vendedores');
Route::view('/seguranca', 'seguranca')->name('seguranca');

// Conta do vendedor
Route::middleware('guest')->group(function () {
    Route::get('/criar-conta', [AcessoController::class, 'formularioCriarConta'])->name('criar-conta');
    Route::post('/criar-conta', [AcessoController::class, 'criarConta'])->middleware('throttle:6,1');
    Route::get('/entrar', [AcessoController::class, 'formularioEntrar'])->name('login');
    Route::post('/entrar', [AcessoController::class, 'entrar']);
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [AcessoController::class, 'sair'])->name('sair');

    Route::get('/minha-conta', [CadastroController::class, 'inicio'])->name('conta.inicio');
    Route::post('/minha-conta/loja', [CadastroController::class, 'criarLoja'])->name('conta.loja');
    Route::post('/minha-conta/documentos', [CadastroController::class, 'enviarDocumento'])
        ->middleware('throttle:20,1')
        ->name('conta.documentos');
    Route::post('/minha-conta/enviar', [CadastroController::class, 'enviarParaAnalise'])->name('conta.enviar');
    Route::post('/minha-conta/recomecar', [CadastroController::class, 'recomecar'])->name('conta.recomecar');
});

// Painel: abrir documento. A URL é assinada, vale 5 minutos e só para o
// analista que a gerou (ver DocumentoController).
Route::get('/painel-documentos/{documento}', [DocumentoController::class, 'mostrar'])
    ->middleware(['auth', 'signed'])
    ->name('painel.documento');
