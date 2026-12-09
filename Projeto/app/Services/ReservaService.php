<?php

namespace App\Services;

use App\Enums\StatusReserva;
use App\Models\Livro;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Serviço com as regras de negócio das reservas de livros.
 *
 * Ciclo de vida: pendente → retirada (baixa) | cancelada
 *
 * Regras:
 *   - Só reservas PENDENTES podem receber baixa ou ser canceladas.
 *   - A baixa registra uma saída no estoque (RN1: valida saldo) e muda o
 *     status na MESMA transação (RN5): ou as duas coisas acontecem, ou nenhuma.
 *   - A reserva é travada (lockForUpdate) durante a baixa/cancelamento, para
 *     que dois cliques simultâneos não gerem duas saídas da mesma reserva.
 *   - Professor só cancela as próprias reservas.
 */
class ReservaService
{
    public function __construct(private EstoqueService $estoqueService) {}

    /**
     * Cria uma solicitação com um ou mais livros (uma reserva por livro).
     *
     * @param  User                $professor  Professor que solicita
     * @param  array<int, int>     $itens      [livro_id => quantidade]
     * @param  string              $observacao Turma ou motivo
     * @return int Quantidade de reservas criadas
     *
     * @throws \DomainException se algum livro não puder ser reservado por este professor
     */
    public function criarSolicitacao(User $professor, array $itens, string $observacao): int
    {
        if ($itens === []) {
            throw new \DomainException('Selecione pelo menos um livro.');
        }

        foreach ($itens as $quantidade) {
            if ((int) $quantidade < 1) {
                throw new \DomainException('Todas as quantidades devem ser pelo menos 1.');
            }
        }

        // RN8: o professor só pode reservar livros da sua matéria
        $idsPermitidos = Livro::visivelPara($professor)
            ->whereIn('id', array_keys($itens))
            ->pluck('id')
            ->all();

        if (count($idsPermitidos) !== count($itens)) {
            throw new \DomainException('Um ou mais livros selecionados não estão disponíveis para a sua matéria.');
        }

        DB::transaction(function () use ($professor, $itens, $observacao) {
            $agora = now();

            foreach ($itens as $livroId => $quantidade) {
                Reserva::create([
                    'livro_id'     => (int) $livroId,
                    'user_id'      => $professor->id,
                    'quantidade'   => (int) $quantidade,
                    'status'       => StatusReserva::Pendente,
                    'observacao'   => $observacao,
                    'data_reserva' => $agora,
                ]);
            }
        });

        return count($itens);
    }

    /**
     * Dá baixa em uma reserva pendente: registra a saída e marca como "retirada".
     *
     * @throws \DomainException se a reserva não estiver pendente ou faltar saldo (RN1)
     */
    public function darBaixa(int $reservaId, User $responsavel): Reserva
    {
        return DB::transaction(function () use ($reservaId, $responsavel) {
            $reserva = Reserva::query()->lockForUpdate()->findOrFail($reservaId);

            $this->garantirPendente($reserva, 'receber baixa');

            $reserva->load(['livro', 'user']);

            $observacao = "Baixa de reserva #{$reserva->id} — {$reserva->user->name}";
            if ($reserva->observacao) {
                $observacao .= " — {$reserva->observacao}";
            }

            // Lança DomainException se faltar saldo → a transação inteira é desfeita
            $this->estoqueService->registrarSaida(
                livro: $reserva->livro,
                quantidade: $reserva->quantidade,
                usuario: $responsavel,
                observacao: $observacao,
            );

            $reserva->update([
                'status'        => StatusReserva::Retirada,
                'data_retirada' => now(),
            ]);

            return $reserva;
        });
    }

    /**
     * Cancela uma reserva pendente.
     * Professor só encontra (e cancela) as próprias reservas; a gestão cancela qualquer uma.
     *
     * @throws \DomainException se a reserva não estiver pendente
     */
    public function cancelar(int $reservaId, User $usuario): Reserva
    {
        return DB::transaction(function () use ($reservaId, $usuario) {
            $reserva = Reserva::query()
                ->when($usuario->isProfessor(), fn ($q) => $q->where('user_id', $usuario->id))
                ->lockForUpdate()
                ->findOrFail($reservaId);

            $this->garantirPendente($reserva, 'ser cancelada');

            $reserva->update(['status' => StatusReserva::Cancelada]);

            return $reserva;
        });
    }

    private function garantirPendente(Reserva $reserva, string $acao): void
    {
        if (! $reserva->isPendente()) {
            $status = mb_strtolower($reserva->status->label());

            throw new \DomainException("Esta reserva já está {$status} e não pode {$acao}.");
        }
    }
}
