<?php

declare(strict_types=1);

/**
 * Executor de migração automática versionada para PostgreSQL.
 */
final class Migrator
{
    public const SCHEMA_VERSION = '2';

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

        $stmt = $pdo->prepare(
            "INSERT INTO platform_settings (setting_key, setting_value, updated_at)
             VALUES ('_schema_version', :v, NOW())
             ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = NOW()"
        );
        $stmt->execute([':v' => self::SCHEMA_VERSION]);

        self::seedMasterAdminFromEnv($pdo);
    }

    public static function ensureUpToDate(PDO $pdo, string $schemaPath): void
    {
        $hasSettings = $pdo->query("SELECT to_regclass('public.platform_settings')")->fetchColumn();
        if ($hasSettings === null) {
            self::migrate($pdo, $schemaPath);
            return;
        }

        $stmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = '_schema_version' LIMIT 1");
        $stmt->execute();
        $version = (string) ($stmt->fetchColumn() ?: '');

        if ($version !== self::SCHEMA_VERSION) {
            self::migrate($pdo, $schemaPath);
        }
    }

    public static function seedMasterAdminFromEnv(PDO $pdo): void
    {
        $email = strtolower(trim(Env::get('MASTER_ADMIN_EMAIL', '')));
        $pass  = Env::get('MASTER_ADMIN_PASSWORD', '');
        $name  = trim(Env::get('MASTER_ADMIN_NAME', 'Super Admin')) ?: 'Super Admin';

        if ($email === '' || $pass === '') {
            return;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO platform_admins (name, email, password_hash)
             VALUES (:name, :email, :hash)
             ON CONFLICT (email) DO NOTHING'
        );
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':hash'  => password_hash($pass, PASSWORD_DEFAULT),
        ]);
    }
}
