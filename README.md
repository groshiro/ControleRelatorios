# Controle de Relatórios e Ocorrências — METRO_LESTE

Sistema web em **PHP + PostgreSQL** para gestão de ocorrências de rede externa (área `METRO_LESTE`), com dashboard interativo, controle de passagem de turno (rendição), validação automática de tickets e exportação para Excel/CSV.

## Funcionalidades

- **Dashboard Interativo (`index.php`):**
  - Cartões de resumo (Total de Ocorrências, Relatórios Pendentes, Concluídos e Não Concluídos).
  - Gráfico de **Relatórios Pendentes x Técnicos**.
  - Gráfico de **Falhas Totais por Tipo de Falha**.
  - Painel Mestre-Detalhe de **Falhas por Cidade x Tipo de Falha** (clique na barra da cidade ou use o filtro para detalhar).
- **CRUD Completo (`ocorrencias.php`):**
  - Cadastro, edição, listagem e exclusão de ocorrências.
  - Campos padronizados via `ENUM` no PostgreSQL (Status, Ticket, Falha, Concluído, Área e Cidade).
  - Padronização automática para maiúsculas em Status e Concluído.
  - Validação de formato de incidente por tipo de ticket (no navegador, PHP e banco de dados):
    - `OUTAGE`: `INM0000XXXXXXX`
    - `RAL`: `RAL-XXXXXX/AAAA`
    - `REC`: `REC-XXXXXX/AAAA`
- **Passagem de Turno / Rendição (`rendicao.php`):**
  - Aba dedicada listando apenas tickets em aberto (`concluido = 'NÃO'`).
  - Atualiza automaticamente o técnico atuando e acumula o histórico de trocas com data e hora.
- **Exportação de Dados (`exportar.php`):**
  - Download de todos os registros em `.csv` (UTF-8 com BOM e separador `;`), pronto para abrir no Excel.

## Estrutura do Projeto

```text
ControleRelatorios/
├── index.php             # Dashboard com KPIs e gráficos (Chart.js)
├── ocorrencias.php       # Cadastro, edição, listagem, exclusão e modal de rendição
├── rendicao.php          # Aba separada para passagem de turno
├── exportar.php          # Exportação completa para CSV/Excel
├── listas.php            # Listas pré-definidas dos campos ENUM
├── conexao.example.php   # Modelo de conexão PDO com PostgreSQL
├── .gitignore            # Protege credenciais locais
└── README.md             # Documentação do projeto
Pré-requisitos
PHP 8+ (XAMPP, Laragon ou servidor embutido) com a extensão pdo_pgsql habilitada no php.ini.

PostgreSQL 14+ e pgAdmin 4.

Como Configurar e Rodar
Banco de Dados:

Crie o banco gestao_rede_metro_leste no pgAdmin 4.

Execute o script SQL de criação dos tipos ENUM, tabela ocorrencias, índices e constraint chk_formato_incidente.

Conexão PHP:

Renomeie conexao.example.php para conexao.php.

Preencha $user e $password com as credenciais do seu PostgreSQL.

Execução:

Coloque a pasta em C:\xampp\htdocs\ControleRelatorios, inicie o Apache no XAMPP e acesse http://localhost/ControleRelatorios/.


---

## 3. Passo a Passo dos Comandos para Subir no GitHub

1. **Crie o repositório no GitHub:**
   - Acesse [github.com](https://github.com), clique em **New** (Novo repositório).
   - Dê o nome `ControleRelatorios`, deixe **sem** marcar "Add a README file" (já criamos o nosso) e clique em **Create repository**.

2. **Abra o terminal** (Git Bash ou PowerShell) dentro da pasta do projeto e execute os comandos abaixo na ordem:

```bash
cd C:\xampp\htdocs\ControleRelatorios
