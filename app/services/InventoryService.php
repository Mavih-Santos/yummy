<?php
declare(strict_types=1);

final class InventoryService
{
    public function __construct(private PDO $db)
    {
    }

    public function setStock(int $productId, int $targetQuantity): void
    {
        if ($targetQuantity < 0) {
            throw new DomainException('O estoque não pode ser negativo.');
        }

        $row = $this->lockProduct($productId);
        $current = (int) $row['produtoqtd'];
        $difference = $targetQuantity - $current;

        if ($difference > 0) {
            $this->restore($productId, $difference, 'AJUSTE');
        } elseif ($difference < 0) {
            $this->consume($productId, abs($difference));
        }
    }

    public function consume(int $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            throw new DomainException('Quantidade de estoque inválida.');
        }

        $product = $this->lockProduct($productId);
        $available = (int) $product['produtoqtd'];
        if ($available < $quantity) {
            throw new DomainException('Estoque insuficiente para concluir a operação.');
        }

        $this->synchronizeLegacyLot($productId, $available);

        $stmt = $this->db->prepare(
            "SELECT loteid, quantidade
             FROM estoque_lote
             WHERE produtoid = :produtoid AND quantidade > 0
             ORDER BY data_entrada ASC, loteid ASC
             FOR UPDATE"
        );
        $stmt->execute([':produtoid' => $productId]);
        $lots = $stmt->fetchAll();

        $remaining = $quantity;
        foreach ($lots as $lot) {
            if ($remaining <= 0) {
                break;
            }
            $remove = min($remaining, (int) $lot['quantidade']);
            $update = $this->db->prepare(
                'UPDATE estoque_lote SET quantidade = quantidade - :remove WHERE loteid = :id'
            );
            $update->execute([':remove' => $remove, ':id' => (int) $lot['loteid']]);
            $remaining -= $remove;
        }

        if ($remaining > 0) {
            throw new RuntimeException('Inconsistência entre estoque total e lotes.');
        }

