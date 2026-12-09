<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: reforça a integridade da tabela 'livros' (RN1 / RNF4).
 *
 *   - saldo_atual e estoque_minimo passam a ser UNSIGNED: o próprio banco
 *     recusa saldo negativo, mesmo que alguma regra da aplicação falhe.
 *   - materia passa de 188 para 180 caracteres (o tamanho 188 era um erro
 *     de digitação; a validação e a tabela users usam 180).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livros', function (Blueprint $table) {
            $table->unsignedInteger('saldo_atual')->default(0)->change();
            $table->unsignedInteger('estoque_minimo')->default(10)->change();
            $table->string('materia', 180)->change();
        });
    }

    public function down(): void
    {
        Schema::table('livros', function (Blueprint $table) {
            $table->integer('saldo_atual')->default(0)->change();
            $table->integer('estoque_minimo')->default(10)->change();
            $table->string('materia', 188)->change();
        });
    }
};
