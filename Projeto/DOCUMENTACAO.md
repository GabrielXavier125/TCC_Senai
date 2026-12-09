# Documentação Técnica — SenaiStock

**Projeto:** Controle de Estoque de Livros Didáticos
**Instituição:** SENAI Limeira/SP
**Equipe:** Diogo Scherrer, Gabriel Furtunato, Gabriel Xavier
**Ano:** 2026
**Stack:** PHP 8.3 + Laravel 13 + Livewire 4 + Tailwind CSS 4 + Alpine.js + MySQL 8 + Laravel Sanctum

> **Vai apresentar o projeto?** Use o [Guia de Apresentação](docs/APRESENTACAO.md): roteiro da demonstração, perguntas prováveis da banca, checklist e plano B.
>
> **Só quer abrir o sistema?** Clique duas vezes em `Iniciar SenaiStock.bat`, na raiz do repositório (ver [12.1](#121-jeito-mais-fácil-clique-duplo-windows)).

---

## Índice

1. [Visão Geral do Sistema](#1-visão-geral-do-sistema)
2. [Stack Tecnológica](#2-stack-tecnológica)
3. [Estrutura do Projeto](#3-estrutura-do-projeto) (arquitetura e diagrama de classes)
4. [Banco de Dados](#4-banco-de-dados)
5. [Autenticação e Perfis de Acesso](#5-autenticação-e-perfis-de-acesso)
6. [Módulos do Sistema](#6-módulos-do-sistema)
7. [Regras de Negócio](#7-regras-de-negócio)
8. [API RESTful](#8-api-restful)
9. [Serviços (Services)](#9-serviços-services)
10. [Notificações](#10-notificações)
11. [Credenciais de Demonstração](#11-credenciais-de-demonstração)
12. [Como Executar](#12-como-executar)
13. [Testes](#13-testes)
14. [Log de Desenvolvimento](#14-log-de-desenvolvimento)
15. [Decisões Técnicas (por que foi feito assim)](#15-decisões-técnicas-por-que-foi-feito-assim)
16. [Mapa da Documentação](#16-mapa-da-documentação)

---

## 1. Visão Geral do Sistema

O SenaiStock resolve um problema real do SENAI: o almoxarifado recebia grandes remessas de livros didáticos, mas não controlava as saídas. Por isso o estoque zerava sem aviso e as turmas ficavam sem material.

**O sistema oferece:**
- Cadastro de livros com ISBN único
- Registro de entradas (abastecimento) e saídas (retiradas para turmas)
- Saldo atualizado em tempo real, que nunca fica negativo
- Alerta de livros com estoque igual ou abaixo do mínimo configurado
- Histórico completo de todas as movimentações, com filtros
- Controle de acesso por perfil: **Almoxarife**, **Coordenador** e **Professor**
- **Extras** (fora do escopo mínimo do documento oficial):
  - Reservas: o professor solicita livros e a equipe do estoque dá baixa
  - Notificação automática ao professor quando chegam livros da sua matéria
  - Gerenciamento de usuários pelo almoxarife

**Duas formas de acesso, com as mesmas regras de negócio:**
- **Interface web** (Livewire): `http://127.0.0.1:8000`. Funciona no computador e no celular
- **API RESTful** (JSON): `/api/...`, autenticada por token Sanctum

**Como abrir:** clique duplo em `Iniciar SenaiStock.bat` (sem Laragon e sem terminal) ou, para desenvolvedores, `composer setup` + `php artisan serve` (ver [seção 12](#12-como-executar)).

**Números do projeto:**

| Item | Quantidade |
|---|---|
| Perfis de acesso | 3 (Almoxarife, Coordenador, Professor) |
| Telas (componentes Livewire) | 12 |
| Endpoints da API | 10 |
| Regras de negócio | 12 (RN1–RN6 do documento oficial + RN7–RN12 do sistema) |
| Testes automatizados | 98 (PHPUnit) + 29 requisições com testes na coleção Postman |
| Dados de demonstração | 13 livros, 27 movimentações em 30 dias e 5 usuários |

---

## 2. Stack Tecnológica

| Tecnologia | Versão | Função |
|---|---|---|
| PHP | 8.3 | Linguagem principal |
| Laravel | 13.x | Framework back-end |
| Laravel Sanctum | 4.3 | Autenticação da API por token Bearer |
| Livewire | 4.3 | Componentes reativos server-side (interface web) |
| Tailwind CSS | 4.x | Estilização utilitária |
| Alpine.js | 3.x | Interatividade leve no navegador (já vem com o Livewire) |
| MySQL | 8.4 | Banco de dados relacional |
| Vite | 8.x | Bundler de assets (CSS/JS) |
| PHPUnit | 12.x | Testes automatizados |
| Postman | — | Testes manuais/automatizados da API (coleção em `docs/`) |
| PowerShell | 5.1 | Iniciador por clique duplo (`scripts/windows/senaistock.ps1`) |
| Mermaid | — | Diagramas da documentação (o GitHub desenha automaticamente) |
| Git + GitHub | — | Versionamento |
| Trello / Figma | — | Gestão das sprints / prototipação das telas |

### Por que Livewire em vez de API + SPA?

A interface web usa **Livewire**: o código dos componentes fica no servidor, em PHP, e o Livewire sincroniza o estado com o navegador por meio de **requisições HTTP (AJAX)** a cada interação. Não há WebSockets. As vantagens para este projeto:

- **Quase nenhum JavaScript customizado**: os componentes são escritos em PHP
- **Reatividade**: filtros, buscas e formulários reagem sem recarregar a página
- **`wire:navigate`**: a navegação entre páginas funciona como numa SPA
- **Regras de negócio únicas**: a web e a API chamam os mesmos *Services*

> **Cuidado de segurança com Livewire:** qualquer método público de um componente pode ser chamado pelo navegador (ex.: `$wire.darBaixa()` no console). Por isso **toda ação sensível valida o perfil no servidor**, além de esconder o botão na tela (ver [5.4](#54-autorização-dentro-dos-componentes-livewire)).

---

## 3. Estrutura do Projeto

```
Projeto/
├── app/
│   ├── Enums/
│   │   ├── PerfilUsuario.php        ← Almoxarife, Coordenador, Professor
│   │   ├── TipoMovimentacao.php     ← Entrada, Saida
│   │   └── StatusReserva.php        ← Pendente, Retirada, Cancelada
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/LoginController.php   ← login/logout da interface web (sessão)
│   │   │   ├── AuthController.php         ← API: login/logout (token)
│   │   │   ├── LivroController.php        ← API: livros e saldo
│   │   │   ├── EstoqueController.php      ← API: entradas, saídas, baixo estoque
│   │   │   └── MovimentacaoController.php ← API: histórico
│   │   ├── Middleware/
│   │   │   └── EnsureRole.php       ← middleware "role:perfil1,perfil2"
│   │   └── Requests/                ← Form Requests de validação da API
│   ├── Livewire/                    ← Componentes da interface web
│   │   ├── Concerns/ExibeToasts.php ← toasts (inclusive após redirecionar)
│   │   ├── Dashboard.php
│   │   ├── Livros/                  ← Index, Criar, Editar
│   │   ├── Movimentacoes/           ← Index, Registrar
│   │   ├── Reservas/                ← Index, Nova
│   │   ├── Notificacoes/            ← Index
│   │   └── Usuarios/                ← Index, Criar, Editar
│   ├── Models/                      ← User, Livro, Movimentacao, Reserva
│   ├── Notifications/
│   │   └── NovaEntradaLivro.php     ← aviso de chegada de estoque
│   ├── Providers/AppServiceProvider.php
│   └── Services/
│       ├── AuthService.php          ← login/logout da API
│       ├── EstoqueService.php       ← entradas e saídas (RN1–RN6)
│       └── ReservaService.php       ← criação, baixa e cancelamento de reservas
├── bootstrap/app.php                ← middleware "role" + respostas JSON da API
├── database/
│   ├── factories/                   ← UserFactory, LivroFactory (testes)
│   ├── migrations/                  ← estrutura do banco
│   └── seeders/                     ← DatabaseSeeder, LivroSeeder, MovimentacaoSeeder
├── docs/
│   ├── SenaiStock.postman_collection.json ← coleção de testes da API
│   ├── ATUALIZACAO_DO_DOCUMENTO_PDF.md    ← roteiro para atualizar o PDF oficial
│   ├── APRESENTACAO.md              ← guia de apresentação
│   ├── prints/                      ← capturas de tela reais do sistema (slides e plano B)
│   └── diagramas/                   ← PNG dos diagramas (arquitetura, classes, banco, sequência)
├── lang/pt_BR/                      ← mensagens de validação em português
├── public/
│   ├── favicon.svg / favicon.ico    ← ícone do sistema (livro aberto)
│   ├── apple-touch-icon.png         ← ícone para a tela inicial do celular
│   └── build/                       ← CSS/JS compilado pelo Vite (gerado, fora do git)
├── resources/
│   ├── css/app.css                  ← Tailwind 4
│   └── views/
│       ├── auth/login.blade.php
│       ├── errors/                  ← páginas 403, 404, 419, 429 e 500 em português
│       ├── layouts/app.blade.php    ← layout com menu por perfil (gaveta no celular)
│       └── livewire/                ← views dos componentes
├── routes/
│   ├── api.php                      ← rotas da API REST
│   ├── console.php                  ← comandos senaistock:preparar e senaistock:restaurar
│   └── web.php                      ← rotas da interface web
├── scripts/windows/                 ← iniciador por clique duplo (senaistock.ps1 + atalhos .bat)
└── tests/
    ├── Unit/                        ← regras de perfil (sem banco)
    └── Feature/                     ← API, telas, Livewire, services e seeders
```

### 3.1 Arquitetura

O navegador e o Postman entram por portas diferentes (rotas web e rotas da API), mas **as duas chegam aos mesmos Services**. Por isso as regras de negócio valem igual nos dois caminhos.

```mermaid
flowchart LR
    subgraph Clientes
        N["Navegador<br/>Almoxarife, Coordenador, Professor"]
        P["Postman / Insomnia"]
    end

    subgraph Laravel["Aplicação Laravel 13"]
        direction TB
        W["routes/web.php<br/>middleware auth + role"] --> L["Componentes Livewire<br/>Dashboard, Livros, Movimentações,<br/>Reservas, Notificações, Usuários"]
        A["routes/api.php<br/>middleware auth:sanctum + role"] --> C["Controllers da API<br/>+ Form Requests (validação)"]
        L --> S["Services<br/>EstoqueService, ReservaService, AuthService"]
        C --> S
        S --> M["Models Eloquent<br/>User, Livro, Movimentacao, Reserva"]
    end

    N -- "HTTP (páginas + AJAX do Livewire)" --> W
    P -- "JSON + token Bearer" --> A
    M --> DB[("MySQL 8")]
```

| Camada | Responsabilidade | Exemplo |
|---|---|---|
| Rotas + middleware | Quem pode acessar (login e perfil) | `role:almoxarife,coordenador` |
| Livewire / Controllers | Receber e validar a entrada, montar a resposta | `Movimentacoes\Registrar`, `EstoqueController` |
| Form Requests | Regras de validação da API | `SaidaEstoqueRequest` exige `observacao` |
| Services | **Regras de negócio** (RN1–RN12) e transações | `EstoqueService::registrarSaida()` |
| Models | Tabelas, relacionamentos e consultas reutilizáveis | `Livro::visivelPara($user)` |

> Imagem para slides e para o PDF: [`docs/diagramas/arquitetura.png`](docs/diagramas/arquitetura.png).

### 3.2 Diagrama de Classes

```mermaid
classDiagram
    direction LR

    class User {
        +string name
        +string email
        +PerfilUsuario perfil
        +string materia
        +isAlmoxarife() bool
        +isCoordenador() bool
        +isProfessor() bool
        +temPerfil(perfis) bool
        +podeGerenciarEstoque() bool
        +rotaInicial() string
    }
    class Livro {
        +string titulo
        +string isbn
        +string materia
        +int saldo_atual
        +int estoque_minimo
        +estaBaixoEstoque() bool
        +temSaldoSuficiente(quantidade) bool
        +possuiHistorico() bool
        +visivelPara(user) Builder
    }
    class Movimentacao {
        +TipoMovimentacao tipo
        +int quantidade
        +string observacao
        +datetime data_hora
    }
    class Reserva {
        +int quantidade
        +StatusReserva status
        +string observacao
        +datetime data_reserva
        +datetime data_retirada
        +isPendente() bool
        +temEstoqueSuficiente() bool
    }
    class AuthService {
        +login(email, senha) array
        +logout(user) void
    }
    class EstoqueService {
        +registrarEntrada(livro, quantidade, usuario, observacao) Movimentacao
        +registrarSaida(livro, quantidade, usuario, observacao) Movimentacao
        +listarBaixoEstoque(minimo) Collection
    }
    class ReservaService {
        +criarSolicitacao(professor, itens, observacao) int
        +darBaixa(reservaId, responsavel) Reserva
        +cancelar(reservaId, usuario) Reserva
    }
    class PerfilUsuario {
        <<enumeration>>
        ALMOXARIFE
        COORDENADOR
        PROFESSOR
    }
    class TipoMovimentacao {
        <<enumeration>>
        ENTRADA
        SAIDA
    }
    class StatusReserva {
        <<enumeration>>
        PENDENTE
        RETIRADA
        CANCELADA
    }

    User "1" --> "*" Movimentacao : registra
    Livro "1" --> "*" Movimentacao : possui
    User "1" --> "*" Reserva : solicita
    Livro "1" --> "*" Reserva : reservado em
    User ..> PerfilUsuario
    Movimentacao ..> TipoMovimentacao
    Reserva ..> StatusReserva
    AuthService ..> User : autentica
    EstoqueService ..> Livro : atualiza saldo
    EstoqueService ..> Movimentacao : cria
    ReservaService ..> Reserva : gerencia
    ReservaService ..> EstoqueService : usa na baixa
```

> Imagem para o documento PDF: [`docs/diagramas/classes.png`](docs/diagramas/classes.png).

---

## 4. Banco de Dados

### 4.1 Diagrama do Banco de Dados

```mermaid
erDiagram
    users ||--o{ movimentacoes : "registra"
    livros ||--o{ movimentacoes : "possui"
    users ||--o{ reservas : "solicita"
    livros ||--o{ reservas : "e reservado em"
    users ||--o{ notifications : "recebe"
    users ||--o{ personal_access_tokens : "tokens da API"

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password "hash bcrypt"
        enum perfil "almoxarife, coordenador, professor"
        varchar materia "somente professor"
    }
    livros {
        bigint id PK
        varchar titulo
        varchar isbn UK
        varchar materia
        int_unsigned saldo_atual "nunca negativo"
        int_unsigned estoque_minimo "padrao 10"
    }
    movimentacoes {
        bigint id PK
        bigint livro_id FK
        bigint user_id FK
        enum tipo "entrada, saida"
        int_unsigned quantidade "maior que zero"
        text observacao
        timestamp data_hora
    }
    reservas {
        bigint id PK
        bigint livro_id FK
        bigint user_id FK
        int_unsigned quantidade
        enum status "pendente, retirada, cancelada"
        text observacao
        timestamp data_reserva
        timestamp data_retirada
    }
    notifications {
        uuid id PK
        varchar notifiable_type
        bigint notifiable_id
        text data "JSON"
        timestamp read_at
    }
    personal_access_tokens {
        bigint id PK
        bigint tokenable_id
        varchar token UK
        timestamp expires_at
    }
```

Todas as chaves estrangeiras usam **`ON DELETE RESTRICT`**: o banco impede apagar um livro ou um usuário que tenha histórico. As relações com `notifications` e `personal_access_tokens` são **polimórficas** (padrão do Laravel), então não têm chave estrangeira no banco.

> A imagem deste diagrama, pronta para o documento PDF, está em [`docs/diagramas/banco-de-dados.png`](docs/diagramas/banco-de-dados.png).

### 4.2 Tabela `users`

| Campo | Tipo | Descrição |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identificador único |
| name | VARCHAR(255) | Nome completo |
| email | VARCHAR(255) UNIQUE | E-mail de acesso |
| password | VARCHAR(255) | Senha com hash **bcrypt** (cast `hashed` do model) |
| perfil | ENUM(`almoxarife`, `coordenador`, `professor`) | Nível de acesso |
| materia | VARCHAR(180) NULL | Matéria que o professor leciona (só para o perfil `professor`) |
| email_verified_at | TIMESTAMP NULL | Padrão do Laravel |
| remember_token | VARCHAR(100) NULL | Padrão do Laravel |
| created_at / updated_at | TIMESTAMP | Automático |

> **Campo `materia`:** define quais livros o professor vê (RN8) e quais notificações ele recebe (RN9).

### 4.3 Tabela `livros`

| Campo | Tipo | Descrição |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identificador único |
| titulo | VARCHAR(200), INDEX | Título do livro |
| isbn | VARCHAR(20) UNIQUE | Código ISBN, único (RN3) |
| materia | VARCHAR(180), INDEX | Disciplina/matéria |
| saldo_atual | INT **UNSIGNED** DEFAULT 0 | Quantidade em estoque. O banco recusa valores negativos (RN1) |
| estoque_minimo | INT UNSIGNED DEFAULT 10 | Limite para o alerta de baixo estoque (RN6) |
| created_at / updated_at | TIMESTAMP | Automático |

> **`saldo_atual` não é preenchido por formulário.** Ele fica fora do `$fillable` do model e só muda pelo `EstoqueService` (entrada ou saída). Um livro recém-cadastrado sempre começa com saldo 0.

### 4.4 Tabela `movimentacoes`

| Campo | Tipo | Descrição |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identificador único |
| livro_id | FK → livros.id (RESTRICT), INDEX | Livro movimentado |
| user_id | FK → users.id (RESTRICT), INDEX | Quem registrou (RN4) |
| tipo | ENUM(`entrada`, `saida`), INDEX | Tipo da operação |
| quantidade | INT UNSIGNED | Quantidade, sempre > 0 (RN2) |
| observacao | TEXT NULL | Justificativa (obrigatória nas saídas) |
| data_hora | TIMESTAMP, INDEX | Data e hora da operação (RN4) |
| created_at / updated_at | TIMESTAMP | Automático |

> **Histórico imutável:** o sistema não tem tela nem endpoint para editar ou excluir movimentações. Elas formam a trilha de auditoria.

### 4.5 Tabela `reservas`

| Campo | Tipo | Descrição |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identificador único |
| livro_id | FK → livros.id (RESTRICT), INDEX | Livro reservado |
| user_id | FK → users.id (RESTRICT), INDEX | Professor que fez a reserva |
| quantidade | INT UNSIGNED | Quantidade solicitada |
| status | ENUM(`pendente`, `retirada`, `cancelada`), INDEX | Estado da reserva |
| observacao | TEXT NULL | Turma / motivo |
| data_reserva | TIMESTAMP | Quando foi criada |
| data_retirada | TIMESTAMP NULL | Quando recebeu baixa |
| created_at / updated_at | TIMESTAMP | Automático |

### 4.6 Tabela `notifications` (padrão Laravel)

| Campo | Tipo | Descrição |
|---|---|---|
| id | UUID PK | Identificador único |
| type | VARCHAR | Classe da notificação |
| notifiable_type / notifiable_id | MORPHS | A quem pertence (User) |
| data | TEXT (JSON) | Conteúdo da notificação |
| read_at | TIMESTAMP NULL | Quando foi lida |
| created_at / updated_at | TIMESTAMP | Automático |

### 4.7 Migrations do projeto

| Migration | O que faz |
|---|---|
| `0001_01_01_*` | Tabelas padrão do Laravel (users, sessions, cache, jobs) |
| `2026_05_13_*_create_personal_access_tokens_table` | Tokens do Sanctum |
| `2026_05_18_*_add_perfil_to_users_table` | Coluna `perfil` (almoxarife/coordenador) |
| `2026_05_18_*_create_livros_table` | Tabela de livros |
| `2026_05_18_*_create_movimentacoes_table` | Tabela de movimentações |
| `2026_05_18_*_create_reservas_table` | Tabela de reservas |
| `2026_06_03_*_create_notifications_table` | Notificações em banco |
| `2026_06_03_*_add_materia_to_users_table` | Coluna `materia` |
| `2026_11_30_000001_add_professor_perfil_to_users_table` | Adiciona o perfil `professor` e converte os antigos "coordenadores com matéria" em professores |
| `2026_11_30_000002_ajusta_colunas_da_tabela_livros` | `saldo_atual`/`estoque_minimo` UNSIGNED e `materia` com 180 caracteres |

---

## 5. Autenticação e Perfis de Acesso

### 5.1 Perfis (RF2)

O documento oficial define dois perfis de **usuários do sistema**: Almoxarife (operacional) e Coordenador (gestão, que "consulta, monitora baixo estoque e também registra movimentações"). Os **instrutores** aparecem como *stakeholders*. Como o sistema também atende os instrutores (reservas e notificações), eles ganharam um terceiro perfil, **Professor**, sem retirar nenhuma permissão que o documento dá ao Coordenador.

| Recurso | Almoxarife | Coordenador | Professor |
|---|:---:|:---:|:---:|
| Dashboard (estatísticas e baixo estoque) | ✅ | ✅ | ❌ |
| Livros: visualizar | ✅ todos | ✅ todos | ✅ só da sua matéria |
| Livros: cadastrar / editar | ✅ | ✅ | ❌ |
| Livros: excluir (somente sem histórico) | ✅ | ❌ | ❌ |
| Movimentações: registrar entrada/saída | ✅ | ✅ | ❌ |
| Movimentações: ver histórico | ✅ | ✅ | ❌ |
| Reservas: criar | ❌ | ❌ | ✅ |
| Reservas: visualizar | ✅ todas | ✅ todas | ✅ só as próprias |
| Reservas: dar baixa | ✅ | ✅ | ❌ |
| Reservas: cancelar (pendentes) | ✅ qualquer | ✅ qualquer | ✅ só as próprias |
| Notificações de chegada de livros | ❌ | ❌ | ✅ |
| Gerenciar usuários | ✅ | ❌ | ❌ |

As regras ficam centralizadas no model `User`:

```php
$user->isAlmoxarife();          // perfil exato
$user->isCoordenador();
$user->isProfessor();
$user->temPerfil('almoxarife', 'coordenador'); // um dos perfis
$user->podeGerenciarEstoque();  // Almoxarife ou Coordenador
$user->rotaInicial();           // Dashboard (gestão) ou Livros (professor)
```

### 5.2 Autenticação Web (sessão)

```
Usuário acessa /login
       ↓
Preenche e-mail + senha → POST /login   (limite: 5 tentativas por minuto, por e-mail)
       ↓
LoginController::login() → Auth::attempt() → session()->regenerate()
       ↓
✅ Almoxarife / Coordenador → /dashboard
✅ Professor                → /livros
❌ Credenciais erradas      → volta ao login com "E-mail ou senha incorretos."
```

Acessar `/` também leva cada perfil à sua tela inicial (`User::rotaInicial()`).

### 5.3 Middleware de perfis (`role`)

O arquivo `app/Http/Middleware/EnsureRole.php` aceita **um ou mais perfis** e **nega por padrão**: se o perfil do usuário não estiver na lista (ou se o nome do perfil estiver digitado errado na rota), a resposta é 403.

```php
Route::get('/usuarios', ...)->middleware('role:almoxarife');
Route::middleware('role:almoxarife,coordenador')->group(...); // gestão do estoque
Route::get('/reservas/nova', ...)->middleware('role:professor');
```

### 5.4 Autorização dentro dos componentes Livewire

As telas **Livros** e **Reservas** são compartilhadas por todos os perfis. Por isso, além da rota, cada ação valida o perfil no servidor:

| Componente | Ação | Validação no servidor |
|---|---|---|
| `Livros\Index` | `confirmarExclusao`, `excluir` | só Almoxarife (403 para os demais) |
| `Livros\Criar` / `Editar` | `salvar` | `podeGerenciarEstoque()` |
| `Movimentacoes\Registrar` | `registrar` | `podeGerenciarEstoque()` |
| `Reservas\Index` | `abrirBaixa`, `darBaixa` | `podeGerenciarEstoque()` |
| `Reservas\Index` | `abrirCancelar`, `cancelar` | professor só encontra as próprias reservas (404 nas demais) |
| `Reservas\Nova` | `salvar` | só Professor + livros apenas da sua matéria |
| `Usuarios\*` | todas | só Almoxarife; o próprio perfil não pode ser alterado |

Os ids guardados enquanto o modal de confirmação está aberto (`confirmBaixa`, `confirmCancelar`, `confirmDelete`) usam o atributo **`#[Locked]`**: o navegador não consegue alterá-los.

### 5.5 Autenticação da API (Sanctum)

1. `POST /api/auth/login` com `{ "email", "senha" }` → retorna o `token` (limite: 10 tentativas por minuto, por e-mail)
2. Todas as demais rotas exigem `Authorization: Bearer {token}`
3. `POST /api/auth/logout` → revoga o token atual (depois disso ele retorna 401)

---

## 6. Módulos do Sistema

### 6.1 Dashboard (`/dashboard`): Almoxarife e Coordenador

Atualiza sozinho a cada 60 s (`wire:poll`):
- **4 cards:** total de títulos, livros em baixo estoque, entradas hoje e saídas hoje
- **Baixo estoque:** livros com `saldo_atual ≤ estoque_minimo`
- **Movimentações recentes:** as 6 últimas
- **Reservas pendentes:** as 5 mais recentes aguardando baixa

### 6.2 Livros (`/livros`)

**Almoxarife e Coordenador:**
- Listagem paginada com busca por título, ISBN ou matéria e filtro por matéria
- Cadastrar e editar livros. O saldo inicial é sempre 0 e só muda por movimentação
- Badge de saldo: 🟢 normal | 🟡 igual ou abaixo do mínimo | 🔴 zerado
- **Excluir: só o Almoxarife**, e somente livros **sem movimentações nem reservas** (rastreabilidade)

**Professor:**
- Mesma listagem, **filtrada automaticamente pela sua matéria** (RN8)
- Somente leitura

### 6.3 Movimentações: Almoxarife e Coordenador

**Histórico (`/movimentacoes`):**
- Tabela paginada (20 por página) com todas as entradas e saídas
- Filtros: tipo, livro e período (data inicial / data final), com botão "Limpar"
- Colunas: data/hora + tempo relativo, tipo, livro, quantidade, observação e quem registrou

**Registrar (`/movimentacoes/registrar`):**
- **Livro:** combobox com busca instantânea (Alpine.js), agrupado por matéria e com o saldo de cada livro
- **Tipo:** Entrada (verde) ou Saída (vermelho)
- **Quantidade:** mínimo 1
- **Observação:** obrigatória para saídas, opcional para entradas
- Saída maior que o saldo → mensagem de erro no campo quantidade (RN1)
- Entrada → notifica os professores da matéria do livro (RN9)

### 6.4 Reservas (`/reservas`)

**Fluxo completo:**
```
Professor cria a solicitação (vários livros de uma vez)
       ↓
Uma reserva "Pendente" por livro
       ↓
Badge âmbar no menu "Reservas" da gestão + lista no Dashboard
       ↓
Almoxarife ou Coordenador clica em "Dar Baixa" → modal de confirmação
       ↓
ReservaService (em UMA transação, com a reserva travada):
   confere se ainda está pendente → registra a saída (valida saldo) → status "Retirada"
```

**Professor, nova solicitação (`/reservas/nova`):**
- Lista os livros da sua matéria com checkbox e quantidade por linha
- Resumo dinâmico dos selecionados
- Um único envio cria todas as reservas numa transação
- O servidor recusa livros de outra matéria, mesmo que o navegador os envie

**Gestão das reservas:**
- Filtro por status: Todas / Pendentes / Retiradas / Canceladas
- Quantidade em vermelho quando o saldo atual não atende à reserva
- Reserva já retirada ou cancelada não recebe nova baixa nem cancelamento

### 6.5 Notificações (`/notificacoes`): Professor

- Lista de avisos de chegada de livros da sua matéria
- As que ainda não tinham sido lidas aparecem **destacadas como "Nova"** nessa visita. Ao abrir a página, todas passam a lidas (o badge do menu zera)
- Badge vermelho no menu com a contagem de não lidas
- O professor pode remover notificações individualmente

### 6.6 Usuários (`/usuarios`): Almoxarife

**Listagem:** busca por nome ou e-mail, filtro por perfil e badge colorido por perfil. O usuário logado aparece como "(você)".

**Proteções na exclusão:**
- Não é possível excluir a si mesmo
- Não é possível excluir o único almoxarife
- Não é possível excluir quem tem **movimentações ou reservas** no histórico (aparece uma mensagem; não há erro 500)
- Ao excluir, os tokens da API e as notificações do usuário também são removidos

**Criar / editar:**
- Nome, e-mail, senha (mínimo 6 caracteres) + confirmação
- Perfil: Almoxarife, Coordenador ou Professor
- **Matéria** obrigatória para professores, com autocomplete das matérias já cadastradas
- Na edição, a senha é opcional (em branco mantém a atual)
- O almoxarife **não pode alterar o próprio perfil**. A regra vale também no servidor

### 6.7 Recursos gerais da interface

| Recurso | Como funciona |
|---|---|
| **Menu por perfil** | O menu lateral mostra só o que o perfil pode acessar (ver [5.1](#51-perfis-rf2)) |
| **Celular e tablet** | Em telas pequenas, o menu vira uma "gaveta" aberta pelo botão ☰ da barra superior e fecha sozinho ao trocar de página |
| **Mensagens rápidas (toasts)** | Avisos verdes/vermelhos no canto da tela. Quando a ação troca de página (ex.: salvar um livro), a mensagem é guardada na sessão e aparece na página seguinte (trait `App\Livewire\Concerns\ExibeToasts`) |
| **Navegação sem recarregar** | `wire:navigate`: a troca entre telas é rápida, como num aplicativo |
| **Páginas de erro** | 403 (acesso negado), 404, 419 (sessão expirada), 429 (muitas tentativas) e 500 em português, no visual do sistema, com botão para voltar à tela inicial do perfil |
| **Idioma e horário** | Mensagens de validação e datas relativas ("há 2 dias") em português; horário de Brasília |
| **Proteção contra clique duplo** | Os botões de salvar/registrar/dar baixa ficam desabilitados enquanto a ação está sendo processada |
| **Ícone do sistema (favicon)** | Livro aberto branco sobre o laranja da marca, na aba do navegador, na tela inicial do celular e no atalho da Área de Trabalho. Arquivos em `public/` (`favicon.svg`, `favicon.ico` com 7 tamanhos, `apple-touch-icon.png`), declarados em `resources/views/partials/favicon.blade.php` com versão automática para não ficar preso no cache |

---

## 7. Regras de Negócio

### 7.1 Regras do documento oficial (RN1–RN6)

| Regra | Descrição | Onde é aplicada |
|---|---|---|
| RN1 | Estoque não pode ficar negativo | `EstoqueService::registrarSaida()` valida o saldo **dentro da transação, com a linha travada** (`lockForUpdate`) e lança `DomainException`. Reforço no banco: `saldo_atual` é UNSIGNED |
| RN2 | Quantidade deve ser maior que zero | Validação `min:1` (Form Requests e Livewire) + `EstoqueService` |
| RN3 | ISBN deve ser único | Índice UNIQUE na migration + validação `unique:livros,isbn` |
| RN4 | Toda movimentação registra usuário e data/hora | `EstoqueService` grava `user_id` do usuário autenticado e `data_hora = now()` |
| RN5 | Entrada/saída são atômicas | `DB::transaction()` envolve a atualização do saldo e a criação da movimentação |
| RN6 | Nível mínimo de estoque | Cada livro tem `estoque_minimo` (padrão 10). A API aceita `?minimo=N` para usar outro valor |

### 7.2 Regras adicionais do sistema (RN7–RN12)

| Regra | Descrição | Onde é aplicada |
|---|---|---|
| RN7 | Só professores criam reservas, e apenas de livros da sua matéria | Rota `role:professor` + `ReservaService::criarSolicitacao()` |
| RN8 | Professor vê apenas os livros da sua matéria | Escopo `Livro::visivelPara($user)`, usado na web e na API |
| RN9 | Entrada notifica os professores da matéria | `Movimentacoes\Registrar` → `NovaEntradaLivro` |
| RN10 | Baixa de reserva: só se pendente, valida saldo e registra a saída na mesma transação | `ReservaService::darBaixa()` |
| RN11 | Histórico preservado: livro ou usuário com movimentações/reservas não pode ser excluído | FKs `RESTRICT` + checagem prévia em `Livros\Index` e `Usuarios\Index` |
| RN12 | Sempre existe ao menos um almoxarife, e ele não altera o próprio perfil nem se exclui | `Usuarios\Index` e `Usuarios\Editar` |

---

## 8. API RESTful

> **Base URL:** `/api`
> **Autenticação:** `Authorization: Bearer {token}` (Sanctum)
> **Formato:** JSON em **todas** as respostas, inclusive nos erros, mesmo sem o cabeçalho `Accept: application/json`

### 8.1 Endpoints

| Método | Rota | Perfis | Descrição |
|---|---|---|---|
| POST | `/api/auth/login` | Público | Login com `email` + `senha` → token |
| POST | `/api/auth/logout` | Todos | Revoga o token atual |
| GET | `/api/livros` | Todos¹ | Lista paginada (15/página). Filtros: `titulo`, `isbn`, `materia` |
| GET | `/api/livros/{id}` | Todos¹ | Dados e saldo de um livro |
| GET | `/api/livros/{id}/saldo` | Todos¹ | Saldo, mínimo e indicador `baixo_estoque` |
| POST | `/api/livros` | Almoxarife, Coordenador | Cadastra livro (`titulo`, `isbn`, `materia`, `estoque_minimo`?) |
| POST | `/api/stock/entries` | Almoxarife, Coordenador | Entrada (`livro_id`, `quantidade`, `observacao`?) |
| POST | `/api/stock/exits` | Almoxarife, Coordenador | Saída (`livro_id`, `quantidade`, `observacao`) |
| GET | `/api/stock/low` | Almoxarife, Coordenador | Livros em baixo estoque, do menor para o maior saldo. Opcional: `?minimo=N` |
| GET | `/api/movimentacoes` | Almoxarife, Coordenador | Histórico paginado (20/página). Filtros: `livro_id`, `user_id`, `tipo`, `data_inicio`, `data_fim` (AAAA-MM-DD) |

¹ O professor recebe apenas os livros da sua matéria. Livros de outra matéria retornam 404.

### 8.2 Exemplos

**Login:**
```http
POST /api/auth/login
{ "email": "almoxarife@senai.br", "senha": "senha123" }
```
```json
{
    "token": "1|AbCdEf...",
    "usuario": { "id": 1, "nome": "Carlos Almoxarife", "email": "almoxarife@senai.br", "perfil": "almoxarife", "materia": null }
}
```

**Entrada de estoque (201):**
```json
{
    "mensagem": "Entrada registrada com sucesso.",
    "saldo_atual": 45,
    "livro": { "id": 1, "titulo": "Algoritmos e Lógica de Programação", "saldo_atual": 45, "...": "..." },
    "movimentacao": { "id": 12, "tipo": "entrada", "quantidade": 10, "data_hora": "...", "livro": { "...": "..." }, "user": { "id": 1, "name": "Carlos Almoxarife" } }
}
```

**Saída com estoque insuficiente (422):**
```json
{ "mensagem": "Estoque insuficiente. Saldo atual: 3 | Solicitado: 10." }
```

**Erro de validação (422):** formato padrão do Laravel, com as mensagens em português
```json
{
    "message": "A quantidade deve ser maior que zero.",
    "errors": { "quantidade": ["A quantidade deve ser maior que zero."] }
}
```

**Sem token (401) / sem permissão (403) / não encontrado (404):**
```json
{ "mensagem": "Não autenticado. Envie um token válido no cabeçalho Authorization: Bearer {token}." }
{ "mensagem": "Seu perfil não tem permissão para acessar este recurso." }
{ "mensagem": "Recurso não encontrado." }
```

### 8.3 Códigos HTTP utilizados

| Código | Quando |
|---|---|
| 200 | Consulta ou operação bem-sucedida (inclui a saída de estoque) |
| 201 | Recurso criado (livro, entrada de estoque) |
| 401 | Token ausente, inválido ou revogado / login com credenciais erradas |
| 403 | O perfil não tem permissão para a ação |
| 404 | Recurso não encontrado (ou livro fora da matéria do professor) |
| 405 | Método HTTP não permitido na rota |
| 422 | Erro de validação (inclui ISBN duplicado) ou regra de negócio (estoque insuficiente) |
| 429 | Muitas tentativas de login em pouco tempo |

> O documento oficial cita 400 e 409 como possíveis. O sistema segue a convenção do Laravel de responder **422** tanto para dados inválidos quanto para ISBN duplicado, e por isso não usa 400 nem 409.

Para testar todos os endpoints, use a coleção [`docs/SenaiStock.postman_collection.json`](docs/SenaiStock.postman_collection.json) (ver [13.2](#132-coleção-postman)).

---

## 9. Serviços (Services)

Os *Services* concentram as regras de negócio. Controllers da API e componentes Livewire só validam a entrada e chamam o serviço, então **a web e a API seguem exatamente as mesmas regras**.

### 9.1 `AuthService` (`app/Services/AuthService.php`)

| Método | O que faz |
|---|---|
| `login(email, senha)` | Confere a senha com `Hash::check()` e cria um token Sanctum |
| `logout(User)` | Apaga o token usado na requisição |

### 9.2 `EstoqueService` (`app/Services/EstoqueService.php`)

| Método | Parâmetros | O que faz |
|---|---|---|
| `registrarEntrada()` | `Livro, int $quantidade, User, string $observacao = ''` | Soma ao saldo e grava a movimentação (transação) |
| `registrarSaida()` | `Livro, int $quantidade, User, string $observacao = ''` | Valida o saldo (RN1), subtrai e grava a movimentação (transação) |
| `listarBaixoEstoque()` | `?int $minimo = null` | Livros com `saldo_atual ≤ estoque_minimo` (ou `≤ $minimo`), do menor para o maior saldo |

**Diagrama de sequência: saída de estoque pela API (RF6):**

```mermaid
sequenceDiagram
    autonumber
    actor U as Almoxarife ou Coordenador
    participant C as EstoqueController
    participant S as EstoqueService
    participant DB as MySQL

    U->>C: POST /api/stock/exits com token, livro_id, quantidade e observacao
    Note over C: auth:sanctum confere o token (RF1)<br/>role:almoxarife,coordenador confere o perfil (RF2)<br/>SaidaEstoqueRequest valida os dados (RN2)
    C->>S: registrarSaida(livro, quantidade, usuario, observacao)
    S->>DB: BEGIN (inicio da transacao - RN5)
    S->>DB: SELECT livro FOR UPDATE (trava a linha)
    alt saldo menor que a quantidade (RN1)
        S->>DB: ROLLBACK
        S-->>C: DomainException
        C-->>U: 422 Estoque insuficiente
    else saldo suficiente
        S->>DB: UPDATE livros SET saldo_atual = saldo_atual - quantidade
        S->>DB: INSERT movimentacoes com user_id e data_hora (RN4)
        S->>DB: COMMIT
        S-->>C: Movimentacao
        C-->>U: 200 com saldo_atual e movimentacao
    end
```

> Imagem para o documento PDF: [`docs/diagramas/sequencia-saida.png`](docs/diagramas/sequencia-saida.png).

**Por que reler o livro com `lockForUpdate`?** Se duas pessoas registrarem uma saída do mesmo livro ao mesmo tempo, as duas poderiam ler "saldo 10" e retirar 8 cada uma. Com a trava, a segunda operação espera a primeira terminar e enxerga o saldo já atualizado (2), e a saída é bloqueada. O teste `EstoqueServiceTest` simula esse cenário.

### 9.3 `ReservaService` (`app/Services/ReservaService.php`)

| Método | O que faz |
|---|---|
| `criarSolicitacao(User, [livro_id => qtd], observacao)` | Valida quantidades e se os livros são da matéria do professor, e cria as reservas numa transação |
| `darBaixa(int $reservaId, User)` | Trava a reserva, confere se está pendente, registra a saída (via `EstoqueService`) e marca como "retirada", **tudo numa transação** |
| `cancelar(int $reservaId, User)` | Trava a reserva, confere se está pendente e cancela. O professor só encontra as próprias |

---

## 10. Notificações

O sistema usa o **canal `database`** do Laravel (tabela `notifications`).

```
Entrada registrada em /movimentacoes/registrar
       ↓
Busca: User::where('perfil', Professor)->where('materia', $livro->materia)
       ↓
$professor->notify(new NovaEntradaLivro($livro, $quantidade))
       ↓
Gravado em notifications: { livro_id, livro_titulo, materia, quantidade, mensagem }
       ↓
Toast para quem registrou: "Entrada registrada com sucesso! N professor(es) de <matéria> notificado(s)."
```

---

## 11. Credenciais de Demonstração

Criadas pelo `php artisan migrate:fresh --seed`. **Use apenas em desenvolvimento.**

| Perfil | E-mail | Senha | Matéria |
|---|---|---|---|
| Almoxarife | `almoxarife@senai.br` | `senha123` | — |
| Coordenador | `coordenacao@senai.br` | `senha123` | — |
| Professor | `coordenador@senai.br` | `senha123` | Programação |
| Professor | `prof.redes@senai.br` | `senha123` | Redes |
| Professor | `prof.eletro@senai.br` | `senha123` | Eletrotécnica |

> O e-mail `coordenador@senai.br` foi mantido das versões anteriores para não quebrar a rotina de quem já usava o sistema, mas hoje ele pertence a uma **professora**. A coordenação usa `coordenacao@senai.br`.

**Dados de demonstração:** 13 livros e um histórico de 30 dias. O saldo de cada livro é **calculado a partir das movimentações** (Σ entradas − Σ saídas), então saldo e auditoria sempre conferem. Há livros abaixo do mínimo e um zerado, para demonstrar os alertas.

---

## 12. Como Executar

### 12.1 Jeito mais fácil: clique duplo (Windows)

Clique duas vezes em **`Iniciar SenaiStock.bat`** (na raiz do repositório) ou no atalho **SenaiStock** da Área de Trabalho. O sistema abre no navegador. Para encerrar, pressione ENTER na janela preta ou feche a janela.

**O que o iniciador faz** (`scripts/windows/senaistock.ps1`):

| Etapa | Detalhe |
|---|---|
| Encontra os programas | PHP 8.3+, MySQL e Node: primeiro no PATH, depois dentro do Laragon (`C:\laragon` ou `D:\laragon`). **Não abre a tela do Laragon** |
| Dependências | Na primeira vez: `composer install` (precisa de internet), cria o `.env` e gera a chave |
| Banco de dados | Liga um MySQL próprio na **porta 3307**, com os dados em `%LOCALAPPDATA%\SenaiStock\mysql`. Fica separado do MySQL do Laragon (porta 3306), e os dados não vão para o git. Sem MySQL disponível, usa **SQLite** (`database/database.sqlite`) |
| Tabelas e dados | `php artisan senaistock:preparar`: aplica as migrations e carrega os dados de demonstração **só se o banco estiver vazio** (o que for cadastrado é mantido) |
| CSS/JS | Roda `npm run build` na primeira vez e sempre que houver mudanças nas telas |
| Servidor | `php artisan serve` na primeira porta livre entre 8000 e 8010, e abre o navegador |
| Encerramento | Desliga o servidor web e o MySQL |

**Outros atalhos** (em `scripts/windows/`):

| Arquivo | Para quê |
|---|---|
| `Restaurar dados de demonstracao.bat` | Apaga os dados do modo clique duplo e recria os dados de demonstração (`senaistock:restaurar`) |
| `Parar SenaiStock.bat` | Desliga o servidor e o MySQL caso tenham ficado ligados |
| `Criar atalho na Area de Trabalho.bat` | Cria o atalho **SenaiStock** na Área de Trabalho |
| `Rodar testes automatizados.bat` | Roda os 98 testes (PHPUnit) e mostra o resultado. Não altera os dados |

> Os registros (logs) do iniciador ficam em `%LOCALAPPDATA%\SenaiStock\logs`. Para começar do zero absoluto, feche o sistema e apague a pasta `%LOCALAPPDATA%\SenaiStock`.

### 12.2 Pelo terminal (desenvolvedores)

#### Pré-requisitos
- PHP 8.3+ (extensões `pdo_mysql`, `mbstring`, `openssl`; `pdo_sqlite` para rodar os testes)
- Composer
- MySQL 8.x
- Node.js 18+

> O **Laragon** já traz todos esses itens.

#### Instalação do zero (um comando)

Com o MySQL ligado (no Laragon: **Iniciar Tudo**):

```bash
cd Projeto
composer setup
php artisan serve
```

O `composer setup` executa, em ordem: `composer install` → cria o `.env` a partir do `.env.example` → `php artisan key:generate` → `php artisan migrate --seed --force` (**cria o banco `senaistock` sozinho** se ele não existir) → `npm install` → `npm run build`.

Acesse: `http://127.0.0.1:8000`

#### Instalação passo a passo

```bash
cd Projeto

# 1. Dependências PHP
composer install

# 2. Arquivo de configuração + chave da aplicação (sem isso o sistema não sobe)
cp .env.example .env
php artisan key:generate

# 3. Confira o banco no .env (o padrão já é o do Laragon)
#    DB_CONNECTION=mysql
#    DB_DATABASE=senaistock
#    DB_USERNAME=root
#    DB_PASSWORD=

# 4. Tabelas + dados de demonstração (--force cria o banco se não existir)
php artisan migrate:fresh --seed --force

# 5. CSS/JS
npm install && npm run build

# 6. Servidor
php artisan serve
```

#### Atualizando um banco de uma versão anterior

```bash
php artisan migrate
```

Esse comando aplica só as migrations novas:
- adiciona o perfil `professor` e converte cada usuário `coordenador` **com matéria** em `professor` (o coordenador sem matéria continua coordenador);
- transforma `saldo_atual`/`estoque_minimo` em UNSIGNED e ajusta `materia` para 180 caracteres.

Para a demonstração, o recomendado é **recriar o banco** com `php artisan migrate:fresh --seed`, pelos motivos abaixo:
- o histórico de demonstração antigo não fechava com os saldos;
- o fuso horário mudou de UTC para `America/Sao_Paulo`, então registros antigos apareceriam com 3 horas de diferença;
- o usuário `coordenacao@senai.br` só é criado pelo seed.

#### Configurações relevantes do `.env`

| Variável | Valor | Por quê |
|---|---|---|
| `APP_TIMEZONE` | `America/Sao_Paulo` | Horários e o "hoje" do Dashboard no horário de Brasília |
| `APP_LOCALE` | `pt_BR` | Mensagens de validação e datas relativas ("há 2 dias") em português |
| `DB_CONNECTION` | `mysql` | Banco usado pelo projeto |

---

## 13. Testes

### 13.1 Testes automatizados (PHPUnit)

**Sem terminal:** clique duas vezes em `scripts/windows/Rodar testes automatizados.bat`. A janela lista cada teste e termina com "TODOS OS TESTES PASSARAM". Pelo terminal:

```bash
php artisan test
```

Os testes usam **SQLite em memória** (configurado no `phpunit.xml`), então **não alteram o seu banco MySQL**. São 98 testes, organizados assim:

| Arquivo | O que cobre |
|---|---|
| `tests/Unit/PerfilUsuarioTest.php` | Regras de perfil do model `User` |
| `tests/Feature/Api/AutenticacaoApiTest.php` | RF1/RF10: login, 401 sem token, 422 em JSON sem `Accept`, logout revoga o token, limite de tentativas |
| `tests/Feature/Api/EstoqueApiTest.php` | RF3–RF9, RN1–RN3, RN6, RN8 e as permissões por perfil na API |
| `tests/Feature/EstoqueServiceTest.php` | RN1 com duas telas abertas ao mesmo tempo (concorrência), RN2 |
| `tests/Feature/Web/AcessoPorPerfilTest.php` | Matriz de permissões: cada perfil × cada tela |
| `tests/Feature/Web/TelasComDadosTest.php` | Todas as telas carregam com os dados de demonstração |
| `tests/Feature/Livewire/ReservasTest.php` | Autorização das ações, baixa atômica, baixa dupla, cancelamento só das próprias reservas |
| `tests/Feature/Livewire/LivrosEUsuariosTest.php` | Exclusão de livros/usuários, notificações, próprio perfil |
| `tests/Feature/Web/ExperienciaDoUsuarioTest.php` | Toast após redirecionamento, notificações novas, páginas de erro, menu para celular |
| `tests/Feature/SeederTest.php` | O saldo de cada livro confere com o histórico de demonstração |
| `tests/Feature/ComandosArtisanTest.php` e `ComandoRestaurarTest.php` | `senaistock:preparar` não apaga dados; `senaistock:restaurar` recria a demonstração |

> A suíte foi executada também contra **MySQL 8.4** (mesma versão do Laragon), incluindo a atualização de um banco no formato antigo e o *rollback* das migrations novas.

### 13.2 Coleção Postman

Arquivo: [`docs/SenaiStock.postman_collection.json`](docs/SenaiStock.postman_collection.json) (RNF7)

1. No Postman: **Import** → selecione o arquivo
2. Abra o sistema (clique duplo em `Iniciar SenaiStock.bat`, ou `php artisan serve`). O endereço padrão da coleção é `http://127.0.0.1:8000/api`; se o sistema abrir em outra porta, ajuste a variável `base_url` da coleção
3. Abra a coleção → **Run** (Runner) e execute as 6 pastas na ordem

As requisições de login salvam o token automaticamente, e cada requisição confere o status HTTP esperado (200, 201, 401, 403, 404, 422). O relatório do Runner pode ser exportado como **evidência de testes**.

**Resultado verificado:** a coleção foi executada com o **Newman** (o executor oficial do Postman pela linha de comando) contra o sistema com os dados de demonstração: **29 requisições, 29 testes, 0 falhas**. Para repetir:

```bash
npx newman run docs/SenaiStock.postman_collection.json
```

---

## 14. Log de Desenvolvimento

### Fase 1: Base (Laravel + MySQL + Login)
- Projeto iniciado com Laravel 13 e PHP 8.3, banco MySQL 8.4 (Laragon)
- `LoginController` com autenticação via sessão
- Enum `PerfilUsuario` (Almoxarife / Coordenador)
- Migrations: `users` (+ `perfil`), `livros`, `movimentacoes`
- Models `User`, `Livro`, `Movimentacao`
- `EstoqueService` com `registrarEntrada()`, `registrarSaida()`, `listarBaixoEstoque()`
- API REST: `AuthController`, `LivroController`, `EstoqueController`, `MovimentacaoController`
- Seeders com 13 livros didáticos e histórico de movimentações

### Fase 2: Migração para Livewire + Tailwind (abandono do Filament)
**Motivo:** mais controle sobre a interface e menos dependência de um pacote pesado.
- Removido o Filament 5.6; adicionado o Livewire 4 standalone
- Layout com menu lateral por perfil, toasts (Alpine.js) e `wire:navigate`
- Componentes: Dashboard, Livros (Index/Criar/Editar), Movimentações (Index/Registrar)
- Middleware `EnsureRole`

### Fase 3: Sistema de Reservas
- Tabela `reservas`, enum `StatusReserva` e model `Reserva`
- Solicitação de vários livros num único envio (transação)
- Dar baixa → saída automática no estoque; badge de pendentes no menu

### Fase 4: Notificações + Matéria dos Professores
- Campo `materia` em `users`; filtro automático de livros por matéria
- Notificação `NovaEntradaLivro` (canal database) e tela de notificações

### Fase 5: Gerenciamento de Usuários
- Listagem, cadastro e edição de usuários, com proteções na exclusão

### Fase 6: Ajustes de UX
- Combobox de livros com busca instantânea em Registrar Movimentação
- Professor cai direto em Livros após o login

### Fase 7: Revisão de qualidade e segurança
- **Perfis alinhados ao documento oficial (RF2):** novo perfil **Professor**. O Coordenador voltou a ser perfil de gestão (dashboard, livros, movimentações, baixa de reservas)
- **Autorização no servidor** em todas as ações Livewire sensíveis + `#[Locked]` nos ids dos modais
- Middleware `role` com vários perfis e **negação por padrão**
- **API sempre em JSON:** 401/403/404/422/429 com mensagens em português, mesmo sem `Accept: application/json`
- **Concorrência (RN1/RN5):** `lockForUpdate` no `EstoqueService`; novo `ReservaService` com baixa atômica e proteção contra baixa dupla
- **Banco:** `saldo_atual` UNSIGNED; `materia` com 180 caracteres
- **Exclusão de usuário/livro com histórico:** mensagem amigável em vez de erro 500
- **Fuso horário** `America/Sao_Paulo` e **idioma** `pt_BR` (pasta `lang/pt_BR`)
- **Seeders consistentes:** o saldo é calculado a partir do histórico; usuário Coordenador de demonstração
- **Testes automatizados** + coleção Postman (RNF7)
- Limite de tentativas de login (web: 5/min, API: 10/min), contado por e-mail + IP

### Fase 8: Acabamento
- **Layout responsivo:** no celular o menu lateral vira gaveta (botão ☰ na barra superior)
- **Toasts após redirecionamento:** a mensagem é guardada na sessão e exibida na página seguinte (trait `ExibeToasts`)
- **Notificações:** as não lidas aparecem destacadas como "Nova" na primeira visita
- **Páginas de erro** 403, 404, 419, 429 e 500 em português, com botão de volta para a tela inicial do perfil
- **Instalação em um comando** (`composer setup`), que cria o banco se ele não existir
- **Diagramas** de classes, banco e sequência em Mermaid (nesta documentação), mais imagens para o PDF
- **Limpeza:** removidos os assets antigos do Filament, a pasta `memory/` e o PDF duplicado
- **Verificação no navegador** (Chrome): login por perfil, toast, menu no celular e bloqueio de acesso

### Fase 9: Iniciar com clique duplo
- **`Iniciar SenaiStock.bat`**: abre o sistema sem abrir o Laragon e sem digitar comandos (prepara tudo na primeira vez)
- MySQL próprio na porta 3307, com dados em `%LOCALAPPDATA%\SenaiStock` e SQLite como alternativa
- Comandos `senaistock:preparar` (não apaga dados) e `senaistock:restaurar`
- Atalhos para parar o sistema, restaurar os dados de demonstração e criar atalho na Área de Trabalho
- Atalho para rodar os testes automatizados sem terminal (`Rodar testes automatizados.bat`)
- **Ícone do sistema:** livro aberto na aba do navegador, no celular e no atalho da Área de Trabalho (antes o `favicon.ico` era um arquivo vazio, e o navegador mostrava o ícone de outro site guardado no cache)
- Diagrama de arquitetura e [Guia de Apresentação](docs/APRESENTACAO.md)

---

## 15. Decisões Técnicas (por que foi feito assim)

Esta seção explica as escolhas do projeto, com o problema que cada uma resolve. É o material para responder "por que vocês fizeram assim?".

### 15.1 Tecnologia

| Decisão | Motivo |
|---|---|
| **Laravel** | Framework PHP mais usado. Já traz autenticação, ORM (Eloquent), migrations, validação, filas e testes. O documento oficial pede Laravel + MySQL |
| **Sanctum para a API** | Tokens simples (Bearer) para uma API própria, sem a complexidade do OAuth. O token pode ser revogado no logout (RF10) |
| **Livewire em vez de Filament** | O projeto começou com Filament (painel pronto), mas ele limitava o visual e as regras por perfil. Com Livewire, cada tela é um componente PHP com controle total |
| **Livewire em vez de React/Vue** | A equipe trabalha em PHP. O Livewire dá reatividade sem uma segunda aplicação JavaScript, e as regras ficam num lugar só |
| **Tailwind CSS** | Estilos direto no HTML, visual consistente sem escrever CSS do zero |
| **MySQL** | Exigido pelo documento (RNF4). Suporta transações, chaves estrangeiras, colunas UNSIGNED e travas de linha (`FOR UPDATE`) |

### 15.2 Regras de negócio e segurança

| Decisão | Problema que resolve |
|---|---|
| **Regras nos Services** (`EstoqueService`, `ReservaService`) | A web e a API usam o mesmo código. Uma regra corrigida vale para os dois |
| **Transação + `lockForUpdate` na saída** | Duas pessoas tirando o mesmo livro ao mesmo tempo poderiam deixar o saldo negativo. A trava faz a segunda esperar e enxergar o saldo atualizado (RN1/RN5) |
| **`saldo_atual` UNSIGNED no banco** | Segunda barreira: mesmo que alguma regra falhe, o MySQL recusa saldo negativo |
| **`saldo_atual` fora do `$fillable`** | O saldo só muda por movimentação. Nenhum formulário consegue "editar" o saldo, então a auditoria sempre confere |
| **Movimentações imutáveis + FKs `RESTRICT`** | Não existe editar/excluir movimentação, e livro ou usuário com histórico não pode ser apagado (rastreabilidade) |
| **Autorização em cada ação Livewire** | No Livewire, o navegador consegue chamar qualquer método público. Esconder o botão não basta: o servidor confere o perfil de novo |
| **`#[Locked]` nos ids dos modais** | Impede que o navegador troque o id da reserva/livro/usuário que está sendo confirmado |
| **Middleware `role` que nega por padrão** | Um perfil digitado errado numa rota bloqueia em vez de liberar |
| **Terceiro perfil (Professor)** | O documento define o Coordenador como gestão. Usar "coordenador" para os professores contrariava o RF2 |
| **API sempre em JSON** | O Postman, por padrão, não envia `Accept: application/json`. Sem o ajuste, os erros viravam redirecionamento (302) para a tela de login |
| **422 para ISBN duplicado (e não 409)** | Convenção do Laravel: dado inválido enviado pelo cliente é erro de validação, com um formato de erro único |
| **Limite de tentativas de login** | Dificulta ataques de força bruta (web: 5/min, API: 10/min). O contador é por e-mail + IP e separado entre web e API, para que um usuário errando a senha não bloqueie os outros |
| **Senhas com bcrypt** (cast `hashed`) | A senha nunca é gravada em texto. Nem quem tem acesso ao banco consegue lê-la |

### 15.3 Dados, testes e entrega

| Decisão | Motivo |
|---|---|
| **Seeder calcula o saldo a partir do histórico** | Os dados de demonstração respeitam as mesmas regras do sistema: o saldo sempre bate com Σ entradas − Σ saídas |
| **`senaistock:preparar` não apaga dados** | O iniciador pode rodar todo dia sem perder o que foi cadastrado. Só o "Restaurar" volta à demonstração |
| **Testes em SQLite em memória** | Rápidos e sem risco de apagar o banco de desenvolvimento. A suíte também foi validada em MySQL 8.4 |
| **Iniciador por clique duplo** | Qualquer pessoa da banca consegue abrir o sistema sem saber Laravel. Usa um MySQL separado (porta 3307) para não interferir no Laragon |
| **Diagramas em Mermaid** | Ficam no próprio texto da documentação (versionados no Git) e o GitHub os desenha. As imagens PNG em `docs/diagramas/` são geradas a partir deles |
| **Fuso `America/Sao_Paulo` e idioma `pt_BR`** | Horários corretos e todas as mensagens em português |

---

## 16. Mapa da Documentação

| Documento | Para quem | Conteúdo |
|---|---|---|
| [README.md](../README.md) (raiz) | Quem chega no repositório | Visão geral, como abrir, usuários de demonstração |
| [docs/APRESENTACAO.md](docs/APRESENTACAO.md) | A equipe, no dia da apresentação | Roteiro da demonstração, perguntas da banca, checklist e plano B |
| **DOCUMENTACAO.md** (este arquivo) | Avaliadores e equipe | Documentação técnica completa |
| [DEVELOPMENT.md](DEVELOPMENT.md) | Quem vai mexer no código | Convenções, checklist para telas novas, status dos requisitos |
| [README.md](README.md) (pasta Projeto) | Desenvolvedores | Instalação pelo terminal e comandos úteis |
| [docs/SenaiStock.postman_collection.json](docs/SenaiStock.postman_collection.json) | Quem testa a API | 29 requisições com testes automáticos |
| [docs/ATUALIZACAO_DO_DOCUMENTO_PDF.md](docs/ATUALIZACAO_DO_DOCUMENTO_PDF.md) | A equipe | O que atualizar no PDF oficial |
| [docs/diagramas/](docs/diagramas/) | Slides e PDF | Arquitetura, classes, banco e sequência (PNG) |
| [docs/prints/](docs/prints/) | Slides e plano B | 13 capturas de tela reais: login, dashboard, livros, movimentações, histórico, professor, reservas, 403 e celular |
| `Documentação/…pdf` (raiz) | Avaliadores | Documento oficial de requisitos |
