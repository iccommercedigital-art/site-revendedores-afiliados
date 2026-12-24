<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Core/Env.php';
Env::load(__DIR__ . '/../.env');

require_once __DIR__ . '/../src/Core/Database.php';
require_once __DIR__ . '/../src/Core/Crypto.php';
require_once __DIR__ . '/../src/Core/Csrf.php';
require_once __DIR__ . '/../src/Core/DbSessionHandler.php';
require_once __DIR__ . '/../src/Core/Session.php';
require_once __DIR__ . '/../src/Core/View.php';
require_once __DIR__ . '/../src/Core/Upload.php';
require_once __DIR__ . '/../src/Database/Migrator.php';
require_once __DIR__ . '/../src/Middleware/TenantResolver.php';
require_once __DIR__ . '/../src/Services/PlatformSettings.php';
require_once __DIR__ . '/../src/Services/ThemeStudio.php';
require_once __DIR__ . '/../src/Services/ProductCatalog.php';
require_once __DIR__ . '/../src/Services/GeneratorApiClient.php';
require_once __DIR__ . '/../src/Services/Logger.php';
require_once __DIR__ . '/../src/Controllers/MasterController.php';
require_once __DIR__ . '/../src/Controllers/PlatformController.php';
require_once __DIR__ . '/../src/Controllers/SubResellerAuthController.php';
require_once __DIR__ . '/../src/Controllers/AdminController.php';
require_once __DIR__ . '/../src/Controllers/ResellerController.php';

