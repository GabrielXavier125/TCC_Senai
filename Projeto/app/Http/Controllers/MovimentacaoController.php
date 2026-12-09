<?php

namespace App\Http\Controllers;

use App\Enums\TipoMovimentacao;
use App\Models\Movimentacao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MovimentacaoController extends Controller
{
    // RF9: histórico com filtros por livro, período, tipo e usuário
    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'livro_id'    => ['sometimes', 'nullable', 'integer'],
            'user_id'     => ['sometimes', 'nullable', 'integer'],
            'tipo'        => ['sometimes', 'nullable', Rule::in(array_column(TipoMovimentacao::cases(), 'value'))],
            'data_inicio' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'data_fim'    => [
                'sometimes', 'nullable', 'date_format:Y-m-d',
                Rule::when($request->filled('data_inicio'), ['after_or_equal:data_inicio']),
            ],
        ], [
            'tipo.in'                 => 'O tipo deve ser "entrada" ou "saida".',
            'data_inicio.date_format' => 'A data inicial deve estar no formato AAAA-MM-DD.',
            'data_fim.date_format'    => 'A data final deve estar no formato AAAA-MM-DD.',
            'data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ]);

        $movimentacoes = Movimentacao::with(['livro:id,titulo,isbn,materia', 'user:id,name,email'])
            ->when($filtros['livro_id'] ?? null, fn ($q, $id) => $q->where('livro_id', $id))
            ->when($filtros['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filtros['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->when($filtros['data_inicio'] ?? null, fn ($q, $data) => $q->whereDate('data_hora', '>=', $data))
            ->when($filtros['data_fim'] ?? null, fn ($q, $data) => $q->whereDate('data_hora', '<=', $data))
            ->orderByDesc('data_hora')
            ->paginate(20)
            ->withQueryString();

        return response()->json($movimentacoes, 200);
    }
}
