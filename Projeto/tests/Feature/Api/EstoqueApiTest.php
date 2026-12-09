<?php

namespace Tests\Feature\Api;

use App\Enums\TipoMovimentacao;
use App\Models\Livro;
use App\Models\Movimentacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * RF3–RF9 e RN1–RN6 pela API, incluindo as permissões por perfil (RF2).
 */
class EstoqueApiTest extends TestCase
{
    use RefreshDatabase;

    // ── RF5: entrada ─────────────────────────────────────────────────────────

    public function test_entrada_soma_ao_saldo_e_registra_autor_e_data(): void
    {
        $almoxarife = User::factory()->almoxarife()->create();
        $livro      = Livro::factory()->comSaldo(5)->create();
        Sanctum::actingAs($almoxarife);

        $this->postJson('/api/stock/entries', [
            'livro_id'   => $livro->id,
            'quantidade' => 10,
            'observacao' => 'NF 123',
        ])
            ->assertCreated()
            ->assertJsonPath('saldo_atual', 15)
            ->assertJsonPath('movimentacao.tipo', 'entrada');

        $this->assertSame(15, $livro->fresh()->saldo_atual);

        // RN4: autor e data/hora gravados
        $mov = Movimentacao::sole();
        $this->assertSame($almoxarife->id, $mov->user_id);
        $this->assertNotNull($mov->data_hora);
    }

    public function test_quantidade_zero_ou_negativa_retorna_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $livro = Livro::factory()->comSaldo(5)->create();

