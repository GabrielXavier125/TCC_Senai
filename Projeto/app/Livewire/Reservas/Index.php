<?php

namespace App\Livewire\Reservas;

use App\Enums\StatusReserva;
use App\Models\Reserva;
use App\Services\ReservaService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Lista de reservas.
 *
 *   Gestão (Almoxarife/Coordenador): vê todas, dá baixa e cancela.
 *   Professor: vê e cancela apenas as próprias reservas pendentes.
 *
 * A rota é compartilhada pelos perfis, então CADA ação valida o perfil no
 * servidor — esconder botões na tela não impede chamadas feitas pelo navegador.
 */
#[Layout('layouts.app')]
#[Title('Reservas')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    /** Ids aguardando confirmação — só o servidor altera (o cliente não pode forjar). */
    #[Locked]
    public ?int $confirmBaixa = null;

    #[Locked]
    public ?int $confirmCancelar = null;

    public function updatingStatus(): void { $this->resetPage(); }

    // --- Dar Baixa (somente gestão) ---

    public function abrirBaixa(int $id): void
    {
        $this->autorizarGestao();

        $this->confirmBaixa = $id;
    }

    public function fecharBaixa(): void
    {
        $this->confirmBaixa = null;
    }

    public function darBaixa(ReservaService $service): void
    {
        $this->autorizarGestao();

        $id = $this->confirmBaixa;
        $this->confirmBaixa = null;

        if (! $id) {
            return;
        }

        try {
            $service->darBaixa($id, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'Baixa realizada! Saída registrada no estoque.');
        } catch (\DomainException $e) {
            // Saldo insuficiente (RN1) ou reserva que já não está pendente
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    // --- Cancelar (gestão: qualquer reserva | professor: só as próprias) ---

    public function abrirCancelar(int $id): void
    {
        $this->reservaVisivel($id); // 404 se o professor tentar abrir reserva de outro

        $this->confirmCancelar = $id;
    }

    public function fecharCancelar(): void
    {
        $this->confirmCancelar = null;
    }

    public function cancelar(ReservaService $service): void
    {
        $id = $this->confirmCancelar;
        $this->confirmCancelar = null;

        if (! $id) {
            return;
        }

        try {
            $service->cancelar($id, auth()->user());
            $this->dispatch('notify', type: 'warning', message: 'Reserva cancelada.');
        } catch (\DomainException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    // --- Helpers ---

    private function autorizarGestao(): void
    {
        abort_unless(
            auth()->user()->podeGerenciarEstoque(),
            403,
            'Apenas o almoxarife ou o coordenador podem dar baixa em reservas.'
        );
    }

    /** Consulta base: professor só enxerga as próprias reservas. */
    private function consultaVisivel()
    {
        return Reserva::query()
            ->when(auth()->user()->isProfessor(), fn ($q) => $q->where('user_id', auth()->id()));
    }

    private function reservaVisivel(int $id): Reserva
    {
        return $this->consultaVisivel()->find($id)
            ?? abort(404, 'Reserva não encontrada.');
    }

    public function render()
    {
        $statusValido = in_array($this->status, array_column(StatusReserva::cases(), 'value'), true);

        $reservas = $this->consultaVisivel()
            ->with(['livro:id,titulo,saldo_atual', 'user:id,name'])
            ->when($statusValido, fn ($q) => $q->where('status', $this->status))
            ->orderByDesc('data_reserva')
            ->paginate(20);

        $reservaConfirm = $this->confirmBaixa
            ? $this->consultaVisivel()->with(['livro:id,titulo,saldo_atual', 'user:id,name'])->find($this->confirmBaixa)
            : null;

        return view('livewire.reservas.index', compact('reservas', 'reservaConfirm'));
    }
}
