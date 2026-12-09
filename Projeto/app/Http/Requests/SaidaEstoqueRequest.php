<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação da saída de estoque via API (RF6 / RN2).
 * O saldo disponível (RN1) é validado pelo EstoqueService.
 */
class SaidaEstoqueRequest extends FormRequest
{
    /**
     * Apenas Almoxarife e Coordenador registram movimentações (RF2).
     * A rota também é protegida pelo middleware role:almoxarife,coordenador.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->podeGerenciarEstoque();
    }

    public function rules(): array
    {
        return [
            'livro_id'   => ['required', 'integer', 'exists:livros,id'],
            'quantidade' => ['required', 'integer', 'min:1'],
            'observacao' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'livro_id.required'   => 'Informe o livro.',
            'livro_id.exists'     => 'Livro não encontrado.',
            'quantidade.required' => 'A quantidade é obrigatória.',
            'quantidade.min'      => 'A quantidade deve ser maior que zero.',
            'observacao.required' => 'A observação (ex.: turma/justificativa) é obrigatória para saídas.',
        ];
    }
}
