<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

try {
    $user = Auth::requireUser();
    $service = new OrderService(Database::connect());
    $method = Api::method();
    $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

    if ($method === 'GET') {
        if ($id !== null && $id !== false) {
            $order = $service->findFor($user, (int) $id);
            if ($order === null) {
                Api::json(false, 'Pedido não encontrado.', null, 404);
            }
            Api::json(true, null, $order);
        }
        Api::json(true, null, $service->listFor($user));
    }

    Api::requireCsrf();
    $body = Api::body();

    if ($method === 'POST') {
        $client = Auth::requireClient();
        Api::json(true, 'Pedido confirmado com sucesso.', $service->create((int) $client['id'], $body), 201);
    }

    if (in_array($method, ['PATCH', 'PUT'], true)) {
        $owner = Auth::requireOwner();
        if ($id === null || $id === false || (int) $id <= 0) {
            Api::json(false, 'Identificador de pedido inválido.', null, 422);
        }
        $result = $service->changeStatus((int) $id, (string) ($body['status'] ?? ''), (int) $owner['id']);
        Api::json(true, 'Status atualizado com sucesso.', $result);
    }

    if ($method === 'DELETE') {
        if ($id === null || $id === false || (int) $id <= 0) {
            Api::json(false, 'Identificador de pedido inválido.', null, 422);
        }
        $service->cancel($user, (int) $id);
        Api::json(true, 'Pedido cancelado com sucesso.', ['id' => (int) $id]);
    }

    Api::json(false, 'Método não permitido.', null, 405);
} catch (DomainException $e) {
    Api::json(false, $e->getMessage(), null, 422);
}
