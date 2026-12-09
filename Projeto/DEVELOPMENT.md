# SenaiStock — Guia de Desenvolvimento

**Projeto:** Controle de Estoque de Livros Didáticos, SENAI Limeira
**Stack:** Laravel 13 + Livewire 4 + Tailwind CSS 4 + MySQL 8 + Laravel Sanctum
**Autores:** Diogo Scherrer, Gabriel Furtunato, Gabriel Xavier

Este guia é para quem vai **mexer no código**. Banco de dados, endpoints, regras de negócio e telas estão descritos na [documentação técnica](DOCUMENTACAO.md).

---

## 1. Ambiente de desenvolvimento

O ambiente recomendado é o **Laragon** (PHP 8.3, MySQL 8.4, Node.js e Composer já inclusos). Inicie o MySQL pelo Laragon ("Iniciar Tudo") e rode:

```bash
composer setup        # instala tudo, cria o .env e a chave, cria o banco, migra, popula e compila o CSS
php artisan serve
```

O `composer setup` cria o banco `senaistock` automaticamente se ele não existir. Para trabalhar no visual, use `npm run dev` no lugar do build (o CSS recarrega sozinho).

> **Só quer usar ou apresentar o sistema?** Clique duas vezes em `Iniciar SenaiStock.bat`, na raiz do repositório (detalhes na [seção 12.1 da documentação](DOCUMENTACAO.md#121-jeito-mais-fácil-clique-duplo-windows)). Esse modo usa um MySQL próprio na porta 3307, separado do banco do Laragon, então **os dados dos dois modos são diferentes**.

| Comando | Para quê |
|---|---|
| `php artisan test` | Roda todos os testes (SQLite em memória, não mexe no MySQL) |
| `php artisan test --filter=ReservasTest` | Roda só um arquivo ou teste |
| `php artisan migrate:fresh --seed` | Recria o banco com os dados de demonstração |
| `php artisan route:list --except-vendor` | Lista as rotas e os controllers/componentes |
| `npm run build` | Gera o CSS/JS de produção em `public/build` |

---

## 2. Convenções do código

### 2.1 Onde colocar cada coisa

| O quê | Onde | Exemplo |
|---|---|---|
| Regra de negócio | `app/Services` | `EstoqueService::registrarSaida()` valida o saldo |
| Validação de dados da API | `app/Http/Requests` | `SaidaEstoqueRequest` exige `observacao` |
| Validação de formulário web | método `rules()` do componente Livewire | `Livros\Criar::rules()` |
| Quem pode fazer o quê | `User` (`podeGerenciarEstoque()`, `temPerfil()`) + middleware `role` | `->middleware('role:almoxarife,coordenador')` |
| Valores fixos (tipos, status, perfis) | `app/Enums` | `TipoMovimentacao::Saida` |
| Consultas reutilizáveis | escopos no model | `Livro::visivelPara($user)` |
| Textos de validação genéricos | `lang/pt_BR/validation.php` | nomes amigáveis dos campos em `attributes` |

**Controllers e componentes Livewire devem ser enxutos:** validam a entrada, chamam um *Service* e montam a resposta. Assim a API e a interface web seguem exatamente as mesmas regras.

### 2.2 Regras de ouro

1. **O saldo só muda pelo `EstoqueService`.** `saldo_atual` está fora do `$fillable` de propósito. Nunca faça `$livro->update(['saldo_atual' => ...])`.
2. **Autorização no servidor, sempre.** Esconder um botão na view não protege nada: qualquer método público de um componente Livewire pode ser chamado pelo navegador. Toda ação sensível começa com `abort_unless(auth()->user()->..., 403)`.
3. **Ids de confirmação usam `#[Locked]`** (ex.: `confirmBaixa`), para que o navegador não consiga trocá-los.
4. **Operações que alteram mais de uma tabela vão numa transação** (`DB::transaction`). Se precisam ler um valor e decidir com base nele (saldo, status), leia com `lockForUpdate()` **dentro** da transação.
5. **Histórico é imutável.** Não crie edição/exclusão de movimentações. Livros e usuários com histórico não podem ser excluídos.
6. **Mensagens para o usuário em português.** Escreva as mensagens de validação específicas no próprio Request/componente; as genéricas vêm de `lang/pt_BR`.
7. **Toasts:** use o trait `App\Livewire\Concerns\ExibeToasts`. Para mensagem na mesma página, `$this->toast('success', '...')`. Se a ação redireciona, use `$this->redirecionarComToast($url, 'success', '...')`, porque o `wire:navigate` troca o `<body>` inteiro e um toast comum sumiria junto com a página antiga.
8. **Classes CSS montadas em PHP** (ex.: `classesBadge()` nos enums) só entram no CSS se o arquivo estiver nas linhas `@source` de `resources/css/app.css`. Depois de mudar o visual, rode `npm run build`.
9. **Toda regra nova ganha um teste** em `tests/Feature` (veja os existentes como modelo).

### 2.3 Checklist para criar uma tela ou ação nova

- [ ] Rota em `routes/web.php` (ou `api.php`) dentro do grupo de perfil correto
- [ ] Se a tela for compartilhada entre perfis: `abort_unless(...)` em **cada** ação sensível do componente
- [ ] Regra de negócio num *Service*, não no componente
- [ ] Link no menu lateral (`resources/views/layouts/app.blade.php`) só para os perfis permitidos
- [ ] Linha nova na matriz de `tests/Feature/Web/AcessoPorPerfilTest.php`
- [ ] Teste da regra de negócio e da autorização
- [ ] Atualizar a tabela de permissões em [DOCUMENTACAO.md §5.1](DOCUMENTACAO.md#51-perfis-rf2)

---

## 3. Requisitos: status e evidências

Os requisitos são os do documento oficial (PDF em `Documentação/`). A coluna **Evidência** aponta o teste automatizado que comprova cada um.

### 3.1 Requisitos Funcionais

| RF | Requisito | Status | Evidência |
|---|---|:---:|---|
| RF1 | Autenticação (login retorna token; rotas protegidas bloqueiam sem token) | ✅ | `Api/AutenticacaoApiTest` |
| RF2 | Perfis e permissões (Almoxarife, Coordenador + Professor) | ✅ | `Web/AcessoPorPerfilTest`, `Api/EstoqueApiTest` |
| RF3 | Cadastro de livros (ISBN único, retorna JSON) | ✅ | `test_coordenador_pode_cadastrar_livro...`, `test_isbn_duplicado_retorna_422` |
| RF4 | Listagem paginada com filtros | ✅ | `test_listagem_e_paginada_e_filtra_por_titulo` |
| RF5 | Entrada de estoque | ✅ | `test_entrada_soma_ao_saldo_e_registra_autor_e_data` |
| RF6 | Saída de estoque (valida saldo, exige observação) | ✅ | `test_saida_maior_que_o_saldo_retorna_422...`, `test_saida_exige_observacao` |
| RF7 | Consulta de saldo por livro | ✅ | `test_consulta_de_saldo_retorna_dados_do_livro` |
| RF8 | Baixo estoque (mínimo padrão ou parâmetro, ordenado pelo menor saldo) | ✅ | `test_baixo_estoque_usa_o_minimo...`, `test_baixo_estoque_aceita_parametro_minimo` |
| RF9 | Histórico com filtros e paginação | ✅ | `test_historico_filtra_por_tipo_e_periodo` |
| RF10 | Logout revoga o token | ✅ | `test_logout_revoga_o_token` |

### 3.2 Regras de Negócio

| RN | Regra | Status | Evidência |
|---|---|:---:|---|
| RN1 | Estoque não fica negativo (inclusive com acessos simultâneos) | ✅ | `EstoqueServiceTest`, `test_baixa_nao_pode_ser_feita_duas_vezes` |
| RN2 | Quantidade > 0 | ✅ | `test_quantidade_zero_ou_negativa_retorna_422` |
| RN3 | ISBN único | ✅ | `test_isbn_duplicado_retorna_422` |
| RN4 | Movimentação registra autor e data/hora | ✅ | `test_entrada_soma_ao_saldo_e_registra_autor_e_data` |
| RN5 | Operações atômicas | ✅ | `test_baixa_sem_saldo_nao_altera_estoque_nem_status` |
| RN6 | Nível mínimo de estoque | ✅ | testes de `stock/low` |

### 3.3 Requisitos Não Funcionais

| RNF | Requisito | Como é atendido |
|---|---|---|
| RNF1 | API REST, JSON, status HTTP corretos | Todas as rotas `/api/*` respondem JSON, inclusive erros (`bootstrap/app.php`) |
| RNF2 | Segurança | Sanctum, bcrypt, Form Requests, autorização no servidor, limite de tentativas de login |
| RNF3 | Qualidade de código | Controllers enxutos, Services, Form Requests, Enums, escopos de consulta |
| RNF4 | Persistência e integridade | FKs `RESTRICT`, `UNIQUE` no ISBN, colunas `UNSIGNED`, índices |
| RNF5 | Performance | Paginação, eager loading com colunas selecionadas, índices nos filtros |
| RNF6 | Versionamento | Git + GitHub |
| RNF7 | Testabilidade | 98 testes PHPUnit + [coleção Postman](docs/SenaiStock.postman_collection.json) |

---

## 4. Histórico de desenvolvimento

| Sprint / Fase | Entregas |
|---|---|
| Levantamento e modelagem | Documento de requisitos (RF/RN/RNF), MoSCoW, diagramas de classe, sequência e banco, protótipo no Figma |
| Fundação | Laravel 13 + Sanctum, migrations (`users.perfil`, `livros`, `movimentacoes`), enums e models |
| Autenticação e estoque | `AuthService`, `EstoqueService`, Form Requests, controllers e rotas da API |
| Histórico e consultas | Histórico com filtros, baixo estoque e consulta de saldo |
| Interface web | Primeiro com Filament, depois migrada para **Livewire + Tailwind** (mais controle visual) |
| Reservas e notificações | Reservas em lote, baixa com saída automática, notificações por matéria, gerenciamento de usuários |
| Revisão de qualidade e segurança | Perfil Professor, autorização no servidor, API sempre em JSON, travas de concorrência, fuso/idioma pt-BR, seeders consistentes, testes automatizados e coleção Postman |
| Acabamento | Layout responsivo, toasts após redirecionamento, páginas de erro em português, instalação em um comando, diagramas atualizados e limpeza de arquivos antigos |
| Clique duplo | `Iniciar SenaiStock.bat`: o sistema abre sem o Laragon e sem terminal; atalhos para parar, restaurar dados e criar atalho na Área de Trabalho |

O detalhamento de cada fase está no [log de desenvolvimento](DOCUMENTACAO.md#14-log-de-desenvolvimento).

---

## 5. Decisões técnicas

> A explicação completa de cada decisão (tecnologia, segurança, dados e entrega) está na [seção 15 da documentação](DOCUMENTACAO.md#15-decisões-técnicas-por-que-foi-feito-assim). Resumo:

| Decisão | Motivo |
|---|---|
| **Livewire em vez de Filament** | Mais controle sobre o visual e menos dependência de um pacote pesado |
| **Terceiro perfil "Professor"** | O documento define o Coordenador como gestão (monitora e registra movimentações). Usar "coordenador" para os professores contrariava o RF2 |
| **422 para ISBN duplicado (e não 409)** | Convenção do Laravel: conflito de dados enviados é erro de validação; mantém um formato de erro único |
| **`saldo_atual` fora do `$fillable`** | Garante que o saldo só muda por movimentação (auditoria sempre confere) |
| **`lockForUpdate` nas saídas e baixas** | Evita saldo negativo e baixa dupla quando duas pessoas operam ao mesmo tempo |
| **Seeder calcula o saldo a partir do histórico** | Os dados de demonstração respeitam as mesmas regras do sistema |
| **Testes em SQLite em memória** | Rápidos e sem risco de apagar o banco de desenvolvimento. A suíte também foi validada em MySQL 8.4 |

---

## 6. Pendências conhecidas

- [x] **Layout responsivo:** no celular o menu lateral vira uma gaveta aberta pelo botão ☰
- [x] **Toasts após redirecionamento:** resolvido com flash de sessão (trait `ExibeToasts`)
- [x] **Limpeza:** removidos os assets antigos do Filament, a pasta `memory/` e o PDF duplicado
- [x] **Páginas de erro** (403, 404, 419, 429, 500) em português, no visual do sistema
- [ ] **Documento PDF:** atualizar no arquivo original (Word/Google Docs) seguindo o [roteiro de atualização](docs/ATUALIZACAO_DO_DOCUMENTO_PDF.md). Os diagramas novos já estão em `docs/diagramas/`
