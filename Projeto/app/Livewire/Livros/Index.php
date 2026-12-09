<?php

namespace App\Livewire\Livros;

use App\Models\Livro;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Catálogo de livros.
 *
 * A rota é compartilhada por todos os perfis, por isso as ações de exclusão
 * validam o perfil no servidor (esconder o botão na tela não é suficiente,
 * pois qualquer método público do componente pode ser chamado pelo navegador).
 */
#[Layout('layouts.app')]
#[Title('Livros')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $materia = '';

    /** Id do livro aguardando confirmação — só o servidor altera. */
    #[Locked]
    public ?int $confirmDelete = null;

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingMateria(): void { $this->resetPage(); }

    public function confirmarExclusao(int $id): void
    {
        $this->autorizarExclusao();

        $this->confirmDelete = $id;
    }

    public function cancelarExclusao(): void
    {
        $this->confirmDelete = null;
    }

    public function excluir(): void
    {
        $this->autorizarExclusao();

        $livro = Livro::findOrFail($this->confirmDelete);
        $this->confirmDelete = null;

        // Rastreabilidade: livro com movimentações ou reservas não pode ser apagado
        if ($livro->possuiHistorico()) {
            $this->dispatch('notify', type: 'error',
                message: 'Não é possível excluir este livro: ele possui movimentações ou reservas registradas.');
            return;
        }

        $livro->delete();
        $this->dispatch('notify', type: 'success', message: 'Livro excluído com sucesso.');
    }

    /** Exclusão de livros é exclusiva do Almoxarife. */
    private function autorizarExclusao(): void
    {
        abort_unless(auth()->user()->isAlmoxarife(), 403, 'Apenas o almoxarife pode excluir livros.');
    }

    public function render()
    {
        $user = auth()->user();

        $livros = Livro::query()
            // RN8: professor só vê os livros da sua matéria
            ->visivelPara($user)
            ->when($this->search, fn ($q) =>
                $q->where(fn ($q) =>
                    $q->where('titulo', 'like', "%{$this->search}%")
                      ->orWhere('isbn', 'like', "%{$this->search}%")
                      ->orWhere('materia', 'like', "%{$this->search}%")
                )
            )
            // Filtro manual de matéria só para a gestão (o do professor já é fixo)
            ->when(! $user->isProfessor() && $this->materia, fn ($q) => $q->where('materia', $this->materia))
            ->orderBy('titulo')
            ->paginate(15);

        $materias = $user->isProfessor()
            ? collect([$user->materia])
            : Livro::select('materia')->distinct()->orderBy('materia')->pluck('materia');

        return view('livewire.livros.index', compact('livros', 'materias'));
    }
}
