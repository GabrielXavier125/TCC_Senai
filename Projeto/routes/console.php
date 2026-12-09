<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Comandos do SenaiStock (usados pelo "Iniciar SenaiStock.bat")
|--------------------------------------------------------------------------
*/

// Aplica as migrations pendentes (criando o banco se ele não existir) e,
// SOMENTE se ainda não houver usuários, carrega os dados de demonstração.
// Pode ser executado toda vez que o sistema é iniciado: não apaga nada.
Artisan::command('senaistock:preparar', function () {
    $this->call('migrate', ['--force' => true]);

    if (User::query()->doesntExist()) {
        $this->info('Banco vazio: carregando os dados de demonstração...');
        $this->call('db:seed', ['--force' => true]);
    } else {
        $this->info('Banco pronto (os dados existentes foram mantidos).');
    }
})->purpose('Prepara o banco: migrations + dados de demonstração na primeira vez');

// Apaga TODOS os dados e recria o banco com os dados de demonstração.
Artisan::command('senaistock:restaurar', function () {
    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    $this->info('Dados de demonstração restaurados.');
})->purpose('Apaga tudo e recria os dados de demonstração');
