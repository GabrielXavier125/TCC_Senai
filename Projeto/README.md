# SenaiStock — Aplicação Laravel

Esta pasta contém o código-fonte do SenaiStock: a API RESTful (`/api`) e a interface web (Livewire).

A visão geral do projeto está no [README principal](../README.md).

## Jeito mais fácil (Windows)

Clique duas vezes em **`Iniciar SenaiStock.bat`**, na pasta acima desta. O sistema abre no navegador sem precisar abrir o Laragon nem digitar comandos. Os outros atalhos (parar, restaurar dados, criar atalho na Área de Trabalho) ficam em [`scripts/windows/`](scripts/windows/).

## Instalação pelo terminal

Pré-requisitos: PHP 8.3+, Composer, MySQL 8 e Node.js 18+ (o [Laragon](https://laragon.org) já traz todos).

Com o MySQL ligado (no Laragon: **Iniciar Tudo**):

```bash
composer setup                # dependências, .env, chave, banco (criado automaticamente), seed e CSS
php artisan serve             # http://127.0.0.1:8000
```

> Já tem um banco de uma versão anterior? `php artisan migrate` aplica só as migrations novas e converte os dados (veja a seção 12 da [documentação](DOCUMENTACAO.md#12-como-executar)).

## Comandos úteis

| Comando | Para quê |
|---|---|
| `php artisan test` | Roda os 98 testes automatizados (usa SQLite em memória, não mexe no seu banco) |
| `php artisan senaistock:preparar` | Aplica migrations pendentes e carrega os dados de demonstração **só se o banco estiver vazio** |
| `php artisan senaistock:restaurar` | Apaga tudo e recria os dados de demonstração |
| `php artisan route:list --except-vendor` | Lista as rotas web e da API |
| `composer dev` | Sobe servidor, fila, logs e Vite ao mesmo tempo |

## Documentação

* [docs/APRESENTACAO.md](docs/APRESENTACAO.md): **guia de apresentação** (roteiro da demonstração, perguntas da banca, checklist)
* [DOCUMENTACAO.md](DOCUMENTACAO.md): documentação técnica (banco, perfis, regras de negócio, API, decisões técnicas)
* [DEVELOPMENT.md](DEVELOPMENT.md): guia de desenvolvimento, convenções e histórico
* [docs/SenaiStock.postman_collection.json](docs/SenaiStock.postman_collection.json): coleção Postman com testes
* [docs/ATUALIZACAO_DO_DOCUMENTO_PDF.md](docs/ATUALIZACAO_DO_DOCUMENTO_PDF.md): o que mudar no PDF oficial
* [docs/diagramas/](docs/diagramas/): diagramas de classes, banco e sequência (PNG)
