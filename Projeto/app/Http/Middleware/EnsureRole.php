<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware "role": libera a rota apenas para os perfis informados.
 *
 * Uso nas rotas (um ou mais perfis separados por vírgula):
 *   ->middleware('role:almoxarife')
 *   ->middleware('role:almoxarife,coordenador')
 *
 * Nega por padrão: se o perfil do usuário não estiver na lista
 * (ou se o nome do perfil na rota estiver digitado errado), retorna 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->temPerfil(...$perfis)) {
            abort(403, 'Seu perfil não tem permissão para acessar este recurso.');
        }

        return $next($request);
    }
}
