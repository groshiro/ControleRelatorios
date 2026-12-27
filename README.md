# Controle de Relatórios e Ocorrências — METRO_LESTE

Sistema web em **PHP 8 + PostgreSQL** para gestão de ocorrências de rede externa (área `METRO_LESTE`), com autenticação e controle de permissões (`ADMIN` / `VIEW`), dashboard interativo, controle de passagem de turno (rendição), validação rígida de tickets e exportação para Excel/CSV.

## Funcionalidades

- **Autenticação e Controle de Permissões (`login.php`, `auth.php`, `usuarios.php`, `logout.php`):**
  - Tela de login com abas **Entrar** e **Criar Usuário** (novos cadastros entram como `VIEW` e inativos, aguardando aprovação).
  - Dois perfis de acesso via `ENUM` (`tipo_permissao`):
    - **`ADMIN`:** acesso total (cadastrar, editar, excluir, registrar rendições e gerenciar usuários).
    - **`VIEW`:** acesso somente leitura (visualiza dashboard, ocorrências, rendições e exporta CSV, sem permissão de escrita).
  - Painel **Administrar Usuários (`usuarios.php`)** exclusivo para `ADMIN`: criar usuários ativos, aprovar/desativar contas, alternar entre `ADMIN` e `VIEW`, redefinir senhas e excluir usuários.
  - Senhas protegidas com hash **bcrypt** (`password_hash` / `password_verify` / `pgcrypto`).

- **Dashboard Interativo (`index.php`):**
  - Cartões de resumo (Total de Ocorrências, Relatórios Pendentes, Concluídos e Não Concluídos).
  - Gráfico de **Relatórios Pendentes x Técnicos**.
  - Gráfico de **Falhas Totais por Tipo de Falha**.
  - Painel Mestre-Detalhe de **Falhas por Cidade x Tipo de Falha** (clique na barra da cidade ou use o seletor para detalhar).

- **CRUD Completo de Ocorrências (`ocorrencias.php`):**
  - Cadastro, edição, listagem e exclusão de ocorrências (protegido para `ADMIN`).
  - Campos padronizados via `ENUM` no PostgreSQL (Status, Ticket, Falha, Concluído, Área e Cidade).
  - Campos operacionais detalhados, incluindo **Ponto de Teste** (`ponto_teste`), **Observações** (`observacoes`) e **Endereço**.
  - Padronização automática para maiúsculas em Status e Concluído.
  - Validação de formato de ticket em três camadas (formulário HTML/JS, PHP e constraint `CHECK` no PostgreSQL):
    - `OUTAGE`: `INM0000XXXXXXX`
    - `RAL`: `RAL-XXXXXX/AAAA`
    - `REC`: `REC-XXXXXX/AAAA`

- **Passagem de Turno / Rendição (`rendicao.php`):**
  - Aba dedicada listando apenas tickets em aberto (`concluido = 'NÃO'`).
  - Atualiza automaticamente o técnico atuando e acumula o histórico de trocas com data e hora.

- **Exportação de Dados (`exportar.php`):**
  - Download completo em `.csv` (UTF-8 com BOM e separador `;`), incluindo `Ponto de Teste` e `Observações`, pronto para abrir no Excel.

## Estrutura do Projeto

```text
ControleRelatorios/
├── index.php             # Dashboard com KPIs e gráficos interativos (Chart.js)
├── ocorrencias.php       # CRUD de ocorrências, validação de tickets e modal de rendição
├── rendicao.php          # Aba dedicada para passagem de turno
├── exportar.php          # Exportação completa para CSV/Excel
├── login.php             # Tela de login e solicitação de novo usuário
├── auth.php              # Verificação de sessão e controle de permissão (ADMIN/VIEW)
├── usuarios.php          # Painel administrativo de usuários (somente ADMIN)
├── logout.php            # Encerramento de sessão
├── listas.php            # Listas pré-definidas dos campos ENUM
├── conexao.example.php   # Modelo de conexão PDO com PostgreSQL
├── .gitignore            # Protege credenciais locais (conexao.php)
└── README.md             # Documentação do projeto
Pré-requisitos
PHP 8+ (XAMPP, Laragon ou servidor embutido) com a extensão pdo_pgsql habilitada no php.ini.

PostgreSQL 14+ com extensão pgcrypto e pgAdmin 4.

Como Configurar e Rodar
Banco de Dados:

Crie o banco gestao_rede_metro_leste no pgAdmin 4.

Execute o script SQL de criação dos tipos ENUM, tabela ocorrencias (com ponto_teste, observacoes e constraint chk_formato_incidente) e tabela usuarios (com tipo_permissao e pgcrypto).

Conceda as permissões (GRANT SELECT, INSERT, UPDATE, DELETE e USAGE nas sequences) ao usuário configurado na aplicação.

Conexão PHP:

Renomeie conexao.example.php para conexao.php.

Preencha $user e $password com as credenciais do seu PostgreSQL.

Execução:

Coloque a pasta em C:\xampp\htdocs\ControleRelatorios, inicie o Apache no XAMPP e acesse http://localhost/ControleRelatorios/ (o sistema redirecionará automaticamente para login.php).


---

## 2. Como atualizar no GitHub

* **Pelo navegador (mais rápido):** abra `[https://github.com/groshiro/ControleRelatorios](https://github.com/groshiro/ControleRelatorios)`, clique no ícone de **lápis (Edit)** no canto superior direito do `README.md`, substitua o texto pelo bloco acima e clique em **Commit changes**.
* **Pelo terminal / GitHub Desktop:** salve o novo conteúdo no `README.md` local e envie com:
  ```bash
  git add README.md
  git commit -m "Atualiza README com sistema de login, permissões e novos campos"
  git push
