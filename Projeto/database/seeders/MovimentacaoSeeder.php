<?php

namespace Database\Seeders;

use App\Enums\TipoMovimentacao;
use App\Models\Livro;
use App\Models\Movimentacao;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder de movimentações de estoque para demonstração.
 *
 * Gera um histórico realista dos últimos 30 dias e, no final, CALCULA o
 * saldo de cada livro a partir desse histórico:
 *
 *     saldo_atual = soma das entradas − soma das saídas
 *
 * Assim o saldo exibido sempre confere com a auditoria (RN4). As movimentações
 * são gravadas diretamente (e não pelo EstoqueService) apenas para poder
 * definir datas no passado — o EstoqueService sempre usa now().
 *
 * Cada livro começa com uma entrada de "inventário inicial" (estoque que já
 * existia antes do sistema), seguida das remessas e das retiradas por turma.
 * Os valores foram escolhidos para que alguns livros fiquem abaixo do mínimo
 * e um fique zerado, para demonstrar os alertas (RF8).
 *
 * ATENÇÃO: execute após o DatabaseSeeder (usuários) e o LivroSeeder.
 */
class MovimentacaoSeeder extends Seeder
{
    /**
     * Histórico por ISBN: [tipo, quantidade, dias atrás, quem registrou, observação]
     * 'A' = almoxarife, 'C' = coordenador (o RF2 permite que ambos registrem).
     */
    private const HISTORICO = [
        // Algoritmos e Lógica de Programação → saldo final 32
        '978-85-365-0104-6' => [
            ['entrada', 20, 30, 'A', 'Inventário inicial'],
            ['entrada', 20, 28, 'A', 'NF 4521 — Editora Érica'],
            ['saida',    8, 22, 'A', 'Turma DS-01 — Desenvolvimento de Sistemas 2026'],
        ],
        // PHP e MySQL — Desenvolvimento Web → saldo final 8 (abaixo do mínimo)
        '978-85-7522-418-6' => [
            ['entrada', 14, 30, 'A', 'Inventário inicial'],
            ['saida',    6, 12, 'A', 'Turma DS-02 — Programação Web 2026'],
        ],
        // Banco de Dados: Projeto e Implementação → saldo final 15
        '978-85-02-06394-4' => [
            ['entrada', 20, 30, 'A', 'Inventário inicial'],
            ['saida',    5, 18, 'A', 'Turma DS-01 — Banco de Dados 2026'],
        ],
        // Redes de Computadores → saldo final 0 (zerado)
        '978-85-352-3576-7' => [
            ['entrada', 10, 30, 'A', 'Inventário inicial'],
            ['entrada', 15, 25, 'A', 'NF 4598 — Editora Campus'],
            ['saida',   25,  6, 'A', 'Turma RD-01 — Redes de Computadores 2026'],
        ],
        // Sistemas Operacionais → saldo final 20
        '978-85-365-0155-8' => [
            ['entrada', 26, 30, 'A', 'Inventário inicial'],
            ['saida',    6,  3, 'A', 'Turma DS-02 — Sistemas Operacionais 2026'],
        ],
        // Instalações Elétricas Residenciais → saldo final 25
        '978-85-7194-883-9' => [
            ['entrada', 22, 30, 'A', 'Inventário inicial'],
            ['entrada', 10, 20, 'A', 'NF 4632 — Editora LTC'],
            ['saida',    7, 14, 'A', 'Turma EL-01 — Eletrotécnica 2026'],
        ],
        // Automação Industrial: CLP e SCADA → saldo final 5 (abaixo do mínimo)
        '978-85-7608-391-7' => [
            ['entrada', 10, 30, 'A', 'Inventário inicial'],
            ['saida',    5,  1, 'A', 'Turma AU-01 — Automação Industrial 2026'],
        ],
        // Eletricidade Básica → saldo final 18
        '978-85-216-1632-2' => [
            ['entrada', 18, 30, 'A', 'Inventário inicial'],
        ],
        // Gestão de Pessoas nas Organizações → saldo final 40
        '978-85-02-07654-8' => [
            ['entrada', 25, 30, 'A', 'Inventário inicial'],
            ['entrada', 25, 15, 'A', 'NF 4701 — Editora Saraiva'],
            ['saida',   10, 10, 'C', 'Turma ADM-01 — Administração 2026'],
        ],
        // Contabilidade Geral → saldo final 12 (abaixo do mínimo de 15)
        '978-85-224-5765-3' => [
            ['entrada', 12, 30, 'A', 'Inventário inicial'],
        ],
        // Marketing e Vendas → saldo final 9 (abaixo do mínimo)
        '978-85-02-09156-5' => [
            ['entrada',  9, 30, 'A', 'Inventário inicial'],
        ],
        // NR-10: Segurança em Instalações Elétricas → saldo final 30
        '978-85-7842-111-3' => [
            ['entrada', 30, 30, 'A', 'Inventário inicial'],
            ['entrada', 12, 10, 'C', 'NF 4755 — Editora Senac'],
            ['saida',   12,  5, 'A', 'Turma ST-01 — Segurança do Trabalho 2026'],
        ],
        // CIPA: Prevenção de Acidentes no Trabalho → saldo final 22
        '978-85-7842-222-6' => [
            ['entrada', 22, 30, 'A', 'Inventário inicial'],
        ],
    ];

    public function run(): void
    {
        // Pula se já há movimentações (evita duplicar o histórico)
        if (Movimentacao::exists()) {
            $this->command?->info('Movimentações já existem — seeder ignorado.');
            return;
        }

        $responsaveis = [
            'A' => User::where('email', 'almoxarife@senai.br')->first(),
            'C' => User::where('email', 'coordenacao@senai.br')->first(),
        ];

        if (in_array(null, $responsaveis, true)) {
            $this->command?->warn('Usuários não encontrados. Execute o DatabaseSeeder primeiro.');
            return;
        }

        DB::transaction(function () use ($responsaveis) {
            foreach (self::HISTORICO as $isbn => $eventos) {
                $livro = Livro::where('isbn', $isbn)->first();

                if (! $livro) {
                    continue;
                }

                foreach ($eventos as [$tipo, $quantidade, $diasAtras, $quem, $observacao]) {
                    Movimentacao::create([
                        'livro_id'   => $livro->id,
                        'user_id'    => $responsaveis[$quem]->id,
                        'tipo'       => TipoMovimentacao::from($tipo),
                        'quantidade' => $quantidade,
                        'observacao' => $observacao,
                        'data_hora'  => now()->subDays($diasAtras)->setTime(9 + ($diasAtras % 8), 15),
                    ]);
                }
            }

            $this->recalcularSaldos();
        });
    }

    /**
     * saldo_atual = Σ entradas − Σ saídas, para TODOS os livros.
     * Livros sem histórico ficam com saldo 0.
     */
    private function recalcularSaldos(): void
    {
        Livro::query()->each(function (Livro $livro) {
            $entradas = $livro->movimentacoes()->where('tipo', TipoMovimentacao::Entrada)->sum('quantidade');
            $saidas   = $livro->movimentacoes()->where('tipo', TipoMovimentacao::Saida)->sum('quantidade');

            $livro->forceFill(['saldo_atual' => max(0, (int) $entradas - (int) $saidas)])->save();
        });
    }
}
