# Auditoria de produção — Yummy

## 1. O que foi encontrado

A entrega original estava dividida em dois projetos sem integração real. O frontend PHP usava arquivos JSON e endpoints de simulação, enquanto o backend PHP separado usava PostgreSQL dentro de Docker. O dump enviado era MySQL/MariaDB e possuía nomes de tabelas/colunas diferentes do backend, portanto o backend não funcionaria com esse banco sem adaptação.

Principais problemas identificados:

- `docker-compose.yml` criava PHP/Apache e PostgreSQL em containers, com portas `8080` e `5432`, volume persistente e `postgres/init.sql`.
- `Dockerfile` instalava `pdo_pgsql`; a conexão usava DSN `pgsql:`.
- `.env` antigo usava `DB_NAME`, `DB_USER`, host `postgres` e credenciais PostgreSQL de desenvolvimento.
- O dump real era MariaDB/MySQL em `127.0.0.1:3306`, charset `utf8mb4`.
- Backend e dump divergiam em tabelas (`produtos` x `produto`, `pedidos` x `pedido`, `itens_pedido` x `pedido_produto`) e colunas (`id/nome/telefone/perfil` x `userid/usernome/usertel/tipo_user`).
- Queries PostgreSQL usavam `RETURNING`, aritmética de datas/`INTERVAL` e nomes de tabelas inexistentes no MySQL enviado.
- O frontend consumia somente mocks (`data/*.json`) e não o backend.
- Login do estabelecimento liberava o painel com qualquer e-mail/senha preenchidos.
- Login do cliente, verificação SMS e perfil eram simulados em `sessionStorage/localStorage`.
- Cadastro do cliente apenas redirecionava para a página de perfil.
- Status dos pedidos era persistido apenas em `localStorage`.
- Dashboard e CSV eram valores estáticos.
- O backend tinha rotas de pedido sem checagem consistente de autenticação/autorização.
- A rota dinâmica de estoque podia capturar `/inventory/alerts` antes da rota específica no roteador original.
- Não havia chaves estrangeiras no dump enviado, apesar de existirem relacionamentos lógicos.
- O schema original exigia `produtovalidade`, `produtocodbarras` e `email`, mas as telas não forneciam necessariamente esses campos.
- Não havia armazenamento dos dados de retirada, aceite de termos ou histórico de status.
- Não havia proteção CSRF para operações com sessão.

## 2. O que foi alterado

A aplicação foi unificada em um único projeto PHP. Os antigos endpoints mockados do frontend passaram a ser a API real, usando serviços em `app/` e MySQL via PDO.

Foram implementados:

- carregamento de `.env` sem biblioteca externa;
- conexão PDO MySQL com `utf8mb4` e prepared statements nativos;
- autenticação real por sessão;
- login de cliente por telefone/senha;
- login de estabelecimento por e-mail/senha;
- cadastro real de cliente;
- atualização real de perfil e senha;
- CSRF para operações de escrita;
- guardas de sessão nas páginas de cliente e estabelecimento;
- CRUD de produtos com categorias e estoque;
- API protegida de clientes para consulta e administração, preservando a capacidade do backend antigo;
- estoque por lotes, entrada/retirada manual, alertas de validade e consumo FIFO ao aceitar pedido;
- criação real de pedido com preço recalculado no servidor;
- validação de estoque e reserva lógica de pedidos recebidos;
- persistência e histórico de status;
- consulta do status do pedido pelo cliente no servidor;
- dashboard calculado no banco;
- relatório CSV calculado no banco;
- soft delete de produtos para preservar histórico de pedidos;
- proteção de arquivos sensíveis via Apache e exemplo equivalente para Nginx;
- scripts CLI para criar administrador e validar produção.

A antiga criação de pedido em duas etapas (criar pedido vazio e depois adicionar itens) não foi mantida como fluxo principal, porque permitia pedidos incompletos e totais temporariamente inconsistentes. O checkout agora grava pedido + itens de forma atômica em uma única transação. As capacidades úteis do backend antigo que não tinham tela — clientes e estoque/lotes/alertas — foram mantidas em APIs protegidas. A exclusão administrativa de cliente passou a ser desativação lógica para preservar pedidos e chaves estrangeiras.

## 3. Arquivos modificados/criados

Principais arquivos:

- `.env`, `.env.example`, `.gitignore`, `.htaccess`
- `README.md`, `PRODUCTION_AUDIT.md`
- `app/bootstrap.php`
- `app/config/env.php`, `database.php`, `session.php`
- `app/core/Api.php`, `Auth.php`
- `app/services/UserService.php`, `InventoryService.php`, `ProductService.php`, `OrderService.php`, `DashboardService.php`
- `api/_bootstrap.php`, `auth.php`, `perfil.php`, `produtos.php`, `pedidos.php`, `estoque.php`, `clientes.php`, `dashboard.php`, `relatorio.php`
- `assets/js/api.js`, `app.js`, `owner-login.js`, `cliente-login.js`, `cliente-cadastro.js`, `perfil.js`, `cardapio.js`, `checkout.js`, `estoque.js`, `dashboard.js`, `pedidos.js`, `pedido-cliente.js`
- `cliente/login.php`, `cadastro.php`, `verificacao.php`, `perfil.php`, `cardapio.php`, `checkout.php`, `pedido.php`
- `login.php`, `logout.php`, `index.php`
- `owner/dashboard.php`, `owner/estoque.php`, `owner/pedidos.php`
- `components/header.php`, `components/modal-produto.php`
- `database/schema.sql`, `database/migrate_from_uploaded_schema.sql`
- `scripts/create_admin.php`, `scripts/production_check.php`
- `deploy/nginx-location.example.conf`

