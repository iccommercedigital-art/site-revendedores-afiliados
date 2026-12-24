<?php

declare(strict_types=1);

/**
 * Catálogo oficial de produtos (app_id 1..7) e planos permitidos pela API principal.
 */
final class ProductCatalog
{
    public static function apps(): array
    {
        return [
            1 => [
                'id' => 1,
                'name' => 'Proxy Remote Android',
                'restricted' => false,
            ],
            2 => [
                'id' => 2,
                'name' => 'FFH4X Android',
                'restricted' => false,
            ],
            3 => [
                'id' => 3,
                'name' => 'Proxy Menu',
                'restricted' => true,
            ],
            4 => [
                'id' => 4,
                'name' => 'HS iOS External',
                'restricted' => false,
            ],
            5 => [
                'id' => 5,
                'name' => 'Painel Emulador',
                'restricted' => false,
            ],
            6 => [
                'id' => 6,
                'name' => 'FFH4X APK Mod',
                'restricted' => false,
            ],
            7 => [
                'id' => 7,
                'name' => 'Remote iOS',
                'restricted' => true,
            ],
        ];
    }

    public static function appName(int $appId): string
    {
        return self::apps()[$appId]['name'] ?? "App #{$appId}";
    }

    public static function defaultPlansForApp(int $appId): array
    {
        // Proxy Menu (3) aceita somente 1_day, 7_day, 30_day
        if ($appId === 3) {
            return [
                ['plan_key' => '1_day',  'label' => '1 Dia',   'duration' => 1,  'unit' => 'day', 'credit_cost' => 1.00,  'is_enabled' => true],
                ['plan_key' => '7_day',  'label' => '7 Dias',  'duration' => 7,  'unit' => 'day', 'credit_cost' => 5.00,  'is_enabled' => true],
                ['plan_key' => '30_day', 'label' => '30 Dias', 'duration' => 30, 'unit' => 'day', 'credit_cost' => 15.00, 'is_enabled' => true],
            ];
        }

        // Remote iOS (7) aceita somente 3_hour, 1_day, 7_day
        if ($appId === 7) {
            return [
                ['plan_key' => '3_hour', 'label' => '3 Horas', 'duration' => 3, 'unit' => 'hour', 'credit_cost' => 0.50, 'is_enabled' => true],
                ['plan_key' => '1_day',  'label' => '1 Dia',   'duration' => 1, 'unit' => 'day',  'credit_cost' => 1.50, 'is_enabled' => true],
                ['plan_key' => '7_day',  'label' => '7 Dias',  'duration' => 7, 'unit' => 'day',  'credit_cost' => 7.00, 'is_enabled' => true],
            ];
        }

        // Demais apps (1, 2, 4, 5, 6)
        return [
            ['plan_key' => '1_day',      'label' => '1 Dia',      'duration' => 1,   'unit' => 'day',      'credit_cost' => 1.00,  'is_enabled' => true],
            ['plan_key' => '7_day',      'label' => '7 Dias',     'duration' => 7,   'unit' => 'day',      'credit_cost' => 5.00,  'is_enabled' => true],
            ['plan_key' => '15_day',     'label' => '15 Dias',    'duration' => 15,  'unit' => 'day',      'credit_cost' => 9.00,  'is_enabled' => true],
            ['plan_key' => '30_day',     'label' => '30 Dias',    'duration' => 30,  'unit' => 'day',      'credit_cost' => 15.00, 'is_enabled' => true],
            ['plan_key' => '1_lifetime', 'label' => 'Permanente', 'duration' => 1,   'unit' => 'lifetime', 'credit_cost' => 45.00, 'is_enabled' => true],
        ];
    }

    /**
     * Converte plan_key (ex: "7_day", "3_hour", "1_lifetime") em [duration, unit].
     */
    public static function parsePlanKey(string $planKey): array
    {
        $parts = explode('_', $planKey, 2);
        if (count($parts) !== 2) {
            throw new InvalidArgumentException('Plano inválido.');
        }

        $duration = max(1, (int) $parts[0]);
        $unit = $parts[1];

        if (!in_array($unit, ['hour', 'day', 'year', 'lifetime'], true)) {
            throw new InvalidArgumentException('Unidade de plano inválida.');
        }

        return ['duration' => $duration, 'unit' => $unit];
    }

    public static function seedDefaultsForTenant(PDO $pdo, int $tenantId): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO product_prices (tenant_id, app_id, plan_key, label, credit_cost, is_enabled)
             VALUES (:tenant_id, :app_id, :plan_key, :label, :credit_cost, :is_enabled)
             ON CONFLICT (tenant_id, app_id, plan_key) DO NOTHING'
        );

        foreach (self::apps() as $appId => $_app) {
            foreach (self::defaultPlansForApp((int) $appId) as $plan) {
                $stmt->execute([
                    ':tenant_id'   => $tenantId,
                    ':app_id'      => (int) $appId,
                    ':plan_key'    => $plan['plan_key'],
                    ':label'       => $plan['label'],
                    ':credit_cost' => $plan['credit_cost'],
                    ':is_enabled'  => $plan['is_enabled'] ? 'true' : 'false',
                ]);
            }
        }
    }
}
