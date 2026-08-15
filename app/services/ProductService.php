<?php
declare(strict_types=1);

final class ProductService
{
    private const MAX_IMAGE_BYTES = 3 * 1024 * 1024; // 3 MB
    private const ALLOWED_IMAGE_MIME = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private InventoryService $inventory;

    public function __construct(private PDO $db)
    {
        $this->inventory = new InventoryService($db);
    }

    public function list(bool $includeInactive = false): array
    {
        $sql = "SELECT p.produtoid, p.produtonome, p.produtoqtd, p.produtodescricao,
                       p.produtostatus, p.produtoprecovenda, p.produtoimagem, p.produtocodbarras,
                       c.nome AS categoria
                FROM produto p
                LEFT JOIN categoria_produto c ON c.categoriaid = p.categoriaid";
        if (!$includeInactive) {
            $sql .= " WHERE p.produtostatus NOT IN ('inativo', 'descontinuado')";
        }
        $sql .= ' ORDER BY p.produtoid DESC';

        return array_map([$this, 'mapProduct'], $this->db->query($sql)->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.produtoid, p.produtonome, p.produtoqtd, p.produtodescricao,
                    p.produtostatus, p.produtoprecovenda, p.produtoimagem, p.produtocodbarras,
                    c.nome AS categoria
             FROM produto p
             LEFT JOIN categoria_produto c ON c.categoriaid = p.categoriaid
             WHERE p.produtoid = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->mapProduct($row) : null;
    }

    /**
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int}|null $imageFile
     */
    public function create(array $data, ?array $imageFile = null): array
    {
        $name = trim((string) ($data['nome'] ?? ''));
        $category = trim((string) ($data['categoria'] ?? ''));
        $description = trim((string) ($data['descricao'] ?? ''));
        $price = filter_var($data['preco'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($data['estoque'] ?? null, FILTER_VALIDATE_INT);
        $barcode = $this->sanitizeBarcode($data['codigo_barras'] ?? null);

        if ($name === '' || strlen($name) > 100) {
            throw new DomainException('Informe um nome de produto válido.');
        }
        if ($price === false || $price <= 0) {
            throw new DomainException('Informe um preço válido.');
        }
        if ($stock === false || $stock < 0) {
            throw new DomainException('Informe uma quantidade de estoque válida.');
        }
        if ($barcode !== null && $this->barcodeExists($barcode)) {
            throw new DomainException('Este código de barras já está sendo utilizado por outro produto.');
        }

        $image = $this->handleImageUpload($imageFile, null);

        $this->db->beginTransaction();
        try {
            $categoryId = $this->ensureCategory($category);
            $status = $stock > 0 ? 'ativo' : 'sem_estoque';
            $stmt = $this->db->prepare(
                "INSERT INTO produto
                 (produtonome, produtoqtd, produtovalidade, produtolote, produtodescricao,
                  produtocodbarras, produtostatus, produtoprecovenda, categoriaid, produtoimagem)
                 VALUES (:nome, 0, NULL, NULL, :descricao, :codbarras, :status, :preco, :categoriaid, :imagem)"
            );
            $stmt->execute([
                ':nome' => $name,
                ':descricao' => $description !== '' ? $description : null,
                ':codbarras' => $barcode,
                ':status' => $status,
                ':preco' => number_format((float) $price, 2, '.', ''),
                ':categoriaid' => $categoryId,
                ':imagem' => $image,
            ]);
            $id = (int) $this->db->lastInsertId();
            if ($stock > 0) {
                $this->inventory->restore($id, $stock, 'INICIAL');
            }
            $this->db->commit();
            return $this->find($id) ?? throw new RuntimeException('Produto criado, mas não encontrado após a gravação.');
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e->getCode() === '23000') {
                throw new DomainException('Este código de barras já está sendo utilizado por outro produto.');
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int}|null $imageFile
     */
    public function update(int $id, array $data, ?array $imageFile = null): array
    {
        $name = trim((string) ($data['nome'] ?? ''));
        $category = trim((string) ($data['categoria'] ?? ''));
        $description = trim((string) ($data['descricao'] ?? ''));
        $price = filter_var($data['preco'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($data['estoque'] ?? null, FILTER_VALIDATE_INT);
        $barcode = $this->sanitizeBarcode($data['codigo_barras'] ?? null);
        $removeImage = in_array((string) ($data['remover_imagem'] ?? '0'), ['1', 'true'], true);

        if ($name === '' || $price === false || $price <= 0 || $stock === false || $stock < 0) {
            throw new DomainException('Dados do produto inválidos.');
        }
        if ($barcode !== null && $this->barcodeExists($barcode, $id)) {
            throw new DomainException('Este código de barras já está sendo utilizado por outro produto.');
        }

        $this->db->beginTransaction();
        try {
            $current = $this->findForUpdate($id);
            if (!$current) {
                throw new DomainException('Produto não encontrado.');
            }
            $categoryId = $this->ensureCategory($category);
            $status = $current['produtostatus'];
            if (in_array($status, ['inativo', 'descontinuado'], true)) {
                $status = $stock > 0 ? 'ativo' : 'sem_estoque';
            }
            $currentImage = $current['produtoimagem'] !== null ? (string) $current['produtoimagem'] : null;
            $image = $this->handleImageUpload($imageFile, $removeImage ? null : $currentImage);

            $stmt = $this->db->prepare(
                "UPDATE produto
                 SET produtonome = :nome,
                     produtodescricao = :descricao,
                     produtoprecovenda = :preco,
                     categoriaid = :categoriaid,
                     produtoimagem = :imagem,
                     produtocodbarras = :codbarras,
                     produtostatus = :status,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE produtoid = :id"
            );
            $stmt->execute([
                ':nome' => $name,
                ':descricao' => $description !== '' ? $description : null,
                ':preco' => number_format((float) $price, 2, '.', ''),
                ':categoriaid' => $categoryId,
                ':imagem' => $image,
                ':codbarras' => $barcode,
                ':status' => $status,
                ':id' => $id,
            ]);

            $reserved = $this->pendingReservedQuantity($id);
            if ($stock < $reserved) {
                throw new DomainException('O estoque não pode ficar abaixo de ' . $reserved . ' unidade(s), pois essa quantidade está reservada em pedidos recebidos.');
            }
            $this->inventory->setStock($id, $stock);
            $this->db->commit();
            return $this->find($id) ?? throw new RuntimeException('Produto atualizado, mas não encontrado após a gravação.');
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e->getCode() === '23000') {
                throw new DomainException('Este código de barras já está sendo utilizado por outro produto.');
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Gera um código de barras EAN-13 válido e ainda não utilizado por nenhum produto.
     */
    public function generateBarcode(): string
    {
        $attempts = 0;
        do {
            $digits = '';
            for ($i = 0; $i < 12; $i++) {
                $digits .= (string) random_int(0, 9);
            }
            $code = $digits . $this->ean13CheckDigit($digits);
            $attempts++;
            if ($attempts > 50) {
                throw new RuntimeException('Não foi possível gerar um código de barras único no momento.');
            }
        } while ($this->barcodeExists($code));

        return $code;
    }

    public function deactivate(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE produto SET produtostatus = 'inativo', updated_at = CURRENT_TIMESTAMP WHERE produtoid = :id"
        );
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0 && $this->find($id) === null) {
            throw new DomainException('Produto não encontrado.');
        }
    }

    private function ensureCategory(string $name): ?int
    {
        if ($name === '') {
            return null;
        }
        if (strlen($name) > 100) {
            throw new DomainException('Categoria muito longa.');
        }

        $select = $this->db->prepare('SELECT categoriaid FROM categoria_produto WHERE nome = :nome LIMIT 1');
        $select->execute([':nome' => $name]);
        $id = $select->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        try {
            $insert = $this->db->prepare('INSERT INTO categoria_produto (nome, ativa) VALUES (:nome, 1)');
            $insert->execute([':nome' => $name]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $select->execute([':nome' => $name]);
            return (int) $select->fetchColumn();
        }
    }

    private function pendingReservedQuantity(int $productId): int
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

    private function findForUpdate(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM produto WHERE produtoid = :id FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Processa o upload de imagem do produto (quando presente), validando formato e tamanho,
     * e persiste o arquivo no diretório de imagens de produtos. Quando nenhum arquivo novo é
     * enviado, mantém a imagem atualmente cadastrada (ou null, se removida/inexistente).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int}|null $file
     */
    private function handleImageUpload(?array $file, ?string $currentImage): ?string
    {
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $currentImage;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new DomainException('Falha ao enviar a imagem. Tente novamente.');
        }
        if (!is_uploaded_file((string) $file['tmp_name'])) {
            throw new DomainException('Upload de imagem inválido.');
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            throw new DomainException('A imagem deve ter no máximo 3 MB.');
        }

        $mime = (string) (mime_content_type($file['tmp_name']) ?: '');
        if (!isset(self::ALLOWED_IMAGE_MIME[$mime]) || @getimagesize($file['tmp_name']) === false) {
            throw new DomainException('Formato de imagem inválido. Use PNG, JPG, WEBP ou GIF.');
        }

        $extension = self::ALLOWED_IMAGE_MIME[$mime];
        $filename = 'produto_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $destination = self::productsDir() . '/' . $filename;

        if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
            throw new RuntimeException('Não foi possível salvar a imagem no servidor.');
        }
        @chmod($destination, 0644);

        return $filename;
    }

    private static function productsDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/assets/products';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Diretório de imagens de produtos indisponível.');
        }
        return $dir;
    }

    private function sanitizeBarcode(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^\d{6,20}$/', $value)) {
            throw new DomainException('O código de barras deve conter apenas números (6 a 20 dígitos).');
        }
        return $value;
    }

    private function barcodeExists(string $barcode, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM produto WHERE produtocodbarras = :codbarras';
        $params = [':codbarras' => $barcode];
        if ($excludeId !== null) {
            $sql .= ' AND produtoid <> :id';
            $params[':id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    private function ean13CheckDigit(string $digits12): string
    {
        $sum = 0;
        foreach (str_split($digits12) as $index => $digit) {
            $sum += ($index % 2 === 0) ? (int) $digit : (int) $digit * 3;
        }
        $mod = $sum % 10;
        return (string) ($mod === 0 ? 0 : 10 - $mod);
    }

    private function mapProduct(array $row): array
    {
        $status = (string) $row['produtostatus'];
        return [
            'id' => (int) $row['produtoid'],
            'nome' => (string) $row['produtonome'],
            'categoria' => $row['categoria'] !== null ? (string) $row['categoria'] : '',
            'preco' => (float) $row['produtoprecovenda'],
            'estoque' => (int) $row['produtoqtd'],
            'descricao' => $row['produtodescricao'] !== null ? (string) $row['produtodescricao'] : '',
            'imagem' => $row['produtoimagem'] !== null ? (string) $row['produtoimagem'] : null,
            'codigoBarras' => $row['produtocodbarras'] !== null ? (string) $row['produtocodbarras'] : null,
            'ativo' => !in_array($status, ['inativo', 'descontinuado'], true),
            'status' => $status,
        ];
    }
}
