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
 * Edição de usuário (exclusivo do Almoxarife — rota role:almoxarife).
 */
#[Layout('layouts.app')]
#[Title('Editar Usuário')]
class Editar extends Component
{
    use ExibeToasts;

    public User    $usuario;
    public string  $name                  = '';
    public string  $email                 = '';
    public string  $perfil                = '';
    public ?string $materia               = null;
    public string  $password              = '';
    public string  $password_confirmation = '';

    public function mount(User $usuario): void
    {
        $this->usuario = $usuario;
        $this->name    = $usuario->name;
        $this->email   = $usuario->email;
        $this->perfil  = $usuario->perfil?->value ?? '';
        $this->materia = $usuario->materia;
    }

    /** O almoxarife não pode alterar o próprio perfil (evita perder o acesso por engano). */
    public function editandoASiMesmo(): bool
    {
        return $this->usuario->id === auth()->id();
    }

    protected function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->usuario->id)],
            'perfil'   => ['required', Rule::in(PerfilUsuario::valores())],
            'materia'  => ['nullable', 'required_if:perfil,professor', 'string', 'max:180'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required'       => 'O nome é obrigatório.',
            'email.required'      => 'O e-mail é obrigatório.',
            'email.email'         => 'Informe um e-mail válido.',
            'email.unique'        => 'Este e-mail já está em uso por outro usuário.',
            'perfil.required'     => 'Selecione o perfil do usuário.',
            'perfil.in'           => 'Perfil inválido.',
            'materia.required_if' => 'Informe a matéria do professor.',
            'password.min'        => 'A nova senha deve ter pelo menos 6 caracteres.',
            'password.confirmed'  => 'A confirmação de senha não confere.',
        ];
    }

    public function salvar(): void
    {
        abort_unless(auth()->user()->isAlmoxarife(), 403);

        // Validação no servidor (o campo fica oculto na tela, mas o valor
        // poderia ser alterado pelo navegador): o próprio perfil é mantido.
        if ($this->editandoASiMesmo()) {
            $this->perfil = $this->usuario->perfil->value;
        }

        $this->validate();

        $perfil = PerfilUsuario::from($this->perfil);

        $dados = [
            'name'    => $this->name,
            'email'   => $this->email,
            'perfil'  => $perfil,
            'materia' => $perfil === PerfilUsuario::Professor ? $this->materia : null,
        ];

        if ($this->password !== '') {
            $dados['password'] = $this->password; // o cast 'hashed' do model gera o hash bcrypt
        }

        $this->usuario->update($dados);

        $this->redirecionarComToast(route('usuarios.index'), 'success', 'Usuário atualizado com sucesso!');
    }

    public function render()
    {
        $materias = Livro::select('materia')->distinct()->orderBy('materia')->pluck('materia');

        return view('livewire.usuarios.editar', [
            'materias' => $materias,
            'perfis'   => PerfilUsuario::cases(),
        ]);
    }
}
