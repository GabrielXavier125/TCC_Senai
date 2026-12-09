<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: adiciona o perfil 'professor' na coluna users.perfil.
 *
 * Contexto: o documento oficial (RF2) define o Coordenador como perfil de
 * GESTÃO (consulta, monitora baixo estoque e registra movimentações).
 * Até aqui o sistema usava 'coordenador' para representar os professores,
 * o que contrariava o documento. Agora existem três perfis:
 *   - almoxarife  → operação e administração
 *   - coordenador → gestão do estoque
 *   - professor   → instrutor que reserva livros da sua matéria
 *
 * Conversão dos dados: todo usuário 'coordenador' que tem matéria cadastrada
 * era, na prática, um professor — por isso ele passa a ser 'professor'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('perfil', ['almoxarife', 'coordenador', 'professor'])
                  ->nullable()
                  ->change();
        });

        DB::table('users')
            ->where('perfil', 'coordenador')
            ->whereNotNull('materia')
            ->update(['perfil' => 'professor']);
    }

    public function down(): void
    {
        // Volta os professores para 'coordenador' antes de remover o valor do enum
        DB::table('users')
            ->where('perfil', 'professor')
            ->update(['perfil' => 'coordenador']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('perfil', ['almoxarife', 'coordenador'])
                  ->nullable()
                  ->change();
        });
    }
};