        $newQuantity = $available - $quantity;
        $status = $newQuantity === 0 && $product['produtostatus'] === 'ativo'
            ? 'sem_estoque'
            : $product['produtostatus'];
        $updateProduct = $this->db->prepare(
            'UPDATE produto SET produtoqtd = :qtd, produtostatus = :status, updated_at = CURRENT_TIMESTAMP WHERE produtoid = :id'
        );
        $updateProduct->execute([
            ':qtd' => $newQuantity,
            ':status' => $status,
            ':id' => $productId,
        ]);
    }

    public function restore(int $productId, int $quantity, ?string $lot = null): void
    {
        if ($quantity <= 0) {
            return;
        }

        $product = $this->lockProduct($productId);
        $insert = $this->db->prepare(
            "INSERT INTO estoque_lote (produtoid, quantidade, data_validade, lote, data_entrada)
             VALUES (:produtoid, :quantidade, NULL, :lote, CURRENT_TIMESTAMP)"
        );
        $insert->execute([
            ':produtoid' => $productId,
            ':quantidade' => $quantity,
            ':lote' => $lot,
        ]);

        $status = $product['produtostatus'] === 'sem_estoque' ? 'ativo' : $product['produtostatus'];
        $update = $this->db->prepare(
            'UPDATE produto SET produtoqtd = produtoqtd + :qtd, produtostatus = :status, updated_at = CURRENT_TIMESTAMP WHERE produtoid = :id'
        );
        $update->execute([
            ':qtd' => $quantity,
            ':status' => $status,
            ':id' => $productId,
        ]);
    }

    public function addLot(int $productId, int $quantity, ?string $validity = null, ?string $lot = null): array
    {
        if ($quantity <= 0) {
            throw new DomainException('A quantidade deve ser maior que zero.');
        }
        $validity = $this->normalizeDate($validity);
        $lot = $lot !== null && trim($lot) !== '' ? trim($lot) : null;
        if ($lot !== null && strlen($lot) > 80) {
            throw new DomainException('Identificação de lote muito longa.');
        }

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $product = $this->lockProduct($productId);
            $stmt = $this->db->prepare(
                "INSERT INTO estoque_lote (produtoid, quantidade, data_validade, lote, data_entrada)
                 VALUES (:produtoid, :quantidade, :validade, :lote, CURRENT_TIMESTAMP)"
            );
            $stmt->execute([
                ':produtoid' => $productId,
                ':quantidade' => $quantity,
                ':validade' => $validity,
                ':lote' => $lot,
            ]);
            $lotId = (int) $this->db->lastInsertId();
            $status = $product['produtostatus'] === 'sem_estoque' ? 'ativo' : $product['produtostatus'];
            $update = $this->db->prepare(
                'UPDATE produto SET produtoqtd = produtoqtd + :qtd, produtostatus = :status, updated_at = CURRENT_TIMESTAMP WHERE produtoid = :id'
            );
            $update->execute([':qtd' => $quantity, ':status' => $status, ':id' => $productId]);
            if ($ownsTransaction) {
                $this->db->commit();
            }
            return $this->findLot($lotId) ?? throw new RuntimeException('Lote criado, mas não encontrado após a gravação.');
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function listLots(int $productId): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.loteid AS id, e.produtoid AS produto_id, p.produtonome AS produto,
                    e.quantidade, e.data_validade, e.lote, e.data_entrada,
                    CASE WHEN e.data_validade IS NULL THEN NULL ELSE DATEDIFF(e.data_validade, CURDATE()) END AS dias_restantes
             FROM estoque_lote e
             INNER JOIN produto p ON p.produtoid = e.produtoid
             WHERE e.produtoid = :produtoid
             ORDER BY COALESCE(e.data_validade, '9999-12-31') ASC, e.data_entrada ASC, e.loteid ASC"
        );
        $stmt->execute([':produtoid' => $productId]);
        return array_map([$this, 'mapLot'], $stmt->fetchAll());
    }

    public function expiringLots(int $days = 7): array
    {
        $days = max(0, min($days, 3650));
        $limit = (new DateTimeImmutable('today'))->modify('+' . $days . ' days')->format('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT e.loteid AS id, e.produtoid AS produto_id, p.produtonome AS produto,
                    e.quantidade, e.data_validade, e.lote, e.data_entrada,
                    DATEDIFF(e.data_validade, CURDATE()) AS dias_restantes
             FROM estoque_lote e
             INNER JOIN produto p ON p.produtoid = e.produtoid
             WHERE e.quantidade > 0
               AND e.data_validade IS NOT NULL
               AND e.data_validade <= :limite
             ORDER BY e.data_validade ASC, e.data_entrada ASC, e.loteid ASC"
        );
        $stmt->execute([':limite' => $limit]);
        return array_map([$this, 'mapLot'], $stmt->fetchAll());
    }

    public function removeQuantity(int $productId, int $quantity): void
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $this->consume($productId, $quantity);
            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function findLot(int $lotId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT e.loteid AS id, e.produtoid AS produto_id, p.produtonome AS produto,
                    e.quantidade, e.data_validade, e.lote, e.data_entrada,
                    CASE WHEN e.data_validade IS NULL THEN NULL ELSE DATEDIFF(e.data_validade, CURDATE()) END AS dias_restantes
             FROM estoque_lote e
             INNER JOIN produto p ON p.produtoid = e.produtoid
             WHERE e.loteid = :id LIMIT 1"
        );
        $stmt->execute([':id' => $lotId]);
        $row = $stmt->fetch();
        return $row ? $this->mapLot($row) : null;
    }

    private function mapLot(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'produto_id' => (int) $row['produto_id'],
            'produto' => (string) $row['produto'],
            'quantidade' => (int) $row['quantidade'],
            'data_validade' => $row['data_validade'] !== null ? (string) $row['data_validade'] : null,
            'lote' => $row['lote'] !== null ? (string) $row['lote'] : null,
            'data_entrada' => (string) $row['data_entrada'],
            'dias_restantes' => $row['dias_restantes'] !== null ? (int) $row['dias_restantes'] : null,
        ];
    }

    private function normalizeDate(?string $date): ?string
    {
        $date = $date !== null ? trim($date) : '';
        if ($date === '') {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $parsed->format('Y-m-d') !== $date) {
            throw new DomainException('Data de validade inválida. Use YYYY-MM-DD.');
        }
        return $date;
    }

    private function lockProduct(int $productId): array
    {
        $stmt = $this->db->prepare(
            'SELECT produtoid, produtoqtd, produtostatus FROM produto WHERE produtoid = :id FOR UPDATE'
        );
        $stmt->execute([':id' => $productId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new DomainException('Produto não encontrado.');
        }
        return $row;
    }

    private function synchronizeLegacyLot(int $productId, int $expectedTotal): void
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(quantidade), 0) FROM estoque_lote WHERE produtoid = :id'
        );
        $stmt->execute([':id' => $productId]);
        $lotTotal = (int) $stmt->fetchColumn();
        $difference = $expectedTotal - $lotTotal;

        if ($difference > 0) {
            $insert = $this->db->prepare(
                "INSERT INTO estoque_lote (produtoid, quantidade, data_validade, lote, data_entrada)
                 VALUES (:produtoid, :quantidade, NULL, 'LEGADO', CURRENT_TIMESTAMP)"
            );
            $insert->execute([':produtoid' => $productId, ':quantidade' => $difference]);
        } elseif ($difference < 0) {
            throw new RuntimeException('Os lotes possuem quantidade maior que o estoque total do produto.');
        }
    }
}
