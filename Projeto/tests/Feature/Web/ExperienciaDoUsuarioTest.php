<?php

namespace Tests\Feature\Web;

use App\Livewire\Livros\Criar as LivroCriar;
use App\Livewire\Notificacoes\Index as NotificacoesIndex;
use App\Models\Livro;
use App\Models\User;
use App\Notifications\NovaEntradaLivro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comportamentos de interface: toasts após redirecionamento,
 * destaque das notificações novas e layout responsivo.
 */
class ExperienciaDoUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_mensagem_de_sucesso_sobrevive_ao_redirecionamento(): void
    {
        $almox = User::factory()->almoxarife()->create();

        Livewire::actingAs($almox)->test(LivroCriar::class)
            ->set('titulo', 'Livro Novo')
            ->set('isbn', '978-00-000-0099-9')
            ->set('materia', 'Redes')
            ->call('salvar')
            ->assertRedirect(route('livros.index'));

        // A mensagem foi para a sessão (flash)...
        $this->assertSame(['type' => 'success', 'message' => 'Livro cadastrado com sucesso!'], session('notify'));

        // ...e aparece na página seguinte, que é renderizada do zero pelo wire:navigate
        $this->actingAs($almox)->get('/livros')
            ->assertOk()
            ->assertSee('Livro cadastrado com sucesso!');
    }

    public function test_notificacoes_novas_aparecem_destacadas_apenas_na_primeira_visita(): void
    {
        $professor = User::factory()->professor('Redes')->create();
        $professor->notify(new NovaEntradaLivro(Livro::factory()->create(['materia' => 'Redes']), 5));

        // Primeira visita: aparece como "Nova" e é marcada como lida
        Livewire::actingAs($professor)->test(NotificacoesIndex::class)
            ->assertSee('Nova');

        $this->assertSame(0, $professor->fresh()->unreadNotifications()->count());

        // Segunda visita: já não é mais nova
        Livewire::actingAs($professor)->test(NotificacoesIndex::class)
            ->assertSee('Chegaram 5 exemplar(es)', false)
            ->assertDontSee('>Nova<', false);
    }

    public function test_paginas_de_erro_sao_em_portugues_e_oferecem_caminho_de_volta(): void
    {
        $this->actingAs(User::factory()->professor()->create());

        $this->get('/usuarios')
            ->assertForbidden()
            ->assertSee('Acesso negado')
            ->assertSee('Voltar para a tela inicial')
            ->assertSee(route('livros.index'), false);

        $this->get('/pagina-que-nao-existe')
            ->assertNotFound()
            ->assertSee('Página não encontrada');
    }

    public function test_icone_do_sistema_aparece_em_todas_as_paginas(): void
    {
        // Arquivos existem e não estão vazios (o favicon.ico antigo tinha 0 bytes)
        $this->assertStringContainsString('<svg', file_get_contents(public_path('favicon.svg')));
        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertSame("\x00\x00\x01\x00", substr($ico, 0, 4), 'favicon.ico deve ser um ícone válido');
        $this->assertFileExists(public_path('apple-touch-icon.png'));

        // Login, telas internas e páginas de erro declaram o ícone
        $this->get('/login')->assertSee('favicon.svg?v=', false);
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('favicon.svg?v=', false);
        $this->get('/pagina-que-nao-existe')->assertSee('favicon.svg?v=', false);
    }

    public function test_layout_tem_menu_para_celular(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('aria-label="Abrir menu"', false)
            ->assertSee('lg:ml-64', false);
    }
}
