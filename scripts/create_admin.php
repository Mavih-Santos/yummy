<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script deve ser executado no terminal.\n");
    exit(1);
}

require_once __DIR__ . '/../app/config/env.php';
loadEnvFile(dirname(__DIR__) . '/.env');
require_once __DIR__ . '/../app/config/database.php';

if ($argc < 4) {
    fwrite(STDERR, "Uso: php scripts/create_admin.php \"Nome\" email@dominio.com 19999999999\n");
    exit(1);
}

[$script, $name, $email, $phone] = $argv;
$name = trim($name);
$email = strtolower(trim($email));
$phone = preg_replace('/\D+/', '', $phone) ?? '';

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{10,11}$/', $phone)) {
    fwrite(STDERR, "Nome, e-mail ou telefone inválidos.\n");
    exit(1);
}

fwrite(STDOUT, 'Senha do administrador (mínimo 8 caracteres): ');
if (stripos(PHP_OS_FAMILY, 'Windows') === false) {
    system('stty -echo');
}
$password = trim((string) fgets(STDIN));
if (stripos(PHP_OS_FAMILY, 'Windows') === false) {
    system('stty echo');
}
fwrite(STDOUT, "\n");

if (strlen($password) < 8) {
    fwrite(STDERR, "A senha deve ter pelo menos 8 caracteres.\n");
    exit(1);
}

try {
    $db = Database::connect();
    $check = $db->prepare('SELECT userid FROM usuarios WHERE email = :email OR usertel = :telefone LIMIT 1');
    $check->execute([':email' => $email, ':telefone' => $phone]);
    if ($check->fetch()) {
        fwrite(STDERR, "Já existe um usuário com esse e-mail ou telefone.\n");
        exit(1);
    }

    $stmt = $db->prepare(
        "INSERT INTO usuarios (usernome, usertel, senha, email, tipo_user, ativo)
         VALUES (:nome, :telefone, :senha, :email, 'administrador', 1)"
    );
    $stmt->execute([
        ':nome' => $name,
        ':telefone' => $phone,
        ':senha' => password_hash($password, PASSWORD_DEFAULT),
        ':email' => $email,
    ]);
    fwrite(STDOUT, "Administrador criado com sucesso. ID: " . $db->lastInsertId() . "\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Erro: {$e->getMessage()}\n");
    exit(1);
}
