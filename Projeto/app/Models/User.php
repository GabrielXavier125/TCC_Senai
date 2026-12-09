<?php

namespace App\Models;

use App\Enums\PerfilUsuario;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Usuário do sistema (Almoxarife, Coordenador ou Professor).
 *
 * @property int                $id
 * @property string             $name
 * @property string             $email
 * @property PerfilUsuario|null $perfil
 * @property string|null        $materia  Matéria lecionada (somente professores)
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'perfil',
        'materia',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'perfil'            => PerfilUsuario::class,
        ];
    }

    // =========================================================================
    // Relacionamentos
    // =========================================================================

    /** Movimentações registradas por este usuário (RN4). */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(Movimentacao::class);
    }

    /** Reservas feitas por este usuário (professores). */
    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    // =========================================================================
    // Perfis e permissões (RF2)
    // =========================================================================

    public function isAlmoxarife(): bool
    {
        return $this->perfil === PerfilUsuario::Almoxarife;
    }

    public function isCoordenador(): bool
    {
        return $this->perfil === PerfilUsuario::Coordenador;
    }

    public function isProfessor(): bool
    {
        return $this->perfil === PerfilUsuario::Professor;
    }

    /**
     * Verifica se o usuário possui um dos perfis informados.
     * Aceita o enum ou o valor em texto: temPerfil('almoxarife', PerfilUsuario::Coordenador)
     */
    public function temPerfil(PerfilUsuario|string ...$perfis): bool
    {
        if ($this->perfil === null) {
            return false;
        }

        foreach ($perfis as $perfil) {
            $valor = $perfil instanceof PerfilUsuario ? $perfil->value : $perfil;

            if ($this->perfil->value === $valor) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gestão de estoque: cadastrar/editar livros, registrar entradas e saídas,
     * ver o histórico, monitorar baixo estoque e dar baixa em reservas.
     * Permitido para Almoxarife e Coordenador (RF2 do documento oficial).
     */
    public function podeGerenciarEstoque(): bool
    {
        return $this->temPerfil(PerfilUsuario::Almoxarife, PerfilUsuario::Coordenador);
    }

    /**
     * Rota inicial após o login (e ao acessar "/").
     * Professores não têm dashboard — caem direto no catálogo de livros.
     */
    public function rotaInicial(): string
    {
        return $this->podeGerenciarEstoque()
            ? route('dashboard')
            : route('livros.index');
    }
}
