<?php

namespace Tests\Feature\Web;

use App\Enums\StatusReserva;
use App\Models\Livro;
use App\Models\Reserva;
use App\Models\User;
use App\Notifications\NovaEntradaLivro;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Teste de fumaça: todas as telas carregam (HTTP 200) com os dados de
 * demonstração, para cada perfil. Pega erros de Blade que só aparecem com dados.
 */
class TelasComDadosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        // Uma reserva pendente e uma notificação para as telas terem conteúdo
        $professora = User::where('email', 'coordenador@senai.br')->sole();
        $livro      = Livro::where('materia', 'Programação')->first();

        Reserva::create([
            'livro_id' => $livro->id, 'user_id' => $professora->id, 'quantidade' => 50,
            'status' => StatusReserva::Pendente, 'observacao' => 'Turma DS-03', 'data_reserva' => now(),
        ]);

        $professora->notify(new NovaEntradaLivro($livro, 10));
    }

    public function test_telas_do_almoxarife(): void
    {
        $almox = User::where('email', 'almoxarife@senai.br')->sole();
        $outro = User::where('email', 'prof.redes@senai.br')->sole();
        $livro = Livro::first();

        $this->actingAs($almox);

        $this->get('/dashboard')->assertOk()->assertSee('Reservas Pendentes')->assertSee('Turma DS-03');
        $this->get('/livros')->assertOk()->assertSee('Excluir');
        $this->get("/livros/{$livro->id}/editar")->assertOk();
        $this->get('/livros/criar')->assertOk();
        $this->get('/movimentacoes')->assertOk()->assertSee('Inventário inicial');
        $this->get('/movimentacoes/registrar')->assertOk();
        $this->get('/reservas')->assertOk()->assertSee('Dar Baixa');
        $this->get('/usuarios')->assertOk()->assertSee('Juliana Coordenadora')->assertSee('(você)');
        $this->get('/usuarios/criar')->assertOk()->assertSee('Coordenador')->assertSee('Professor');
        $this->get("/usuarios/{$outro->id}/editar")->assertOk()->assertSee('Matéria que leciona');
        $this->get("/usuarios/{$almox->id}/editar")->assertOk()->assertSee('Não é possível alterar o perfil');
    }

    public function test_telas_do_coordenador(): void
    {
        $this->actingAs(User::where('email', 'coordenacao@senai.br')->sole());

        $this->get('/dashboard')->assertOk()->assertSee('Baixo Estoque');
        $this->get('/livros')->assertOk()->assertSee('Novo Livro')->assertDontSee('Excluir');
        $this->get('/movimentacoes/registrar')->assertOk();
        $this->get('/reservas')->assertOk()->assertSee('Dar Baixa');
    }

    public function test_telas_do_professor(): void
    {
        $this->actingAs(User::where('email', 'coordenador@senai.br')->sole());

        $this->get('/livros')->assertOk()
            ->assertSee('Algoritmos e Lógica de Programação')
            ->assertDontSee('Redes de Computadores')
            ->assertDontSee('Novo Livro');
        $this->get('/reservas')->assertOk()->assertSee('Minhas Reservas')->assertDontSee('Dar Baixa');
        $this->get('/reservas/nova')->assertOk();
        $this->get('/notificacoes')->assertOk()->assertSee('Chegaram 10 exemplar(es)', false);
    }
}
