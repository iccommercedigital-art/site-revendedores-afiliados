<?php

declare(strict_types=1);

/**
 * Configurações globais da plataforma SaaS persistidas em PostgreSQL (platform_settings).
 */
final class PlatformSettings
{
    private static ?array $cache = null;

    public static function defaults(): array
    {
        return [
            'platform_name'               => Env::get('APP_NAME', 'KeyPanel SaaS'),
            'hero_badge'                  => 'SaaS Multi-Tenant White-Label',
            'hero_title'                  => 'Crie seu próprio painel de revenda de keys em minutos',
            'hero_subtitle'               => 'Personalize layout, estilo visual, fontes, cores, banner, central de downloads e conecte seu API Token do gerador principal.',
            'platform_primary_color'      => '#f0283c',
            'allow_public_store_register' => '1',
            'require_invite_code'         => '0',
            'invite_code'                 => '',
            'support_url'                 => '',
            'global_broadcast'            => '',
        ];
    }

    public static function all(PDO $pdo): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $merged = self::defaults();
        $rows = $pdo->query('SELECT setting_key, setting_value FROM platform_settings')->fetchAll();
        foreach ($rows as $row) {
            $k = (string) $row['setting_key'];
            if (array_key_exists($k, $merged)) {
                $merged[$k] = (string) ($row['setting_value'] ?? '');
            }
        }

        self::$cache = $merged;
        return $merged;
    }

    public static function get(PDO $pdo, string $key, string $default = ''): string
    {
        $all = self::all($pdo);
        return $all[$key] ?? $default;
    }

    public static function saveMany(PDO $pdo, array $values): void
    {
        $allowed = self::defaults();
        $stmt = $pdo->prepare(
            'INSERT INTO platform_settings (setting_key, setting_value, updated_at)
             VALUES (:k, :v, NOW())
             ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = NOW()'
        );

        foreach ($values as $k => $v) {
            if (!array_key_exists($k, $allowed)) {
                continue;
            }
            $stmt->execute([
                ':k' => (string) $k,
                ':v' => (string) $v,
            ]);
        }

        self::$cache = null;
    }
}
