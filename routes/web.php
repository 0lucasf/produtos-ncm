<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProdutoController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('produtos.index'));

Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
Route::post('/login', [AuthController::class, 'entrar'])->middleware('throttle:10,1');

Route::middleware('auth')->group(function () {
    Route::post('/sair', [AuthController::class, 'sair'])->name('sair');
    Route::get('/ncm/buscar', [ProdutoController::class, 'buscarNcm'])->name('ncm.buscar');
    Route::resource('produtos', ProdutoController::class)->except(['show']);
});
