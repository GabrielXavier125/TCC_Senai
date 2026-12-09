# Guia de Apresentação — SenaiStock

Material para a equipe preparar e conduzir a apresentação do projeto: o que dizer, o que mostrar (clique a clique), como responder às perguntas da banca e o que fazer se algo der errado.

**Slides:** [SenaiStock-Apresentacao.pdf](../../SenaiStock-Apresentacao.pdf), na pasta principal do projeto (23 slides, 16:9, com prints reais de todas as telas). Funciona em qualquer computador, sem internet e sem o sistema rodando.

**Slides para o cliente:** [SenaiStock-Apresentacao-Cliente.pdf](../../SenaiStock-Apresentacao-Cliente.pdf), também na pasta principal (18 slides). Versão menos técnica, para mostrar o sistema a quem pediu: conta um dia de uso, da chegada da remessa à entrega para a turma, e fala de tecnologia só no essencial (as tecnologias usadas, segurança, testes, API e o que o computador precisa). Não menciona o uso no celular, que ainda não foi testado.

**Índice**
1. [O sistema em 30 segundos](#1-o-sistema-em-30-segundos)
2. [Checklist antes de apresentar](#2-checklist-antes-de-apresentar)
3. [Roteiro sugerido (15 minutos)](#3-roteiro-sugerido-15-minutos)
4. [Demonstração passo a passo](#4-demonstração-passo-a-passo)
5. [Mapa: requisito → onde mostrar](#5-mapa-requisito--onde-mostrar)
6. [Como o sistema foi construído](#6-como-o-sistema-foi-construído)
7. [Pontos do código para estudar antes](#7-pontos-do-código-para-estudar-antes)
8. [Perguntas que a banca pode fazer](#8-perguntas-que-a-banca-pode-fazer)
9. [Se algo der errado (plano B)](#9-se-algo-der-errado-plano-b)
10. [Cola rápida](#10-cola-rápida)

---

## 1. O sistema em 30 segundos

> O SENAI recebe grandes remessas de livros didáticos, mas o almoxarifado perdia o controle das saídas: o estoque de um título zerava sem aviso e a turma ficava sem material.
>
> O **SenaiStock** registra cada entrada e saída, mantém o saldo de cada livro sempre atualizado, **nunca deixa o estoque ficar negativo** e avisa quando um livro está abaixo do mínimo. Tudo fica num histórico que mostra **quem** movimentou, **quanto**, **quando** e **por quê**.
>
> São três perfis: o **Almoxarife** opera o estoque, o **Coordenador** acompanha e também pode movimentar, e o **Professor** consulta os livros da sua matéria, faz reservas e é avisado quando chegam livros.
>
> O sistema tem uma **API RESTful** (Laravel + Sanctum) e uma **interface web** (Livewire), que usam exatamente as mesmas regras de negócio, e conta com **98 testes automatizados**.

---

## 2. Checklist antes de apresentar

### Na véspera
- [ ] Clicar em **`Iniciar SenaiStock.bat`** (ou no atalho **SenaiStock** da Área de Trabalho) e conferir que o sistema abre
- [ ] Entrar com cada um dos 3 perfis (senha `senha123` para todos)
- [ ] Importar a coleção no Postman (`Projeto/docs/SenaiStock.postman_collection.json`) e rodar o **Runner** uma vez: todos os testes devem ficar verdes
- [ ] Rodar **`Projeto/scripts/windows/Rodar testes automatizados.bat`** e ver "TODOS OS TESTES PASSARAM"
- [ ] Combinar quem apresenta cada parte (seção 3) e ensaiar pelo menos uma vez
- [ ] Cada integrante ler as seções 6, 7 e 8 deste guia

### No dia, 10 minutos antes
- [ ] Rodar **`Projeto/scripts/windows/Restaurar dados de demonstracao.bat`** (digitar `S` para confirmar). Assim a demonstração começa com os números deste guia
- [ ] Abrir o **SenaiStock** e deixar a janela preta aberta (minimizada)
- [ ] Abrir **duas janelas** do navegador: uma normal (Almoxarife) e uma **anônima** (Ctrl+Shift+N) para o Professor. Assim os dois ficam logados ao mesmo tempo
- [ ] Deixar o zoom do navegador em **125%** se for usar projetor (Ctrl + `+`)
- [ ] Deixar abertos: Postman, o arquivo `docs/diagramas/arquitetura.png` e o VS Code com `app/Services/EstoqueService.php`
- [ ] Notebook na tomada; desativar notificações do Windows (modo foco)

> **Não precisa de internet** para apresentar: as dependências já estão instaladas no projeto.

---

## 3. Roteiro sugerido (15 minutos)

| Parte | Tempo | Conteúdo | Quem |
|---|---|---|---|
| 1. Problema e solução | 3 min | Contexto (seção 1), objetivo, perfis, tecnologias | Integrante 1 |
| 2. Arquitetura | 2 min | Diagrama `arquitetura.png`: web e API chegam aos mesmos Services; banco de dados | Integrante 1 |
| 3. Demonstração da interface | 6 min | Passos A a I da seção 4 | Integrante 2 |
| 4. API, testes e qualidade | 3 min | Passos J a L: Postman, testes automatizados, trecho do código | Integrante 3 |
| 5. Metodologia e conclusão | 1 min | Scrum/sprints, Trello, Figma, GitHub; o que aprenderam | Integrante 3 |
| Perguntas | — | Seção 8 | Todos |

Dica: a parte 3 é a que mais impressiona. Se o tempo apertar, encurte as partes 1 e 5, não a demonstração.

---

## 4. Demonstração passo a passo

Os números abaixo valem logo depois de **Restaurar dados de demonstração**.

### A. Login e Dashboard (RF1, RF8)
1. Janela normal → entrar com **`almoxarife@senai.br`** / `senha123`.
2. Cai no **Dashboard**: **13** títulos, **5** em baixo estoque, 0 entradas e 0 saídas hoje.
3. Mostrar a tabela **Baixo Estoque**: *Redes de Computadores* com **0** (vermelho) e os outros abaixo do mínimo (amarelo).

> 💬 "O almoxarife já vê na tela inicial o que precisa de reposição, antes que falte para uma turma."

### B. Cadastro de livro (RF3, RN3)
1. Menu **Livros** → **Novo Livro**.
2. Título: `Lógica de Programação com Python` · ISBN: `978-85-7522-999-1` · Matéria: `Programação` · Estoque mínimo: `5` → **Salvar livro**.
3. Aparece "Livro cadastrado com sucesso!" e o livro entra na lista com **saldo 0**.
4. Clicar em **Novo Livro** de novo e repetir o **mesmo ISBN** → erro **"Já existe um livro com este ISBN."**

> 💬 "O saldo começa em zero e só muda por movimentação. Não existe campo para digitar o saldo, o que garante que a auditoria sempre confere."

### C. Entrada de estoque + notificação (RF5, RN4, RN9)
1. Menu **Movimentações** → **Registrar**.
2. Livro: digitar `Python` e escolher o livro novo · Tipo: **Entrada** · Quantidade: `20` · Observação: `NF 1001 — Editora Senai` → **Registrar Entrada**.
3. Mensagem: **"Entrada registrada com sucesso! 1 professor(es) de Programação notificado(s)."**

### D. Saída de estoque e as regras de proteção (RF6, RN1, RN2)
1. **Registrar** → Livro: `Redes de Computadores` (saldo **0**) · Tipo: **Saída** · Quantidade: `5` · Observação: `Turma RD-02`.
2. Erro no formulário: **"Estoque insuficiente. Saldo atual: 0 | Solicitado: 5."** (nada foi gravado).
3. Trocar a quantidade para `0` → **"A quantidade deve ser maior que zero."**
4. Agora uma saída válida: livro novo (Python), quantidade `3`, observação `Turma DS-03` → **"Saída registrada com sucesso!"**

> 💬 "A regra do estoque não negativo é verificada dentro de uma transação, com o registro do livro travado. Mesmo que duas pessoas registrem saída ao mesmo tempo, o saldo nunca fica negativo. E o próprio banco recusa valores negativos."

### E. Histórico (RF9, RN4)
1. A tela de **Movimentações** já mostra as duas operações no topo: data/hora, tipo, livro, quantidade, observação e **quem registrou**.
2. Usar os filtros: Tipo = **Saídas**, depois um **livro**, depois um **período**. Clicar em **Limpar**.

### F. Professor: catálogo, notificação e reserva (RN7, RN8, RN9)
1. Janela **anônima** → entrar com **`coordenador@senai.br`** / `senha123` (é a **Prof. Ana Silva**, de Programação).
2. Cai direto em **Livros** e vê **só os livros de Programação** (3, incluindo o novo). Não há botões de editar nem excluir.
3. Menu **Notificações** (badge vermelho **1**) → `Chegaram 20 exemplar(es) de "Lógica de Programação com Python" (Programação).`, destacada como **Nova**.
4. **Minhas Reservas** → **Nova Reserva** → marcar o livro Python, quantidade `5`, turma/motivo `Turma DS-03` → **Enviar solicitação**.
5. Na barra de endereço, digitar `/dashboard` → página **403 — Acesso negado**, com botão para voltar.

> 💬 "O professor só enxerga a sua matéria. Isso é filtrado no servidor, então nem a API devolve livros de outra matéria para ele."

### G. Baixa da reserva (RN10, RN5)
1. Voltar à janela do **Almoxarife** → o menu **Reservas** mostra um badge âmbar **1**.
2. **Reservas** → **Dar Baixa** na reserva da Prof. Ana → **Confirmar entrega**.
3. Status vira **Retirada**, e em **Movimentações** aparece a saída automática "Baixa de reserva #… — Prof. Ana Silva — Turma DS-03". Saldo do livro: 20 − 3 − 5 = **12**.

> 💬 "Dar baixa grava a saída e muda o status na mesma transação: ou as duas coisas acontecem, ou nenhuma."

### H. Coordenador (RF2)
1. Sair (botão **Sair do sistema**) e entrar com **`coordenacao@senai.br`**.
2. Mostrar que ele tem **Dashboard**, **Livros** (com **Novo Livro** e **Editar**, mas **sem Excluir**), **Movimentações** e **Reservas**, e **não tem "Usuários"**.

> 💬 "Isso segue o RF2 do documento: o Coordenador é a gestão. Ele monitora o estoque e também pode registrar movimentações."

### I. Usuários e proteção do histórico (RN11, RN12)
1. Entrar de novo como **Almoxarife** → **Usuários**.
2. Tentar **Excluir** a **Juliana Coordenadora** → "Não é possível excluir… o usuário possui movimentações ou reservas no histórico."
3. Em **Livros**, tentar **Excluir** *Algoritmos e Lógica de Programação* → bloqueado pelo mesmo motivo.
4. (Opcional) **Novo Usuário** → escolher **Professor** e mostrar que o campo **Matéria** passa a ser obrigatório.

### Extra (se sobrar tempo): celular
- Pressionar **F12** → ícone de celular (Ctrl+Shift+M). O menu vira uma gaveta aberta pelo botão ☰.

### J. API no Postman (RF1, RF10, RNF1)
1. Abrir a coleção **SenaiStock API** → botão **Run** → **Run SenaiStock API**.
2. As **29 requisições** rodam em sequência e todas ficam verdes. Destacar:
   - "Rota protegida sem token → **401**"
   - "Saída maior que o saldo → **422** (RN1)"
   - "Professor tenta registrar entrada → **403**"
   - "Token revogado não acessa mais → **401**" (logout)
3. Abrir uma requisição (ex.: **Login Almoxarife**) e mostrar a resposta JSON com o `token`.

> 💬 "Toda resposta da API é JSON, inclusive os erros, com o código HTTP correto, mesmo que o cliente não envie o cabeçalho Accept."

### K. Testes automatizados (RNF7)
1. Clicar duas vezes em **`Projeto/scripts/windows/Rodar testes automatizados.bat`**.
2. A lista de testes passa na tela e termina com **"98 passed"** e **"TODOS OS TESTES PASSARAM"**.

> 💬 "Os testes usam um banco temporário em memória, então podem rodar a qualquer momento sem mexer nos dados. Eles cobrem as regras de negócio, as permissões de cada perfil, a API e até o caso de duas pessoas dando baixa na mesma reserva."

### L. Um trecho de código (opcional, se a banca for técnica)
Abrir `app/Services/EstoqueService.php` → método `registrarSaida()` e apontar:
- `DB::transaction(...)` (RN5)
- `lockForUpdate()` + `temSaldoSuficiente()` (RN1)
- `Movimentacao::create([... 'user_id' ..., 'data_hora' => now()])` (RN4)

---

## 5. Mapa: requisito → onde mostrar

| Requisito | Na interface | Na API (Postman) | Teste automatizado |
|---|---|---|---|
| RF1 Autenticação | A | Pasta 1 | `AutenticacaoApiTest` |
| RF2 Perfis | F5, H | Pasta 5 | `AcessoPorPerfilTest` |
| RF3 Cadastro de livros | B | "Cadastrar livro → 201" | `EstoqueApiTest` |
| RF4 Listagem com filtros | Livros (busca/filtro) | "Listar com filtro por matéria" | `test_listagem_e_paginada...` |
| RF5 Entrada | C | "Entrada de estoque → 201" | `test_entrada_soma_ao_saldo...` |
| RF6 Saída | D4 | "Saída de estoque → 200" | `test_saida_subtrai_do_saldo` |
| RF7 Saldo por livro | Coluna Saldo | "Saldo do livro → 200" | `test_consulta_de_saldo...` |
| RF8 Baixo estoque | A | "Baixo estoque…" | `test_baixo_estoque_...` |
| RF9 Histórico | E | Pasta 4 | `test_historico_filtra...` |
| RF10 Logout | Sair do sistema | Pasta 6 | `test_logout_revoga_o_token` |
| RN1 Sem estoque negativo | D2 | "Saída maior que o saldo → 422" | `EstoqueServiceTest` |
| RN2 Quantidade > 0 | D3 | "Entrada com quantidade 0 → 422" | `test_quantidade_zero...` |
| RN3 ISBN único | B4 | "ISBN duplicado → 422" | `test_isbn_duplicado...` |
| RN4 Autor e data | E | Histórico (campo `user`) | `test_entrada_...registra_autor_e_data` |
| RN5 Atomicidade | G | — | `test_baixa_sem_saldo_nao_altera...` |
| RN6 Mínimo de estoque | A | "Baixo estoque com ?minimo=20" | `test_baixo_estoque_aceita_parametro_minimo` |
| RN7–RN10 Reservas e notificações | C, F, G | — | `ReservasTest`, `LivrosEUsuariosTest` |
| RN11–RN12 Histórico preservado / almoxarife | I | — | `LivrosEUsuariosTest` |
| RNF1 API REST/JSON | — | Runner inteiro | `AutenticacaoApiTest` |
| RNF2 Segurança | F5, I | Pasta 5 | `ReservasTest` (ações bloqueadas) |
| RNF7 Testabilidade | — | Runner | K (98 testes) |

---

## 6. Como o sistema foi construído

### Linha do tempo

| Fase | O que foi feito |
|---|---|
| Levantamento e modelagem | Requisitos (RF/RN/RNF), MoSCoW, diagramas, protótipo no Figma, sprints no Trello |
| Base | Laravel 13 + MySQL + Sanctum; tabelas `users` (perfil), `livros`, `movimentacoes`; enums e models |
| API | `AuthService`, `EstoqueService`, Form Requests, controllers e rotas `/api` |
| Interface web | Começou com **Filament** (painel pronto); trocado por **Livewire + Tailwind** para ter controle do visual e das regras por perfil |
| Reservas e notificações | Professor reserva livros; baixa gera saída automática; aviso de chegada de estoque por matéria; gerenciamento de usuários |
| Revisão de qualidade e segurança | Perfil **Professor** (alinhamento ao RF2), autorização no servidor em cada ação, API sempre em JSON, travas contra concorrência, fuso e idioma pt-BR, seeders consistentes, 98 testes, coleção Postman |
| Acabamento | Layout para celular, mensagens após troca de página, páginas de erro, diagramas atualizados |
| Entrega | Iniciador por **clique duplo**, atalhos para restaurar dados e rodar testes |

O detalhamento está no [log de desenvolvimento](../DOCUMENTACAO.md#14-log-de-desenvolvimento) e o porquê de cada escolha nas [decisões técnicas](../DOCUMENTACAO.md#15-decisões-técnicas-por-que-foi-feito-assim).

### Arquitetura (para o slide)

![Arquitetura do SenaiStock](diagramas/arquitetura.png)

**Como explicar:** "O navegador e o Postman entram por portas diferentes, mas os dois chegam aos mesmos **Services**, onde ficam as regras de negócio. Os Services usam os **Models** do Eloquent para falar com o **MySQL**. Por isso uma regra como 'não deixar o estoque negativo' vale igual na tela e na API."

Outros diagramas para slides: [classes](diagramas/classes.png), [banco de dados](diagramas/banco-de-dados.png), [sequência da saída de estoque](diagramas/sequencia-saida.png).

---

## 7. Pontos do código para estudar antes

Cada integrante deve conseguir abrir e explicar estes arquivos:

| Arquivo | O que explicar |
|---|---|
| `routes/web.php` e `routes/api.php` | Grupos de rotas por perfil com o middleware `role:...` |
| `app/Http/Middleware/EnsureRole.php` | Libera só os perfis listados e **nega por padrão** |
| `app/Models/User.php` | `podeGerenciarEstoque()`, `temPerfil()`, `rotaInicial()`: as regras de perfil num lugar só |
| `app/Models/Livro.php` | Escopo `visivelPara()` (professor só vê a sua matéria) e por que `saldo_atual` não está no `$fillable` |
| `app/Services/EstoqueService.php` | Transação, `lockForUpdate`, validação de saldo, registro do autor e da data |
| `app/Services/ReservaService.php` | Baixa atômica, proteção contra baixa dupla, cancelamento só das próprias reservas |
| `app/Livewire/Reservas/Index.php` | `abort_unless(...)` em cada ação e `#[Locked]`: por que esconder o botão não basta |
| `app/Http/Requests/SaidaEstoqueRequest.php` | Validação da API (quantidade ≥ 1, observação obrigatória) |
| `bootstrap/app.php` | Por que a API responde JSON mesmo sem o cabeçalho `Accept` |
| `database/migrations/2026_11_30_*` | Perfil professor (com conversão dos dados antigos) e saldo UNSIGNED |
| `database/seeders/MovimentacaoSeeder.php` | Saldo calculado a partir do histórico |
| `tests/Feature/...` | Escolher um teste e explicar o que ele garante (ex.: `test_baixa_nao_pode_ser_feita_duas_vezes`) |

---

## 8. Perguntas que a banca pode fazer

**Por que Laravel?**
É o framework PHP mais usado no mercado e já traz o que o projeto precisa: autenticação, ORM (Eloquent), migrations, validação e testes. O documento do projeto também pedia Laravel com MySQL.

**Por que vocês trocaram o Filament pelo Livewire?**
O Filament gera um painel pronto, mas limitava o visual e as regras diferentes para cada perfil. Com Livewire cada tela é um componente em PHP, com controle total, e continua sem precisar de um front-end separado em React ou Vue.

**Como vocês garantem que o estoque nunca fica negativo?**
Em três camadas: (1) a validação não aceita quantidade menor que 1; (2) o `EstoqueService` relê o livro **dentro de uma transação com a linha travada** (`SELECT … FOR UPDATE`) e só então confere o saldo; (3) a coluna `saldo_atual` é UNSIGNED, então o próprio MySQL recusa um valor negativo.

**E se duas pessoas derem saída do mesmo livro ao mesmo tempo?**
A segunda operação espera a primeira terminar por causa da trava, lê o saldo já atualizado e é bloqueada se não houver o suficiente. Há um teste automatizado que simula exatamente isso (`EstoqueServiceTest`).

**O que acontece se der erro no meio de uma saída?**
A atualização do saldo e o registro da movimentação estão na mesma transação. Se qualquer passo falhar, o banco desfaz tudo (*rollback*): nunca fica saldo alterado sem histórico, nem histórico sem saldo.

**Como funciona a autenticação da API?**
Com o Laravel Sanctum. O login devolve um token, que vai em cada requisição no cabeçalho `Authorization: Bearer`. No logout o token é apagado do banco e para de funcionar (retorna 401).

**Como as senhas são guardadas?**
Com hash **bcrypt** (cast `hashed` do model). A senha nunca fica em texto no banco.

**E SQL injection?**
Todas as consultas passam pelo Eloquent/Query Builder, que usa *prepared statements* (parâmetros separados do SQL). Além disso, toda entrada é validada (Form Requests e regras do Livewire).

**Qual a diferença entre Coordenador e Professor?**
O documento define o Coordenador como **gestão**: ele monitora o baixo estoque e também registra movimentações. Os instrutores aparecem no documento como interessados, e o sistema criou para eles o perfil **Professor**, que só consulta os livros da sua matéria, faz reservas e recebe avisos.

**O botão de excluir some para o professor. Isso não basta?**
Não. No Livewire o navegador consegue chamar qualquer método público do componente. Por isso cada ação confere o perfil **no servidor** (`abort_unless`), e os ids dos modais são `#[Locked]`. Há testes que tentam essas ações como professor e esperam 403.

**Por que ISBN duplicado retorna 422 e não 409?**
O Laravel trata dado inválido enviado pelo cliente como erro de validação (422), com um formato de resposta único para todos os erros de campo. Isso está documentado.

**Por que a reserva não tira o livro do estoque na hora?**
A reserva é um pedido. O livro só sai fisicamente quando o almoxarifado entrega. Por isso a saída é registrada na **baixa**, e só se houver saldo naquele momento.

**Por que não dá para excluir um livro ou usuário?**
Dá, desde que ele não tenha histórico. Se já tem movimentações ou reservas, apagar quebraria a rastreabilidade (RN4). O banco também impede, com chaves estrangeiras `RESTRICT`.

**Como vocês testaram?**
Com 98 testes automatizados em PHPUnit (regras, permissões, API e telas) e uma coleção do Postman com 29 requisições que conferem os códigos HTTP. A coleção também foi executada pelo Newman (o Postman de linha de comando), com 29 de 29 testes passando. Os testes PHPUnit também rodaram num MySQL 8.4 de verdade, e a demonstração deste guia foi executada num navegador automatizado conferindo cada número e mensagem.

**Por que o documento fala em 6 sprints e o projeto foi além?**
O escopo mínimo (RF1–RF10) foi entregue, e as funcionalidades extras (interface web, reservas, notificações, usuários) foram registradas como **extras**, fora do MoSCoW original.

**O que vocês fariam a seguir?**
Relatórios com gráficos e exportação (estavam como *Won't Have*), notificações por e-mail, controle de lotes/notas fiscais e publicação num servidor para acesso pela rede do SENAI.

> **Regra de ouro:** se não souber a resposta, diga onde ela está no código ou na documentação e mostre. Todas as decisões estão explicadas na [seção 15 da documentação](../DOCUMENTACAO.md#15-decisões-técnicas-por-que-foi-feito-assim).

---

## 9. Se algo der errado (plano B)

| Problema | O que fazer |
|---|---|
| O navegador não abriu sozinho | Abrir manualmente o endereço mostrado na janela preta (normalmente `http://127.0.0.1:8000`) |
| "As portas 8000 a 8010 estão ocupadas" ou o sistema não abre | Rodar `Projeto/scripts/windows/Parar SenaiStock.bat` e iniciar de novo |
| Fechei a janela preta sem querer | O sistema parou. Clicar de novo em **Iniciar SenaiStock** |
| Os dados ficaram bagunçados durante o ensaio | `Restaurar dados de demonstracao.bat` (leva poucos segundos) |
| Esqueci a senha | Todos os usuários de demonstração usam `senha123` |
| "Página expirada" (419) | A página ficou aberta por muito tempo: atualizar (F5) e repetir |
| "Muitas tentativas" (429) | Errou a senha muitas vezes: esperar 1 minuto |
| O Postman deu 429 no login | Rodou o Runner várias vezes seguidas: esperar 1 minuto |
| Erro ao iniciar o MySQL | Ver o arquivo `%LOCALAPPDATA%\SenaiStock\logs\mysql.err`. Para recomeçar do zero: fechar o sistema e apagar a pasta `%LOCALAPPDATA%\SenaiStock` |
| A aba do navegador mostra um ícone estranho (não é o livro laranja) | É cache do navegador: Ctrl+F5 na página, ou abrir numa janela anônima |
| Nada funciona no notebook da apresentação | Abrir o [PDF dos slides](../../SenaiStock-Apresentacao.pdf) (pasta principal do projeto), que já traz prints reais de todas as telas e funciona sem internet. As capturas também estão em `Projeto/docs/prints/` |

---

## 10. Cola rápida

| Item | Valor |
|---|---|
| Abrir o sistema | `Iniciar SenaiStock.bat` ou atalho **SenaiStock** |
| Endereço | `http://127.0.0.1:8000` |
| Senha de todos | `senha123` |
| Almoxarife | `almoxarife@senai.br` |
| Coordenador | `coordenacao@senai.br` |
| Professor (Programação) | `coordenador@senai.br` (Prof. Ana Silva) |
| Professor (Redes) | `prof.redes@senai.br` |
| Professor (Eletrotécnica) | `prof.eletro@senai.br` |
| Restaurar dados | `Projeto/scripts/windows/Restaurar dados de demonstracao.bat` |
| Rodar testes | `Projeto/scripts/windows/Rodar testes automatizados.bat` |
| Coleção Postman | `Projeto/docs/SenaiStock.postman_collection.json` |
| Diagramas | `Projeto/docs/diagramas/` |
| Documentação técnica | `Projeto/DOCUMENTACAO.md` |
