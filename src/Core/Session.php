<?php

declare(strict_types=1);

/**
 * Gerenciamento de sessão com isolamento estrito por tenant_id e papel.
 */
final class Session
{
    public static function start(?PDO $pdo = null): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if ($pdo !== null) {
            session_set_save_handler(new DbSessionHandler($pdo), true);
        }

        $secure = Env::bool('SESSION_SECURE', false);
        session_name(Env::get('SESSION_NAME', 'keypanel_sess'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'secure'   => $secure,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function loginMasterAdmin(int $adminId, string $name, string $email): void
    {
        session_regenerate_id(true);
        $_SESSION['auth']['master_admin'] = [
            'id'    => $adminId,
            'name'  => $name,
            'email' => $email,
            'role'  => 'master_admin',
        ];
    }

    public static function logoutMasterAdmin(): void
    {
        unset($_SESSION['auth']['master_admin']);
    }

    public static function masterAdmin(): ?array
    {
        $auth = $_SESSION['auth']['master_admin'] ?? null;
        if (!is_array($auth) || ($auth['role'] ?? '') !== 'master_admin') {
            return null;
        }
        return $auth;
    }

    public static function loginTenantAdmin(int $tenantId, array $data): void
    {
        session_regenerate_id(true);
        $_SESSION['auth']['tenant_admin'][$tenantId] = [
            'tenant_id' => $tenantId,
            'email'     => $data['owner_email'],
            'name'      => $data['owner_name'],
            'role'      => 'tenant_admin',
        ];
    }

    public static function logoutTenantAdmin(int $tenantId): void
    {
        unset($_SESSION['auth']['tenant_admin'][$tenantId]);
    }

    public static function tenantAdmin(int $tenantId): ?array
    {
        $auth = $_SESSION['auth']['tenant_admin'][$tenantId] ?? null;
        if (!is_array($auth) || (int) ($auth['tenant_id'] ?? 0) !== $tenantId) {
            return null;
        }
        return $auth;
    }

    public static function loginSubReseller(int $tenantId, int $resellerId, string $username): void
    {
        session_regenerate_id(true);
        $_SESSION['auth']['sub_reseller'][$tenantId] = [
            'tenant_id'       => $tenantId,
            'sub_reseller_id' => $resellerId,
            'username'        => $username,
            'role'            => 'sub_reseller',
        ];
    }

    public static function logoutSubReseller(int $tenantId): void
    {
        unset($_SESSION['auth']['sub_reseller'][$tenantId]);
    }

    public static function subReseller(int $tenantId): ?array
    {
        $auth = $_SESSION['auth']['sub_reseller'][$tenantId] ?? null;
        if (!is_array($auth) || (int) ($auth['tenant_id'] ?? 0) !== $tenantId) {
            return null;
        }
        return $auth;
    }

    public static function flash(string $key, ?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }

        $val = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return is_string($val) ? $val : null;
    }
}
