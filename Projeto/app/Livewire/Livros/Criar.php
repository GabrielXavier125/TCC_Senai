<?php

namespace App\Livewire\Livros;

use App\Models\Livro;
use App\Livewire\Concerns\ExibeToasts;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Novo Livro')]
class Criar extends Component
{
    use ExibeToasts;

    public string $titulo         = '';
    public string $isbn           = '';
    public string $materia        = '';
    public int    $estoque_minimo = 10;

    protected function rules(): array
    {
        return [
            'titulo'         => ['required', 'string', 'max:200'],
            'isbn'           => ['required', 'string', 'max:20', 'unique:livros,isbn'],
            'materia'        => ['required', 'string', 'max:180'],
            'estoque_minimo' => ['required', 'integer', 'min:0'],
        ];
    }

    protected function messages(): array
    {
        return [
            'titulo.required'  => 'O título é obrigatório.',
            'isbn.required'    => 'O ISBN é obrigatório.',
            'isbn.unique'      => 'Já existe um livro com este ISBN.',
            'materia.required' => 'A matéria é obrigatória.',
        ];
    }

    public function salvar()
    {
        // Defesa em profundidade: a rota já exige role:almoxarife,coordenador
        abort_unless(auth()->user()->podeGerenciarEstoque(), 403);

        $data = $this->validate();
        Livro::create($data);
        $this->redirecionarComToast(route('livros.index'), 'success', 'Livro cadastrado com sucesso!');
    }

    public function render()
    {
        return view('livewire.livros.criar');
    }
}
