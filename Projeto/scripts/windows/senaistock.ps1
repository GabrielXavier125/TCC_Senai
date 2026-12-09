#Requires -Version 5.1
<#
.SYNOPSIS
    Inicia, para ou restaura o SenaiStock sem abrir o Laragon e sem digitar comandos.

.DESCRIPTION
    Usado pelos arquivos .bat (clique duplo):
      Iniciar SenaiStock.bat                -> -Acao Iniciar
      Parar SenaiStock.bat                  -> -Acao Parar
      Restaurar dados de demonstracao.bat   -> -Acao Restaurar

    Na primeira execução o script prepara tudo sozinho:
      dependências PHP (composer), arquivo .env, banco de dados, CSS/JS e dados de demonstração.

    Usa os programas que já vêm dentro do Laragon (PHP, MySQL, Node, Composer), sem abrir o Laragon.
    O MySQL deste modo roda na porta 3307 com os dados em %LOCALAPPDATA%\SenaiStock,
    separado do MySQL do Laragon (porta 3306). Se não houver MySQL disponível, usa SQLite.
#>
[Diagnostics.CodeAnalysis.SuppressMessageAttribute('PSUseApprovedVerbs', '', Justification = 'Nomes das funções em português para facilitar a leitura pela equipe')]
param(
    [ValidateSet('Iniciar', 'Parar', 'Restaurar', 'Atalho', 'Testes')]
    [string]$Acao = 'Iniciar',

    # Uso automatizado: inicia, confere se responde e encerra.
    [switch]$Teste,

    [switch]$NaoAbrirNavegador,

    [ValidateSet('auto', 'mysql', 'sqlite')]
    [string]$Banco = 'auto',

    [string]$PastaDados = (Join-Path $env:LOCALAPPDATA 'SenaiStock')
)

$ErrorActionPreference = 'Continue'
$ProgressPreference    = 'SilentlyContinue'
try { [Console]::OutputEncoding = [System.Text.Encoding]::UTF8 } catch {}

$Projeto      = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$PortaMysql   = 3307
$PastaMysql   = Join-Path $PastaDados 'mysql'
$PastaLogs    = Join-Path $PastaDados 'logs'
$ArquivoPids  = Join-Path $PastaDados 'processos.json'
$UsuarioBanco = 'senaistock'
$SenhaBanco   = 'senaistock'

# ============================================================================
# Mensagens
# ============================================================================

function Titulo {
    Clear-Host
    Write-Host ''
    Write-Host '  ==========================================================' -ForegroundColor DarkYellow
    Write-Host '     SenaiStock - Controle de Estoque de Livros Didaticos' -ForegroundColor Yellow
    Write-Host '     SENAI Limeira' -ForegroundColor DarkGray
    Write-Host '  ==========================================================' -ForegroundColor DarkYellow
    Write-Host ''
}
function Passo([string]$texto) { Write-Host "  > $texto" -ForegroundColor Cyan }
function Ok([string]$texto)    { Write-Host "    $texto" -ForegroundColor Green }
function Aviso([string]$texto) { Write-Host "    $texto" -ForegroundColor Yellow }
function Info([string]$texto)  { Write-Host "    $texto" -ForegroundColor Gray }

function Pausar {
    if (-not $Teste) {
        Write-Host ''
        Read-Host '  Pressione ENTER para fechar esta janela' | Out-Null
    }
}

function Falhar([string]$texto, [string]$dica = '') {
    Write-Host ''
    Write-Host "  ERRO: $texto" -ForegroundColor Red
    if ($dica) { Write-Host "  $dica" -ForegroundColor Yellow }
    Write-Host "  Registros (logs): $PastaLogs" -ForegroundColor DarkGray
    Encerrar-Processos -Silencioso
    Pausar
    exit 1
}

# Coloca aspas em caminhos (Start-Process não faz isso sozinho no PowerShell 5.1)
function Q([string]$texto) { return '"' + $texto + '"' }

# ============================================================================
# Localização dos programas (PATH ou Laragon)
# ============================================================================

