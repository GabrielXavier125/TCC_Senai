<?php

namespace Database\Factories;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fábrica de usuários para os testes.
 *
 * Uso:
 *   User::factory()->create()                  // almoxarife (padrão)
 *   User::factory()->coordenador()->create()
 *   User::factory()->professor('Redes')->create()
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => static::$password ??= Hash::make('password'),
            'remember_token'    => Str::random(10),
            'perfil'            => PerfilUsuario::Almoxarife,
            'materia'           => null,
        ];
    }

    public function almoxarife(): static
    {
        return $this->state(fn () => ['perfil' => PerfilUsuario::Almoxarife, 'materia' => null]);
    }

    public function coordenador(): static
    {
        return $this->state(fn () => ['perfil' => PerfilUsuario::Coordenador, 'materia' => null]);
    }

    public function professor(string $materia = 'Programação'): static
    {
        return $this->state(fn () => ['perfil' => PerfilUsuario::Professor, 'materia' => $materia]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
