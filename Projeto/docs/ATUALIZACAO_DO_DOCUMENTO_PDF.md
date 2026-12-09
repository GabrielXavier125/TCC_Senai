# Roteiro para atualizar o documento oficial (PDF)

O PDF em `Documentação/Documento do Controle de Estoque de Livros Didáticos.pdf` descreve o sistema **antes** das reservas, das notificações e do perfil Professor. Como ele é exportado de um editor de texto (Word / Google Docs), as mudanças precisam ser feitas **no arquivo original** e o PDF exportado de novo.

Abaixo está o que mudar, seção por seção, com o texto pronto para colar. As imagens dos diagramas já estão em [`docs/diagramas/`](diagramas/).

---

## 2.2 Atores (usuários do sistema)

**Trocar a lista por:**

> - **Almoxarife (operacional):** cadastra livros, registra entradas e saídas, dá baixa nas reservas e administra os usuários do sistema.
> - **Coordenador (gestão):** consulta relatórios, monitora baixo estoque, cadastra/ajusta livros e também registra movimentações.
> - **Professor (instrutor):** consulta os livros da sua matéria, solicita reservas e recebe aviso quando chegam livros.
> - **Sistema/API:** valida regras e controla permissões.

## RF2 — Controle de Perfil e Permissões

**Em "Perfis", trocar por:** Almoxarife, Coordenador, Professor.

**Em "Regras mínimas", acrescentar a linha:**

> - Professor: pode consultar os livros da sua matéria e solicitar reservas; não altera o estoque.

## RNF7 — Testabilidade

**Acrescentar:**

> - 98 testes automatizados (PHPUnit), executados com `php artisan test`.
> - Coleção Postman com 29 requisições e testes de status HTTP (`Projeto/docs/SenaiStock.postman_collection.json`).

## 6. Análise MoSCoW

O texto atual coloca **Baixo Estoque (RF8)** e **Listagem de Livros (RF4)** como *Could Have*, mas na seção 3 os dois têm **prioridade Alta**. Sugestão de tabela coerente com as prioridades escritas em cada RF (a decisão final é da equipe):

| Categoria | Requisitos | Critério |
|---|---|---|
| **Must Have** | RF1 Autenticação, RF2 Perfis e Permissões, RF6 Saída de Estoque | Sem eles o sistema não resolve o problema nem é seguro |
| **Should Have** | RF3 Cadastro de Livros, RF4 Listagem, RF5 Entrada de Estoque, RF8 Baixo Estoque | Prioridade Alta, mas não bloqueiam o MVP |
| **Could Have** | RF7 Consulta de Saldo, RF9 Histórico, RF10 Logout | Prioridade Média ou Média/Alta |
| **Won't Have** | Relatórios gráficos, notificações por e-mail | Fora do escopo atual |

**Acrescentar um parágrafo depois da tabela:**

> Além do escopo mínimo, foram implementados como extras: interface web (Livewire), reservas de livros pelos professores, notificações internas de chegada de estoque (no próprio sistema, não por e-mail) e gerenciamento de usuários.

## 7. Diagrama de Classe

**Imagem:** [`diagramas/classes.png`](diagramas/classes.png)

**Texto:**

> O diagrama é composto pelas classes de domínio User, Livro, Movimentação e Reserva, pelos serviços AuthService, EstoqueService e ReservaService, e pelos enums PerfilUsuario, TipoMovimentacao e StatusReserva. Usuário e Livro possuem relacionamento 1:N com Movimentação e com Reserva. O AuthService cuida da autenticação (login e logout com token), o EstoqueService concentra as regras de estoque (entrada, saída, validação de saldo e baixo estoque) e o ReservaService gerencia o ciclo das reservas, usando o EstoqueService para registrar a saída no momento da baixa.

## 8. Diagrama de Sequência

**Imagem:** [`diagramas/sequencia-saida.png`](diagramas/sequencia-saida.png)

**Texto:**

> O diagrama mostra a saída de estoque, funcionalidade principal do sistema. O usuário (Almoxarife ou Coordenador) envia a requisição com o token; a API confere o token, o perfil e os dados. O EstoqueService abre uma transação, trava o registro do livro e verifica o saldo: se for insuficiente, a operação é desfeita e a API responde 422 "Estoque insuficiente"; se houver saldo, o saldo é atualizado e a movimentação é gravada com o usuário e a data/hora, e a transação é confirmada.

## 9. Diagrama do Banco de Dados

**Imagem:** [`diagramas/banco-de-dados.png`](diagramas/banco-de-dados.png)

**Texto:**

> O banco de dados do SenaiStock é composto pelas tabelas users, livros, movimentacoes e reservas, além das tabelas padrão do Laravel para notificações e tokens da API. A tabela users armazena os dados de acesso com o perfil (almoxarife, coordenador ou professor) e a matéria do professor. A tabela livros registra o catálogo com título, ISBN único, matéria, saldo atual (que nunca fica negativo) e estoque mínimo. A tabela movimentacoes mantém o histórico de todas as entradas e saídas, e a tabela reservas guarda as solicitações dos professores e o seu status (pendente, retirada ou cancelada). Os relacionamentos são 1:N entre usuários e movimentações, livros e movimentações, usuários e reservas, e livros e reservas.

---

## Depois de atualizar

1. Exporte de novo o PDF com o **mesmo nome** e substitua o arquivo em `Documentação/`.
2. Confira se o sumário (páginas) foi atualizado pelo editor.
3. Se os diagramas mudarem no futuro, o código-fonte deles está na [DOCUMENTACAO.md](../DOCUMENTACAO.md) (blocos `mermaid`). Dá para editar e exportar uma imagem nova em [mermaid.live](https://mermaid.live).
