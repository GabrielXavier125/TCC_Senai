<?php

namespace Tests\Feature\Livewire;

use App\Enums\StatusReserva;
use App\Livewire\Reservas\Index;
use App\Livewire\Reservas\Nova;
use App\Models\Livro;
use App\Models\Movimentacao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Reservas: autorização no servidor + baixa atômica (RN1/RN5).
 */
class ReservasTest extends TestCase
{
    use RefreshDatabase;

    private function reserva(User $professor, Livro $livro, int $quantidade = 2): Reserva
    {
        return Reserva::create([
            'livro_id'     => $livro->id,
            'user_id'      => $professor->id,
            'quantidade'   => $quantidade,
            'status'       => StatusReserva::Pendente,
            'observacao'   => 'Turma DS-01',
            'data_reserva' => now(),
        ]);
    }

    public function test_almoxarife_da_baixa_registra_saida_e_marca_como_retirada(): void
    {
        $livro   = Livro::factory()->comSaldo(10)->create();
        $reserva = $this->reserva(User::factory()->professor()->create(), $livro, 3);

        Livewire::actingAs(User::factory()->almoxarife()->create())
            ->test(Index::class)
            ->call('abrirBaixa', $reserva->id)
            ->call('darBaixa')
            ->assertDispatched('notify', type: 'success');

        $this->assertSame(StatusReserva::Retirada, $reserva->fresh()->status);
        $this->assertNotNull($reserva->fresh()->data_retirada);
        $this->assertSame(7, $livro->fresh()->saldo_atual);
        $this->assertSame(1, Movimentacao::count());
    }

    public function test_coordenador_tambem_pode_dar_baixa(): void
    {
        $livro   = Livro::factory()->comSaldo(10)->create();
        $reserva = $this->reserva(User::factory()->professor()->create(), $livro);

        Livewire::actingAs(User::factory()->coordenador()->create())
            ->test(Index::class)
            ->call('abrirBaixa', $reserva->id)
            ->call('darBaixa');

        $this->assertSame(StatusReserva::Retirada, $reserva->fresh()->status);
    }

    public function test_professor_nao_consegue_dar_baixa_nem_chamando_a_acao_pelo_navegador(): void
    {
        $professor = User::factory()->professor()->create();
        $livro     = Livro::factory()->comSaldo(10)->create();
        $reserva   = $this->reserva($professor, $livro);

        Livewire::actingAs($professor)
            ->test(Index::class)
            ->call('abrirBaixa', $reserva->id)
            ->assertForbidden();

        Livewire::actingAs($professor)
            ->test(Index::class)
            ->call('darBaixa')
            ->assertForbidden();

        $this->assertTrue($reserva->fresh()->isPendente());
        $this->assertSame(10, $livro->fresh()->saldo_atual);
    }

    public function test_id_da_confirmacao_nao_pode_ser_alterado_pelo_navegador(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs(User::factory()->almoxarife()->create())
            ->test(Index::class)
            ->set('confirmBaixa', 1);
    }

    public function test_baixa_nao_pode_ser_feita_duas_vezes(): void
    {
        $livro   = Livro::factory()->comSaldo(10)->create();
        $reserva = $this->reserva(User::factory()->professor()->create(), $livro, 4);
        $almox   = User::factory()->almoxarife()->create();

        // Duas telas abertas com o modal de confirmação da mesma reserva
        $tela1 = Livewire::actingAs($almox)->test(Index::class)->call('abrirBaixa', $reserva->id);
        $tela2 = Livewire::actingAs($almox)->test(Index::class)->call('abrirBaixa', $reserva->id);

        $tela1->call('darBaixa')->assertDispatched('notify', type: 'success');
        $tela2->call('darBaixa')->assertDispatched('notify', type: 'error');

        $this->assertSame(6, $livro->fresh()->saldo_atual);
        $this->assertSame(1, Movimentacao::count());
    }