        // RN2
        $this->postJson('/api/stock/entries', ['livro_id' => $livro->id, 'quantidade' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade');

        $this->postJson('/api/stock/exits', ['livro_id' => $livro->id, 'quantidade' => -3, 'observacao' => 'x'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade');
    }

    // ── RF6: saída ───────────────────────────────────────────────────────────

    public function test_saida_subtrai_do_saldo(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $livro = Livro::factory()->comSaldo(10)->create();

        $this->postJson('/api/stock/exits', ['livro_id' => $livro->id, 'quantidade' => 4, 'observacao' => 'Turma DS-01'])
            ->assertOk()
            ->assertJsonPath('saldo_atual', 6);

        $this->assertSame(6, $livro->fresh()->saldo_atual);
    }

    public function test_saida_maior_que_o_saldo_retorna_422_e_nao_altera_nada(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $livro = Livro::factory()->comSaldo(3)->create();

        // RN1
        $this->postJson('/api/stock/exits', ['livro_id' => $livro->id, 'quantidade' => 10, 'observacao' => 'Turma'])
            ->assertStatus(422)
            ->assertJsonPath('mensagem', 'Estoque insuficiente. Saldo atual: 3 | Solicitado: 10.');

        $this->assertSame(3, $livro->fresh()->saldo_atual);
        $this->assertSame(0, Movimentacao::count());
    }

    public function test_saida_exige_observacao(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $livro = Livro::factory()->comSaldo(3)->create();

        $this->postJson('/api/stock/exits', ['livro_id' => $livro->id, 'quantidade' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('observacao');
    }

    public function test_livro_inexistente_retorna_422(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/stock/entries', ['livro_id' => 999, 'quantidade' => 1])
            ->assertStatus(422)
            ->assertJsonPath('errors.livro_id.0', 'Livro não encontrado.');
    }

    // ── RF2: permissões por perfil ───────────────────────────────────────────

    public function test_coordenador_pode_cadastrar_livro_e_registrar_movimentacoes(): void
    {
        Sanctum::actingAs(User::factory()->coordenador()->create());

        $livroId = $this->postJson('/api/livros', [
            'titulo'  => 'Lógica de Programação',
            'isbn'    => '978-00-000-0001-1',
            'materia' => 'Programação',
        ])->assertCreated()->assertJsonPath('saldo_atual', 0)->json('id');

        $this->postJson('/api/stock/entries', ['livro_id' => $livroId, 'quantidade' => 5])->assertCreated();
        $this->postJson('/api/stock/exits', ['livro_id' => $livroId, 'quantidade' => 2, 'observacao' => 'T1'])->assertOk();
        $this->getJson('/api/stock/low')->assertOk();
        $this->getJson('/api/movimentacoes')->assertOk()->assertJsonPath('total', 2);
    }

    public function test_professor_nao_pode_alterar_o_estoque_nem_ver_o_historico(): void
    {
        Sanctum::actingAs(User::factory()->professor()->create());
        $livro = Livro::factory()->comSaldo(5)->create();

        $this->postJson('/api/livros', ['titulo' => 'X', 'isbn' => '1', 'materia' => 'Programação'])->assertForbidden();
        $this->postJson('/api/stock/entries', ['livro_id' => $livro->id, 'quantidade' => 1])->assertForbidden();
        $this->postJson('/api/stock/exits', ['livro_id' => $livro->id, 'quantidade' => 1, 'observacao' => 'x'])->assertForbidden();
        $this->getJson('/api/movimentacoes')->assertForbidden()->assertJsonStructure(['mensagem']);

        $this->assertSame(5, $livro->fresh()->saldo_atual);
    }

    // ── RF3 / RN3 ────────────────────────────────────────────────────────────

    public function test_isbn_duplicado_retorna_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Livro::factory()->create(['isbn' => '978-85-365-0104-6']);

        $this->postJson('/api/livros', ['titulo' => 'Outro', 'isbn' => '978-85-365-0104-6', 'materia' => 'Programação'])
            ->assertStatus(422)
            ->assertJsonPath('errors.isbn.0', 'Já existe um livro com este ISBN.');
    }

    public function test_saldo_nao_pode_ser_definido_no_cadastro_do_livro(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/livros', [
            'titulo' => 'Livro', 'isbn' => '978-00-000-0002-2', 'materia' => 'Redes', 'saldo_atual' => 500,
        ])->assertCreated()->assertJsonPath('saldo_atual', 0);
    }

    // ── RF4 / RF7 / RN8 ──────────────────────────────────────────────────────

    public function test_listagem_e_paginada_e_filtra_por_titulo(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Livro::factory()->create(['titulo' => 'Redes de Computadores']);
        Livro::factory()->create(['titulo' => 'Banco de Dados']);

        $this->getJson('/api/livros?titulo=Redes')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.titulo', 'Redes de Computadores');
    }

    public function test_professor_so_ve_livros_da_sua_materia(): void
    {
        Sanctum::actingAs(User::factory()->professor('Redes')->create());
        $redes = Livro::factory()->create(['materia' => 'Redes']);
        $outro = Livro::factory()->create(['materia' => 'Programação']);

        $this->getJson('/api/livros')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $redes->id);
        $this->getJson("/api/livros/{$redes->id}/saldo")->assertOk();
        $this->getJson("/api/livros/{$outro->id}")->assertNotFound()->assertJsonPath('mensagem', 'Recurso não encontrado.');
    }

    public function test_consulta_de_saldo_retorna_dados_do_livro(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $livro = Livro::factory()->comSaldo(4)->create(['estoque_minimo' => 10]);

        $this->getJson("/api/livros/{$livro->id}/saldo")
            ->assertOk()
            ->assertJson(['livro_id' => $livro->id, 'saldo_atual' => 4, 'estoque_minimo' => 10, 'baixo_estoque' => true]);
    }

    public function test_id_que_nao_e_numero_retorna_404_e_nao_erro_500(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/livros/abc')->assertNotFound();
    }

    // ── RF8 / RN6 ────────────────────────────────────────────────────────────

    public function test_baixo_estoque_usa_o_minimo_de_cada_livro_e_ordena_pelo_menor_saldo(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Livro::factory()->comSaldo(8)->create(['titulo' => 'B', 'estoque_minimo' => 10]);
        Livro::factory()->comSaldo(0)->create(['titulo' => 'A', 'estoque_minimo' => 10]);
        Livro::factory()->comSaldo(50)->create(['titulo' => 'C', 'estoque_minimo' => 10]);

        $this->getJson('/api/stock/low')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('livros.0.titulo', 'A')
            ->assertJsonPath('livros.1.titulo', 'B');
    }

    public function test_baixo_estoque_aceita_parametro_minimo(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Livro::factory()->comSaldo(15)->create(['estoque_minimo' => 10]);
        Livro::factory()->comSaldo(30)->create(['estoque_minimo' => 10]);

        $this->getJson('/api/stock/low?minimo=20')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/stock/low?minimo=abc')->assertStatus(422);
    }

    // ── RF9 ──────────────────────────────────────────────────────────────────

    public function test_historico_filtra_por_tipo_e_periodo(): void
    {
        $user  = User::factory()->create();
        $livro = Livro::factory()->create();
        Sanctum::actingAs($user);

        Movimentacao::create(['livro_id' => $livro->id, 'user_id' => $user->id, 'tipo' => TipoMovimentacao::Entrada, 'quantidade' => 5, 'data_hora' => now()->subDays(10)]);
        Movimentacao::create(['livro_id' => $livro->id, 'user_id' => $user->id, 'tipo' => TipoMovimentacao::Saida, 'quantidade' => 2, 'observacao' => 'T1', 'data_hora' => now()]);

        $this->getJson('/api/movimentacoes?tipo=saida')->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.user.name', $user->name);

        $this->getJson('/api/movimentacoes?data_inicio=' . now()->subDays(11)->toDateString() . '&data_fim=' . now()->subDays(9)->toDateString())
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.tipo', 'entrada');

        $this->getJson('/api/movimentacoes?data_fim=' . now()->toDateString())->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/movimentacoes?tipo=transferencia')->assertStatus(422);
    }
}
