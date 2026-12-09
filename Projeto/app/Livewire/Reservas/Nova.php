<?php

namespace App\Livewire\Reservas;

use App\Models\Livro;
use App\Services\ReservaService;
use App\Livewire\Concerns\ExibeToasts;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Nova solicitação de livros (somente Professor — rota role:professor).
 * O professor seleciona vários livros da sua matéria e envia tudo de uma vez.
 */
#[Layout('layouts.app')]
#[Title('Nova Solicitação')]
class Nova extends Component
{
    use ExibeToasts;

    /** Seleção: [string(livro_id) => ['selecionado' => bool, 'quantidade' => int]] */
    public array  $selecao    = [];
    public string $observacao = '';

    public function mount(): void
    {
        foreach ($this->livrosDisponiveis() as $livro) {
            $this->selecao[(string) $livro->id] = [
                'selecionado' => false,
                'quantidade'  => 1,
            ];
        }
    }

    /** Garante que desmarcar redefine a quantidade para 1 */
    public function updatedSelecao(mixed $value, ?string $key): void
    {
        // Livewire também chama este hook quando o array inteiro muda — ignorar
        if (! $key || ! str_contains($key, '.')) {
            return;
        }

        [$livroId, $campo] = explode('.', $key, 2);

        if ($campo === 'selecionado' && ! (bool) $value) {
            $this->selecao[$livroId]['quantidade'] = 1;
        }
    }

    public function salvar(ReservaService $service): void
    {
        abort_unless(auth()->user()->isProfessor(), 403, 'Apenas professores podem solicitar livros.');

        $this->validate(
            ['observacao' => ['required', 'string', 'max:500']],
            ['observacao.required' => 'Informe a turma ou motivo da solicitação.']
        );

        // [livro_id => quantidade] apenas dos itens marcados
        $itens = collect($this->selecao)
            ->filter(fn ($item) => (bool) ($item['selecionado'] ?? false))
            ->mapWithKeys(fn ($item, $livroId) => [(int) $livroId => (int) ($item['quantidade'] ?? 0)])
            ->all();

        try {
            // O serviço valida quantidades e se os livros são da matéria do professor (RN8)
            $total = $service->criarSolicitacao(auth()->user(), $itens, $this->observacao);
        } catch (\DomainException $e) {
            $this->addError('selecao', $e->getMessage());
            return;
        }

        $this->redirecionarComToast(
            route('reservas.index'),
            'success',
            "Solicitação enviada! {$total} reserva(s) criada(s). Ela já aparece para o almoxarifado em Reservas."
        );
    }

    /** RN8: livros da matéria do professor. */
    private function livrosDisponiveis()
    {
        return Livro::visivelPara(auth()->user())
            ->orderBy('titulo')
            ->get(['id', 'titulo', 'isbn', 'materia', 'saldo_atual', 'estoque_minimo']);
    }

    public function render()
    {
        return view('livewire.reservas.nova', ['livros' => $this->livrosDisponiveis()]);
    }
}
