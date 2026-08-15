# Yummy — versão para nuvem sem containers

Aplicação unificada em PHP + MySQL. O frontend e a API rodam na mesma origem, sem Docker e sem dependência de PostgreSQL.

## Requisitos

- PHP 8.1 ou superior.
- Extensões PHP: `PDO`, `pdo_mysql` e `json`.
- MySQL 8+ ou MariaDB 10.6+.
- HTTPS em produção.
- Apache 2.4+ (o `.htaccess` já protege arquivos sensíveis) ou Nginx/PHP-FPM com regras equivalentes.

Não existem dependências de Composer, Node.js ou npm para executar a aplicação.

## 1. Configurar o `.env`

Edite o arquivo `.env` na raiz:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=America/Sao_Paulo
SESSION_SECURE_COOKIE=true
SESSION_IDLE_TIMEOUT=7200

DB_HOST=mysql.seu-provedor.com
DB_PORT=3306
DB_DATABASE=u112555686_yummydb
DB_USERNAME=seu_usuario_mysql
DB_PASSWORD=sua_senha_mysql
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_TIMEZONE=-03:00

TERMS_VERSION=1.0
```

As variáveis de ambiente definidas pelo próprio servidor têm prioridade sobre o arquivo `.env`.

## 2. Criar ou migrar o banco

### Banco vazio

Importe:

```bash
mysql -h SEU_HOST -P 3306 -u SEU_USUARIO -p SEU_BANCO < database/schema.sql
```

### Banco que já recebeu o dump original enviado

Use:

```bash
mysql -h SEU_HOST -P 3306 -u SEU_USUARIO -p SEU_BANCO < database/migrate_from_uploaded_schema.sql
```

O dump original enviado era somente estrutura, sem `INSERTs`. Se o banco ainda estiver vazio, `database/schema.sql` é a opção recomendada. A migração também converte o estoque já existente em `produto` para `estoque_lote`, preservando quantidade, validade e lote.

## 3. Criar o primeiro administrador

```bash
php scripts/create_admin.php "Administrador Yummy" admin@seudominio.com 19999999999
```

O script solicita a senha no terminal e grava apenas o hash com `password_hash()`.

## 4. Verificar o ambiente de produção

```bash
php scripts/production_check.php
```

A checagem valida versão do PHP, extensões, variáveis obrigatórias, conexão MySQL, tabelas e consultas básicas.

## 5. Publicação

### Apache / hospedagem compartilhada

Envie o conteúdo da pasta para o diretório publicado pelo provedor. O `.htaccess` bloqueia acesso web a `.env`, SQL, `app/`, `database/` e `scripts/`.

Em um servidor próprio, é ainda melhor manter `.env`, `app/`, `database/` e `scripts/` fora do document root, ou configurar as credenciais como variáveis do sistema.

### Nginx

Use PHP-FPM e adapte o exemplo em `deploy/nginx-location.example.conf`, principalmente o `fastcgi_pass` e o `root`.

### Teste local/smoke test

Somente para teste, não para produção:

```bash
SESSION_SECURE_COOKIE=false php -S 0.0.0.0:8080
```

Depois abra `http://localhost:8080`.

## Estrutura

- `cliente/`: telas do cliente.
- `owner/`: painel do estabelecimento.
- `assets/`: CSS, JavaScript e imagens.
- `api/`: endpoints HTTP reais consumidos pelo frontend.
- `app/`: configuração, autenticação, serviços e acesso ao banco.
- `database/`: schema e migração MySQL.
- `scripts/`: criação do administrador e verificação de produção.
- `.env`: credenciais/configuração local do servidor; não deve ir para repositório público. Recomenda-se permissão `600` em Linux.

## Autenticação

- Cliente: telefone + senha.
- Estabelecimento: e-mail + senha.
- Sessão PHP com cookie `HttpOnly`, `SameSite=Lax` e `Secure` em produção.
- Requisições de alteração usam token CSRF.
- Sessões expiram por inatividade conforme `SESSION_IDLE_TIMEOUT`.
- Senhas são armazenadas com `password_hash()` e validadas com `password_verify()`.

A antiga tela de verificação por SMS era apenas uma simulação de navegador e o backend fornecido não possuía provedor de SMS. A versão de produção não aceita código falso: o login usa credenciais reais. Se a autenticação por SMS for um requisito futuro, será necessário conectar um provedor externo e implementar envio/expiração/rate limit.

## API usada pelo frontend

- `GET/POST/PATCH/DELETE api/produtos.php`
- `GET/POST/PATCH/DELETE api/pedidos.php`
- `GET api/dashboard.php`
- `GET api/relatorio.php`
- `GET/PATCH api/perfil.php`
- `GET/POST api/auth.php?action=...`
- `GET/POST/PATCH/DELETE api/estoque.php` (estabelecimento; lotes/alertas/FIFO)
- `GET/POST/PATCH/DELETE api/clientes.php` (estabelecimento; alterações exigem administrador)

Todos os caminhos são resolvidos na mesma origem da aplicação. Não existem URLs de `localhost`, IP de container ou porta fixa no JavaScript de produção.