try {
    $pdo = Database::connection();
    Migrator::ensureUpToDate($pdo, __DIR__ . '/../database/schema.sql');
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Erro ao conectar no banco de dados PostgreSQL. Verifique DATABASE_URL ou seu arquivo .env.';
    if (Env::bool('APP_DEBUG', false)) {
        echo '<pre>' . View::e($e->getMessage()) . '</pre>';
    }
    exit;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uriPath = '/' . trim($uriPath, '/');
if ($uriPath !== '/') {
    $uriPath = rtrim($uriPath, '/');
}

// Servir imagens armazenadas no PostgreSQL (BYTEA) antes da sessão
if ($method === 'GET' && preg_match('#^/media/([a-f0-9]{32})$#', $uriPath, $m)) {
    $stmt = $pdo->prepare('SELECT mime_type, data FROM media_files WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $m[1]]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $row['mime_type']);
    header('Cache-Control: public, max-age=86400');
    $data = $row['data'];
    if (is_resource($data)) {
        fpassthru($data);
    } else {
        echo $data;
    }
    exit;
}

Session::start($pdo);

$ctx = TenantResolver::resolve($pdo, $uriPath);

if ($ctx['mode'] === 'not_found') {
    http_response_code(404);
    View::render('errors/404', ['title' => 'Loja não encontrada', 'settings' => PlatformSettings::all($pdo)], 'platform');
    exit;
}

if ($ctx['mode'] === 'suspended') {
    // Super Admin ainda pode inspecionar uma loja suspensa
    if (Session::masterAdmin() === null) {
        http_response_code(403);
        View::render('errors/suspended', [
            'title'    => 'Loja Suspensa',
            'tenant'   => $ctx['tenant'],
            'settings' => PlatformSettings::all($pdo),
        ], 'platform');
        exit;
    }
}

if ($ctx['mode'] === 'platform') {
    $sub = $ctx['subPath'];

    // Rotas Super Admin Global (/master)
    if ($sub === '/master' || str_starts_with($sub, '/master/')) {
        $masterCtrl = new MasterController();
        if ($method === 'GET' && $sub === '/master/setup') {
            $masterCtrl->showSetup($pdo);
        } elseif ($method === 'POST' && $sub === '/master/setup') {
            $masterCtrl->setup($pdo);
        } elseif ($method === 'GET' && $sub === '/master/login') {
            $masterCtrl->showLogin($pdo);
        } elseif ($method === 'POST' && $sub === '/master/login') {
            $masterCtrl->login($pdo);
        } elseif ($method === 'GET' && $sub === '/master/logout') {
            $masterCtrl->logout();
        } elseif ($method === 'GET' && $sub === '/master') {
            $masterCtrl->dashboard($pdo);
        } elseif ($method === 'GET' && $sub === '/master/tenants') {
            $masterCtrl->tenants($pdo);
        } elseif ($method === 'POST' && $sub === '/master/tenants/create') {
            $masterCtrl->createTenant($pdo);
        } elseif ($method === 'POST' && $sub === '/master/tenants/toggle') {
            $masterCtrl->toggleTenantStatus($pdo);
        } elseif ($method === 'POST' && $sub === '/master/tenants/reset-password') {
            $masterCtrl->resetTenantPassword($pdo);
        } elseif ($method === 'POST' && $sub === '/master/tenants/impersonate') {
            $masterCtrl->impersonateTenant($pdo);
        } elseif ($method === 'POST' && $sub === '/master/tenants/delete') {
            $masterCtrl->deleteTenant($pdo);
        } elseif ($method === 'GET' && $sub === '/master/settings') {
            $masterCtrl->settings($pdo);
        } elseif ($method === 'POST' && $sub === '/master/settings') {
            $masterCtrl->saveSettings($pdo);
        } elseif ($method === 'POST' && $sub === '/master/settings/account') {
            $masterCtrl->saveAdminAccount($pdo);
        } else {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Página não encontrada', 'settings' => PlatformSettings::all($pdo)], 'platform');
        }
        exit;
    }

    $platform = new PlatformController();

    if ($method === 'GET' && $sub === '/') {
        $platform->landing($pdo);
    } elseif ($method === 'GET' && $sub === '/register') {
        $platform->showRegister($pdo);
    } elseif ($method === 'POST' && $sub === '/register') {
        $platform->register($pdo);
    } elseif ($method === 'GET' && $sub === '/owner-login') {
        $platform->showOwnerLogin($pdo);
    } elseif ($method === 'POST' && $sub === '/owner-login') {
        $platform->ownerLogin($pdo);
    } elseif ($method === 'GET' && $sub === '/api/check-slug') {
        $platform->checkSlug($pdo);
    } elseif ($method === 'POST' && $sub === '/api/test-token') {
        $platform->testToken();
    } else {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Página não encontrada', 'settings' => PlatformSettings::all($pdo)], 'platform');
    }
    exit;
}

// Modo Tenant (/p/{slug}/... ou custom_domain)
$sub = $ctx['subPath'];
$base = $ctx['basePath'];
$authCtrl = new SubResellerAuthController();
$adminCtrl = new AdminController();
$resellerCtrl = new ResellerController();

if ($sub === '/') {
    View::redirect($base . '/login');
}

// Rotas de autenticação do sub-revendedor
if ($method === 'GET' && $sub === '/login') {
    $authCtrl->showLogin($ctx);
} elseif ($method === 'POST' && $sub === '/login') {
    $authCtrl->login($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/register') {
    $authCtrl->showRegister($ctx);
} elseif ($method === 'POST' && $sub === '/register') {
    $authCtrl->register($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/logout') {
    $authCtrl->logout($ctx);

// Rotas do Sub-Revendedor
} elseif ($method === 'GET' && $sub === '/panel') {
    $resellerCtrl->panel($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/generate') {
    $resellerCtrl->generateKey($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/keys') {
    $resellerCtrl->myKeys($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/keys/info') {
    $resellerCtrl->keyInfo($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/keys/reset') {
    $resellerCtrl->resetKey($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/downloads') {
    $resellerCtrl->downloads($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/credits') {
    $resellerCtrl->credits($pdo, $ctx);

// Rotas do Dono da Loja (tenant_admin)
} elseif ($method === 'GET' && $sub === '/admin') {
    $adminCtrl->dashboard($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/resellers') {
    $adminCtrl->resellers($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/admin/resellers/create') {
    $adminCtrl->createReseller($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/admin/resellers/credits') {
    $adminCtrl->adjustCredits($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/admin/resellers/toggle-ban') {
    $adminCtrl->toggleResellerBan($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/products') {
    $adminCtrl->products($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/admin/products') {
    $adminCtrl->saveProducts($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/downloads') {
    $adminCtrl->downloads($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/admin/downloads/create') {
    $adminCtrl->createDownload($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/admin/downloads/delete') {
    $adminCtrl->deleteDownload($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/keys') {
    $adminCtrl->keys($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/logs') {
    $adminCtrl->logs($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/settings') {
    $adminCtrl->settings($ctx);
} elseif ($method === 'POST' && $sub === '/admin/settings') {
    $adminCtrl->saveSettings($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/api-settings') {
    $adminCtrl->apiSettings($ctx);
} elseif ($method === 'POST' && $sub === '/admin/api-settings') {
    $adminCtrl->saveApiSettings($pdo, $ctx);
} elseif ($method === 'POST' && $sub === '/admin/api-settings/test') {
    $adminCtrl->testSavedApiConnection($pdo, $ctx);
} elseif ($method === 'GET' && $sub === '/admin/logout') {
    $adminCtrl->logout($ctx);
} else {
    http_response_code(404);
    View::render('errors/404', ['title' => 'Página não encontrada', 'settings' => PlatformSettings::all($pdo)], 'platform');
}
