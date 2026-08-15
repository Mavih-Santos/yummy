<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

$action = strtolower(trim((string) ($_GET['action'] ?? 'session')));

try {
    if (Api::method() === 'GET') {
        if ($action === 'csrf') {
            Api::json(true, null, ['token' => (string) $_SESSION['csrf_token']]);
        }
        if ($action === 'session') {
            Api::json(true, null, ['user' => Auth::user()]);
        }
        Api::json(false, 'Ação inválida.', null, 404);
    }

    Api::requireMethod('POST');
    Api::requireCsrf();
    $body = Api::body();

    if ($action === 'logout') {
        Auth::logout();
        Api::json(true, 'Sessão encerrada.');
    }

    $users = new UserService(Database::connect());

    if ($action === 'login-cliente') {
        $phone = trim((string) ($body['telefone'] ?? ''));
        $password = (string) ($body['senha'] ?? '');
        if ($phone === '' || $password === '') {
            Api::json(false, 'Telefone e senha são obrigatórios.', null, 422);
        }
        $user = $users->authenticateClient($phone, $password);
        if ($user === null) {
            Api::json(false, 'Telefone ou senha inválidos.', null, 401);
        }
        Auth::login($user);
        Api::json(true, 'Login realizado com sucesso.', ['user' => Auth::user(), 'requires_verification' => false]);
    }

    if ($action === 'login-estabelecimento') {
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['senha'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            Api::json(false, 'Informe e-mail e senha válidos.', null, 422);
        }
        $user = $users->authenticateOwner($email, $password);
        if ($user === null) {
            Api::json(false, 'E-mail ou senha inválidos.', null, 401);
        }
        Auth::login($user);
        Api::json(true, 'Login realizado com sucesso.', ['user' => Auth::user()]);
    }

    if ($action === 'cadastro-cliente') {
        $user = $users->registerClient(
            (string) ($body['nome'] ?? ''),
            (string) ($body['telefone'] ?? ''),
            isset($body['email']) ? (string) $body['email'] : null,
            (string) ($body['senha'] ?? '')
        );
        Auth::login($user);
        Api::json(true, 'Conta criada com sucesso.', ['user' => Auth::user()], 201);
    }

    Api::json(false, 'Ação inválida.', null, 404);
} catch (DomainException $e) {
    Api::json(false, $e->getMessage(), null, 422);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        Api::json(false, 'Telefone ou e-mail já cadastrado.', null, 409);
    }
    throw $e;
}
