<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

try {
    $owner = Auth::requireOwner();
    $service = new UserService(Database::connect());
    $method = Api::method();
    $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

    if ($method === 'GET') {
        if ($id !== null && $id !== false) {
            $client = $service->findClient((int) $id);
            if ($client === null) {
                Api::json(false, 'Cliente não encontrado.', null, 404);
            }
            Api::json(true, null, $client);
        }
        Api::json(true, null, $service->listClients());
    }

    Auth::requireAdmin();
    Api::requireCsrf();
    $body = Api::body();

    if ($method === 'POST') {
        $client = $service->registerClient(
            (string) ($body['nome'] ?? ''),
            (string) ($body['telefone'] ?? ''),
            isset($body['email']) ? (string) $body['email'] : null,
            (string) ($body['senha'] ?? '')
        );
        Api::json(true, 'Cliente criado com sucesso.', $client, 201);
    }
    if (in_array($method, ['PATCH', 'PUT'], true)) {
        if ($id === null || $id === false || (int) $id <= 0) {
            Api::json(false, 'Identificador de cliente inválido.', null, 422);
        }
        $client = $service->updateClient(
            (int) $id,
            (string) ($body['nome'] ?? ''),
            (string) ($body['telefone'] ?? ''),
            isset($body['email']) ? (string) $body['email'] : null
        );
        Api::json(true, 'Cliente atualizado com sucesso.', $client);
    }
    if ($method === 'DELETE') {
        if ($id === null || $id === false || (int) $id <= 0) {
            Api::json(false, 'Identificador de cliente inválido.', null, 422);
        }
        $service->deactivateClient((int) $id);
        Api::json(true, 'Cliente desativado com sucesso.', ['id' => (int) $id]);
    }

    Api::json(false, 'Método não permitido.', null, 405);
} catch (DomainException $e) {
    Api::json(false, $e->getMessage(), null, 422);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        Api::json(false, 'Telefone ou e-mail já cadastrado.', null, 409);
    }
    throw $e;
}