function Get-RaizesLaragon {
    $raizes = @()
    foreach ($r in @($env:LARAGON_ROOT, 'C:\laragon', 'D:\laragon')) {
        if ($r -and (Test-Path (Join-Path $r 'bin'))) { $raizes += $r }
    }
    return $raizes
}

function Find-NoLaragon([string]$padrao) {
    foreach ($raiz in Get-RaizesLaragon) {
        $achados = @(Get-ChildItem -Path (Join-Path $raiz $padrao) -ErrorAction SilentlyContinue |
            Sort-Object FullName -Descending)
        if ($achados.Count -gt 0) { return $achados[0].FullName }
    }
    return $null
}

function Find-Php {
    $candidatos = @()
    $cmd = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($cmd) { $candidatos += $cmd.Source }
    $laragon = Find-NoLaragon 'bin\php\php-8*\php.exe'
    if ($laragon) { $candidatos += $laragon }

    foreach ($c in $candidatos) {
        $versao = & $c -r 'echo PHP_VERSION_ID;' 2>$null
        if ($LASTEXITCODE -eq 0 -and [int]$versao -ge 80300) { return $c }
    }
    return $null
}

function Find-Mysqld {
    $laragon = Find-NoLaragon 'bin\mysql\mysql-8*\bin\mysqld.exe'
    if ($laragon) { return $laragon }
    $cmd = Get-Command mysqld.exe -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    return $null
}

function Find-Npm {
    $cmd = Get-Command npm.cmd -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    $laragon = Find-NoLaragon 'bin\nodejs\node-*\npm.cmd'
    if ($laragon) {
        # o npm precisa do node.exe no PATH
        $env:PATH = (Split-Path -Parent $laragon) + ';' + $env:PATH
        return $laragon
    }
    return $null
}

function Find-Composer {
    $cmd = Get-Command composer.bat, composer.cmd, composer -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($cmd) { return @{ Arquivo = $cmd.Source; Prefixo = '' } }
    $phar = Find-NoLaragon 'bin\composer\composer.phar'
    if ($phar) { return @{ Arquivo = $script:Php; Prefixo = (Q $phar) + ' ' } }
    return $null
}

# ============================================================================
# Utilitários
# ============================================================================

function Test-Porta([int]$porta) {
    $cliente = New-Object System.Net.Sockets.TcpClient
    try {
        $tentativa = $cliente.BeginConnect('127.0.0.1', $porta, $null, $null)
        if ($tentativa.AsyncWaitHandle.WaitOne(300)) {
            $cliente.EndConnect($tentativa)
            return $true
        }
        return $false
    } catch {
        return $false
    } finally {
        $cliente.Close()
    }
}

function Get-StatusHttp([string]$url) {
    try {
        $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 5 -MaximumRedirection 0 -ErrorAction Stop
        return @{ Status = [int]$r.StatusCode; Conteudo = $r.Content }
    } catch {
        if ($_.Exception.Response) { return @{ Status = [int]$_.Exception.Response.StatusCode; Conteudo = '' } }
        return @{ Status = 0; Conteudo = '' }
    }
}

