<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RF1 (login), RF10 (logout) e RNF1 (respostas JSON com status HTTP corretos).
 *
 * Vários testes usam $this->post()/get() SEM o cabeçalho Accept: application/json,
 * simulando o Postman/Insomnia com configuração padrão.
 */
class AutenticacaoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_com_credenciais_validas_retorna_token_e_dados_do_usuario(): void
    {
        $user = User::factory()->coordenador()->create([
            'email'    => 'gestao@senai.br',
            'password' => 'senha123',
        ]);

        $this->postJson('/api/auth/login', ['email' => 'gestao@senai.br', 'senha' => 'senha123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'usuario' => ['id', 'nome', 'email', 'perfil']])
            ->assertJsonPath('usuario.id', $user->id)
            ->assertJsonPath('usuario.perfil', 'coordenador');
    }

    public function test_login_com_senha_errada_retorna_401(): void
    {
        User::factory()->create(['email' => 'almox@senai.br', 'password' => 'senha123']);

        $this->postJson('/api/auth/login', ['email' => 'almox@senai.br', 'senha' => 'errada'])
            ->assertStatus(401)
            ->assertJsonPath('mensagem', 'Credenciais inválidas.');
    }

    public function test_erro_de_validacao_retorna_422_em_json_mesmo_sem_header_accept(): void
    {
        $this->post('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'senha'])
            ->assertJsonPath('errors.email.0', 'O campo e-mail é obrigatório.');
    }

    public function test_rota_protegida_sem_token_retorna_401_em_json_e_nao_redireciona(): void
    {
        $this->get('/api/livros')
            ->assertStatus(401)
            ->assertJsonStructure(['mensagem']);
    }

    public function test_logout_revoga_o_token(): void
    {
        User::factory()->create(['email' => 'almox@senai.br', 'password' => 'senha123']);

        $token = $this->postJson('/api/auth/login', ['email' => 'almox@senai.br', 'senha' => 'senha123'])
            ->json('token');

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('mensagem', 'Logout realizado com sucesso.');

        // Limpa o usuário em cache no guard para simular uma nova requisição
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/livros')->assertStatus(401);
    }

    public function test_login_e_limitado_a_dez_tentativas_por_minuto(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'x@senai.br', 'senha' => 'errada'])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', ['email' => 'x@senai.br', 'senha' => 'errada'])
            ->assertStatus(429)
            ->assertJsonStructure(['mensagem']);
    }

    public function test_limite_e_por_usuario_e_nao_mistura_web_com_api(): void
    {
        User::factory()->create(['email' => 'almox@senai.br', 'password' => 'senha123']);

        // Alguém erra a senha de OUTRO e-mail até ser bloqueado na API...
        for ($i = 0; $i < 11; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'outro@senai.br', 'senha' => 'errada']);
        }

        // ...mas o almoxarife continua entrando pela API e pela web
        $this->postJson('/api/auth/login', ['email' => 'almox@senai.br', 'senha' => 'senha123'])->assertOk();
        $this->post('/login', ['email' => 'almox@senai.br', 'password' => 'senha123'])->assertRedirect(route('dashboard'));
    }
}
