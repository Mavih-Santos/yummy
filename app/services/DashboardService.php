<?php
declare(strict_types=1);

final class DashboardService
{
    public function __construct(private PDO $db)
    {
    }

    public function period(?string $start = null, ?string $end = null): array
    {
        $today = new DateTimeImmutable('today');
        $start ??= $today->format('Y-m-01');
        $end ??= $today->format('Y-m-d');

        if (!$this->validDate($start) || !$this->validDate($end) || $start > $end) {
            throw new DomainException('Período inválido. Use datas no formato YYYY-MM-DD.');
        }
        return [$start, $end];
    }

    public function dashboard(?string $start = null, ?string $end = null): array
    {
        [$start, $end] = $this->period($start, $end);
        $range = [':inicio' => $start . ' 00:00:00', ':fim' => $end . ' 23:59:59'];

        $ordersStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM pedido
             WHERE pedidodata BETWEEN :inicio AND :fim
               AND pedidostatus NOT IN ('cancelado', 'devolvido')"
        );
        $ordersStmt->execute($range);
        $totalOrders = (int) $ordersStmt->fetchColumn();

        $products = (int) $this->db->query(
            "SELECT COUNT(*) FROM produto WHERE produtostatus NOT IN ('inativo', 'descontinuado')"
        )->fetchColumn();
        $lowStock = (int) $this->db->query(
            "SELECT COUNT(*) FROM produto
             WHERE produtostatus NOT IN ('inativo', 'descontinuado') AND produtoqtd <= 5"
        )->fetchColumn();

        $topStmt = $this->db->prepare(
            "SELECT pr.produtonome AS nome, SUM(pp.quantidade) AS quantidade
             FROM pedido_produto pp
             INNER JOIN pedido p ON p.pedidoid = pp.pedidoid
             INNER JOIN produto pr ON pr.produtoid = pp.produtoid
             WHERE p.pedidodata BETWEEN :inicio AND :fim
               AND p.pedidostatus IN ('aceito','em_preparo','pronto','retirado','confirmado','enviado','entregue','finalizado')
             GROUP BY pr.produtoid, pr.produtonome
             ORDER BY quantidade DESC, pr.produtonome ASC
             LIMIT 5"
        );
        $topStmt->execute($range);
        $top = array_map(static fn(array $row): array => [
            'nome' => (string) $row['nome'],
            'quantidade' => (int) $row['quantidade'],
        ], $topStmt->fetchAll());

        $recentStmt = $this->db->prepare(
            "SELECT p.pedidoid AS id, u.usernome AS cliente, p.pedidovalor AS valor, p.pedidostatus AS status
             FROM pedido p
             INNER JOIN usuarios u ON u.userid = p.userid
             WHERE p.pedidodata BETWEEN :inicio AND :fim
             ORDER BY p.pedidodata DESC, p.pedidoid DESC
             LIMIT 6"
        );
        $recentStmt->execute($range);
        $recent = array_map(fn(array $row): array => [
            'id' => (int) $row['id'],
            'cliente' => (string) $row['cliente'],
            'valor' => (float) $row['valor'],
            'status' => $this->normalizeStatus((string) $row['status']),
        ], $recentStmt->fetchAll());

        return [
            'periodo' => ['inicio' => $start, 'fim' => $end],
            'resumo' => [
                'total_pedidos' => $totalOrders,
                'produtos_cadastrados' => $products,
                'produtos_estoque_baixo' => $lowStock,
            ],
            'produtos_mais_vendidos' => $top,
            'pedidos_recentes' => $recent,
        ];
    }

    public function reportRows(string $start, string $end): array
    {
        [$start, $end] = $this->period($start, $end);
        $stmt = $this->db->prepare(
            "SELECT p.pedidoid, p.pedidodata, u.usernome AS cliente, p.pedidostatus,
                    p.pedidovalor, p.data_retirada, p.horario_retirada
             FROM pedido p
             INNER JOIN usuarios u ON u.userid = p.userid
             WHERE p.pedidodata BETWEEN :inicio AND :fim
             ORDER BY p.pedidodata DESC, p.pedidoid DESC"
        );
        $stmt->execute([
            ':inicio' => $start . ' 00:00:00',
            ':fim' => $end . ' 23:59:59',
        ]);
        return array_map(fn(array $row): array => [
            'id' => (int) $row['pedidoid'],
            'data' => (string) $row['pedidodata'],
            'cliente' => (string) $row['cliente'],
            'status' => $this->normalizeStatus((string) $row['pedidostatus']),
            'valor' => (float) $row['pedidovalor'],
            'data_retirada' => $row['data_retirada'] !== null ? (string) $row['data_retirada'] : '',
            'horario_retirada' => $row['horario_retirada'] !== null ? substr((string) $row['horario_retirada'], 0, 5) : '',
        ], $stmt->fetchAll());
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function normalizeStatus(string $status): string
    {
        return match (strtolower($status)) {
            'pendente' => 'recebido',
            'confirmado' => 'aceito',
            'enviado' => 'pronto',
            'entregue', 'finalizado' => 'retirado',
            default => strtolower($status),
        };
    }
}
