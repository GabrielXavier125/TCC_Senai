<img width="444" height="113" alt="images" src="https://github.com/user-attachments/assets/f0312010-8eae-4e43-b651-77c7c234059d" />

# 📚 SenaiStock — Controle de Estoque de Livros Didáticos

Sistema de controle de estoque de livros didáticos do **SENAI Limeira/SP**. É composto por uma **API RESTful** (Laravel + Sanctum) e uma **interface web** (Livewire + Tailwind CSS), que compartilham as mesmas regras de negócio.

## 📌 Sobre o Projeto

O SENAI envia periodicamente grandes remessas de livros para as unidades de ensino. Esses livros ficam armazenados no almoxarifado e são retirados pelos instrutores para serem distribuídos em sala de aula conforme a necessidade.

O problema atual é a falta de controle sobre o saldo remanescente. O almoxarifado sabe quantos livros chegaram, mas perde o controle de quantos saíram. Frequentemente, descobre-se que o estoque de um título importante zerou apenas no momento em que uma turma precisa dele, gerando atrasos no aprendizado.

## 🎯 Objetivo do Sistema

Garantir o controle preciso e a rastreabilidade do estoque de livros didáticos, mantendo o saldo de cada título sempre atualizado em tempo real. O sistema contempla:

* **Entradas** de estoque (abastecimento / chegada de remessas)
* **Saídas** de estoque (retiradas para as turmas), sem nunca deixar o saldo negativo
* **Alertas de baixo estoque** com base no nível mínimo de cada livro
* **Histórico completo** de movimentações (quem, quando, quanto e por quê)
* **Controle de acesso** por perfil (Almoxarife, Coordenador e Professor)
* **Extras:** reservas de livros pelos professores e notificações de chegada de estoque

## 👤 Perfis de Acesso

| Perfil | O que pode fazer |
|---|---|
| **Almoxarife** | Tudo do estoque (livros, entradas, saídas, reservas) + administração de usuários e exclusão de livros |
| **Coordenador** | Gestão: dashboard, monitoramento de baixo estoque, cadastro/edição de livros, registro de movimentações e baixa de reservas |
| **Professor** | Consulta os livros da sua matéria, faz reservas e recebe notificações quando chegam livros |

## 🛠 Tecnologias Utilizadas

| Camada | Tecnologia |
|---|---|
| Back-End | PHP 8.3 + Laravel 13 |
| API | Laravel Sanctum (token Bearer) |
| Interface web | Livewire 4 + Tailwind CSS 4 + Alpine.js |
| Banco de dados | MySQL 8 com Eloquent ORM |
| Testes | PHPUnit (98 testes automatizados) + coleção Postman |
| Versionamento | Git e GitHub |

## 🚀 Como Executar

### Jeito mais fácil: clique duplo (Windows)

1. Clique duas vezes em **`Iniciar SenaiStock.bat`**, nesta pasta, ou no atalho **SenaiStock** da Área de Trabalho.
2. O sistema abre sozinho no navegador.
3. Para encerrar, pressione **ENTER** na janela preta ou simplesmente feche a janela.

Não precisa abrir o Laragon nem digitar comandos: o iniciador usa o PHP, o MySQL e o Node que já vêm instalados com o Laragon. Na primeira vez ele prepara tudo sozinho (banco de dados, tabelas e dados de demonstração); nas próximas, abre em poucos segundos.

| Arquivo (em `Projeto/scripts/windows/`) | Para quê |
|---|---|
| `Restaurar dados de demonstracao.bat` | Apaga tudo e volta aos dados de demonstração (bom antes de apresentar) |
| `Parar SenaiStock.bat` | Desliga o sistema caso ele tenha ficado ligado em segundo plano |
| `Criar atalho na Area de Trabalho.bat` | Cria o atalho **SenaiStock** na Área de Trabalho |

### Para desenvolvedores (terminal)

Com o MySQL ligado (no Laragon: **Iniciar Tudo**):

```bash
cd Projeto
composer setup        # dependências, .env, chave, banco (criado automaticamente), dados de demonstração e CSS
php artisan serve
```

O passo a passo detalhado está na [seção 12 da documentação](Projeto/DOCUMENTACAO.md#12-como-executar).

### Usuários de demonstração

Todos usam a senha **`senha123`**:

| Perfil | E-mail |
|---|---|
| Almoxarife | `almoxarife@senai.br` |
| Coordenador | `coordenacao@senai.br` |
| Professor (Programação) | `coordenador@senai.br` |
| Professor (Redes) | `prof.redes@senai.br` |
| Professor (Eletrotécnica) | `prof.eletro@senai.br` |

Para rodar os testes automatizados sem terminal: clique duas vezes em `Projeto/scripts/windows/Rodar testes automatizados.bat` (pelo terminal: `php artisan test`).

## 🎤 Apresentação

O **[Guia de Apresentação](Projeto/docs/APRESENTACAO.md)** reúne tudo para o dia: o sistema em 30 segundos, checklist, roteiro de 15 minutos, demonstração clique a clique (com o resultado esperado de cada passo), mapa requisito → onde mostrar, como o sistema foi construído, perguntas prováveis da banca com respostas e plano B.

## 📖 Documentação

* [Guia de Apresentação](Projeto/docs/APRESENTACAO.md): roteiro, perguntas da banca, checklist e plano B
* [Slides da apresentação (PDF)](SenaiStock-Apresentacao.pdf): 23 slides com prints reais do sistema, para a banca
* [Slides para o cliente (PDF)](SenaiStock-Apresentacao-Cliente.pdf): 18 slides, menos técnicos, mostrando o sistema a quem pediu
* [Documentação técnica completa](Projeto/DOCUMENTACAO.md): arquitetura, banco de dados, perfis, regras de negócio, API, decisões técnicas e histórico
* [Guia de desenvolvimento](Projeto/DEVELOPMENT.md): convenções do código, status dos requisitos e onde cada um é testado
* [Coleção Postman](Projeto/docs/SenaiStock.postman_collection.json): 29 requisições com testes automáticos de status HTTP
* [Diagramas](Projeto/docs/diagramas/): arquitetura, classes, banco de dados e sequência (PNG, prontos para slides)
* [Documento do projeto (PDF)](Documentação/): requisitos, regras de negócio, MoSCoW e diagramas
* [Roteiro de atualização do PDF](Projeto/docs/ATUALIZACAO_DO_DOCUMENTO_PDF.md): o que mudar no documento oficial

## 🔗 Links do Projeto

**Gestão:** [Trello](https://trello.com/invite/b/699f268b07de738132c049e8/ATTI29d0a4c4c35580343d8fadd22690eaa70C116F6A)

**Prototipagem:** [Figma](https://www.figma.com/design/9p1XpNNuL7FRum50qBvw4D)

## 📊 Metodologia

Desenvolvido com **Scrum**, em sprints incrementais definidas pelo docente:

* Levantamento de requisitos e modelagem (UML e banco de dados)
* Implementação da API (autenticação, livros, estoque)
* Alertas de baixo estoque e histórico de movimentações
* Interface web (Livewire), reservas e notificações
* Testes e validações
* Implantação e apresentação final

O histórico detalhado de cada fase está no [guia de desenvolvimento](Projeto/DEVELOPMENT.md#4-histórico-de-desenvolvimento).

## 👥 Equipe de Desenvolvimento

* Diogo Scherrer
* Gabriel Furtunato
* Gabriel Xavier
