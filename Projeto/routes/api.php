<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\LivroController;
use App\Http\Controllers\MovimentacaoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas da API RESTful (prefixo /api)
|--------------------------------------------------------------------------
|
| Todas as respostas são JSON (ver bootstrap/app.php).
| Autenticação: Authorization: Bearer {token} (Laravel Sanctum).
|
*/

// RF1: Autenticação pública (limite de 10 tentativas por minuto por e-mail + IP — ver AppServiceProvider)
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login-api');
});

// Rotas protegidas por token Sanctum
Route::middleware('auth:sanctum')->group(function () {

    // RF10: Logout
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // RF4 / RF7: consulta de livros — todos os perfis (professor só vê a sua matéria)
    Route::get('livros', [LivroController::class, 'index']);
    Route::get('livros/{id}', [LivroController::class, 'show'])->whereNumber('id');
    Route::get('livros/{id}/saldo', [LivroController::class, 'saldo'])->whereNumber('id');

    // Gestão do estoque — Almoxarife e Coordenador (RF2)
    Route::middleware('role:almoxarife,coordenador')->group(function () {

        // RF3: cadastro de livros
        Route::post('livros', [LivroController::class, 'store']);

        // RF5 / RF6 / RF8: estoque
        Route::post('stock/entries', [EstoqueController::class, 'entrada']);
        Route::post('stock/exits', [EstoqueController::class, 'saida']);
        Route::get('stock/low', [EstoqueController::class, 'baixoEstoque']);

        // RF9: histórico de movimentações
        Route::get('movimentacoes', [MovimentacaoController::class, 'index']);
    });
});
