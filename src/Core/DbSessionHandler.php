<?php

declare(strict_types=1);

/**
 * Handler de sessão persistida em PostgreSQL (app_sessions).
 */
final class DbSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;
    private int $ttl;

    public function __construct(PDO $pdo, int $ttl = 86400)
    {
        $this->pdo = $pdo;
        $this->ttl = $ttl;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare('SELECT data FROM app_sessions WHERE id = :id AND expires_at >= :now LIMIT 1');
        $stmt->execute([':id' => $id, ':now' => time()]);
        $data = $stmt->fetchColumn();
        return $data === false ? '' : (string) $data;
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO app_sessions (id, data, expires_at)
             VALUES (:id, :data, :exp)
             ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, expires_at = EXCLUDED.expires_at'
        );
        return $stmt->execute([
            ':id'   => $id,
            ':data' => $data,
            ':exp'  => time() + $this->ttl,
        ]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM app_sessions WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->pdo->prepare('DELETE FROM app_sessions WHERE expires_at < :now');
        $stmt->execute([':now' => time()]);
        return $stmt->rowCount();
    }
}
