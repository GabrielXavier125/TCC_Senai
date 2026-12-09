<?php

namespace App\Livewire\Concerns;

/**
 * Mensagens rápidas (toasts) nos componentes Livewire.
 *
 * - toast(): mostra a mensagem na página atual (evento "notify").
 * - redirecionarComToast(): redireciona e mostra a mensagem na PRÓXIMA página.
 *
 * Por que dois métodos? Com wire:navigate o Livewire substitui o <body>
 * inteiro ao trocar de página, e um toast disparado antes do redirecionamento
 * seria destruído junto com a página antiga. Por isso, antes de redirecionar,
 * a mensagem vai para a sessão (flash) e o layout a exibe ao carregar.
 */
trait ExibeToasts
{
    /** Tipos aceitos: success, error, warning, info */
    protected function toast(string $tipo, string $mensagem): void
    {
        $this->dispatch('notify', type: $tipo, message: $mensagem);
    }

    protected function redirecionarComToast(string $url, string $tipo, string $mensagem): void
    {
        session()->flash('notify', ['type' => $tipo, 'message' => $mensagem]);

        $this->redirect($url, navigate: true);
    }
}
