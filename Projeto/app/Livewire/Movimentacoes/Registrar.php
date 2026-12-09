<?php

namespace App\Livewire\Movimentacoes;

use App\Enums\PerfilUsuario;
use App\Models\Livro;
use App\Models\User;
use App\Notifications\NovaEntradaLivro;
use App\Services\EstoqueService;
use App\Livewire\Concerns\ExibeToasts;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Registro de entradas e saídas (Almoxarife e Coordenador — RF2/RF5/RF6).
 */
#[Layout('layouts.app')]
#[Title('Registrar Movimentação')]
class Registrar extends Component
{
    use ExibeToasts;

    public string $livroId     = '';
    public int    $livroSaldo  = 0;
    public int    $livroMinimo = 0;
    public string $tipo        = '';
    public int    $quantidade  = 1;
    public string $observacao  = '';

    /** Atualiza o saldo exibido quando o usuário troca o livro selecionado */
    public function updatedLivroId(): void
    {
        $livro = $this->livroId
            ? Livro::find($this->livroId, ['saldo_atual', 'estoque_minimo'])
            : null;

        $this->livroSaldo  = (int) ($livro?->saldo_atual ?? 0);
        $this->livroMinimo = (int) ($livro?->estoque_minimo ?? 0);
    }

    protected function rules(): array
    {
        return [
            'livroId'    => ['required', 'exists:livros,id'],
            'tipo'       => ['required', 'in:entrada,saida'],
            'quantidade' => ['required', 'integer', 'min:1'],
            'observacao' => ['required_if:tipo,saida', 'nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'livroId.required'       => 'Selecione um livro.',
            'livroId.exists'         => 'Livro não encontrado.',
            'tipo.required'          => 'Selecione o tipo de movimentação.',
            'tipo.in'                => 'Tipo de movimentação inválido.',
            'quantidade.required'    => 'Informe a quantidade.',
            'quantidade.min'         => 'A quantidade deve ser maior que zero.',
            'observacao.required_if' => 'A observação é obrigatória para saídas.',
        ];
    }

    public function registrar(EstoqueService $service): void
    {
        // Defesa em profundidade: a rota já exige role:almoxarife,coordenador
        abort_unless(auth()->user()->podeGerenciarEstoque(), 403);

        $this->validate();

        $livro = Livro::findOrFail($this->livroId);

        try {
            if ($this->tipo === 'entrada') {
                $service->registrarEntrada(
                    livro:      $livro,
                    quantidade: $this->quantidade,
                    usuario:    auth()->user(),
                    observacao: $this->observacao,
                );

                $notificados = $this->notificarProfessores($livro);

                $extra = $notificados > 0
                    ? " {$notificados} professor(es) de {$livro->materia} notificado(s)."
                    : '';

                $mensagem = "Entrada registrada com sucesso!{$extra}";
            } else {
                $service->registrarSaida(
                    livro:      $livro,
                    quantidade: $this->quantidade,
                    usuario:    auth()->user(),
                    observacao: $this->observacao,
                );

                $mensagem = 'Saída registrada com sucesso!';
            }

            $this->redirecionarComToast(route('movimentacoes.index'), 'success', $mensagem);

        } catch (\DomainException $e) {
            // RN1: estoque insuficiente
            $this->addError('quantidade', $e->getMessage());
            $this->updatedLivroId();
        }
    }

    /**
     * RN9: avisa os professores da matéria do livro que chegou estoque novo.
     *
     * @return int Quantidade de professores notificados
     */
    private function notificarProfessores(Livro $livro): int
    {
        $professores = User::where('perfil', PerfilUsuario::Professor)
            ->where('materia', $livro->materia)
            ->get();

        foreach ($professores as $professor) {
            $professor->notify(new NovaEntradaLivro($livro, $this->quantidade));
        }

        return $professores->count();
    }

    public function render()
    {
        // Array plano para o Alpine.js filtrar no browser (sem roundtrip ao digitar)
        $livros = Livro::orderBy('materia')
            ->orderBy('titulo')
            ->get(['id', 'titulo', 'materia', 'saldo_atual', 'estoque_minimo'])
            ->map(fn ($l) => [
                'id'      => $l->id,
                'titulo'  => $l->titulo,
                'materia' => $l->materia,
                'saldo'   => $l->saldo_atual,
                'minimo'  => $l->estoque_minimo,
            ])
            ->values();

        return view('livewire.movimentacoes.registrar', compact('livros'));
    }
}
