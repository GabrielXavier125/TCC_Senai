<?php

namespace Tests\Feature;

use App\Models\Livro;
use App\Models\Movimentacao;
use App\Models\User;
use App\Services\EstoqueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regras de negócio centrais do EstoqueService (RN1, RN2, RN4, RN5).
 */
class EstoqueServiceTest extends TestCase
{
    use RefreshDatabase;

    private EstoqueService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(EstoqueService::class);
    }

    public function test_saida_valida_o_saldo_atual_do_banco_e_nao_o_de_uma_copia_desatualizada(): void
    {
        $user  = User::factory()->create();
        $livro = Livro::factory()->comSaldo(10)->create();

        // Duas telas abertas ao mesmo tempo, cada uma com a sua cópia do livro (saldo 10)
        $copiaTela1 = Livro::find($livro->id);
        $copiaTela2 = Livro::find($livro->id);

        $this->service->registrarSaida($copiaTela1, 8, $user, 'Turma A');

        // A segunda tela ainda "acha" que há 10, mas o banco só tem 2 → deve bloquear (RN1)
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Saldo atual: 2 | Solicitado: 8');

        try {
            $this->service->registrarSaida($copiaTela2, 8, $user, 'Turma B');
        } finally {
            $this->assertSame(2, $livro->fresh()->saldo_atual);
            $this->assertSame(1, Movimentacao::count());
        }
    }

    public function test_a_instancia_recebida_fica_com_o_saldo_atualizado(): void
    {
        $livro = Livro::factory()->comSaldo(10)->create();

        $this->service->registrarEntrada($livro, 5, User::factory()->create());

        $this->assertSame(15, $livro->saldo_atual);
    }

    public function test_quantidade_invalida_e_rejeitada_pelo_servico(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->registrarEntrada(Livro::factory()->create(), 0, User::factory()->create());
    }

    public function test_observacao_vazia_e_gravada_como_nula(): void
    {
        $livro = Livro::factory()->create();

        $mov = $this->service->registrarEntrada($livro, 1, User::factory()->create(), '   ');

        $this->assertNull($mov->observacao);
    }
}
