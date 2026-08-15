<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

try {
    $user = Auth::requireUser();
    $service = new ProductService(Database::connect());
    $method = Api::method();
    // Uploads de arquivo (multipart/form-data) só chegam via POST no PHP nativo;
    // o frontend envia um campo "_method" para simular PATCH/PUT quando necessário.
    if ($method === 'POST' && isset($_POST['_method'])) {
        $method = strtoupper((string) $_POST['_method']);
    }
    $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

    if ($method === 'GET') {
        if (isset($_GET['action']) && $_GET['action'] === 'gerar_codigo') {
            Auth::requireOwner();
            Api::json(true, null, ['codigo_barras' => $service->generateBarcode()]);
        }
        if ($id !== null && $id !== false) {
            $product = $service->find((int) $id);
            if ($product === null) {
                Api::json(false, 'Produto não encontrado.', null, 404);
            }
            Api::json(true, null, $product);
        }
        Api::json(true, null, $service->list(Auth::isOwner($user)));
    }

    Auth::requireOwner();
    Api::requireCsrf();
    $body = Api::body();
    $imageFile = $_FILES['imagem_arquivo'] ?? null;
    if (is_array($imageFile) && (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $imageFile = null;
    }

    if ($method === 'POST') {
        Api::json(true, 'Produto adicionado com sucesso.', $service->create($body, $imageFile), 201);
    }
    if (in_array($method, ['PATCH', 'PUT'], true)) {
        if ($id === null || $id === false || (int) $id <= 0) {
            Api::json(false, 'Identificador de produto inválido.', null, 422);
        }
        Api::json(true, 'Produto atualizado com sucesso.', $service->update((int) $id, $body, $imageFile));
    }
    if ($method === 'DELETE') {
        if ($id === null || $id === false || (int) $id <= 0) {
            Api::json(false, 'Identificador de produto inválido.', null, 422);
        }
        $service->deactivate((int) $id);
        Api::json(true, 'Produto removido do catálogo.', ['id' => (int) $id]);
    }

    Api::json(false, 'Método não permitido.', null, 405);
} catch (DomainException $e) {
    Api::json(false, $e->getMessage(), null, 422);
}
