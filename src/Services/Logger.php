<?php

declare(strict_types=1);

/**
 * Auditoria de ações por tenant_id.
 */
final class Logger
{
    public static function log(PDO $pdo, int $tenantId, string $actorType, ?int $actorId, string $action, string $description): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO logs (tenant_id, actor_type, actor_id, action, description)
             VALUES (:tenant_id, :actor_type, :actor_id, :action, :description)'
        );
        $stmt->execute([
            ':tenant_id'   => $tenantId,
            ':actor_type'  => $actorType,
            ':actor_id'    => $actorId,
            ':action'      => $action,
            ':description' => $description,
        ]);
    }
}
