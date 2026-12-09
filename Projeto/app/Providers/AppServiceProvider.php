<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useTailwind();

        // Datas relativas em português ("há 2 dias" em vez de "2 days ago")
        Carbon::setLocale(config('app.locale'));

        $this->configurarLimitesDeLogin();
    }

    /**
     * Limite de tentativas de login (proteção contra força bruta).
     *
     * O contador é por E-MAIL + IP e separado entre web e API: assim, um
     * usuário que erra a senha não bloqueia os outros, e testar a API no
     * Postman não interfere no login da interface web.
     */
    private function configurarLimitesDeLogin(): void
    {
        $chave = fn (Request $request, string $origem) =>
            $origem . '|' . Str::lower((string) $request->input('email')) . '|' . $request->ip();

        RateLimiter::for('login-web', fn (Request $request) =>
            Limit::perMinute(5)->by($chave($request, 'web')));

        RateLimiter::for('login-api', fn (Request $request) =>
            Limit::perMinute(10)->by($chave($request, 'api')));
    }
}
