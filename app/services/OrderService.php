<?php
declare(strict_types=1);

final class OrderService
{
    private const FLOW = ['recebido', 'aceito', 'em_preparo', 'pronto', 'retirado'];
    private InventoryService $inventory;

    public function __construct(private PDO $db)
    {
        $this->inventory = new InventoryService($db);
    }

    public function create(int $userId, array $payload): array
    {
        if (($payload['aceite_termos'] ?? false) !== true) {
            throw new DomainException('Você precisa aceitar os termos para finalizar o pedido.');
        }
        if (($payload['tipo_recebimento'] ?? '') !== 'retirada') {
            throw new DomainException('No momento, somente retirada na loja está disponível.');
        }

        $items = $this->normalizeItems($payload['itens'] ?? null);
        $withdrawalDate = trim((string) ($payload['data_retirada'] ?? ''));
        $withdrawalTime = trim((string) ($payload['horario_retirada'] ?? ''));
        $withdrawalAt = $this->validateWithdrawal($withdrawalDate, $withdrawalTime);
        $observation = trim((string) ($payload['observacoes'] ?? ''));
        if (strlen($observation) > 2000) {
            throw new DomainException('As observações estão muito longas.');
        }

        $this->db->beginTransaction();
        try {
            $products = $this->lockProducts(array_keys($items));
            if (count($products) !== count($items)) {
                throw new DomainException('Um ou mais produtos não existem.');
            }

            $total = 0.0;
            $orderItems = [];
            foreach ($items as $productId => $quantity) {
                $product = $products[$productId];
                if (in_array($product['produtostatus'], ['inativo', 'descontinuado'], true)) {
                    throw new DomainException('Um dos produtos não está mais disponível.');
                }

                $reserved = $this->reservedQuantity($productId);
                $availableForNewOrders = (int) $product['produtoqtd'] - $reserved;
                if ($availableForNewOrders < $quantity) {
                    throw new DomainException('Estoque insuficiente para ' . $product['produtonome'] . '.');
                }

                $unitPrice = (float) $product['produtoprecovenda'];
                $lineTotal = round($unitPrice * $quantity, 2);
                $total += $lineTotal;
                $orderItems[] = [
                    'produtoid' => $productId,
                    'quantidade' => $quantity,
                    'valor_unitario' => $unitPrice,
                    'valor_total' => $lineTotal,
                ];
            }
            $total = round($total, 2);

            $insertOrder = $this->db->prepare(
                "INSERT INTO pedido
                 (pedidovalor, pedidostatus, observacao, userid, data_retirada, horario_retirada,
                  tipo_recebimento, aceite_termos_em, versao_termos)
                 VALUES (:valor, 'recebido', :observacao, :userid, :data_retirada, :horario_retirada,
                         'retirada', CURRENT_TIMESTAMP, :versao_termos)"
            );
            $insertOrder->execute([
                ':valor' => number_format($total, 2, '.', ''),
                ':observacao' => $observation !== '' ? $observation : null,
                ':userid' => $userId,
                ':data_retirada' => $withdrawalDate,
                ':horario_retirada' => $withdrawalTime . ':00',
                ':versao_termos' => envValue('TERMS_VERSION', '1.0'),
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $insertItem = $this->db->prepare(
                "INSERT INTO pedido_produto (pedidoid, produtoid, quantidade, valor_unitario, valor_total)
                 VALUES (:pedidoid, :produtoid, :quantidade, :valor_unitario, :valor_total)"
            );
            foreach ($orderItems as $item) {
                $insertItem->execute([
                    ':pedidoid' => $orderId,
                    ':produtoid' => $item['produtoid'],
                    ':quantidade' => $item['quantidade'],
                    ':valor_unitario' => number_format($item['valor_unitario'], 2, '.', ''),
                    ':valor_total' => number_format($item['valor_total'], 2, '.', ''),
                ]);
            }

            $this->recordStatus($orderId, null, 'recebido', $userId);
            $this->db->commit();

            return [
                'id' => $orderId,
                'status' => 'recebido',
                'tipo_recebimento' => 'retirada',
                'total' => $total,
                'retirada_em' => $withdrawalAt->format('Y-m-d H:i:s'),
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function listFor(array $user): array
    {
        $params = [];
        $sql = "SELECT p.pedidoid, p.pedidovalor, p.pedidostatus, p.pedidodata,
                       p.data_retirada, p.horario_retirada, p.tipo_recebimento,
                       u.usernome AS cliente
                FROM pedido p
                INNER JOIN usuarios u ON u.userid = p.userid";

        if (!Auth::isOwner($user)) {
            $sql .= ' WHERE p.userid = :userid';
            $params[':userid'] = (int) $user['id'];
        }
        $sql .= ' ORDER BY p.pedidodata DESC, p.pedidoid DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'mapOrderRow'], $stmt->fetchAll());
    }

    public function findFor(array $user, int $orderId): ?array
    {
        $sql = "SELECT p.pedidoid, p.pedidovalor, p.pedidostatus, p.pedidodata,
                       p.data_retirada, p.horario_retirada, p.tipo_recebimento, p.observacao,
                       p.userid, u.usernome AS cliente
                FROM pedido p
                INNER JOIN usuarios u ON u.userid = p.userid
                WHERE p.pedidoid = :id";
        $params = [':id' => $orderId];
        if (!Auth::isOwner($user)) {
            $sql .= ' AND p.userid = :userid';
            $params[':userid'] = (int) $user['id'];
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $order = $this->mapOrderRow($row);
        $itemsStmt = $this->db->prepare(
            "SELECT pp.produtoid AS produto_id, pp.quantidade, pp.valor_unitario, pp.valor_total,
                    pr.produtonome AS nome
             FROM pedido_produto pp
             INNER JOIN produto pr ON pr.produtoid = pp.produtoid
             WHERE pp.pedidoid = :id
             ORDER BY pr.produtonome ASC"
        );
        $itemsStmt->execute([':id' => $orderId]);
        $order['itens'] = array_map(static fn(array $item): array => [
            'produto_id' => (int) $item['produto_id'],
            'nome' => (string) $item['nome'],
            'quantidade' => (int) $item['quantidade'],
            'valor_unitario' => (float) $item['valor_unitario'],
            'valor_total' => (float) $item['valor_total'],
        ], $itemsStmt->fetchAll());

        return $order;
    }

    public function changeStatus(int $orderId, string $requestedStatus, int $actorUserId): array
    {
        $requestedStatus = $this->normalizeStatus($requestedStatus);
        if (!in_array($requestedStatus, self::FLOW, true)) {
            throw new DomainException('Status de pedido inválido.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT pedidoid, pedidostatus FROM pedido WHERE pedidoid = :id FOR UPDATE');
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();
            if (!$order) {
                throw new DomainException('Pedido não encontrado.');
            }

            $current = $this->normalizeStatus((string) $order['pedidostatus']);
            if ($current === $requestedStatus) {
                $this->db->commit();
                return ['id' => $orderId, 'status' => $requestedStatus];
            }

            $currentIndex = array_search($current, self::FLOW, true);
            $nextIndex = array_search($requestedStatus, self::FLOW, true);
            if ($currentIndex === false || $nextIndex === false || abs($nextIndex - $currentIndex) !== 1) {
                throw new DomainException('A alteração de status deve avançar ou voltar apenas uma etapa.');
            }

            $items = $this->getItemsForUpdate($orderId);
            if ($current === 'recebido' && $requestedStatus === 'aceito') {
                foreach ($items as $item) {
                    $this->inventory->consume((int) $item['produtoid'], (int) $item['quantidade']);
                }
            } elseif ($current === 'aceito' && $requestedStatus === 'recebido') {
                foreach ($items as $item) {
                    $this->inventory->restore((int) $item['produtoid'], (int) $item['quantidade'], 'ESTORNO_PEDIDO_' . $orderId);
                }
            }

            $update = $this->db->prepare(
                'UPDATE pedido SET pedidostatus = :status, updated_at = CURRENT_TIMESTAMP WHERE pedidoid = :id'
            );
            $update->execute([':status' => $requestedStatus, ':id' => $orderId]);
            $this->recordStatus($orderId, $current, $requestedStatus, $actorUserId);
            $this->db->commit();
            return ['id' => $orderId, 'status' => $requestedStatus];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancel(array $user, int $orderId): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT pedidoid, userid, pedidostatus FROM pedido WHERE pedidoid = :id FOR UPDATE');
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();
            if (!$order) {
                throw new DomainException('Pedido não encontrado.');
            }
            if (!Auth::isOwner($user) && (int) $order['userid'] !== (int) $user['id']) {
                throw new DomainException('Você não pode cancelar este pedido.');
            }

            $status = $this->normalizeStatus((string) $order['pedidostatus']);
            if (!in_array($status, ['recebido', 'aceito'], true)) {
                throw new DomainException('Este pedido não pode mais ser cancelado.');
            }
            if ($status === 'aceito') {
                foreach ($this->getItemsForUpdate($orderId) as $item) {
                    $this->inventory->restore((int) $item['produtoid'], (int) $item['quantidade'], 'CANCELAMENTO_' . $orderId);
                }
            }

            $update = $this->db->prepare(
                "UPDATE pedido SET pedidostatus = 'cancelado', updated_at = CURRENT_TIMESTAMP WHERE pedidoid = :id"
            );
            $update->execute([':id' => $orderId]);
            $this->recordStatus($orderId, $status, 'cancelado', (int) $user['id']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function normalizeItems(mixed $rawItems): array
    {
        if (!is_array($rawItems) || $rawItems === []) {
            throw new DomainException('Adicione ao menos um produto ao pedido.');
        }
        $items = [];
        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                throw new DomainException('Item de pedido inválido.');
            }
            $productId = filter_var($item['produto_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId <= 0 || $quantity === false || $quantity <= 0 || $quantity > 999) {
                throw new DomainException('Produto ou quantidade inválida no pedido.');
            }
            $items[(int) $productId] = ($items[(int) $productId] ?? 0) + (int) $quantity;
        }
        return $items;
    }

    private function validateWithdrawal(string $date, string $time): DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
            throw new DomainException('Informe data e horário de retirada válidos.');
        }
        try {
            $timezone = new DateTimeZone(envValue('APP_TIMEZONE', 'America/Sao_Paulo') ?: 'America/Sao_Paulo');
            $withdrawal = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, $timezone);
            $errors = DateTimeImmutable::getLastErrors();
        } catch (Throwable) {
            throw new DomainException('Data ou horário de retirada inválido.');
        }
        if ($withdrawal === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $withdrawal->format('Y-m-d H:i') !== $date . ' ' . $time) {
            throw new DomainException('Data ou horário de retirada inválido.');
        }
        if ($withdrawal <= new DateTimeImmutable('now', $timezone)) {
            throw new DomainException('A retirada deve ser agendada para um horário futuro.');
        }
        return $withdrawal;
    }

    private function lockProducts(array $ids): array
    {
        sort($ids, SORT_NUMERIC);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT produtoid, produtonome, produtoqtd, produtostatus, produtoprecovenda
             FROM produto
             WHERE produtoid IN ({$placeholders})
             ORDER BY produtoid ASC
             FOR UPDATE"
        );
        $stmt->execute($ids);
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row['produtoid']] = $row;
        }
        return $result;
    }

    private function reservedQuantity(int $productId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(pp.quantidade), 0)
             FROM pedido_produto pp
             INNER JOIN pedido p ON p.pedidoid = pp.pedidoid
             WHERE pp.produtoid = :produtoid
               AND p.pedidostatus IN ('recebido', 'pendente')"
        );
        $stmt->execute([':produtoid' => $productId]);
        return (int) $stmt->fetchColumn();
    }