# Executa um programa em silêncio, gravando a saída em log. Retorna o código de saída.
function Executar([string]$arquivo, [string]$argumentos, [string]$nomeLog) {
    $log = Join-Path $PastaLogs "$nomeLog.log"
    $p = Start-Process -FilePath $arquivo -ArgumentList $argumentos -WorkingDirectory $Projeto `
        -NoNewWindow -Wait -PassThru -RedirectStandardOutput $log -RedirectStandardError "$log.erros"
    return $p.ExitCode
}

function Artisan([string[]]$argumentos) {
    Push-Location $Projeto
    try {
        # Out-Host: a saída vai para a tela (e não para o valor de retorno da função)
        & $script:Php artisan @argumentos | Out-Host
        return $LASTEXITCODE
    } finally {
        Pop-Location
    }
}

function Salvar-Processos([hashtable]$dados) {
    $dados | ConvertTo-Json | Set-Content -Path $ArquivoPids -Encoding UTF8
}

function Ler-Processos {
    if (Test-Path $ArquivoPids) {
        try { return Get-Content $ArquivoPids -Raw | ConvertFrom-Json } catch {}
    }
    return $null
}

function Parar-ArvoreDeProcessos($processId) {
    if ($processId -and (Get-Process -Id $processId -ErrorAction SilentlyContinue)) {
        & taskkill.exe /PID $processId /T /F *> $null
    }
}

# ============================================================================
# Preparação
# ============================================================================

function Preparar-Ferramentas {
    Passo 'Procurando os programas necessarios (PHP, MySQL, Node)...'

    $script:Php = Find-Php
    if (-not $script:Php) {
        Falhar 'PHP 8.3 ou mais novo nao foi encontrado.' 'Instale o Laragon (laragon.org) - ele ja traz o PHP, o MySQL e o Node.'
    }
    Ok "PHP: $script:Php"

    $modulos = (& $script:Php -m) -join ' '
    $temPdoMysql  = $modulos -match 'pdo_mysql'
    $temPdoSqlite = $modulos -match 'pdo_sqlite'

    $script:Mysqld = $null
    if ($Banco -ne 'sqlite') {
        $script:Mysqld = Find-Mysqld
    }

    if ($Banco -eq 'mysql' -and -not $script:Mysqld) {
        Falhar 'MySQL nao encontrado.' 'Instale o Laragon ou execute com -Banco sqlite.'
    }

    if ($script:Mysqld -and $temPdoMysql) {
        $script:ModoBanco = 'mysql'
        Ok "MySQL: $script:Mysqld"
    } elseif ($temPdoSqlite) {
        $script:ModoBanco = 'sqlite'
        if ($Banco -eq 'sqlite') {
            Ok 'Banco escolhido: SQLite (um arquivo de banco dentro do projeto).'
        } else {
            Aviso 'MySQL nao encontrado: usando SQLite (um arquivo de banco dentro do projeto).'
        }
    } else {
        Falhar 'O PHP encontrado nao tem as extensoes pdo_mysql nem pdo_sqlite.'
    }
}

function Preparar-Dependencias {
    if (-not (Test-Path (Join-Path $Projeto 'vendor\autoload.php'))) {
        Passo 'Instalando as dependencias PHP (somente na primeira vez, precisa de internet)...'
        $composer = Find-Composer
        if (-not $composer) { Falhar 'Composer nao encontrado.' 'Instale o Laragon ou o Composer (getcomposer.org).' }
        $codigo = Executar $composer.Arquivo ($composer.Prefixo + 'install --no-interaction --prefer-dist --no-progress') 'composer'
        if ($codigo -ne 0) { Falhar 'Nao foi possivel instalar as dependencias PHP.' 'Confira a conexao com a internet e tente de novo.' }
        Ok 'Dependencias PHP instaladas.'
    }

    $env_ = Join-Path $Projeto '.env'
    if (-not (Test-Path $env_)) {
        Copy-Item (Join-Path $Projeto '.env.example') $env_
        Ok 'Arquivo de configuracao (.env) criado.'
    }
    if (-not (Select-String -Path $env_ -Pattern '^APP_KEY=\S+' -Quiet)) {
        Artisan @('key:generate', '--force', '--no-interaction') | Out-Null
        Ok 'Chave da aplicacao gerada.'
    }
}

function Preparar-Assets {
    $manifest = Join-Path $Projeto 'public\build\manifest.json'
    $precisa  = -not (Test-Path $manifest)
    $motivo   = 'primeira vez'

    if (-not $precisa) {
        $dataBuild = (Get-Item $manifest).LastWriteTime
        $maisNovo = Get-ChildItem -Recurse -File -Path (Join-Path $Projeto 'resources'), (Join-Path $Projeto 'app\Enums') -ErrorAction SilentlyContinue |
            Sort-Object LastWriteTime -Descending | Select-Object -First 1
        if ($maisNovo -and $maisNovo.LastWriteTime -gt $dataBuild) {
            $precisa = $true
            $motivo  = 'houve mudancas nas telas'
        }
    }
    if (-not $precisa) { return }

    $npm = Find-Npm
    if (-not $npm) {
        if (Test-Path $manifest) {
            Aviso 'Node.js nao encontrado: o visual pode estar desatualizado (rode npm run build quando puder).'
            return
        }
        Falhar 'Node.js nao encontrado para gerar o CSS do sistema.' 'Instale o Laragon ou o Node.js (nodejs.org).'
    }

    Passo "Gerando o CSS/JS do sistema ($motivo)..."
    if (-not (Test-Path (Join-Path $Projeto 'node_modules'))) {
        $codigo = Executar $npm 'install --no-audit --no-fund' 'npm-install'
        if ($codigo -ne 0) { Falhar 'Nao foi possivel instalar as dependencias do front-end.' 'Confira a conexao com a internet.' }
    }
    $codigo = Executar $npm 'run build' 'npm-build'
    if ($codigo -ne 0) { Falhar 'Falha ao gerar o CSS/JS (npm run build).' }
    Ok 'CSS/JS gerado.'
}

# ============================================================================
# Banco de dados
# ============================================================================

function Mysql-Cliente([string]$sql, [string]$usuario = 'root', [string]$senha = '') {
    $cliente = Join-Path (Split-Path -Parent $script:Mysqld) 'mysql.exe'
    $argumentos = "-h127.0.0.1 -P$PortaMysql -u$usuario"
    if ($senha) { $argumentos += " --password=$senha" }
    $argumentos += ' -e ' + (Q $sql)
    $p = Start-Process -FilePath $cliente -ArgumentList $argumentos -NoNewWindow -Wait -PassThru `
        -RedirectStandardOutput (Join-Path $PastaLogs 'mysql-cliente.log') `
        -RedirectStandardError (Join-Path $PastaLogs 'mysql-cliente.erros.log')
    return $p.ExitCode
}

function Iniciar-Mysql {
    $script:MysqlIniciadoAgora = $false

    if (Test-Porta $PortaMysql) {
        Ok "MySQL ja estava rodando (porta $PortaMysql)."
    } else {
        $basedir = Split-Path -Parent (Split-Path -Parent $script:Mysqld)

        if (-not (Test-Path (Join-Path $PastaMysql 'mysql'))) {
            if (Test-Path $PastaMysql) {
                if (Test-Path (Join-Path $PastaMysql 'senaistock')) {
                    Falhar "A pasta do banco parece danificada: $PastaMysql"
                }
                Remove-Item -Recurse -Force $PastaMysql   # sobra de uma criacao interrompida
            }
            Passo 'Criando o banco de dados MySQL (somente na primeira vez, leva alguns segundos)...'
            $codigo = Executar $script:Mysqld ('--no-defaults --initialize-insecure ' + "--basedir=$(Q $basedir) --datadir=$(Q $PastaMysql)") 'mysql-criacao'
            if ($codigo -ne 0) { Falhar 'Nao foi possivel criar o banco MySQL.' }
            Ok 'Banco MySQL criado.'
        }

        Passo "Iniciando o MySQL (porta $PortaMysql)..."
        $argumentos = @(
            '--no-defaults',
            "--basedir=$(Q $basedir)",
            "--datadir=$(Q $PastaMysql)",
            "--port=$PortaMysql",
            '--bind-address=127.0.0.1',
            '--mysqlx=OFF',
            "--log-error=$(Q (Join-Path $PastaLogs 'mysql.err'))"
        ) -join ' '
        # A saída vai para arquivos de log (o MySQL do Laragon imprime avisos inofensivos ao iniciar)
        $script:ProcessoMysql = Start-Process -FilePath $script:Mysqld -ArgumentList $argumentos -NoNewWindow -PassThru `
            -RedirectStandardOutput (Join-Path $PastaLogs 'mysql-saida.log') `
            -RedirectStandardError (Join-Path $PastaLogs 'mysql-avisos.log')
        $script:MysqlIniciadoAgora = $true

        $limite = (Get-Date).AddSeconds(90)
        while (-not (Test-Porta $PortaMysql)) {
            if ($script:ProcessoMysql.HasExited) { Falhar 'O MySQL fechou logo ao iniciar.' "Veja $(Join-Path $PastaLogs 'mysql.err')" }
            if ((Get-Date) -gt $limite) { Falhar 'O MySQL demorou demais para iniciar.' }
            Start-Sleep -Milliseconds 500
        }
        Ok 'MySQL iniciado.'
    }

    # Usuário próprio do sistema (o root fica sem senha, apenas para desligar o servidor)
    $sql = "CREATE USER IF NOT EXISTS '$UsuarioBanco'@'localhost' IDENTIFIED BY '$SenhaBanco'; " +
           "CREATE USER IF NOT EXISTS '$UsuarioBanco'@'127.0.0.1' IDENTIFIED BY '$SenhaBanco'; " +
           "GRANT ALL PRIVILEGES ON *.* TO '$UsuarioBanco'@'localhost'; " +
           "GRANT ALL PRIVILEGES ON *.* TO '$UsuarioBanco'@'127.0.0.1'; " +
           "CREATE DATABASE IF NOT EXISTS senaistock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ((Mysql-Cliente $sql) -ne 0) {
        Falhar "Nao foi possivel configurar o MySQL na porta $PortaMysql." 'Outro programa pode estar usando essa porta. Feche-o ou use "Parar SenaiStock.bat".'
    }

    # As variáveis de ambiente têm prioridade sobre o .env (o .env continua apontando para o Laragon)
    $env:DB_CONNECTION = 'mysql'
    $env:DB_HOST       = '127.0.0.1'
    $env:DB_PORT       = "$PortaMysql"
    $env:DB_DATABASE   = 'senaistock'
    $env:DB_USERNAME   = $UsuarioBanco
    $env:DB_PASSWORD   = $SenhaBanco
}

function Preparar-Sqlite {
    $arquivo = Join-Path $Projeto 'database\database.sqlite'
    if (-not (Test-Path $arquivo)) { New-Item -ItemType File -Path $arquivo | Out-Null }
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE   = $arquivo
    Ok "Banco SQLite: $arquivo"
}

function Preparar-Banco {
    if ($script:ModoBanco -eq 'mysql') { Iniciar-Mysql } else { Preparar-Sqlite }
}

function Parar-Mysql {
    if (-not $script:Mysqld) { $script:Mysqld = Find-Mysqld }
    if ($script:Mysqld -and (Test-Porta $PortaMysql)) {
        Mysql-Cliente 'SHUTDOWN' | Out-Null
        $limite = (Get-Date).AddSeconds(20)
        while ((Test-Porta $PortaMysql) -and ((Get-Date) -lt $limite)) { Start-Sleep -Milliseconds 300 }
    }
    if ($script:ProcessoMysql -and -not $script:ProcessoMysql.HasExited) {
        Parar-ArvoreDeProcessos $script:ProcessoMysql.Id
    }
}

# ============================================================================
# Encerramento
# ============================================================================

function Encerrar-Processos([switch]$Silencioso) {
    if (-not $Silencioso) { Passo 'Encerrando o SenaiStock...' }

    if ($script:ProcessoServidor) { Parar-ArvoreDeProcessos $script:ProcessoServidor.Id }

    $salvos = Ler-Processos
    if ($salvos -and $salvos.servidor) { Parar-ArvoreDeProcessos $salvos.servidor }

    # Servidores "php -S" deste projeto que tenham ficado para trás
    Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" -ErrorAction SilentlyContinue |
        Where-Object { $_.CommandLine -and $_.CommandLine -like "*$Projeto*server.php*" } |
        ForEach-Object { Parar-ArvoreDeProcessos $_.ProcessId }

    if ($script:ModoBanco -ne 'sqlite') { Parar-Mysql }

    if (Test-Path $ArquivoPids) { Remove-Item $ArquivoPids -Force }
    if (-not $Silencioso) { Ok 'SenaiStock encerrado.' }
}

# ============================================================================
# Ações
# ============================================================================

function Acao-Iniciar {
    Titulo
    New-Item -ItemType Directory -Force -Path $PastaLogs | Out-Null

    Preparar-Ferramentas
    Preparar-Dependencias
    Preparar-Banco
    Preparar-Assets

    Passo 'Preparando as tabelas do banco...'
    if ((Artisan @('senaistock:preparar', '--no-interaction')) -ne 0) {
        Falhar 'Nao foi possivel preparar o banco de dados.'
    }

    $porta = 8000..8010 | Where-Object { -not (Test-Porta $_) } | Select-Object -First 1
    if (-not $porta) { Falhar 'As portas 8000 a 8010 estao todas ocupadas.' 'Feche outros servidores ou use "Parar SenaiStock.bat".' }

    Passo "Iniciando o servidor web (porta $porta)..."
    $script:ProcessoServidor = Start-Process -FilePath $script:Php `
        -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', "--port=$porta", '--no-reload') `
        -WorkingDirectory $Projeto -NoNewWindow -PassThru `
        -RedirectStandardOutput (Join-Path $PastaLogs 'servidor.log') `
        -RedirectStandardError (Join-Path $PastaLogs 'servidor-erros.log')

    $url = "http://127.0.0.1:$porta"
    $limite = (Get-Date).AddSeconds(40)
    while ((Get-StatusHttp "$url/login").Status -ne 200) {
        if ($script:ProcessoServidor.HasExited) { Falhar 'O servidor web fechou ao iniciar.' "Veja $(Join-Path $PastaLogs 'servidor-erros.log')" }
        if ((Get-Date) -gt $limite) { Falhar 'O servidor web nao respondeu a tempo.' }
        Start-Sleep -Milliseconds 500
    }

    Salvar-Processos @{
        servidor = $script:ProcessoServidor.Id
        mysql    = $(if ($script:ProcessoMysql) { $script:ProcessoMysql.Id } else { $null })
        porta    = $porta
        banco    = $script:ModoBanco
    }

    Write-Host ''
    Write-Host '  ==========================================================' -ForegroundColor Green
    Write-Host "     SenaiStock rodando em:  $url" -ForegroundColor Green
    Write-Host '  ==========================================================' -ForegroundColor Green
    Write-Host ''
    Write-Host '  Usuarios de demonstracao (senha de todos: senha123)' -ForegroundColor White
    Info 'Almoxarife ............ almoxarife@senai.br'
    Info 'Coordenador ........... coordenacao@senai.br'
    Info 'Professor (Program.) .. coordenador@senai.br'
    Info 'Professor (Redes) ..... prof.redes@senai.br'
    Info 'Professor (Eletro.) ... prof.eletro@senai.br'
    Write-Host ''

    if ($Teste) {
        $login = Get-StatusHttp "$url/login"
        $api   = Get-StatusHttp "$url/api/livros"
        $okLogin = ($login.Status -eq 200) -and ($login.Conteudo -match 'SenaiStock')
        $okApi   = ($api.Status -eq 401)
        Write-Host "  [teste] /login -> $($login.Status) | /api/livros sem token -> $($api.Status) | banco: $script:ModoBanco"
        Encerrar-Processos
        if ($okLogin -and $okApi) { exit 0 } else { exit 1 }
    }

    if (-not $NaoAbrirNavegador) {
        Start-Process $url
        Ok 'Abrindo o navegador...'
    }

    Write-Host ''
    Write-Host '  Deixe esta janela aberta enquanto usa o sistema.' -ForegroundColor Yellow
    Write-Host '  Para encerrar: pressione ENTER aqui (ou feche esta janela).' -ForegroundColor Yellow
    Write-Host ''

    while ($true) {
        try {
            if ([Console]::KeyAvailable) {
                $tecla = [Console]::ReadKey($true)
                if ($tecla.Key -eq 'Enter') { break }
            }
        } catch {
            Read-Host | Out-Null
            break
        }
        if ($script:ProcessoServidor.HasExited) {
            Aviso 'O servidor web parou inesperadamente.'
            break
        }
        Start-Sleep -Milliseconds 400
    }

    Encerrar-Processos
    Start-Sleep -Seconds 1
}

