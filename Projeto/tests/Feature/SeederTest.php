<?php

namespace Tests\Feature;

use App\Enums\PerfilUsuario;
use App\Enums\TipoMovimentacao;
use App\Models\Livro;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Garante que os dados de demonstração são consistentes:
 * o saldo de cada livro é exatamente Σ entradas − Σ saídas do histórico.
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_saldo_de_cada_livro_confere_com_o_historico(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(13, Livro::count());

        Livro::all()->each(function (Livro $livro) {
            $entradas = (int) $livro->movimentacoes()->where('tipo', TipoMovimentacao::Entrada)->sum('quantidade');
            $saidas   = (int) $livro->movimentacoes()->where('tipo', TipoMovimentacao::Saida)->sum('quantidade');

            $this->assertSame($entradas - $saidas, $livro->saldo_atual, "Saldo inconsistente: {$livro->titulo}");
        });

        // Demonstração dos alertas: há livros abaixo do mínimo e um zerado
        $this->assertGreaterThan(0, Livro::whereColumn('saldo_atual', '<=', 'estoque_minimo')->count());
        $this->assertSame(0, Livro::where('isbn', '978-85-352-3576-7')->value('saldo_atual'));
    }

    public function test_cria_os_tres_perfis_e_pode_ser_executado_duas_vezes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('perfil', PerfilUsuario::Almoxarife)->count());
        $this->assertSame(1, User::where('perfil', PerfilUsuario::Coordenador)->count());
        $this->assertSame(3, User::where('perfil', PerfilUsuario::Professor)->count());
        $this->assertSame(32, Livro::where('isbn', '978-85-365-0104-6')->value('saldo_atual'));
    }
}
