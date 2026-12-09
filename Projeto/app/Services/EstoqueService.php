<?php

namespace App\Services;

use App\Enums\TipoMovimentacao;
use App\Models\Livro;
use App\Models\Movimentacao;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Serviço responsável por toda a lógica de estoque.
 *
 * Centraliza as regras de negócio de entrada e saída de livros,
 * garantindo que todas as operações sejam atômicas (RN5) e
 * rastreáveis (RN4).
 *
 * Regras aplicadas aqui:
 *   RN1 - Estoque não pode ficar negativo
 *   RN2 - Quantidade deve ser positiva (> 0)
 *   RN4 - Toda movimentação registra usuário e timestamp
 *   RN5 - Operações em transação (atômicas)
 *   RN6 - Nível mínimo de estoque para alertas
 *
 * Concorrência: dentro da transação o livro é relido com
 * SELECT ... FOR UPDATE (lockForUpdate). Assim, se dois usuários
 * registrarem saídas do mesmo livro ao mesmo tempo, a segunda
 * operação espera a primeira terminar e valida o saldo JÁ atualizado.
 */
class EstoqueService
{
    /**
     * Registra a entrada de livros no estoque (abastecimento).
     *
     * @param  Livro  $livro      O livro que está sendo abastecido
     * @param  int    $quantidade Quantidade de livros recebidos (deve ser > 0)
     * @param  User   $usuario    Usuário autenticado que registra a entrada
     * @param  string $observacao Observação opcional (ex: "NF 1234")
     *
     * @throws \InvalidArgumentException se a quantidade for <= 0 (RN2)
     */
    public function registrarEntrada(
        Livro $livro,
        int $quantidade,
        User $usuario,
        string $observacao = ''
    ): Movimentacao {
        $this->validarQuantidade($quantidade);

        return DB::transaction(function () use ($livro, $quantidade, $usuario, $observacao) {
            $bloqueado = $this->bloquearLivro($livro);

            $bloqueado->increment('saldo_atual', $quantidade);

            $movimentacao = $this->criarMovimentacao(
                $bloqueado, $usuario, TipoMovimentacao::Entrada, $quantidade, $observacao
            );

            $this->sincronizarSaldo($livro, $bloqueado);

            return $movimentacao;
        });
    }

    /**
     * Registra a saída de livros do estoque (baixa manual).
     *
     * @param  Livro  $livro      O livro que está sendo retirado
     * @param  int    $quantidade Quantidade de livros retirados (deve ser > 0)
     * @param  User   $usuario    Usuário autenticado que registra a saída
     * @param  string $observacao Justificativa (ex: "Turma T01 - 2026")
     *
     * @throws \InvalidArgumentException se a quantidade for <= 0 (RN2)
     * @throws \DomainException          se o saldo for insuficiente (RN1)
     */
    public function registrarSaida(
        Livro $livro,
        int $quantidade,
        User $usuario,
        string $observacao = ''
    ): Movimentacao {
        $this->validarQuantidade($quantidade);

        return DB::transaction(function () use ($livro, $quantidade, $usuario, $observacao) {
            $bloqueado = $this->bloquearLivro($livro);

            // RN1: valida com o saldo lido DENTRO da transação (já travado)
            if (! $bloqueado->temSaldoSuficiente($quantidade)) {
                throw new \DomainException(
                    "Estoque insuficiente. Saldo atual: {$bloqueado->saldo_atual} | Solicitado: {$quantidade}."
                );
            }

            $bloqueado->decrement('saldo_atual', $quantidade);

            $movimentacao = $this->criarMovimentacao(
                $bloqueado, $usuario, TipoMovimentacao::Saida, $quantidade, $observacao
            );

            $this->sincronizarSaldo($livro, $bloqueado);

            return $movimentacao;
        });
    }

    /**
     * Retorna os livros com saldo abaixo ou igual ao estoque mínimo (RN6),
     * ordenados do menor para o maior saldo.
     *
     * @param  int|null $minimo Valor de referência. Se null, usa o estoque_minimo de cada livro (padrão 10).
     */
    public function listarBaixoEstoque(?int $minimo = null): Collection
    {
        return Livro::query()
            ->when(
                $minimo !== null,
                fn ($q) => $q->where('saldo_atual', '<=', $minimo),
                fn ($q) => $q->whereColumn('saldo_atual', '<=', 'estoque_minimo')
            )
            ->orderBy('saldo_atual')
            ->orderBy('titulo')
            ->get();
    }

    // =========================================================================
    // Métodos internos
    // =========================================================================

    /** RN2: quantidade deve ser positiva */
    private function validarQuantidade(int $quantidade): void
    {
        if ($quantidade <= 0) {
            throw new \InvalidArgumentException('A quantidade deve ser maior que zero.');
        }
    }

    /** Relê o livro travando a linha até o fim da transação (SELECT ... FOR UPDATE). */
    private function bloquearLivro(Livro $livro): Livro
    {
        return Livro::query()->lockForUpdate()->findOrFail($livro->getKey());
    }

    /** RN4: toda movimentação grava o autor e a data/hora da operação. */
    private function criarMovimentacao(
        Livro $livro,
        User $usuario,
        TipoMovimentacao $tipo,
        int $quantidade,
        string $observacao
    ): Movimentacao {
        return Movimentacao::create([
            'livro_id'   => $livro->id,
            'user_id'    => $usuario->id,
            'tipo'       => $tipo,
            'quantidade' => $quantidade,
            'observacao' => trim($observacao) !== '' ? trim($observacao) : null,
            'data_hora'  => now(),
        ]);
    }

    /** Mantém a instância recebida pelo chamador com o saldo atualizado. */
    private function sincronizarSaldo(Livro $original, Livro $atualizado): void
    {
        $original->setRawAttributes($atualizado->getAttributes(), sync: true);
    }
}
