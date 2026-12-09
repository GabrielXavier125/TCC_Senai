<?php

namespace Database\Seeders;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder principal — orquestra todos os seeders do projeto.
 *
 * Ordem de execução (importante — respeitar dependências):
 *   1. Usuários       → criados aqui diretamente
 *   2. Livros         → LivroSeeder (catálogo, saldo começa em 0)
 *   3. Movimentações  → MovimentacaoSeeder (histórico; o saldo é calculado a partir dele)
 *
 * Para popular o banco: php artisan db:seed
 * Para resetar e repopular: php artisan migrate:fresh --seed
 *
 * Credenciais de acesso (apenas para desenvolvimento — senha "senha123"):
 *   almoxarife@senai.br    → Almoxarife
 *   coordenacao@senai.br   → Coordenador
 *   coordenador@senai.br   → Professor (Programação) — e-mail mantido das versões anteriores
 *   prof.redes@senai.br    → Professor (Redes)
 *   prof.eletro@senai.br   → Professor (Eletrotécnica)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            // Almoxarife — operação do estoque e administração do sistema
            ['email' => 'almoxarife@senai.br',  'name' => 'Carlos Almoxarife',   'perfil' => PerfilUsuario::Almoxarife,  'materia' => null],

            // Coordenador — gestão: monitora o estoque e também registra movimentações (RF2)
            ['email' => 'coordenacao@senai.br', 'name' => 'Juliana Coordenadora', 'perfil' => PerfilUsuario::Coordenador, 'materia' => null],

            // Professores — cada um responsável por uma matéria
            ['email' => 'coordenador@senai.br', 'name' => 'Prof. Ana Silva',     'perfil' => PerfilUsuario::Professor,   'materia' => 'Programação'],
            ['email' => 'prof.redes@senai.br',  'name' => 'Prof. Carlos Redes',  'perfil' => PerfilUsuario::Professor,   'materia' => 'Redes'],
            ['email' => 'prof.eletro@senai.br', 'name' => 'Prof. Marcos Eletro', 'perfil' => PerfilUsuario::Professor,   'materia' => 'Eletrotécnica'],
        ];

        foreach ($usuarios as $dados) {
            User::updateOrCreate(
                ['email' => $dados['email']],
                [
                    'name'     => $dados['name'],
                    'password' => 'senha123', // o cast 'hashed' do model gera o hash bcrypt
                    'perfil'   => $dados['perfil'],
                    'materia'  => $dados['materia'],
                ]
            );
        }

        $this->call(LivroSeeder::class);
        $this->call(MovimentacaoSeeder::class);
    }
}
