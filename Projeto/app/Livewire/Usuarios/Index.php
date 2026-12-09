<?php

namespace App\Livewire\Usuarios;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Gerenciamento de usuários (exclusivo do Almoxarife — rota role:almoxarife).
 */
#[Layout('layouts.app')]
#[Title('Usuários')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $perfil = '';

    /** Id aguardando confirmação — só o servidor altera. */
    #[Locked]
    public ?int $confirmDelete = null;

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingPerfil(): void  { $this->resetPage(); }

    public function confirmarExclusao(int $id): void
    {
        $this->autorizar();

        if ($id === auth()->id()) {
            $this->dispatch('notify', type: 'error', message: 'Você não pode excluir o próprio usuário.');
            return;
        }

        $this->confirmDelete = $id;
    }

    public function cancelarExclusao(): void
    {
        $this->confirmDelete = null;
    }

    public function excluir(): void
    {
        $this->autorizar();

        $usuario = User::findOrFail($this->confirmDelete);
        $this->confirmDelete = null;

        // Não pode excluir a si mesmo
        if ($usuario->id === auth()->id()) {
            $this->dispatch('notify', type: 'error', message: 'Você não pode excluir o próprio usuário.');
            return;
        }

        // Garante que sempre existe ao menos um almoxarife no sistema
        if ($usuario->isAlmoxarife() && User::where('perfil', PerfilUsuario::Almoxarife)->count() <= 1) {
            $this->dispatch('notify', type: 'error', message: 'Não é possível excluir o único almoxarife do sistema.');
            return;
        }

        // RN4 / rastreabilidade: quem registrou movimentações ou fez reservas
        // continua no histórico — por isso não pode ser excluído.
        if ($usuario->movimentacoes()->exists() || $usuario->reservas()->exists()) {
            $this->dispatch('notify', type: 'error',
                message: "Não é possível excluir {$usuario->name}: o usuário possui movimentações ou reservas no histórico.");
            return;
        }

        $usuario->tokens()->delete();        // tokens da API (Sanctum)
        $usuario->notifications()->delete(); // notificações do professor
        $usuario->delete();

        $this->dispatch('notify', type: 'success', message: 'Usuário excluído com sucesso.');
    }

    private function autorizar(): void
    {
        abort_unless(auth()->user()->isAlmoxarife(), 403, 'Apenas o almoxarife gerencia usuários.');
    }

    public function render()
    {
        $perfilValido = in_array($this->perfil, PerfilUsuario::valores(), true);

        $usuarios = User::query()
            ->when($this->search, fn ($q) =>
                $q->where(fn ($q) =>
                    $q->where('name', 'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%")
                )
            )
            ->when($perfilValido, fn ($q) => $q->where('perfil', $this->perfil))
            ->orderBy('perfil')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.usuarios.index', [
            'usuarios' => $usuarios,
            'perfis'   => PerfilUsuario::cases(),
        ]);
    }
}
