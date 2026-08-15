<?php
declare(strict_types=1);

final class Api
{
    public static function body(): array
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                self::json(false, 'JSON inválido.', null, 400);
            }
            return $decoded;
        }

        return $_POST;
    }

    public static function json(bool $success, ?string $message = null, mixed $data = null, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            ['success' => $success, 'data' => $data, 'message' => $message],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }

    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function requireMethod(string ...$methods): void
    {
        $allowed = array_map('strtoupper', $methods);
        if (!in_array(self::method(), $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            self::json(false, 'Método não permitido.', null, 405);
        }
    }

    public static function requireCsrf(): void
    {
        $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        if ($provided === '' || $expected === '' || !hash_equals($expected, $provided)) {
            self::json(false, 'Token de segurança inválido. Atualize a página e tente novamente.', null, 419);
        }
    }

    public static function handle(Throwable $exception): never
    {
        error_log('[Yummy] ' . $exception::class . ': ' . $exception->getMessage());
        $message = envBool('APP_DEBUG', false)
            ? $exception->getMessage()
            : 'Erro interno do servidor.';
        self::json(false, $message, null, 500);
    }
}
