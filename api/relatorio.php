<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

try {
    Auth::requireOwner();
    Api::requireMethod('GET');
    $service = new DashboardService(Database::connect());
    [$start, $end] = $service->period(
        isset($_GET['inicio']) ? (string) $_GET['inicio'] : null,
        isset($_GET['fim']) ? (string) $_GET['fim'] : null
    );
    $rows = $service->reportRows($start, $end);

    $safeName = $start . '_' . $end;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio-yummy-' . $safeName . '.csv"');
    header('Cache-Control: no-store');
    echo "\xEF\xBB\xBF";
    $safeCsv = static function (mixed $value): string {
        $text = (string) $value;
        return preg_match('/^[=+\-@]/', $text) ? "'" . $text : $text;
    };
    $output = fopen('php://output', 'wb');
    fputcsv($output, ['Pedido', 'Data', 'Cliente', 'Status', 'Valor', 'Data retirada', 'Horário retirada'], ';');
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['id'],
            $row['data'],
            $safeCsv($row['cliente']),
            $safeCsv($row['status']),
            number_format($row['valor'], 2, ',', ''),
            $row['data_retirada'],
            $row['horario_retirada'],
        ], ';');
    }
    fclose($output);
    exit;
} catch (DomainException $e) {
    http_response_code(422);
    header('Content-Type: text/plain; charset=utf-8');
    echo $e->getMessage();
    exit;
}
