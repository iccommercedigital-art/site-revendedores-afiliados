<?php

declare(strict_types=1);

/**
 * Controller da Plataforma Raiz: Landing Page dinâmica, Onboarding completo (/register), Login do Dono e APIs.
 */
final class PlatformController
{
    public function landing(PDO $pdo): void
    {
        $settings = PlatformSettings::all($pdo);
        View::render('platform/landing', [
            'title'    => ($settings['platform_name'] ?? 'KeyPanel SaaS') . ' — Plataforma White-Label de Revenda de Keys',
            'settings' => $settings,
        ], 'platform');
    }

    public function showRegister(PDO $pdo): void
    {
        $settings = PlatformSettings::all($pdo);
        View::render('platform/register', [
            'title'    => 'Criar Minha Loja — ' . ($settings['platform_name'] ?? 'KeyPanel SaaS'),
            'settings' => $settings,
            'error'    => Session::flash('error'),
            'old'      => $_SESSION['_old_register'] ?? [],
        ], 'platform');
        unset($_SESSION['_old_register']);
    }

    public function register(PDO $pdo): void
    {
        Csrf::verifyRequest();
        $settings = PlatformSettings::all($pdo);

        if (($settings['allow_public_store_register'] ?? '1') !== '1') {
            Session::flash('error', 'O cadastro público de novas lojas está fechado no momento. Entre em contato com o administrador.');
            View::redirect('/register');
        }

        $ownerName      = trim((string) ($_POST['owner_name'] ?? ''));
        $ownerEmail     = strtolower(trim((string) ($_POST['owner_email'] ?? '')));
        $password       = (string) ($_POST['password'] ?? '');
        $storeName      = trim((string) ($_POST['store_name'] ?? ''));
        $storeSlogan    = trim((string) ($_POST['store_slogan'] ?? ''));
        $slug           = strtolower(trim((string) ($_POST['slug'] ?? '')));
        $color          = trim((string) ($_POST['primary_color'] ?? '#f0283c'));
        $secondaryColor = trim((string) ($_POST['secondary_color'] ?? '#ff6b4a'));
        $bgTheme        = trim((string) ($_POST['bg_theme'] ?? 'midnight'));
        $cardStyle      = trim((string) ($_POST['card_style'] ?? 'glass'));
        $fontFamily     = trim((string) ($_POST['font_family'] ?? 'Inter'));
        $navLayout      = trim((string) ($_POST['nav_layout'] ?? 'sidebar'));
        $loginLayout    = trim((string) ($_POST['login_layout'] ?? 'centered'));
        $apiToken       = trim((string) ($_POST['api_token'] ?? ''));
        $inviteCode     = trim((string) ($_POST['invite_code'] ?? ''));

        $_SESSION['_old_register'] = [
            'owner_name'      => $ownerName,
            'owner_email'     => $ownerEmail,
            'store_name'      => $storeName,
            'store_slogan'    => $storeSlogan,
            'slug'            => $slug,
            'primary_color'   => $color,
            'secondary_color' => $secondaryColor,
            'bg_theme'        => $bgTheme,
            'card_style'      => $cardStyle,
            'font_family'     => $fontFamily,
            'nav_layout'      => $navLayout,
            'login_layout'    => $loginLayout,
        ];

        $fail = function (string $msg): void {
            Session::flash('error', $msg);
            View::redirect('/register');
        };

        if (($settings['require_invite_code'] ?? '0') === '1') {
            $expectedInvite = trim((string) ($settings['invite_code'] ?? ''));
            if ($expectedInvite !== '' && !hash_equals($expectedInvite, $inviteCode)) {
                $fail('Código de convite inválido. Solicite o código ao administrador do gerador.');
            }
        }

        if ($ownerName === '' || !filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
            $fail('Informe seu nome completo e um e-mail válido.');
        }
        if (strlen($password) < 6) {
            $fail('A senha deve ter pelo menos 6 caracteres.');
        }
        if ($storeName === '' || strlen($storeName) < 2) {
            $fail('Informe o nome da sua loja.');
        }
        if (!preg_match('/^[a-z0-9-]{3,30}$/', $slug)) {
            $fail('O slug da URL deve ter entre 3 e 30 caracteres (apenas letras minúsculas, números e hífen).');
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#f0283c';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $secondaryColor)) {
            $secondaryColor = $color;
        }
        if (!isset(ThemeStudio::bgThemes()[$bgTheme])) {
            $bgTheme = 'midnight';
        }
        if (!isset(ThemeStudio::cardStyles()[$cardStyle])) {
            $cardStyle = 'glass';
        }
        if (!isset(ThemeStudio::fonts()[$fontFamily])) {
            $fontFamily = 'Inter';
        }
        if (!isset(ThemeStudio::navLayouts()[$navLayout])) {
            $navLayout = 'sidebar';
        }
        if (!isset(ThemeStudio::loginLayouts()[$loginLayout])) {
            $loginLayout = 'centered';
        }

        $check = $pdo->prepare('SELECT id FROM tenants WHERE owner_email = :email OR slug = :slug LIMIT 1');
        $check->execute([':email' => $ownerEmail, ':slug' => $slug]);
        if ($check->fetch()) {
            $fail('Este e-mail ou slug já está em uso. Escolha outro.');
        }

        $iconPath = null;
        $bannerPath = null;
        try {
            if (!empty($_FILES['icon'])) {
                $iconPath = Upload::image($_FILES['icon'], 'icons', 2 * 1024 * 1024, $pdo);
            }
            if (!empty($_FILES['banner'])) {
                $bannerPath = Upload::image($_FILES['banner'], 'banners', 4 * 1024 * 1024, $pdo);
            }
        } catch (Throwable $e) {
            $fail($e->getMessage());
        }

        $apiTokenEnc = null;
        $apiLast4 = null;
        $apiStatus = 'unconfigured';

        if ($apiToken !== '') {
            $apiTokenEnc = Crypto::encrypt($apiToken);
            $apiLast4 = substr($apiToken, -4);
            $test = (new GeneratorApiClient())->testConnection($apiToken);
            $apiStatus = $test['ok'] ? 'connected' : 'invalid';
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tenants (
                    owner_name, owner_email, owner_password_hash, store_name, store_slogan, slug,
                    primary_color, secondary_color, bg_theme, card_style, font_family, nav_layout, login_layout,
                    icon_path, banner_path, api_token_enc, api_token_last4, api_status
                 ) VALUES (
                    :owner_name, :owner_email, :password_hash, :store_name, :store_slogan, :slug,
                    :primary_color, :secondary_color, :bg_theme, :card_style, :font_family, :nav_layout, :login_layout,
                    :icon_path, :banner_path, :api_token_enc, :api_token_last4, :api_status
                 ) RETURNING id'
            );

            $stmt->execute([
                ':owner_name'      => $ownerName,
                ':owner_email'     => $ownerEmail,
                ':password_hash'   => password_hash($password, PASSWORD_DEFAULT),
                ':store_name'      => $storeName,
                ':store_slogan'    => $storeSlogan !== '' ? mb_substr($storeSlogan, 0, 160) : null,
                ':slug'            => $slug,
                ':primary_color'   => $color,
                ':secondary_color' => $secondaryColor,
                ':bg_theme'        => $bgTheme,
                ':card_style'      => $cardStyle,
                ':font_family'     => $fontFamily,
                ':nav_layout'      => $navLayout,
                ':login_layout'    => $loginLayout,
                ':icon_path'       => $iconPath,
                ':banner_path'     => $bannerPath,
                ':api_token_enc'   => $apiTokenEnc,
                ':api_token_last4' => $apiLast4,
                ':api_status'      => $apiStatus,
            ]);

            $tenantId = (int) $stmt->fetchColumn();
            ProductCatalog::seedDefaultsForTenant($pdo, $tenantId);
            Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'store_created', "Loja '{$storeName}' criada com slug '{$slug}'.");

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            $fail('Erro ao criar loja: ' . $e->getMessage());
            return;
        }

        unset($_SESSION['_old_register']);
        Session::loginTenantAdmin($tenantId, [
            'owner_email' => $ownerEmail,
            'owner_name'  => $ownerName,
        ]);

        Session::flash('success', 'Sua loja foi criada! Você pode refinar todo o design no Estúdio White-Label.');
        View::redirect('/p/' . $slug . '/admin');
    }

    public function showOwnerLogin(PDO $pdo): void
    {
        $settings = PlatformSettings::all($pdo);
        View::render('platform/owner_login', [
            'title'    => 'Entrar como Dono de Loja — ' . ($settings['platform_name'] ?? 'KeyPanel SaaS'),
            'settings' => $settings,
            'error'    => Session::flash('error'),
        ], 'platform');
    }

    public function ownerLogin(PDO $pdo): void
    {
        Csrf::verifyRequest();

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM tenants WHERE owner_email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $tenant = $stmt->fetch();

        if (!$tenant || !password_verify($password, (string) $tenant['owner_password_hash'])) {
            Session::flash('error', 'E-mail ou senha inválidos.');
            View::redirect('/owner-login');
        }

        if (!(bool) $tenant['is_active']) {
            Session::flash('error', 'Sua loja está temporariamente suspensa: ' . ($tenant['suspended_reason'] ?? 'Contate o suporte.'));
            View::redirect('/owner-login');
        }

        $tenantId = (int) $tenant['id'];
        Session::loginTenantAdmin($tenantId, $tenant);
        Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'owner_login', 'Dono da loja acessou o painel.');

        View::redirect('/p/' . $tenant['slug'] . '/admin');
    }

    public function checkSlug(PDO $pdo): void
    {
        $slug = strtolower(trim((string) ($_GET['slug'] ?? '')));
        if (!preg_match('/^[a-z0-9-]{3,30}$/', $slug)) {
            View::json(['available' => false, 'reason' => 'Use 3 a 30 caracteres: a-z, 0-9 e hífen.']);
        }

        $stmt = $pdo->prepare('SELECT 1 FROM tenants WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $exists = (bool) $stmt->fetchColumn();

        View::json([
            'available' => !$exists,
            'reason'    => $exists ? 'Este slug já está em uso.' : 'Disponível!',
        ]);
    }

    public function testToken(): void
    {
        Csrf::verifyRequest();

        $raw = file_get_contents('php://input');
        $json = is_string($raw) ? json_decode($raw, true) : null;
        $token = trim((string) ($json['token'] ?? $_POST['token'] ?? ''));

        if ($token === '') {
            View::json(['ok' => false, 'message' => 'Cole seu API Token antes de testar.'], 400);
        }

        $result = (new GeneratorApiClient())->testConnection($token);
        View::json($result, $result['ok'] ? 200 : 422);
    }
}
