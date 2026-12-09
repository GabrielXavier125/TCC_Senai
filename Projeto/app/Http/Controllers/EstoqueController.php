<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntradaEstoqueRequest;
use App\Http\Requests\SaidaEstoqueRequest;
use App\Models\Livro;
use App\Services\EstoqueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EstoqueController extends Controller
{
    public function __construct(private EstoqueService $estoqueService) {}

    // RF5: entrada de estoque
    public function entrada(EntradaEstoqueRequest $request): JsonResponse
    {
        $livro = Livro::findOrFail($request->integer('livro_id'));

        $movimentacao = $this->estoqueService->registrarEntrada(
            livro: $livro,
            quantidade: $request->integer('quantidade'),
            usuario: $request->user(),
            observacao: (string) $request->input('observacao', ''),
        );

        return response()->json([
            'mensagem'     => 'Entrada registrada com sucesso.',
            'saldo_atual'  => $livro->saldo_atual,
            'livro'        => $livro,
            'movimentacao' => $movimentacao->load('livro:id,titulo', 'user:id,name'),
        ], 201);
    }

    // RF6: saída de estoque (principal do sistema)
    public function saida(SaidaEstoqueRequest $request): JsonResponse
    {
        $livro = Livro::findOrFail($request->integer('livro_id'));

        try {
            $movimentacao = $this->estoqueService->registrarSaida(
                livro: $livro,
                quantidade: $request->integer('quantidade'),
                usuario: $request->user(),
                observacao: (string) $request->input('observacao'),
            );
        } catch (\DomainException $e) {
            // RN1: estoque insuficiente
            return response()->json(['mensagem' => $e->getMessage()], 422);
        }

        return response()->json([
            'mensagem'     => 'Saída registrada com sucesso.',
            'saldo_atual'  => $livro->saldo_atual,
            'livro'        => $livro,
            'movimentacao' => $movimentacao->load('livro:id,titulo', 'user:id,name'),
        ], 200);
    }

    // RF8: monitoramento de baixo estoque (RN6)
    // Sem ?minimo → usa o estoque_minimo de cada livro (padrão 10).
    // Com ?minimo=N → lista livros com saldo <= N.
    public function baixoEstoque(Request $request): JsonResponse
    {
        $request->validate(
            ['minimo' => ['sometimes', 'integer', 'min:0']],
            ['minimo.integer' => 'O parâmetro "minimo" deve ser um número inteiro.']
        );

        $minimo = $request->has('minimo') ? $request->integer('minimo') : null;

        $livros = $this->estoqueService->listarBaixoEstoque($minimo);

        return response()->json([
            'total'  => $livros->count(),
            'minimo' => $minimo ?? 'estoque_minimo de cada livro',
            'livros' => $livros,
        ], 200);
    }
}
