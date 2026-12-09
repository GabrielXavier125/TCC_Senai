<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // RNF1: toda rota /api/* responde SEMPRE em JSON, mesmo que o cliente
        // (Postman/Insomnia) não envie o cabeçalho "Accept: application/json".
        // Sem isso, um erro de validação virava redirect 302 e a falta de
        // token redirecionava para a tela de login (HTML) em vez de 401.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // 401 — token ausente, inválido ou revogado (RF1 / RF10)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'mensagem' => 'Não autenticado. Envie um token válido no cabeçalho Authorization: Bearer {token}.',
                ], 401);
            }
        });

        // 403 / 404 / 405 / 429 — mensagens padronizadas em português
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->getStatusCode();

            $mensagem = match ($status) {
                403 => in_array($e->getMessage(), ['', 'This action is unauthorized.'], true)
                    ? 'Seu perfil não tem permissão para executar esta ação.'
                    : $e->getMessage(),
                404 => 'Recurso não encontrado.',
                405 => 'Método HTTP não permitido para esta rota.',
                429 => 'Muitas tentativas. Aguarde um minuto e tente novamente.',
                default => $e->getMessage() ?: 'Erro ao processar a requisição.',
            };

            return response()->json(['mensagem' => $mensagem], $status, $e->getHeaders());
        });
    })->create();
