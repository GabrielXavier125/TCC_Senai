<?php

namespace App\Enums;

/**
 * Enum que representa os tipos de movimentação de estoque.
 *
 * ENTRADA: livros chegaram ao almoxarifado (abastecimento)
 * SAIDA:   livros foram retirados para turmas (baixa manual)
 *
 * O valor string é o que fica salvo na coluna 'tipo' do banco.
 */
enum TipoMovimentacao: string
{
    /** Chegada de livros — aumenta o saldo */
    case Entrada = 'entrada';

    /** Retirada de livros — diminui o saldo */
    case Saida = 'saida';

    /**
     * Nome legível para exibição na interface.
     */
    public function label(): string
    {
        return match($this) {
            self::Entrada => 'Entrada',
            self::Saida   => 'Saída',
        };
    }

    /**
     * Classes Tailwind do badge: verde para entrada, vermelho para saída.
     */
    public function classesBadge(): string
    {
        return match($this) {
            self::Entrada => 'bg-green-100 text-green-700',
            self::Saida   => 'bg-red-100 text-red-700',
        };
    }
}