Removidos do projeto final por serem mocks/artefatos de integração antiga:

- `data/*.json`
- `BACKEND_INTEGRATION.md`
- `api/_json.php`
- `assets/js/verificacao.js`

## 4. Configurações Docker removidas

O projeto final não contém `docker-compose.yml`, `Dockerfile`, volume de PostgreSQL, serviço `postgres`, host de container `postgres`, mapeamento `8080:80`, mapeamento `5432:5432`, `postgres/init.sql` nem instalação de `pdo_pgsql`.

## 5. Conexão MySQL

A conexão está em `app/config/database.php` e usa:

- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `DB_CHARSET`
- `DB_COLLATION`

DSN: `mysql:host=...;port=...;dbname=...;charset=utf8mb4`.

O schema novo preserva os nomes principais do dump enviado (`usuarios`, `produto`, `pedido`, `pedido_produto`, etc.) e adiciona índices, FKs, lote de estoque e histórico de status.

## 6. Integração frontend/backend

Frontend e API estão na mesma origem. `assets/js/api.js` calcula automaticamente a pasta `/api/` a partir da URL do próprio script, então a aplicação pode ser publicada na raiz ou em uma subpasta sem hardcode de domínio/porta.

Os contratos usados pelas telas foram mantidos (`success`, `data`, `message`) e os endpoints PHP já existentes deixaram de ler mocks.

## 7. Variáveis de ambiente

Obrigatórias:

- `DB_HOST`
- `DB_PORT` (padrão `3306`)
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`

Recomendadas/configuradas:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_TIMEZONE=America/Sao_Paulo`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_IDLE_TIMEOUT=7200`
- `DB_CHARSET=utf8mb4`
- `DB_COLLATION=utf8mb4_unicode_ci`
- `DB_TIMEZONE=-03:00`
- `TERMS_VERSION=1.0`

## 8. Comandos de instalação/inicialização

Não há `npm install` nem `composer install`.

Em Linux Debian/Ubuntu, caso PHP/MySQL ainda não estejam disponíveis, instale PHP, PHP-FPM/Apache conforme o servidor e a extensão `pdo_mysql` (`php-mysql`).

Banco vazio:

```bash
mysql -h HOST -P 3306 -u USUARIO -p BANCO < database/schema.sql
```

Criar administrador:

```bash
php scripts/create_admin.php "Administrador Yummy" admin@dominio.com 19999999999
```

Checagem final:

```bash
php scripts/production_check.php
```

Teste local, apenas para smoke test:

```bash
SESSION_SECURE_COOKIE=false php -S 0.0.0.0:8080
```

Em produção, Apache/Nginx + PHP/PHP-FPM servem a aplicação diretamente; não existe processo Docker para iniciar.

## 9. Configuração manual restante no servidor

- preencher as credenciais reais do MySQL no `.env` ou nas variáveis do provedor;
- importar `database/schema.sql` (ou a migração se o schema antigo já foi importado);
- garantir PHP 8.1+ com `pdo_mysql`;
- habilitar HTTPS;
- criar o primeiro administrador;
- em Nginx, aplicar as regras de bloqueio de `.env`, `app/`, `database/` e `scripts/`;
- ajustar permissões de arquivos conforme o usuário do PHP (`.env` preferencialmente `600` em Linux);
- se estiver migrando um banco já populado e houver registros órfãos, corrigir esses registros antes de adicionar as FKs; a migração foi configurada para falhar nesse caso em vez de ocultar inconsistências;
- se quiser autenticação adicional por SMS, contratar/configurar um provedor. O backend original não tinha envio real de SMS, portanto o código falso de demonstração foi retirado.

## 10. Verificação final

Foram executadas as seguintes verificações no pacote final:

- `php -l` em **42 arquivos PHP**: **sem erros de sintaxe**;
- `node --check` em **12 arquivos JavaScript** da aplicação: **sem erros de sintaxe**;
- varredura do código de execução por `Dockerfile`, `docker-compose`, PostgreSQL/`pgsql`, host de container, `localhost`, `127.0.0.1`, porta `5432` e antigas variáveis `DB_NAME`/`DB_USER`: **nenhuma referência residual encontrada**;
- conferência entre tabelas usadas pelos serviços e `database/schema.sql`: **nenhuma tabela ausente**;
- smoke test HTTP: página pública de login retornou `200`, páginas protegidas redirecionaram sem sessão, APIs de produtos/pedidos/estoque/clientes/dashboard retornaram `401` sem autenticação, endpoint CSRF retornou token de 64 caracteres, logout autenticado por CSRF retornou `200` e escrita sem CSRF foi rejeitada com `419`;
- proteção de arquivos sensíveis revisada para Apache e Nginx;
- o dump original foi comparado com o schema novo e a migração agora preserva estoque, lote e validade existentes em `produto` ao criar `estoque_lote`.

O verificador `scripts/production_check.php` também foi executado. Ele confirmou PHP/PDO/JSON e, corretamente, interrompeu a etapa de banco porque o ambiente desta sessão não possui `pdo_mysql`, servidor MySQL nem credenciais reais. Por isso, **a única etapa que não pôde ser executada aqui foi o teste end-to-end com transações reais no MySQL**. No servidor de destino, após preencher `.env`, instalar/ativar `pdo_mysql` e importar o schema, execute `php scripts/production_check.php`; ele valida conexão, tabelas e consultas principais.

Não há erro crítico conhecido de sintaxe, roteamento, autenticação sem banco, CSRF, referências Docker/PostgreSQL ou inconsistência estática de schema no pacote final. A confirmação final da conexão e das transações depende do MySQL real do ambiente de nuvem.
