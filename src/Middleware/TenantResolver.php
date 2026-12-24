<?php

declare(strict_types=1);

/**
 * Tenant Resolver Middleware:
 * 1. Verifica $_SERVER['HTTP_HOST'] contra tenants.custom_domain.
 * 2. Verifica subdomínio {slug}.BASE_DOMAIN se configurado.
 * 3. Resolve por /p/{slug}/... na URL.
 * 4. Caso contrário, retorna modo plataforma (raiz / e /master).
 */
final class TenantResolver
{
    public static function resolve(PDO $pdo, string $requestPath): array
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host = explode(':', $host)[0];

        // Rotas globais /master e /media nunca são interceptadas por subdomínio
        if (str_starts_with($requestPath, '/master')) {
            return [
                'mode'     => 'platform',
                'tenant'   => null,
                'basePath' => '',
                'subPath'  => $requestPath,
            ];
        }

        // 1. Domínio personalizado via CNAME
        if ($host !== '' && $host !== 'localhost' && $host !== '127.0.0.1' && !str_ends_with($host, '.up.railway.app')) {
            $stmt = $pdo->prepare('SELECT * FROM tenants WHERE LOWER(custom_domain) = :domain LIMIT 1');
            $stmt->execute([':domain' => $host]);
            $tenant = $stmt->fetch();
            if ($tenant) {
                if (!(bool) $tenant['is_active']) {
                    return ['mode' => 'suspended', 'tenant' => $tenant, 'basePath' => '', 'subPath' => $requestPath];
                }
                return [
                    'mode'     => 'tenant',
                    'tenant'   => $tenant,
                    'basePath' => '',
                    'subPath'  => $requestPath === '' ? '/' : $requestPath,
                ];
            }

            // 2. Subdomínio {slug}.BASE_DOMAIN
            $baseDomain = strtolower(Env::get('BASE_DOMAIN', ''));
            if ($baseDomain !== '' && str_ends_with($host, '.' . $baseDomain)) {
                $sub = substr($host, 0, -(strlen($baseDomain) + 1));
                if ($sub !== '' && $sub !== 'www' && preg_match('/^[a-z0-9-]{3,30}$/', $sub)) {
                    $stmt = $pdo->prepare('SELECT * FROM tenants WHERE slug = :slug LIMIT 1');
                    $stmt->execute([':slug' => $sub]);
                    $tenant = $stmt->fetch();
                    if ($tenant) {
                        if (!(bool) $tenant['is_active']) {
                            return ['mode' => 'suspended', 'tenant' => $tenant, 'basePath' => '', 'subPath' => $requestPath];
                        }
                        return [
                            'mode'     => 'tenant',
                            'tenant'   => $tenant,
                            'basePath' => '',
                            'subPath'  => $requestPath === '' ? '/' : $requestPath,
                        ];
                    }
                }
            }
        }

        // 3. Path-based: /p/{slug}/...
        if (preg_match('#^/p/([a-z0-9-]{3,30})(/.*)?$#', $requestPath, $m)) {
            $slug = $m[1];
            $subPath = $m[2] ?? '/';
            if ($subPath === '') {
                $subPath = '/';
            }

            $stmt = $pdo->prepare('SELECT * FROM tenants WHERE slug = :slug LIMIT 1');
            $stmt->execute([':slug' => $slug]);
            $tenant = $stmt->fetch();

            if (!$tenant) {
                return [
                    'mode'     => 'not_found',
                    'tenant'   => null,
                    'basePath' => '',
                    'subPath'  => $requestPath,
                ];
            }

            if (!(bool) $tenant['is_active']) {
                return [
                    'mode'     => 'suspended',
                    'tenant'   => $tenant,
                    'basePath' => '/p/' . $slug,
                    'subPath'  => $subPath,
                ];
            }

            return [
                'mode'     => 'tenant',
                'tenant'   => $tenant,
                'basePath' => '/p/' . $slug,
                'subPath'  => $subPath,
            ];
        }

        // 4. Plataforma raiz
        return [
            'mode'     => 'platform',
            'tenant'   => null,
            'basePath' => '',
            'subPath'  => $requestPath === '' ? '/' : $requestPath,
        ];
    }
}