    private function getItemsForUpdate(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT produtoid, quantidade FROM pedido_produto WHERE pedidoid = :id ORDER BY produtoid ASC FOR UPDATE'
        );
        $stmt->execute([':id' => $orderId]);
        return $stmt->fetchAll();
    }

    private function recordStatus(int $orderId, ?string $from, string $to, int $actorUserId): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO pedido_status_historico (pedidoid, status_anterior, status_novo, userid_acao)
             VALUES (:pedidoid, :anterior, :novo, :userid)"
        );
        $stmt->execute([
            ':pedidoid' => $orderId,
            ':anterior' => $from,
            ':novo' => $to,
            ':userid' => $actorUserId,
        ]);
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

    private function mapOrderRow(array $row): array
    {
        $date = $row['data_retirada'] ?? null;
        $time = $row['horario_retirada'] ?? null;
        return [
            'id' => (int) $row['pedidoid'],
            'cliente' => (string) $row['cliente'],
            'valor' => (float) $row['pedidovalor'],
            'status' => $this->normalizeStatus((string) $row['pedidostatus']),
            'tipo_recebimento' => (string) ($row['tipo_recebimento'] ?? 'retirada'),
            'data_retirada' => $date !== null ? (string) $date : null,
            'horario_retirada' => $time !== null ? substr((string) $time, 0, 5) : null,
            'criado_em' => (string) $row['pedidodata'],
        ];
    }
}