    public function test_baixa_sem_saldo_nao_altera_estoque_nem_status(): void
    {
        $livro   = Livro::factory()->comSaldo(1)->create();
        $reserva = $this->reserva(User::factory()->professor()->create(), $livro, 5);

        Livewire::actingAs(User::factory()->almoxarife()->create())
            ->test(Index::class)
            ->call('abrirBaixa', $reserva->id)
            ->call('darBaixa')
            ->assertDispatched('notify', type: 'error');

        $this->assertTrue($reserva->fresh()->isPendente());
        $this->assertSame(1, $livro->fresh()->saldo_atual);
        $this->assertSame(0, Movimentacao::count());
    }

    public function test_professor_cancela_a_propria_reserva_mas_nao_a_de_outro(): void
    {
        $ana    = User::factory()->professor()->create();
        $carlos = User::factory()->professor()->create();
        $livro  = Livro::factory()->comSaldo(10)->create();

        $daAna    = $this->reserva($ana, $livro);
        $doCarlos = $this->reserva($carlos, $livro);

        Livewire::actingAs($ana)->test(Index::class)
            ->call('abrirCancelar', $daAna->id)
            ->call('cancelar');

        Livewire::actingAs($ana)->test(Index::class)
            ->call('abrirCancelar', $doCarlos->id)
            ->assertNotFound();

        $this->assertSame(StatusReserva::Cancelada, $daAna->fresh()->status);
        $this->assertTrue($doCarlos->fresh()->isPendente());
    }

    public function test_reserva_ja_retirada_nao_pode_ser_cancelada(): void
    {
        $livro   = Livro::factory()->comSaldo(10)->create();
        $reserva = $this->reserva(User::factory()->professor()->create(), $livro);
        $reserva->update(['status' => StatusReserva::Retirada, 'data_retirada' => now()]);

        Livewire::actingAs(User::factory()->almoxarife()->create())
            ->test(Index::class)
            ->call('abrirCancelar', $reserva->id)
            ->call('cancelar')
            ->assertDispatched('notify', type: 'error');

        $this->assertSame(StatusReserva::Retirada, $reserva->fresh()->status);
    }

    public function test_professor_ve_apenas_as_proprias_reservas(): void
    {
        $ana    = User::factory()->professor()->create();
        $carlos = User::factory()->professor()->create();
        $livroA = Livro::factory()->create(['titulo' => 'Livro da Ana']);
        $livroC = Livro::factory()->create(['titulo' => 'Livro do Carlos']);
        $this->reserva($ana, $livroA);
        $this->reserva($carlos, $livroC);

        Livewire::actingAs($ana)->test(Index::class)
            ->assertSee('Livro da Ana')
            ->assertDontSee('Livro do Carlos');
    }

    public function test_professor_cria_solicitacao_com_varios_livros_da_sua_materia(): void
    {
        $professor = User::factory()->professor('Redes')->create();
        $l1 = Livro::factory()->create(['materia' => 'Redes']);
        $l2 = Livro::factory()->create(['materia' => 'Redes']);

        Livewire::actingAs($professor)->test(Nova::class)
            ->set("selecao.{$l1->id}.selecionado", true)
            ->set("selecao.{$l1->id}.quantidade", 3)
            ->set("selecao.{$l2->id}.selecionado", true)
            ->set('observacao', 'Turma RD-01')
            ->call('salvar')
            ->assertHasNoErrors()
            ->assertRedirect(route('reservas.index'));

        $this->assertSame(2, Reserva::where('user_id', $professor->id)->count());
        $this->assertSame(3, Reserva::where('livro_id', $l1->id)->value('quantidade'));
    }

    public function test_professor_nao_consegue_reservar_livro_de_outra_materia(): void
    {
        $professor = User::factory()->professor('Redes')->create();
        $outro     = Livro::factory()->create(['materia' => 'Programação']);

        // Simula alguém injetando pelo navegador um livro que não aparece na tela
        Livewire::actingAs($professor)->test(Nova::class)
            ->set("selecao.{$outro->id}", ['selecionado' => true, 'quantidade' => 1])
            ->set('observacao', 'Turma X')
            ->call('salvar')
            ->assertHasErrors('selecao');

        $this->assertSame(0, Reserva::count());
    }
}