function Acao-Parar {
    Titulo
    New-Item -ItemType Directory -Force -Path $PastaLogs | Out-Null
    $script:Mysqld = Find-Mysqld
    $script:ModoBanco = 'mysql'
    Encerrar-Processos
    Pausar
}

function Acao-Restaurar {
    Titulo
    Write-Host '  Isto APAGA todos os dados do modo "Iniciar SenaiStock" e volta' -ForegroundColor Yellow
    Write-Host '  para os dados de demonstracao (livros, movimentacoes e usuarios).' -ForegroundColor Yellow
    Write-Host ''
    if (-not $Teste) {
        $resposta = Read-Host '  Digite S e pressione ENTER para confirmar'
        if ($resposta -notmatch '^[sS]') {
            Info 'Nada foi alterado.'
            Pausar
            return
        }
    }

    New-Item -ItemType Directory -Force -Path $PastaLogs | Out-Null
    Preparar-Ferramentas
    Preparar-Dependencias
    Preparar-Banco

    Passo 'Restaurando os dados de demonstracao...'
    $ok = ((Artisan @('senaistock:preparar', '--no-interaction')) -eq 0) -and
          ((Artisan @('senaistock:restaurar', '--no-interaction')) -eq 0)

    # Se o MySQL foi ligado só para restaurar, desliga de novo
    if ($script:MysqlIniciadoAgora) { Parar-Mysql }

    if (-not $ok) { Falhar 'Nao foi possivel restaurar os dados.' }
    Ok 'Pronto! Os dados de demonstracao foram restaurados.'
    Pausar
}

