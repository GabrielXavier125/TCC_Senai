{{--
    Ícone do sistema (livro aberto) — usado no layout, no login e nas páginas de erro.
    O "?v=" muda sempre que o arquivo muda, para o navegador não mostrar um ícone antigo do cache.
--}}
@php
    $versaoIcone = fn (string $arquivo) => file_exists(public_path($arquivo)) ? filemtime(public_path($arquivo)) : 1;
@endphp
<link rel="icon" href="{{ asset('favicon.svg') }}?v={{ $versaoIcone('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}?v={{ $versaoIcone('favicon.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v={{ $versaoIcone('apple-touch-icon.png') }}">
<meta name="theme-color" content="#111827">
