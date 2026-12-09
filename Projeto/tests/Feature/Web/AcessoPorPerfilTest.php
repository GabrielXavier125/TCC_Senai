<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * RF2: cada perfil acessa apenas as telas permitidas.
 */
class AcessoPorPerfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_e_redirecionado_para_o_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('SenaiStock');
    }

    public function test_tela_inicial_depende_do_perfil(): void
    {
        $this->actingAs(User::factory()->almoxarife()->create())->get('/')->assertRedirect(route('dashboard'));
        $this->actingAs(User::factory()->coordenador()->create())->get('/')->assertRedirect(route('dashboard'));
        $this->actingAs(User::factory()->professor()->create())->get('/')->assertRedirect(route('livros.index'));
    }

    public function test_login_web_redireciona_para_a_tela_do_perfil(): void
    {
        User::factory()->professor()->create(['email' => 'prof@senai.br', 'password' => 'senha123']);

        $this->post('/login', ['email' => 'prof@senai.br', 'password' => 'senha123'])
            ->assertRedirect(route('livros.index'));
    }

    public function test_login_web_com_senha_errada_volta_com_mensagem(): void
    {
        User::factory()->create(['email' => 'almox@senai.br', 'password' => 'senha123']);

        $this->from('/login')->post('/login', ['email' => 'almox@senai.br', 'password' => 'errada'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    }

    /**
     * Matriz de permissões: [perfil, rota, status esperado]
     */
    public static function matrizDePermissoes(): array
    {
        return [
            // Almoxarife — tudo, menos as telas do professor
            ['almoxarife', '/dashboard', 200],
            ['almoxarife', '/livros', 200],
            ['almoxarife', '/livros/criar', 200],
            ['almoxarife', '/movimentacoes', 200],
            ['almoxarife', '/movimentacoes/registrar', 200],
            ['almoxarife', '/reservas', 200],
            ['almoxarife', '/usuarios', 200],
            ['almoxarife', '/reservas/nova', 403],
            ['almoxarife', '/notificacoes', 403],

            // Coordenador — gestão do estoque (RF2), sem administração de usuários
            ['coordenador', '/dashboard', 200],
            ['coordenador', '/livros', 200],
            ['coordenador', '/livros/criar', 200],
            ['coordenador', '/movimentacoes', 200],
            ['coordenador', '/movimentacoes/registrar', 200],
            ['coordenador', '/reservas', 200],
            ['coordenador', '/usuarios', 403],
            ['coordenador', '/reservas/nova', 403],

            // Professor — catálogo da matéria, reservas e notificações
            ['professor', '/livros', 200],
            ['professor', '/reservas', 200],
            ['professor', '/reservas/nova', 200],
            ['professor', '/notificacoes', 200],
            ['professor', '/dashboard', 403],
            ['professor', '/livros/criar', 403],
            ['professor', '/movimentacoes', 403],
            ['professor', '/movimentacoes/registrar', 403],
            ['professor', '/usuarios', 403],
        ];
    }

    #[DataProvider('matrizDePermissoes')]
    public function test_matriz_de_permissoes(string $perfil, string $rota, int $status): void
    {
        $user = User::factory()->{$perfil}()->create();

        $this->actingAs($user)->get($rota)->assertStatus($status);
    }
}