function Acao-Atalho {
    Titulo
    $iniciar = Join-Path (Split-Path -Parent $Projeto) 'Iniciar SenaiStock.bat'
    if (-not (Test-Path $iniciar)) { Falhar "Nao encontrei o arquivo $iniciar" }

    $areaDeTrabalho = [Environment]::GetFolderPath('Desktop')
    $destino = Join-Path $areaDeTrabalho 'SenaiStock.lnk'

    $shell = New-Object -ComObject WScript.Shell
    $atalho = $shell.CreateShortcut($destino)
    $atalho.TargetPath       = $iniciar
    $atalho.WorkingDirectory = Split-Path -Parent $iniciar
    $atalho.Description      = 'Abrir o SenaiStock no navegador'
    # Usa o ícone do próprio sistema (livro aberto); se faltar, um ícone padrão do Windows
    $icone = Join-Path $Projeto 'public\favicon.ico'
    if ((Test-Path $icone) -and (Get-Item $icone).Length -gt 0) {
        $atalho.IconLocation = "$icone,0"
    } else {
        $atalho.IconLocation = "$env:SystemRoot\System32\shell32.dll,165"
    }
    $atalho.Save()

    Ok "Atalho criado: $destino"
    Info 'Clique duas vezes em "SenaiStock" na Area de Trabalho para abrir o sistema.'
    Pausar
}

