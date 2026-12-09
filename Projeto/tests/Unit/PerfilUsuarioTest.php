<?php

namespace Tests\Unit;

use App\Enums\PerfilUsuario;
use App\Models\User;
use PHPUnit\Framework\TestCase;

/**
 * Regras de perfil do model User (sem banco de dados).
 */
class PerfilUsuarioTest extends TestCase
{
    private function usuario(?PerfilUsuario $perfil): User
    {
        $user = new User();
        $user->perfil = $perfil;

        return $user;
    }

    public function test_gestao_do_estoque_e_permitida_para_almoxarife_e_coordenador(): void
    {
        $this->assertTrue($this->usuario(PerfilUsuario::Almoxarife)->podeGerenciarEstoque());
        $this->assertTrue($this->usuario(PerfilUsuario::Coordenador)->podeGerenciarEstoque());
        $this->assertFalse($this->usuario(PerfilUsuario::Professor)->podeGerenciarEstoque());
    }

    public function test_tem_perfil_aceita_enum_ou_texto(): void
    {
        $user = $this->usuario(PerfilUsuario::Coordenador);

        $this->assertTrue($user->temPerfil('almoxarife', 'coordenador'));
        $this->assertTrue($user->temPerfil(PerfilUsuario::Coordenador));
        $this->assertFalse($user->temPerfil('professor'));
    }

    public function test_usuario_sem_perfil_nao_tem_nenhuma_permissao(): void
    {
        $user = $this->usuario(null);

        $this->assertFalse($user->temPerfil('almoxarife', 'coordenador', 'professor'));
        $this->assertFalse($user->podeGerenciarEstoque());
    }

    public function test_perfil_digitado_errado_na_rota_nega_o_acesso(): void
    {
        $this->assertFalse($this->usuario(PerfilUsuario::Almoxarife)->temPerfil('almoxarif'));
    }

    public function test_valores_do_enum(): void
    {
        $this->assertSame(['almoxarife', 'coordenador', 'professor'], PerfilUsuario::valores());
    }
}
