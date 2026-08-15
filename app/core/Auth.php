<?php
declare(strict_types=1);

final class Auth
{
    private const OWNER_ROLES = ['administrador', 'dev', 'funcionario'];

    public static function user(): ?array
    {
        $user = $_SESSION['user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'nome' => (string) $user['nome'],
            'telefone' => (string) ($user['telefone'] ?? ''),
            'email' => $user['email'] ?? null,
            'perfil' => (string) $user['perfil'],
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if ($user === null) {
            Api::json(false, 'Não autenticado.', null, 401);
        }
        return $user;
    }

    public static function requireClient(): array
    {
        $user = self::requireUser();
        if (($user['perfil'] ?? '') !== 'cliente') {
            Api::json(false, 'Acesso permitido somente para clientes.', null, 403);
        }
        return $user;
    }

    public static function requireOwner(): array
    {
        $user = self::requireUser();
        if (!in_array((string) ($user['perfil'] ?? ''), self::OWNER_ROLES, true)) {
            Api::json(false, 'Acesso permitido somente ao estabelecimento.', null, 403);
        }
        return $user;
    }

    public static function isOwner(?array $user = null): bool
    {
        $user ??= self::user();
        return $user !== null && in_array((string) ($user['perfil'] ?? ''), self::OWNER_ROLES, true);
    }

    public static function isAdmin(?array $user = null): bool
    {
        $user ??= self::user();
        return $user !== null && in_array((string) ($user['perfil'] ?? ''), ['administrador', 'dev'], true);
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if (!self::isAdmin($user)) {
            Api::json(false, 'Acesso permitido somente a administradores.', null, 403);
        }
        return $user;
    }

    public static function guardClientPage(string $loginUrl, string $ownerUrl): void
    {
        $user = self::user();
        if ($user === null) {
            header('Location: ' . $loginUrl);
            exit;
        }
        if (self::isOwner($user)) {
            header('Location: ' . $ownerUrl);
            exit;
        }
    }

    public static function guardOwnerPage(string $loginUrl, string $clientUrl): void
    {
        $user = self::user();
        if ($user === null) {
            header('Location: ' . $loginUrl);
            exit;
        }
        if (!self::isOwner($user)) {
            header('Location: ' . $clientUrl);
            exit;
        }
    }

    public static function redirectAuthenticated(string $clientUrl, string $ownerUrl): void
    {
        $user = self::user();
        if ($user === null) {
            return;
        }
        header('Location: ' . (self::isOwner($user) ? $ownerUrl : $clientUrl));
        exit;
    }
}
