<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação do cadastro de livro via API (RF3 / RN3).
 */
class StoreLivroRequest extends FormRequest
{
    /**
     * Apenas Almoxarife e Coordenador cadastram livros (RF2).
     * A rota também é protegida pelo middleware role:almoxarife,coordenador.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->podeGerenciarEstoque();
    }

    public function rules(): array
    {
        return [
            'titulo'         => ['required', 'string', 'max:200'],
            'isbn'           => ['required', 'string', 'max:20', 'unique:livros,isbn'],
            'materia'        => ['required', 'string', 'max:180'],
            'estoque_minimo' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required'  => 'O título é obrigatório.',
            'isbn.required'    => 'O ISBN é obrigatório.',
            'isbn.unique'      => 'Já existe um livro com este ISBN.',
            'materia.required' => 'A matéria é obrigatória.',
        ];
    }
}
