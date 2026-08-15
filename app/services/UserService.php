<?php
declare(strict_types=1);

final class UserService
{
    public function __construct(private PDO $db)
    {
    }

    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    public function authenticateClient(string $phone, string $password): ?array
    {
        $phone = self::normalizePhone($phone);
        $stmt = $this->db->prepare(
            "SELECT userid, usernome, usertel, email, senha, tipo_user
             FROM usuarios
             WHERE usertel = :telefone
               AND tipo_user = 'cliente'
               AND ativo = 1
               AND deletado_em IS NULL
             LIMIT 1"
        );
        $stmt->execute([':telefone' => $phone]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, (string) $row['senha'])) {
            return null;
        }

        return $this->mapUser($row);
    }

    public function authenticateOwner(string $email, string $password): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT userid, usernome, usertel, email, senha, tipo_user
             FROM usuarios
             WHERE LOWER(email) = LOWER(:email)
               AND tipo_user IN ('administrador', 'dev', 'funcionario')
               AND ativo = 1
               AND deletado_em IS NULL
             LIMIT 1"
        );
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, (string) $row['senha'])) {
            return null;
        }

        return $this->mapUser($row);
    }

    public function registerClient(string $name, string $phone, ?string $email, string $password): array
    {
        $name = trim($name);
        $phone = self::normalizePhone($phone);
        $email = $email !== null && trim($email) !== '' ? strtolower(trim($email)) : null;

        if ($name === '' || strlen($name) > 100) {
            throw new DomainException('Informe um nome válido.');
        }
        if (!preg_match('/^\d{10,11}$/', $phone)) {
            throw new DomainException('Informe um telefone válido com DDD.');
        }
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Informe um e-mail válido.');
        }
        if (strlen($password) < 6) {
            throw new DomainException('A senha deve ter pelo menos 6 caracteres.');
        }

        $this->assertUnique($phone, $email, null);

        $stmt = $this->db->prepare(
            "INSERT INTO usuarios (usernome, usertel, senha, email, tipo_user, ativo)
             VALUES (:nome, :telefone, :senha, :email, 'cliente', 1)"
        );
        $stmt->execute([
            ':nome' => $name,
            ':telefone' => $phone,
            ':senha' => password_hash($password, PASSWORD_DEFAULT),
            ':email' => $email,
        ]);

        return [
            'id' => (int) $this->db->lastInsertId(),
            'nome' => $name,
            'telefone' => $phone,
            'email' => $email,
            'perfil' => 'cliente',
        ];
    }

    public function getProfile(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT userid, usernome, usertel, email, tipo_user
             FROM usuarios
             WHERE userid = :id AND ativo = 1 AND deletado_em IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new DomainException('Usuário não encontrado.');
        }
        return $this->mapUser($row);
    }

    public function updateProfile(int $userId, string $name, string $phone, ?string $email, ?string $newPassword): array
    {
        $name = trim($name);
        $phone = self::normalizePhone($phone);
        $email = $email !== null && trim($email) !== '' ? strtolower(trim($email)) : null;

        if ($name === '' || strlen($name) > 100) {
            throw new DomainException('Informe um nome válido.');
        }
        if (!preg_match('/^\d{10,11}$/', $phone)) {
            throw new DomainException('Informe um telefone válido com DDD.');
        }
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Informe um e-mail válido.');
        }
        if ($newPassword !== null && $newPassword !== '' && strlen($newPassword) < 6) {
            throw new DomainException('A nova senha deve ter pelo menos 6 caracteres.');
        }

        $this->assertUnique($phone, $email, $userId);

        $sql = "UPDATE usuarios
                SET usernome = :nome,
                    usertel = :telefone,
                    email = :email,
                    updated_at = CURRENT_TIMESTAMP";
        $params = [
            ':nome' => $name,
            ':telefone' => $phone,
            ':email' => $email,
            ':id' => $userId,
        ];

        if ($newPassword !== null && $newPassword !== '') {
            $sql .= ", senha = :senha";
            $params[':senha'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        $sql .= " WHERE userid = :id AND ativo = 1 AND deletado_em IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $this->getProfile($userId);
    }

    public function listClients(): array
    {
        $stmt = $this->db->query(
            "SELECT userid, usernome, usertel, email, tipo_user, ativo, created_at
             FROM usuarios
             WHERE tipo_user = 'cliente' AND deletado_em IS NULL
             ORDER BY usernome ASC, userid ASC"
        );
        return array_map([$this, 'mapClientAdmin'], $stmt->fetchAll());
    }

    public function findClient(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT userid, usernome, usertel, email, tipo_user, ativo, created_at
             FROM usuarios
             WHERE userid = :id AND tipo_user = 'cliente' AND deletado_em IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ? $this->mapClientAdmin($row) : null;
    }

    public function updateClient(int $userId, string $name, string $phone, ?string $email = null): array
    {
        $name = trim($name);
        $phone = self::normalizePhone($phone);
        $email = $email !== null && trim($email) !== '' ? strtolower(trim($email)) : null;
        if ($name === '' || strlen($name) > 100 || !preg_match('/^\d{10,11}$/', $phone)) {
            throw new DomainException('Nome ou telefone do cliente inválido.');
        }
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Informe um e-mail válido.');
        }
        if ($this->findClient($userId) === null) {
            throw new DomainException('Cliente não encontrado.');
        }
        $this->assertUnique($phone, $email, $userId);
        $stmt = $this->db->prepare(
            "UPDATE usuarios
             SET usernome = :nome, usertel = :telefone, email = :email, updated_at = CURRENT_TIMESTAMP
             WHERE userid = :id AND tipo_user = 'cliente' AND deletado_em IS NULL"
        );
        $stmt->execute([':nome' => $name, ':telefone' => $phone, ':email' => $email, ':id' => $userId]);
        return $this->findClient($userId) ?? throw new RuntimeException('Cliente atualizado, mas não encontrado.');
    }

    public function deactivateClient(int $userId): void
    {
        if ($this->findClient($userId) === null) {
            throw new DomainException('Cliente não encontrado.');
        }
        $stmt = $this->db->prepare(
            "UPDATE usuarios
             SET ativo = 0, deletado_em = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE userid = :id AND tipo_user = 'cliente' AND deletado_em IS NULL"
        );
        $stmt->execute([':id' => $userId]);
    }

    private function mapClientAdmin(array $row): array
    {
        return [
            'id' => (int) $row['userid'],
            'nome' => (string) $row['usernome'],
            'telefone' => (string) $row['usertel'],
            'email' => $row['email'] !== null ? (string) $row['email'] : null,
            'ativo' => (bool) $row['ativo'],
            'criado_em' => (string) $row['created_at'],
        ];
    }

    private function assertUnique(string $phone, ?string $email, ?int $ignoreUserId): void
    {
        $sql = "SELECT userid, usertel, email FROM usuarios
                WHERE deletado_em IS NULL
                  AND (usertel = :telefone";
        $params = [':telefone' => $phone];

        if ($email !== null) {
            $sql .= " OR LOWER(email) = LOWER(:email)";
            $params[':email'] = $email;
        }
        $sql .= ')';

        if ($ignoreUserId !== null) {
            $sql .= ' AND userid <> :ignore_id';
            $params[':ignore_id'] = $ignoreUserId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $existing = $stmt->fetch();
        if (!$existing) {
            return;
        }
        if ((string) $existing['usertel'] === $phone) {
            throw new DomainException('Este telefone já está cadastrado.');
        }
        throw new DomainException('Este e-mail já está cadastrado.');
    }

    private function mapUser(array $row): array
    {
        return [
            'id' => (int) $row['userid'],
            'nome' => (string) $row['usernome'],
            'telefone' => (string) $row['usertel'],
            'email' => $row['email'] !== null ? (string) $row['email'] : null,
            'perfil' => (string) $row['tipo_user'],
        ];
    }
}
