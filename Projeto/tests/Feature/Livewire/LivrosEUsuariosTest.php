<?php

namespace Tests\Feature\Livewire;

use App\Enums\PerfilUsuario;
use App\Enums\TipoMovimentacao;
use App\Livewire\Livros\Index as LivrosIndex;
use App\Livewire\Movimentacoes\Registrar;
use App\Livewire\Usuarios\Criar as UsuarioCriar;
use App\Livewire\Usuarios\Editar as UsuarioEditar;
use App\Livewire\Usuarios\Index as UsuariosIndex;
use App\Models\Livro;
use App\Models\Movimentacao;
use App\Models\User;
use App\Notifications\NovaEntradaLivro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Livros, movimentações e usuários: autorização no servidor e regras de exclusão.
 */
class LivrosEUsuariosTest extends TestCase
{
    use RefreshDatabase;

    // ── Livros ───────────────────────────────────────────────────────────────

    public function test_professor_e_coordenador_nao_podem_excluir_livros(): void
    {
        $livro = Livro::factory()->create();

        foreach ([User::factory()->professor()->create(), User::factory()->coordenador()->create()] as $user) {
            Livewire::actingAs($user)->test(LivrosIndex::class)
                ->call('confirmarExclusao', $livro->id)
                ->assertForbidden();

            Livewire::actingAs($user)->test(LivrosIndex::class)
                ->call('excluir')
                ->assertForbidden();
        }

        $this->assertModelExists($livro);
    }

    public function test_almoxarife_exclui_livro_sem_historico(): void
    {
        $livro = Livro::factory()->create();

        Livewire::actingAs(User::factory()->almoxarife()->create())->test(LivrosIndex::class)
            ->call('confirmarExclusao', $livro->id)
            ->call('excluir')
            ->assertDispatched('notify', type: 'success');

        $this->assertModelMissing($livro);
    }

    public function test_livro_com_movimentacoes_nao_pode_ser_excluido(): void
    {
        $almox = User::factory()->almoxarife()->create();
        $livro = Livro::factory()->create();
        Movimentacao::create(['livro_id' => $livro->id, 'user_id' => $almox->id, 'tipo' => TipoMovimentacao::Entrada, 'quantidade' => 1, 'data_hora' => now()]);

        Livewire::actingAs($almox)->test(LivrosIndex::class)
            ->call('confirmarExclusao', $livro->id)
            ->call('excluir')
            ->assertDispatched('notify', type: 'error');

        $this->assertModelExists($livro);
    }

    public function test_professor_ve_apenas_os_livros_da_sua_materia(): void
    {
        Livro::factory()->create(['titulo' => 'Livro de Redes', 'materia' => 'Redes']);
        Livro::factory()->create(['titulo' => 'Livro de Programação', 'materia' => 'Programação']);

        Livewire::actingAs(User::factory()->professor('Redes')->create())->test(LivrosIndex::class)
            ->assertSee('Livro de Redes')
            ->assertDontSee('Livro de Programação');
    }

    // ── Movimentações ────────────────────────────────────────────────────────

    public function test_entrada_notifica_apenas_os_professores_da_materia(): void
    {
        Notification::fake();

        $profRedes = User::factory()->professor('Redes')->create();
        $profProg  = User::factory()->professor('Programação')->create();
        $livro     = Livro::factory()->create(['materia' => 'Redes']);

        Livewire::actingAs(User::factory()->coordenador()->create())->test(Registrar::class)
            ->set('livroId', (string) $livro->id)
            ->set('tipo', 'entrada')
            ->set('quantidade', 5)
            ->call('registrar')
            ->assertHasNoErrors();

        $this->assertSame(5, $livro->fresh()->saldo_atual);
        Notification::assertSentTo($profRedes, NovaEntradaLivro::class);
        Notification::assertNotSentTo($profProg, NovaEntradaLivro::class);
    }

    public function test_saida_maior_que_o_saldo_mostra_erro_no_formulario(): void
    {
        $livro = Livro::factory()->comSaldo(2)->create();

        Livewire::actingAs(User::factory()->almoxarife()->create())->test(Registrar::class)
            ->set('livroId', (string) $livro->id)
            ->set('tipo', 'saida')
            ->set('quantidade', 5)
            ->set('observacao', 'Turma DS-01')
            ->call('registrar')
            ->assertHasErrors('quantidade');

        $this->assertSame(2, $livro->fresh()->saldo_atual);
    }

    // ── Usuários ─────────────────────────────────────────────────────────────

    public function test_usuario_com_historico_nao_e_excluido_e_nao_gera_erro_500(): void
    {
        $almox = User::factory()->almoxarife()->create();
        $outro = User::factory()->coordenador()->create();
        $livro = Livro::factory()->create();
        Movimentacao::create(['livro_id' => $livro->id, 'user_id' => $outro->id, 'tipo' => TipoMovimentacao::Entrada, 'quantidade' => 1, 'data_hora' => now()]);

        Livewire::actingAs($almox)->test(UsuariosIndex::class)
            ->call('confirmarExclusao', $outro->id)
            ->call('excluir')
            ->assertOk()
            ->assertDispatched('notify', type: 'error');

        $this->assertModelExists($outro);
    }

    public function test_usuario_sem_historico_e_excluido(): void
    {
        $outro = User::factory()->professor()->create();

        Livewire::actingAs(User::factory()->almoxarife()->create())->test(UsuariosIndex::class)
            ->call('confirmarExclusao', $outro->id)
            ->call('excluir')
            ->assertDispatched('notify', type: 'success');

        $this->assertModelMissing($outro);
    }

    public function test_almoxarife_nao_altera_o_proprio_perfil_mesmo_forcando_pelo_navegador(): void
    {
        $almox = User::factory()->almoxarife()->create();

        Livewire::actingAs($almox)->test(UsuarioEditar::class, ['usuario' => $almox])
            ->set('perfil', 'professor')
            ->set('materia', 'Redes')
            ->call('salvar')
            ->assertHasNoErrors();

        $this->assertSame(PerfilUsuario::Almoxarife, $almox->fresh()->perfil);
    }

    public function test_cadastro_de_professor_exige_materia_e_grava_senha_com_hash(): void
    {
        $almox = User::factory()->almoxarife()->create();

        Livewire::actingAs($almox)->test(UsuarioCriar::class)
            ->set('name', 'Prof. Teste')
            ->set('email', 'teste@senai.br')
            ->set('password', 'senha123')
            ->set('password_confirmation', 'senha123')
            ->set('perfil', 'professor')
            ->call('salvar')
            ->assertHasErrors(['materia' => 'required_if']);

        Livewire::actingAs($almox)->test(UsuarioCriar::class)
            ->set('name', 'Prof. Teste')
            ->set('email', 'teste@senai.br')
            ->set('password', 'senha123')
            ->set('password_confirmation', 'senha123')
            ->set('perfil', 'professor')
            ->set('materia', 'Redes')
            ->call('salvar')
            ->assertHasNoErrors();

        $criado = User::where('email', 'teste@senai.br')->sole();
        $this->assertSame(PerfilUsuario::Professor, $criado->perfil);
        $this->assertNotSame('senha123', $criado->password);
        $this->assertTrue(password_verify('senha123', $criado->password));
    }

    public function test_coordenador_nao_gerencia_usuarios(): void
    {
        Livewire::actingAs(User::factory()->coordenador()->create())->test(UsuariosIndex::class)
            ->call('confirmarExclusao', 1)
            ->assertForbidden();
    }
}