function Acao-Testes {
    Titulo
    New-Item -ItemType Directory -Force -Path $PastaLogs | Out-Null
    Write-Host '  Rodando os testes automatizados (PHPUnit).' -ForegroundColor White
    Info 'Eles usam um banco temporario em memoria: NAO alteram os dados do sistema.'
    Write-Host ''

    $script:Php = Find-Php
    if (-not $script:Php) { Falhar 'PHP 8.3 ou mais novo nao foi encontrado.' 'Instale o Laragon (laragon.org).' }
    $script:ModoBanco = 'sqlite'   # não há MySQL para desligar ao final
    Preparar-Dependencias

    $env:PAO_DISABLE = '1'         # garante a saída normal (colorida) do PHPUnit
    $codigo = Artisan @('test')

    Write-Host ''
    if ($codigo -eq 0) {
        Write-Host '  TODOS OS TESTES PASSARAM.' -ForegroundColor Green
    } else {
        Write-Host '  ALGUM TESTE FALHOU - veja os detalhes acima.' -ForegroundColor Red
    }
    Pausar
    exit $codigo
}

switch ($Acao) {
    'Iniciar'   { Acao-Iniciar }
    'Parar'     { Acao-Parar }
    'Restaurar' { Acao-Restaurar }
    'Atalho'    { Acao-Atalho }
    'Testes'    { Acao-Testes }
}
