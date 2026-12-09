<?php

namespace App\Livewire\Usuarios;

use App\Enums\PerfilUsuario;
use App\Models\Livro;
use App\Models\User;
use Illuminate\Validation\Rule;
use App\Livewire\Concerns\ExibeToasts;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Cadastro de usuário (exclusivo do Almoxarife — rota role:almoxarife).
 */
#[Layout('layouts.app')]
#[Title('Novo Usuário')]
class Criar extends Component
{
    use ExibeToasts;

    public string  $name                  = '';
    public string  $email                 = '';
    public string  $password              = '';
    public string  $password_confirmation = '';
    public string  $perfil                = '';
    public ?string $materia               = null;

    protected function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'perfil'   => ['required', Rule::in(PerfilUsuario::valores())],
            'materia'  => ['nullable', 'required_if:perfil,professor', 'string', 'max:180'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required'       => 'O nome é obrigatório.',
            'email.required'      => 'O e-mail é obrigatório.',
            'email.email'         => 'Informe um e-mail válido.',
            'email.unique'        => 'Este e-mail já está cadastrado.',
            'password.required'   => 'A senha é obrigatória.',
            'password.min'        => 'A senha deve ter pelo menos 6 caracteres.',
            'password.confirmed'  => 'A confirmação de senha não confere.',
            'perfil.required'     => 'Selecione o perfil do usuário.',
            'perfil.in'           => 'Perfil inválido.',
            'materia.required_if' => 'Informe a matéria do professor.',
        ];
    }

    public function salvar(): void
    {
        abort_unless(auth()->user()->isAlmoxarife(), 403);

        $this->validate();

        $perfil = PerfilUsuario::from($this->perfil);

        User::create([
            'name'     => $this->name,
            'email'    => $this->email,
            'password' => $this->password, // o cast 'hashed' do model gera o hash bcrypt
            'perfil'   => $perfil,
            'materia'  => $perfil === PerfilUsuario::Professor ? $this->materia : null,
        ]);

        $this->redirecionarComToast(route('usuarios.index'), 'success', 'Usuário criado com sucesso!');
    }

    public function render()
    {
        // Matérias existentes para autocomplete
        $materias = Livro::select('materia')->distinct()->orderBy('materia')->pluck('materia');

        return view('livewire.usuarios.criar', [
            'materias' => $materias,
            'perfis'   => PerfilUsuario::cases(),
        ]);
    }
}
