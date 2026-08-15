<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

try {
    Auth::requireOwner();
    $service = new InventoryService(Database::connect());
    $method = Api::method();
    $productId = isset($_GET['produto_id']) ? filter_var($_GET['produto_id'], FILTER_VALIDATE_INT) : null;

    if ($method === 'GET') {
        if (isset($_GET['alertas'])) {
            $days = isset($_GET['dias']) ? filter_var($_GET['dias'], FILTER_VALIDATE_INT) : 7;
            $days = ($days === false || $days === null) ? 7 : (int) $days;
            Api::json(true, null, $service->expiringLots($days));
        }
        if ($productId === false || $productId === null || (int) $productId <= 0) {
            Api::json(false, 'Informe produto_id para consultar os lotes.', null, 422);
        }
        Api::json(true, null, $service->listLots((int) $productId));
    }

    Api::requireCsrf();
    $body = Api::body();
    if ($method === 'POST') {
        $id = filter_var($body['produto_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($body['quantidade'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || (int) $id <= 0 || $quantity === false || $quantity === null || (int) $quantity <= 0) {
            Api::json(false, 'Produto e quantidade válidos são obrigatórios.', null, 422);
        }
        $lot = $service->addLot(
            (int) $id,
            (int) $quantity,
            isset($body['data_validade']) ? (string) $body['data_validade'] : null,
            isset($body['lote']) ? (string) $body['lote'] : null
        );
        Api::json(true, 'Estoque adicionado com sucesso.', $lot, 201);
    }

    if (in_array($method, ['PATCH', 'DELETE'], true)) {
        $id = $productId;
        $quantity = filter_var($body['quantidade'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || (int) $id <= 0 || $quantity === false || $quantity === null || (int) $quantity <= 0) {
            Api::json(false, 'Produto e quantidade válidos são obrigatórios.', null, 422);
        }
        $service->removeQuantity((int) $id, (int) $quantity);
        Api::json(true, 'Estoque removido com sucesso.', ['produto_id' => (int) $id, 'quantidade' => (int) $quantity]);
    }

    Api::json(false, 'Método não permitido.', null, 405);
} catch (DomainException $e) {
    Api::json(false, $e->getMessage(), null, 422);
}
