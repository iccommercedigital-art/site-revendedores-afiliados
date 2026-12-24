<?php

declare(strict_types=1);

/**
 * Executor de migração automática para PostgreSQL.
 */
final class Migrator
{
    public static function migrate(PDO $pdo, string $schemaPath): void
    {
        if (!is_file($schemaPath)) {
            throw new RuntimeException('Arquivo schema.sql não encontrado em: ' . $schemaPath);
        }

        $sql = file_get_contents($schemaPath);
        if ($sql === false) {
            throw new RuntimeException('Não foi possível ler schema.sql.');
        }

        $pdo->exec($sql);
    }
}
