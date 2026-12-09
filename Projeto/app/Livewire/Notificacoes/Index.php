<?php

namespace App\Livewire\Notificacoes;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Notificações de chegada de livros (somente Professor — rota role:professor).
 */
#[Layout('layouts.app')]
#[Title('Notificações')]
class Index extends Component
{
    use WithPagination;

    /**
     * Ids das notificações que estavam NÃO LIDAS quando a página foi aberta.
     * Guardados antes de marcar como lidas, para que continuem destacadas
     * como "Nova" durante esta visita.
     */
    #[Locked]
    public array $novas = [];

    public function mount(): void
    {
        $usuario = auth()->user();

        $this->novas = $usuario->unreadNotifications()->pluck('id')->all();

        // Marca todas como lidas ao abrir a página (zera o badge do menu)
        $usuario->unreadNotifications()->update(['read_at' => now()]);
    }

    public function excluir(string $id): void
    {
        auth()->user()->notifications()->where('id', $id)->delete();
        $this->dispatch('notify', type: 'success', message: 'Notificação removida.');
    }

    public function render()
    {
        $notificacoes = auth()->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        return view('livewire.notificacoes.index', compact('notificacoes'));
    }
}
