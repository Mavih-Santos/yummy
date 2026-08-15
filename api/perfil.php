<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

try {
    $user = Auth::requireClient();
    $service = new UserService(Database::connect());

    if (Api::method() === 'GET') {
        Api::json(true, null, $service->getProfile((int) $user['id']));
    }

    Api::requireMethod('PATCH', 'PUT');
    Api::requireCsrf();
    $body = Api::body();
    $updated = $service->updateProfile(
        (int) $user['id'],
        (string) ($body['nome'] ?? ''),
        (string) ($body['telefone'] ?? ''),
        isset($body['email']) ? (string) $body['email'] : null,
        isset($body['nova_senha']) ? (string) $body['nova_senha'] : null
    );
    Auth::login($updated);
    Api::json(true, 'Perfil atualizado com sucesso.', $updated);
} catch (DomainException $e) {
    Api::json(false, $e->getMessage(), null, 422);
}
