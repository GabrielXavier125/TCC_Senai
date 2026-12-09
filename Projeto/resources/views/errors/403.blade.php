@include('errors.pagina', [
    'codigo'   => 403,
    'titulo'   => 'Acesso negado',
    'mensagem' => ($exception?->getMessage() && $exception->getMessage() !== 'This action is unauthorized.')
        ? $exception->getMessage()
        : 'Seu perfil não tem permissão para acessar esta página.',
])
