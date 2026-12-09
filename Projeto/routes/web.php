<?php

use App\Http\Controllers\Auth\LoginController;
use App\Livewire\Dashboard;
use App\Livewire\Livros\Criar as LivroCriar;
use App\Livewire\Livros\Editar as LivroEditar;
use App\Livewire\Livros\Index as LivrosIndex;
use App\Livewire\Movimentacoes\Index as MovimentacoesIndex;
use App\Livewire\Movimentacoes\Registrar;
use App\Livewire\Notificacoes\Index as NotificacoesIndex;
use App\Livewire\Reservas\Index as ReservasIndex;
use App\Livewire\Reservas\Nova;
use App\Livewire\Usuarios\Criar as UsuarioCriar;
use App\Livewire\Usuarios\Editar as UsuarioEditar;
use App\Livewire\Usuarios\Index as UsuariosIndex;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas da interface web (Livewire)
|--------------------------------------------------------------------------
|
| Perfis (RF2):
|   almoxarife  → estoque completo + administração (usuários, excluir livros)
|   coordenador → gestão do estoque (dashboard, livros, movimentações, reservas)
|   professor   → livros da sua matéria, reservas próprias e notificações
|
| Importante: a proteção por rota NÃO basta para componentes compartilhados
| entre perfis (ex.: Livros e Reservas). Cada ação sensível também valida o
| perfil no próprio componente Livewire.
|
*/

// Página inicial: cada perfil vai para a sua tela inicial
Route::get('/', fn () => auth()->check()
    ? redirect(auth()->user()->rotaInicial())
    : redirect()->route('login'));

// Autenticação (limite de 5 tentativas por minuto por e-mail + IP — ver AppServiceProvider)
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login-web');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Área autenticada
Route::middleware('auth')->group(function () {

    // Livros — todos os perfis veem (professor só a sua matéria)
    Route::get('/livros', LivrosIndex::class)->name('livros.index');

    // Reservas — gestão vê todas; professor vê só as próprias
    Route::get('/reservas', ReservasIndex::class)->name('reservas.index');

    // Gestão do estoque — Almoxarife e Coordenador
    Route::middleware('role:almoxarife,coordenador')->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');

        Route::get('/livros/criar', LivroCriar::class)->name('livros.criar');
        Route::get('/livros/{livro}/editar', LivroEditar::class)->name('livros.editar');

        Route::get('/movimentacoes', MovimentacoesIndex::class)->name('movimentacoes.index');
        Route::get('/movimentacoes/registrar', Registrar::class)->name('movimentacoes.registrar');
    });

    // Professor — solicitar livros e acompanhar notificações
    Route::middleware('role:professor')->group(function () {
        Route::get('/reservas/nova', Nova::class)->name('reservas.nova');
        Route::get('/notificacoes', NotificacoesIndex::class)->name('notificacoes.index');
    });

    // Administração — exclusivo do Almoxarife
    Route::middleware('role:almoxarife')->group(function () {
        Route::get('/usuarios', UsuariosIndex::class)->name('usuarios.index');
        Route::get('/usuarios/criar', UsuarioCriar::class)->name('usuarios.criar');
        Route::get('/usuarios/{usuario}/editar', UsuarioEditar::class)->name('usuarios.editar');
    });
});
