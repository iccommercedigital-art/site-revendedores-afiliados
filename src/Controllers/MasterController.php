<?php

declare(strict_types=1);

/**
 * Super Admin Global da Plataforma SaaS (/master).
 * Controla todas as lojas, revendedores, configurações globais, convites e impersonation.
 */
final class MasterController
{
    private function hasAnyAdmin(PDO $pdo): bool
    {
        return (int) $pdo->query('SELECT COUNT(*) FROM platform_admins')->fetchColumn() > 0;
    }

    private function requireMaster(PDO $pdo): array
    {
        if (!$this->hasAnyAdmin($pdo)) {
            View::redirect('/master/setup');
        }
        $master = Session::masterAdmin();
        if ($master === null) {
            View::redirect('/master/login');
        }
        return $master;
    }

    public function showSetup(PDO $pdo): void
    {
        if ($this->hasAnyAdmin($pdo)) {
            View::redirect('/master/login');
        }

        View::render('master/setup', [
            'title'    => 'Configurar Super Admin — SaaS Master',
            'settings' => PlatformSettings::all($pdo),
            'error'    => Session::flash('error'),
        ], 'platform');
    }

    public function setup(PDO $pdo): void
    {
        Csrf::verifyRequest();
        if ($this->hasAnyAdmin($pdo)) {
            View::redirect('/master/login');
        }

        $name  = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $pass  = (string) ($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            Session::flash('error', 'Preencha nome, e-mail válido e senha com pelo menos 6 caracteres.');
            View::redirect('/master/setup');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO platform_admins (name, email, password_hash)
             VALUES (:name, :email, :hash) RETURNING id'
        );
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':hash'  => password_hash($pass, PASSWORD_DEFAULT),
        ]);
        $adminId = (int) $stmt->fetchColumn();

        Session::loginMasterAdmin($adminId, $name, $email);
        Session::flash('success', 'Conta Super Admin criada com sucesso! Você tem controle total da plataforma.');
        View::redirect('/master');
    }

    public function showLogin(PDO $pdo): void
    {
        if (!$this->hasAnyAdmin($pdo)) {
            View::redirect('/master/setup');
        }
        if (Session::masterAdmin() !== null) {
            View::redirect('/master');
        }

        View::render('master/login', [
            'title'    => 'Super Admin Login — ' . PlatformSettings::get($pdo, 'platform_name', 'KeyPanel SaaS'),
            'settings' => PlatformSettings::all($pdo),
            'error'    => Session::flash('error'),
        ], 'platform');
    }

    public function login(PDO $pdo): void
    {
        Csrf::verifyRequest();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $pass  = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM platform_admins WHERE LOWER(email) = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($pass, (string) $admin['password_hash'])) {
            Session::flash('error', 'Credenciais de Super Admin inválidas.');
            View::redirect('/master/login');
        }

        Session::loginMasterAdmin((int) $admin['id'], (string) $admin['name'], (string) $admin['email']);
        View::redirect('/master');
    }

    public function logout(): void
    {
        Session::logoutMasterAdmin();
        View::redirect('/master/login');
    }

    public function dashboard(PDO $pdo): void
    {
        $master = $this->requireMaster($pdo);

        $stats = [
            'total_tenants'    => (int) $pdo->query('SELECT COUNT(*) FROM tenants')->fetchColumn(),
            'active_tenants'   => (int) $pdo->query('SELECT COUNT(*) FROM tenants WHERE is_active = TRUE')->fetchColumn(),
            'connected_apis'   => (int) $pdo->query("SELECT COUNT(*) FROM tenants WHERE api_status = 'connected'")->fetchColumn(),
            'total_resellers'  => (int) $pdo->query('SELECT COUNT(*) FROM sub_resellers')->fetchColumn(),
            'total_keys'       => (int) $pdo->query('SELECT COUNT(*) FROM keys')->fetchColumn(),
            'keys_today'       => (int) $pdo->query("SELECT COUNT(*) FROM keys WHERE created_at >= CURRENT_DATE")->fetchColumn(),
            'keys_7d'          => (int) $pdo->query("SELECT COUNT(*) FROM keys WHERE created_at >= NOW() - INTERVAL '7 days'")->fetchColumn(),
            'keys_30d'         => (int) $pdo->query("SELECT COUNT(*) FROM keys WHERE created_at >= NOW() - INTERVAL '30 days'")->fetchColumn(),
            'total_credits'    => (float) $pdo->query('SELECT COALESCE(SUM(credits), 0) FROM sub_resellers')->fetchColumn(),
        ];

        $topProducts = $pdo->query(
            'SELECT app_id, COUNT(*) AS total
             FROM keys
             GROUP BY app_id
             ORDER BY total DESC'
        )->fetchAll();

        $topStores = $pdo->query(
            'SELECT t.id, t.store_name, t.slug, t.owner_name, t.owner_email, t.primary_color, t.api_status, t.is_active,
                    (SELECT COUNT(*) FROM sub_resellers s WHERE s.tenant_id = t.id) AS resellers_count,
                    (SELECT COUNT(*) FROM keys k WHERE k.tenant_id = t.id) AS keys_count
             FROM tenants t
             ORDER BY keys_count DESC, t.created_at DESC
             LIMIT 8'
        )->fetchAll();

        $globalKeys = $pdo->query(
            'SELECT k.user_key, k.app_id, k.duration_label, k.created_at,
                    t.store_name, t.slug, s.username AS reseller_username
             FROM keys k
             JOIN tenants t ON t.id = k.tenant_id
             JOIN sub_resellers s ON s.id = k.sub_reseller_id
             ORDER BY k.created_at DESC
             LIMIT 10'
        )->fetchAll();

        $globalLogs = $pdo->query(
            'SELECT l.*, t.store_name, t.slug
             FROM logs l
             JOIN tenants t ON t.id = l.tenant_id
             ORDER BY l.created_at DESC
             LIMIT 12'
        )->fetchAll();

        View::render('master/dashboard', [
            'title'      => 'Super Admin Global — Painel Master',
            'master'     => $master,
            'settings'   => PlatformSettings::all($pdo),
            'activeNav'  => 'dashboard',
            'stats'       => $stats,
            'topStores'   => $topStores,
            'topProducts' => $topProducts,
            'globalKeys'  => $globalKeys,
            'globalLogs' => $globalLogs,
            'success'    => Session::flash('success'),
            'error'      => Session::flash('error'),
        ], 'master');
    }

    public function tenants(PDO $pdo): void
    {
        $master = $this->requireMaster($pdo);
        $q = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT t.*,
                       (SELECT COUNT(*) FROM sub_resellers s WHERE s.tenant_id = t.id) AS resellers_count,
                       (SELECT COUNT(*) FROM keys k WHERE k.tenant_id = t.id) AS keys_count,
                       (SELECT COALESCE(SUM(s.credits), 0) FROM sub_resellers s WHERE s.tenant_id = t.id) AS total_credits
                FROM tenants t';
        $params = [];

        if ($q !== '') {
            $sql .= ' WHERE t.store_name ILIKE :q OR t.slug ILIKE :q OR t.owner_email ILIKE :q OR t.owner_name ILIKE :q OR COALESCE(t.custom_domain, \'\') ILIKE :q';
            $params[':q'] = '%' . $q . '%';
        }
        $sql .= ' ORDER BY t.created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        View::render('master/tenants', [
            'title'     => 'Gerenciar Todas as Lojas — Super Admin',
            'master'    => $master,
            'settings'  => PlatformSettings::all($pdo),
            'activeNav' => 'tenants',
            'tenants'   => $stmt->fetchAll(),
            'q'         => $q,
            'success'   => Session::flash('success'),
            'error'     => Session::flash('error'),
        ], 'master');
    }

    public function createTenant(PDO $pdo): void
    {
        $this->requireMaster($pdo);
        Csrf::verifyRequest();

        $ownerName  = trim((string) ($_POST['owner_name'] ?? ''));
        $ownerEmail = strtolower(trim((string) ($_POST['owner_email'] ?? '')));
        $password   = (string) ($_POST['password'] ?? '');
        $storeName  = trim((string) ($_POST['store_name'] ?? ''));
        $slug       = strtolower(trim((string) ($_POST['slug'] ?? '')));
        $color      = trim((string) ($_POST['primary_color'] ?? '#f0283c'));

        if ($ownerName === '' || !filter_var($ownerEmail, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $storeName === '') {
            Session::flash('error', 'Preencha todos os campos corretamente (senha mín. 6 caracteres).');
            View::redirect('/master/tenants');
        }
        if (!preg_match('/^[a-z0-9-]{3,30}$/', $slug)) {
            Session::flash('error', 'Slug inválido. Use 3 a 30 caracteres (a-z, 0-9, hífen).');
            View::redirect('/master/tenants');
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#f0283c';
        }

        $check = $pdo->prepare('SELECT 1 FROM tenants WHERE owner_email = :e OR slug = :s LIMIT 1');
        $check->execute([':e' => $ownerEmail, ':s' => $slug]);
        if ($check->fetchColumn()) {
            Session::flash('error', 'E-mail ou slug já está em uso por outra loja.');
            View::redirect('/master/tenants');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tenants (owner_name, owner_email, owner_password_hash, store_name, slug, primary_color)
                 VALUES (:n, :e, :p, :sn, :sl, :c) RETURNING id'
            );
            $stmt->execute([
                ':n'  => $ownerName,
                ':e'  => $ownerEmail,
                ':p'  => password_hash($password, PASSWORD_DEFAULT),
                ':sn' => $storeName,
                ':sl' => $slug,
                ':c'  => $color,
            ]);
            $tenantId = (int) $stmt->fetchColumn();
            ProductCatalog::seedDefaultsForTenant($pdo, $tenantId);
            Logger::log($pdo, $tenantId, 'master_admin', null, 'master_created_store', "Loja criada pelo Super Admin.");
            $pdo->commit();
            Session::flash('success', "Loja '{$storeName}' (/p/{$slug}) criada com sucesso!");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Session::flash('error', 'Erro ao criar loja: ' . $e->getMessage());
        }

        View::redirect('/master/tenants');
    }

    public function toggleTenantStatus(PDO $pdo): void
    {
        $this->requireMaster($pdo);
        Csrf::verifyRequest();

        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        $reason   = trim((string) ($_POST['suspended_reason'] ?? ''));

        $stmt = $pdo->prepare('SELECT id, store_name, is_active FROM tenants WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $tenantId]);
        $t = $stmt->fetch();

        if ($t) {
            $newActive = !((bool) $t['is_active']);
            $upd = $pdo->prepare('UPDATE tenants SET is_active = :a, suspended_reason = :r WHERE id = :id');
            $upd->execute([
                ':a'  => $newActive ? 'true' : 'false',
                ':r'  => $newActive ? null : ($reason !== '' ? $reason : 'Suspensa pela administração da plataforma.'),
                ':id' => $tenantId,
            ]);
            $label = $newActive ? 'reativada' : 'suspensa';
            Session::flash('success', "Loja '{$t['store_name']}' foi {$label}.");
        }

        View::redirect('/master/tenants');
    }

    public function resetTenantPassword(PDO $pdo): void
    {
        $this->requireMaster($pdo);
        Csrf::verifyRequest();

        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        $newPass  = (string) ($_POST['new_password'] ?? '');

        if ($tenantId <= 0 || strlen($newPass) < 6) {
            Session::flash('error', 'A nova senha deve ter no mínimo 6 caracteres.');
            View::redirect('/master/tenants');
        }

        $upd = $pdo->prepare('UPDATE tenants SET owner_password_hash = :h WHERE id = :id RETURNING store_name');
        $upd->execute([
            ':h'  => password_hash($newPass, PASSWORD_DEFAULT),
            ':id' => $tenantId,
        ]);
        $storeName = $upd->fetchColumn();

        if ($storeName) {
            Session::flash('success', "Senha do dono da loja '{$storeName}' redefinida com sucesso.");
        }
        View::redirect('/master/tenants');
    }

    public function impersonateTenant(PDO $pdo): void
    {
        $this->requireMaster($pdo);
        Csrf::verifyRequest();

        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM tenants WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $tenantId]);
        $tenant = $stmt->fetch();

        if (!$tenant) {
            Session::flash('error', 'Loja não encontrada.');
            View::redirect('/master/tenants');
        }

        Session::loginTenantAdmin((int) $tenant['id'], $tenant);
        Session::flash('success', 'Acesso Master concedido ao painel da loja "' . $tenant['store_name'] . '".');
        View::redirect('/p/' . $tenant['slug'] . '/admin');
    }

    public function deleteTenant(PDO $pdo): void
    {
        $this->requireMaster($pdo);
        Csrf::verifyRequest();

        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM tenants WHERE id = :id RETURNING store_name');
        $stmt->execute([':id' => $tenantId]);
        $deleted = $stmt->fetchColumn();

        if ($deleted) {
            Session::flash('success', "Loja '{$deleted}' e todos os seus dados foram removidos.");
        }
        View::redirect('/master/tenants');
    }

    public function settings(PDO $pdo): void
    {
        $master = $this->requireMaster($pdo);
        $admins = $pdo->query('SELECT id, name, email, created_at FROM platform_admins ORDER BY id ASC')->fetchAll();

        View::render('master/settings', [
            'title'     => 'Configurações Globais do SaaS — Super Admin',
            'master'    => $master,
            'settings'  => PlatformSettings::all($pdo),
            'admins'    => $admins,
            'activeNav' => 'settings',
            'success'   => Session::flash('success'),
            'error'     => Session::flash('error'),
        ], 'master');
    }

    public function saveSettings(PDO $pdo): void
    {
        $this->requireMaster($pdo);
        Csrf::verifyRequest();

        $color = trim((string) ($_POST['platform_primary_color'] ?? '#f0283c'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#f0283c';
        }

        PlatformSettings::saveMany($pdo, [
            'platform_name'               => trim((string) ($_POST['platform_name'] ?? 'KeyPanel SaaS')) ?: 'KeyPanel SaaS',
            'hero_badge'                  => trim((string) ($_POST['hero_badge'] ?? '')),
            'hero_title'                  => trim((string) ($_POST['hero_title'] ?? '')),
            'hero_subtitle'               => trim((string) ($_POST['hero_subtitle'] ?? '')),
            'platform_primary_color'      => $color,
            'allow_public_store_register' => !empty($_POST['allow_public_store_register']) ? '1' : '0',
            'require_invite_code'         => !empty($_POST['require_invite_code']) ? '1' : '0',
            'invite_code'                 => trim((string) ($_POST['invite_code'] ?? '')),
            'support_url'                 => trim((string) ($_POST['support_url'] ?? '')),
            'global_broadcast'            => trim((string) ($_POST['global_broadcast'] ?? '')),
        ]);

        Session::flash('success', 'Configurações globais da plataforma salvas no banco de dados!');
        View::redirect('/master/settings');
    }

    public function saveAdminAccount(PDO $pdo): void
    {
        $master = $this->requireMaster($pdo);
        Csrf::verifyRequest();

        $action = (string) ($_POST['admin_action'] ?? 'change_pw');

        if ($action === 'change_pw') {
            $newPass = (string) ($_POST['new_password'] ?? '');
            if (strlen($newPass) < 6) {
                Session::flash('error', 'A nova senha deve ter no mínimo 6 caracteres.');
                View::redirect('/master/settings');
            }
            $stmt = $pdo->prepare('UPDATE platform_admins SET password_hash = :h WHERE id = :id');
            $stmt->execute([
                ':h'  => password_hash($newPass, PASSWORD_DEFAULT),
                ':id' => (int) $master['id'],
            ]);
            Session::flash('success', 'Sua senha de Super Admin foi atualizada!');
        } elseif ($action === 'add_admin') {
            $name  = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $pass  = (string) ($_POST['password'] ?? '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                Session::flash('error', 'Informe nome, e-mail válido e senha com 6+ caracteres.');
                View::redirect('/master/settings');
            }
            try {
                $stmt = $pdo->prepare('INSERT INTO platform_admins (name, email, password_hash) VALUES (:n, :e, :h)');
                $stmt->execute([
                    ':n' => $name,
                    ':e' => $email,
                    ':h' => password_hash($pass, PASSWORD_DEFAULT),
                ]);
                Session::flash('success', "Novo Super Admin '{$email}' adicionado.");
            } catch (Throwable $e) {
                Session::flash('error', 'Este e-mail já está cadastrado como Super Admin.');
            }
        }

        View::redirect('/master/settings');
    }
}
