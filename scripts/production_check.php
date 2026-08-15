<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script deve ser executado no terminal.\n");
    exit(1);
}

require_once __DIR__ . '/../app/config/env.php';
loadEnvFile(dirname(__DIR__) . '/.env');
require_once __DIR__ . '/../app/config/database.php';

$errors = [];
$warnings = [];
$ok = [];

if (PHP_VERSION_ID < 80100) {
    $errors[] = 'PHP 8.1 ou superior é obrigatório.';
} else {
    $ok[] = 'PHP ' . PHP_VERSION;
}

foreach (['pdo', 'pdo_mysql', 'json'] as $extension) {
    if (!extension_loaded($extension)) {
        $errors[] = "Extensão PHP ausente: {$extension}";
    } else {
        $ok[] = "Extensão {$extension} ativa";
    }
}

foreach (['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
    if (trim((string) envValue($key, '')) === '') {
        $errors[] = "Variável obrigatória vazia: {$key}";
    }
}
if (envValue('APP_ENV', '') !== 'production') {
    $warnings[] = 'APP_ENV não está definido como production.';
}
if (envBool('APP_DEBUG', false)) {
    $warnings[] = 'APP_DEBUG está habilitado; desative em produção.';
}
if (!envBool('SESSION_SECURE_COOKIE', false)) {
    $warnings[] = 'SESSION_SECURE_COOKIE está false. Em HTTPS de produção, use true.';
}

if (!$errors) {
    try {
        $db = Database::connect();
        $ok[] = 'Conexão MySQL estabelecida';
        $requiredTables = [
            'usuarios', 'categoria_produto', 'produto', 'estoque_lote', 'endereco',
            'pedido', 'pedido_produto', 'pedido_status_historico', 'audit_log'
        ];
        $stmt = $db->query('SHOW TABLES');
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($requiredTables as $table) {
            if (!in_array($table, $tables, true)) {
                $errors[] = "Tabela ausente: {$table}";
            }
        }
        if (!$errors) {
            $ok[] = 'Todas as tabelas obrigatórias existem';
            $db->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
            $db->query('SELECT COUNT(*) FROM produto')->fetchColumn();
            $db->query('SELECT COUNT(*) FROM pedido')->fetchColumn();
            $ok[] = 'Consultas principais executadas sem erro';
        }
    } catch (Throwable $e) {
        $errors[] = 'Falha no MySQL: ' . $e->getMessage();
    }
}

foreach ($ok as $message) {
    fwrite(STDOUT, "[OK] {$message}\n");
}
foreach ($warnings as $message) {
    fwrite(STDOUT, "[AVISO] {$message}\n");
}
foreach ($errors as $message) {
    fwrite(STDERR, "[ERRO] {$message}\n");
}

exit($errors ? 1 : 0);
