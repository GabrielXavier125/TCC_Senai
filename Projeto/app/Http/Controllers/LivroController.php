<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLivroRequest;
use App\Models\Livro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LivroController extends Controller
{
    // RF4: listagem com paginação e filtros por título/ISBN/matéria
    // RN8: professor vê apenas os livros da sua matéria
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'titulo'  => ['sometimes', 'nullable', 'string', 'max:200'],
            'isbn'    => ['sometimes', 'nullable', 'string', 'max:20'],
            'materia' => ['sometimes', 'nullable', 'string', 'max:180'],
        ]);

        $livros = Livro::query()
            ->visivelPara($request->user())
            ->when($request->filled('titulo'), fn ($q) => $q->where('titulo', 'like', '%' . $request->titulo . '%'))
            ->when($request->filled('isbn'), fn ($q) => $q->where('isbn', 'like', '%' . $request->isbn . '%'))
            ->when($request->filled('materia'), fn ($q) => $q->where('materia', 'like', '%' . $request->materia . '%'))
            ->orderBy('titulo')
            ->paginate(15)
            ->withQueryString();

        return response()->json($livros, 200);
    }

    // RF3: cadastro de livro com ISBN único (saldo inicial = 0; muda só por movimentação)
    public function store(StoreLivroRequest $request): JsonResponse
    {
        $livro = Livro::create($request->validated());

        return response()->json($livro->fresh(), 201);
    }

    // RF7: dados do livro + saldo atual
    public function show(Request $request, int $id): JsonResponse
    {
        $livro = Livro::visivelPara($request->user())->findOrFail($id);

        return response()->json($livro, 200);
    }

    // RF7: consulta apenas o saldo atual
    public function saldo(Request $request, int $id): JsonResponse
    {
        $livro = Livro::visivelPara($request->user())->findOrFail($id);

        return response()->json([
            'livro_id'       => $livro->id,
            'titulo'         => $livro->titulo,
            'isbn'           => $livro->isbn,
            'saldo_atual'    => $livro->saldo_atual,
            'estoque_minimo' => $livro->estoque_minimo,
            'baixo_estoque'  => $livro->estaBaixoEstoque(),
        ], 200);
    }
}
