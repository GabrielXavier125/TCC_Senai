<?php

namespace Tests\Feature;

use App\Models\Livro;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Comandos usados pelo "Iniciar SenaiStock.bat".
 */
class ComandosArtisanTest extends TestCase
{
    use RefreshDatabase;

    public function test_preparar_carrega_os_dados_de_demonstracao_quando_o_banco_esta_vazio(): void
    {
        $this->artisan('senaistock:preparar')->assertSuccessful();

        $this->assertSame(5, User::count());
        $this->assertSame(13, Livro::count());
    }

    public function test_preparar_nao_mexe_em_dados_existentes(): void
    {
        $user = User::factory()->create(['name' => 'Usuário criado na apresentação']);

        $this->artisan('senaistock:preparar')->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame('Usuário criado na apresentação', $user->fresh()->name);
        $this->assertSame(0, Livro::count());
    }
}
