# Conectando Solidariedade

Site completo para conectar ONGs e doadores: ONGs se cadastram, criam campanhas
com metas (dinheiro, alimentos, roupas, itens...) e conferem quem demonstrou
interesse em ajudar; doadores se cadastram, escolhem uma ONG/campanha, demonstram
interesse em ajudar e podem comentar no perfil público das ONGs.

Construído em **PHP + MySQL (PDO)**, **HTML**, **CSS** e um pouco de **JavaScript**
(gráficos com **Chart.js** via CDN no painel administrativo).

---

## 1. Requisitos

- PHP 8.0+ com as extensões `pdo_mysql`, `mbstring` e `gd` (vêm habilitadas por
  padrão no XAMPP/WAMP/MAMP e na maioria das hospedagens PHP)
- MySQL ou MariaDB 5.7+
- Um servidor web (Apache/Nginx) ou o servidor embutido do PHP para testes

## 2. Instalação (passo a passo)

### 2.1 Banco de dados

Execute os scripts SQL **nesta ordem** (todos são seguros para rodar mais de uma
vez — usam `IF NOT EXISTS`/checagens antes de criar ou alterar qualquer coisa):

```
mysql -u root -p conectando < database/conectando_solidariedade.sql
mysql -u root -p conectando < database/migration_quero_ajudar.sql
mysql -u root -p conectando < database/migration_melhorias_ong.sql
mysql -u root -p conectando < database/migration_evolucao_solidariedade.sql
```

> **Sobre o nome do banco:** os arquivos mais antigos citam `conectando_solidariedade`
> em alguns comandos `USE`/`CREATE DATABASE`, mas `config/database.php` sempre se
> conecta ao banco `conectando`. Crie o banco `conectando` antes de rodar os
> scripts (`CREATE DATABASE conectando CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`)
> e rode os comandos como acima, apontando para esse banco.

O primeiro script já cria a base e insere alguns dados de exemplo (2 ONGs, 4
usuários, 3 campanhas etc). As migrations seguintes evoluem o schema sem apagar
esses dados.

**Usuários de exemplo** (todos com senha `123456`):

- **Administrador**: `admin@conectandosolidariedade.com`
- ONG: `contato@maossolidarias.org`
- ONG: `contato@casadobem.org`
- Doador: `carlos.silva@email.com`
- Doador: `ana.maria@email.com`

### 2.2 Configurar a conexão com o banco

Edite `config/database.php` e ajuste as credenciais conforme o seu ambiente:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'conectando');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 2.3 Rodar o site

**Opção A — XAMPP/WAMP/MAMP:** copie a pasta do projeto para `htdocs` (ou
equivalente) e acesse `http://localhost/tcc/index.php`.

**Opção B — Servidor embutido do PHP (rápido para testar):**
```
php -S localhost:8000
```
Depois acesse `http://localhost:8000`.

### 2.4 Permissões

As pastas de upload precisam de permissão de escrita para o servidor web:

```
chmod -R 775 uploads/
```

- `uploads/documentos/` — documentos enviados pelas ONGs (RG, comprovantes)
- `uploads/ong_perfil/` — foto/logo de perfil da ONG
- `uploads/ong_galeria/` — fotos da galeria pública da ONG
- `uploads/doador_perfil/` — foto de perfil do doador (**novo**)

Todas essas pastas têm um `.htaccess` que bloqueia a execução de scripts nelas,
mesmo que um arquivo malicioso passe pela validação de upload.

---

## 3. Estrutura do projeto

```
tcc/
├── config/database.php             # conexão PDO com o MySQL
├── database/*.sql                  # schema completo + migrations (rodar em ordem, ver 2.1)
├── includes/                       # header, footer e funções auxiliares (functions.php)
├── assets/css/style.css            # estilo visual (tema roxo da marca)
├── assets/img/                     # logo e avatares padrão (ONG e doador)
├── actions/                        # scripts que processam formulários (POST/GET)
├── uploads/                        # arquivos enviados (documentos, fotos de perfil, galeria)
│
├── index.php                       # página inicial (campanhas em destaque)
├── cadastro.php / processar_cadastro.php    # cadastro de doador ou ONG
├── login.php / processar_login.php / logout.php
├── campanhas.php / campanha.php    # lista e detalhe de campanhas (com metas e progresso)
├── ongs.php / ong.php              # lista e perfil público das ONGs (com comentários)
├── doador_perfil.php               # perfil de um doador, visível para a ONG interessada (novo)
├── interesse_registrar.php         # doador demonstra interesse em ajudar uma campanha
├── painel_doador.php               # painel do doador (interesses, perfil, foto, contatos)
├── painel_ong.php                  # painel da ONG (campanhas + metas, interessados, perfil)
└── painel_admin.php                # painel do administrador (dashboard, validação de ONGs,
                                       usuários, moderação de comentários)
```

## 4. Como o banco de dados é utilizado

