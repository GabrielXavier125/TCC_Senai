<?php

namespace App\Enums;

/**
 * Enum que representa os perfis de usuário do sistema.
 *
 * Cada perfil define o nível de acesso e as ações permitidas
 * (alinhado ao RF2 do documento oficial do projeto):
 *   - Almoxarife:  operação do estoque + administração (usuários, exclusão de livros)
 *   - Coordenador: gestão — consulta, monitora baixo estoque, cadastra livros
 *                  e também registra movimentações
 *   - Professor:   instrutor — consulta os livros da sua matéria, faz reservas
 *                  e recebe notificações de chegada de livros
 *
 * O tipo "string" garante que o valor salvo no banco seja o texto
 * ('almoxarife', 'coordenador', 'professor').
 */
enum PerfilUsuario: string
{
    /** Perfil operacional — registra entradas e saídas e administra o sistema */
    case Almoxarife = 'almoxarife';

    /** Perfil de gestão — monitora o estoque e também pode registrar movimentações */
    case Coordenador = 'coordenador';

    /** Instrutor — reserva livros da sua matéria para as turmas */
    case Professor = 'professor';

    /**
     * Retorna o nome legível do perfil para exibição na interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Almoxarife  => 'Almoxarife',
            self::Coordenador => 'Coordenador',
            self::Professor   => 'Professor',
        };
    }

    /**
     * Descrição curta do que o perfil pode fazer (usada no cadastro de usuários).
     */
    public function descricao(): string
    {
        return match ($this) {
            self::Almoxarife  => 'Estoque completo e administração do sistema',
            self::Coordenador => 'Monitora o estoque, cadastra livros e registra movimentações',
            self::Professor   => 'Consulta livros da sua matéria e faz reservas',
        };
    }

    /**
     * Classes Tailwind do badge do perfil (fundo claro + texto escuro).
     */
    public function classesBadge(): string
    {
        return match ($this) {
            self::Almoxarife  => 'bg-amber-100 text-amber-800',
            self::Coordenador => 'bg-emerald-100 text-emerald-800',
            self::Professor   => 'bg-blue-100 text-blue-800',
        };
    }

    /**
     * Classe Tailwind da cor sólida do perfil (usada no avatar).
     */
    public function classeAvatar(): string
    {
        return match ($this) {
            self::Almoxarife  => 'bg-amber-500',
            self::Coordenador => 'bg-emerald-500',
            self::Professor   => 'bg-blue-500',
        };
    }

    /**
     * Valores aceitos na validação (ex.: 'in:almoxarife,coordenador,professor').
     *
     * @return array<int, string>
     */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
