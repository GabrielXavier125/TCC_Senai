<?php

namespace Database\Factories;

use App\Models\Livro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fábrica de livros para os testes.
 *
 * Uso:
 *   Livro::factory()->create()                         // saldo 0
 *   Livro::factory()->comSaldo(20)->create()
 *   Livro::factory()->create(['materia' => 'Redes'])
 *
 * @extends Factory<Livro>
 */
class LivroFactory extends Factory
{
    protected $model = Livro::class;

    public function definition(): array
    {
        return [
            'titulo'         => fake()->unique()->sentence(3),
            'isbn'           => fake()->unique()->isbn13(),
            'materia'        => 'Programação',
            'saldo_atual'    => 0,
            'estoque_minimo' => 10,
        ];
    }

    public function comSaldo(int $saldo): static
    {
        return $this->state(fn () => ['saldo_atual' => $saldo]);
    }
}