| Tabela                | Onde é usada                                                                 |
|------------------------|-------------------------------------------------------------------------------|
| `tb_usuario`           | Cadastro/login, edição de perfil, foto e bio do doador                       |
| `tb_perfil_ong`        | Dados institucionais da ONG, validação, exibidos no perfil público            |
| `tb_campanha`          | Criação/edição/encerramento de campanhas; `meta`/`arrecadado` ficam sincronizados com a meta em dinheiro |
| `tb_meta_campanha`     | **Novo.** Metas múltiplas por campanha (dinheiro, alimentos, roupas, kg, litros...) |
| `tb_interesse`         | Registro de "quero ajudar" de um doador para uma campanha/ONG                 |
| `tb_contato_doador`    | **Novo.** Contatos adicionais do doador (Instagram, Facebook, Telegram, site, LinkedIn...) |
| `tb_comentario_ong`    | **Novo.** Comentários dos doadores nos perfis públicos das ONGs               |
| `tb_galeria_ong`       | Fotos da galeria pública da ONG                                               |
| `tb_estoque`, `tb_assistido`, `tb_entrega`, `tb_documento`, `tb_doacao` | Ainda existem no banco (não foram apagadas), mas as abas correspondentes foram retiradas da navegação da ONG — ver seção 6 |

## 5. Fluxo principal

1. Uma **ONG** se cadastra, faz login e cria campanhas com uma ou mais metas
   (dinheiro e/ou itens). O cadastro fica **pendente** até o administrador
   aprovar; só depois disso a ONG aparece publicamente.
2. O **administrador** analisa cada ONG pendente em um card com foto, dados
   completos e um modal de detalhes, aprova ou reprova, acompanha estatísticas
   e gráficos reais da plataforma, e modera comentários.
3. Um **doador** se cadastra, navega pelas campanhas/ONGs aprovadas, demonstra
   interesse em ajudar e pode comentar no perfil da ONG.
4. A ONG vê cada pessoa interessada como um card clicável, que leva ao perfil
   completo do doador (com foto, bio e contatos que ele mesmo cadastrou).
5. A ONG atualiza manualmente o progresso de cada meta da campanha (valor
   arrecadado, itens recebidos etc.); os doadores acompanham o progresso na
   página pública da campanha, com uma barra por meta.

### Painel do Administrador (`painel_admin.php`)

- **Painel**: indicadores (usuários, doadores, ONGs por situação, campanhas,
  total arrecadado, interessados, comentários) e 8 gráficos (Chart.js)
  alimentados por consultas SQL reais.
- **Validar ONGs**: cards com foto, CNPJ, contato, cidade e status; um modal
  mostra todos os dados antes de aprovar/reprovar.
- **Usuários**: ativa/bloqueia contas.
- **Comentários**: lista todos os comentários da plataforma e permite remover
  qualquer um deles (moderação).

## 6. Sobre a remoção das abas Estoque / Assistidos / Entregas / Documentos

Essas quatro abas foram retiradas da navegação da ONG (`painel_ong.php`) porque
o fluxo do produto passou a girar em torno de campanhas com metas e do contato
direto com pessoas interessadas, não mais do controle interno de estoque.

**Nada foi apagado do banco ou do código:** as tabelas (`tb_estoque`,
`tb_assistido`, `tb_entrega`, `tb_documento`) e os arquivos em `actions/`
continuam existindo, porque `tb_entrega` depende de `tb_estoque` e
`tb_assistido`, e `tb_doacao` referencia `tb_estoque` — removê-los exigiria
avaliar cada dependência com calma, o que está fora do escopo desta evolução.
Se essas funcionalidades precisarem voltar, ou puderem ser removidas em
definitivo depois de confirmado que não têm mais uso, os arquivos em `actions/`
(`estoque_salvar.php`, `estoque_excluir.php`, `assistido_salvar.php`,
`assistido_excluir.php`, `entrega_criar.php`, `entrega_confirmar.php`,
`documento_upload.php`, `documento_status.php`) continuam funcionando e podem
servir de base — só falta recriar as telas correspondentes em `painel_ong.php`
(o link no menu lateral e o bloco de conteúdo de cada seção foram removidos, mas
nada foi apagado do banco).

## 7. Observações de segurança já implementadas

- Senhas com hash `password_hash()` / `password_verify()`
- Todas as consultas usam **prepared statements** (PDO) contra SQL Injection
- Toda saída é escapada com `htmlspecialchars()` (função `h()`) contra XSS
- Comentários passam por `strip_tags()` antes de salvar, além de serem sempre
  escapados na exibição — nunca são impressos como HTML
- CSRF token (`campo_csrf()` / `validar_csrf()`) em todos os formulários que alteram dados
- Verificação de tipo de usuário (`exigir_tipo()`) em todas as páginas e ações restritas
- Verificação de propriedade em toda ação sensível: uma ONG só edita/exclui as
  próprias campanhas e metas; um doador só edita/exclui os próprios contatos,
  foto e comentários; o perfil de um doador só é visível para ele mesmo, para o
  administrador, ou para uma ONG que já recebeu uma manifestação de interesse dele
- Upload de foto (ONG e doador) com validação de extensão, MIME type e tamanho
  máximo, salvando com nome gerado pelo servidor (nunca o nome original) em
  pastas com `.htaccess` que bloqueia a execução de scripts

---

Projeto criado como parte do TCC **Conectando Solidariedade — Visibilidade, Apoio e
Causas Sociais**.
