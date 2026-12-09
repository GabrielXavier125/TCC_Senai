{{--
    Página de erro padrão do SenaiStock (usada por 403, 404, 419, 429 e 500).
    Parâmetros: $codigo, $titulo, $mensagem
    Não depende de banco de dados nem de Livewire, para funcionar mesmo em erro 500.
--}}
@php
    $usuario = auth()->check() ? auth()->user() : null;
    $destino = $usuario ? $usuario->rotaInicial() : route('login');
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $codigo }} — {{ $titulo }} — SenaiStock</title>
    @include('partials.favicon')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="h-full bg-gray-100 flex items-center justify-center p-4 font-sans">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-gray-200 p-8 text-center">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-amber-500 mb-5">
            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
        </div>

        <p class="text-5xl font-bold text-gray-900 tracking-tight">{{ $codigo }}</p>
        <h1 class="mt-2 text-lg font-semibold text-gray-800">{{ $titulo }}</h1>
        <p class="mt-2 text-sm text-gray-500">{{ $mensagem }}</p>

        <a href="{{ $destino }}"
           class="inline-flex items-center justify-center gap-2 mt-6 px-5 py-2.5 rounded-lg text-sm font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors">
            {{ $usuario ? 'Voltar para a tela inicial' : 'Ir para o login' }}
        </a>

        <p class="mt-6 text-xs text-gray-400">SENAI Limeira &mdash; SenaiStock</p>
    </div>
</body>
</html>
