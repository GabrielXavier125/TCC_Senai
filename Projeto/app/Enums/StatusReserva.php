<?php

namespace App\Enums;

/**
 * Enum que representa os estados possíveis de uma reserva de livro.
 *
 * Ciclo de vida da reserva:
 *   Pendente → professor fez a reserva, aguardando retirada
 *   Retirada → almoxarife deu baixa, livros foram entregues
 *   Cancelada → reserva cancelada antes da retirada
 */
enum StatusReserva: string
{
    /** Reserva criada, aguardando retirada pelo professor */
    case Pendente = 'pendente';

    /** Reserva concluída — almoxarife registrou a entrega */
    case Retirada = 'retirada';

    /** Reserva cancelada antes da retirada */
    case Cancelada = 'cancelada';

    /**
     * Retorna o nome legível do status para exibição na interface.
     */
    public function label(): string
    {
        return match($this) {
            self::Pendente  => 'Pendente',
            self::Retirada  => 'Retirada',
            self::Cancelada => 'Cancelada',
        };
    }

    /**
     * Classes Tailwind do badge do status (fundo claro + texto escuro).
     */
    public function classesBadge(): string
    {
        return match($this) {
            self::Pendente  => 'bg-yellow-100 text-yellow-700',
            self::Retirada  => 'bg-green-100 text-green-700',
            self::Cancelada => 'bg-gray-100 text-gray-500',
        };
    }
}
