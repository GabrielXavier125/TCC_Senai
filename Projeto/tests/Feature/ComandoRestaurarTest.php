<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * "Restaurar dados de demonstração" (senaistock:restaurar).
 *
 * Usa DatabaseMigrations (e não RefreshDatabase) porque o comando executa
 * migrate:fresh, que não pode rodar dentro de uma transação.
 */
class ComandoRestaurarTest extends TestCase
{
    use DatabaseMigrations;

    public function test_restaurar_apaga_tudo_e_recria_os_dados_de_demonstracao(): void
    {
        User::factory()->count(3)->create();

        $this->artisan('senaistock:restaurar')->assertSuccessful();

        $this->assertSame(5, User::count());
        $this->assertTrue(User::where('email', 'almoxarife@senai.br')->exists());
    }
}
