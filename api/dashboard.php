<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

try {
    Auth::requireOwner();
    Api::requireMethod('GET');
    $service = new DashboardService(Database::connect());
    $data = $service->dashboard(
        isset($_GET['inicio']) ? (string) $_GET['inicio'] : null,
        isset($_GET['fim']) ? (string) $_GET['fim'] : null
    );
    Api::json(true, null, $data);
} catch (DomainException $e) {
    Api::json(false, $e->getMessage(), null, 422);
}
