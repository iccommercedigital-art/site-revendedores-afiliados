<?php

declare(strict_types=1);

/**
 * Painel Administrativo do Dono da Loja (tenant_admin).
 * Inclui Estúdio White-Label completo, Downloads/Links, PIX/Recarga, Sub-Revendedores, Produtos e API.
 */
final class AdminController
{
    private function requireAdmin(array $ctx): array
    {
        $tenantId = (int) $ctx['tenant']['id'];
        $admin = Session::tenantAdmin($tenantId);
        if ($admin === null) {
            Session::flash('error', 'Faça login como dono da loja para acessar o painel administrativo.');
            View::redirect('/owner-login');
        }
        return $admin;
    }

    public function dashboard(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $stats = [
            'resellers'        => (int) $pdo->query("SELECT COUNT(*) FROM sub_resellers WHERE tenant_id = {$tenantId}")->fetchColumn(),
            'keys'             => (int) $pdo->query("SELECT COUNT(*) FROM keys WHERE tenant_id = {$tenantId}")->fetchColumn(),
            'credits'          => (float) $pdo->query("SELECT COALESCE(SUM(credits), 0) FROM sub_resellers WHERE tenant_id = {$tenantId}")->fetchColumn(),
            'enabled_products' => (int) $pdo->query("SELECT COUNT(DISTINCT app_id) FROM product_prices WHERE tenant_id = {$tenantId} AND is_enabled = TRUE")->fetchColumn(),
        ];

        $recentKeysStmt = $pdo->prepare(
            'SELECT k.*, s.username AS reseller_username
             FROM keys k
             JOIN sub_resellers s ON s.id = k.sub_reseller_id AND s.tenant_id = k.tenant_id
             WHERE k.tenant_id = :tenant_id
             ORDER BY k.created_at DESC
             LIMIT 10'
        );
        $recentKeysStmt->execute([':tenant_id' => $tenantId]);

        $recentLogsStmt = $pdo->prepare(
            'SELECT * FROM logs WHERE tenant_id = :tenant_id ORDER BY created_at DESC LIMIT 10'
        );
        $recentLogsStmt->execute([':tenant_id' => $tenantId]);

        View::render('tenant/admin/dashboard', [
            'title'           => 'Dashboard Admin — ' . $tenant['store_name'],
            'tenant'          => $tenant,
            'base'            => $ctx['basePath'],
            'role'            => 'tenant_admin',
            'activeNav'       => 'dashboard',
            'stats'           => $stats,
            'recentKeys'      => $recentKeysStmt->fetchAll(),
            'recentLogs'      => $recentLogsStmt->fetchAll(),
            'globalBroadcast' => PlatformSettings::get($pdo, 'global_broadcast', ''),
            'success'         => Session::flash('success'),
            'error'           => Session::flash('error'),
        ], 'tenant_panel');
    }

    public function resellers(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $stmt = $pdo->prepare(
            'SELECT s.*,
                    (SELECT COUNT(*) FROM keys k WHERE k.tenant_id = s.tenant_id AND k.sub_reseller_id = s.id) AS total_keys
             FROM sub_resellers s
             WHERE s.tenant_id = :tenant_id
             ORDER BY s.created_at DESC'
        );
        $stmt->execute([':tenant_id' => $tenantId]);

        View::render('tenant/admin/resellers', [
            'title'     => 'Sub-Revendedores — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'tenant_admin',
            'activeNav' => 'resellers',
            'resellers' => $stmt->fetchAll(),
            'success'   => Session::flash('success'),
            'error'     => Session::flash('error'),
        ], 'tenant_panel');
    }

    public function createReseller(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenantId = (int) $ctx['tenant']['id'];
        $base = $ctx['basePath'];

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $initialCredits = max(0, (float) ($_POST['credits'] ?? 0));

        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username) || strlen($password) < 6) {
            Session::flash('error', 'Usuário inválido (3-40 chars) ou senha menor que 6 caracteres.');
            View::redirect($base . '/admin/resellers');
        }

        $check = $pdo->prepare('SELECT 1 FROM sub_resellers WHERE tenant_id = :t AND LOWER(username) = LOWER(:u)');
        $check->execute([':t' => $tenantId, ':u' => $username]);
        if ($check->fetchColumn()) {
            Session::flash('error', 'Já existe um sub-revendedor com este usuário.');
            View::redirect($base . '/admin/resellers');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO sub_resellers (tenant_id, username, password_hash, credits, is_banned)
                 VALUES (:t, :u, :p, :c, FALSE) RETURNING id'
            );
            $stmt->execute([
                ':t' => $tenantId,
                ':u' => $username,
                ':p' => password_hash($password, PASSWORD_DEFAULT),
                ':c' => $initialCredits,
            ]);
            $resellerId = (int) $stmt->fetchColumn();

            if ($initialCredits > 0) {
                $tx = $pdo->prepare(
                    'INSERT INTO credit_transactions (tenant_id, sub_reseller_id, amount, type, note)
                     VALUES (:t, :r, :a, :type, :note)'
                );
                $tx->execute([
                    ':t'    => $tenantId,
                    ':r'    => $resellerId,
                    ':a'    => $initialCredits,
                    ':type' => 'admin_add',
                    ':note' => 'Saldo inicial atribuído pelo dono da loja.',
                ]);
            }

            Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'create_reseller', "Criou sub-revendedor '{$username}' com {$initialCredits} créditos.");
            $pdo->commit();
            Session::flash('success', "Sub-revendedor '{$username}' criado com sucesso.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Session::flash('error', 'Erro ao criar sub-revendedor: ' . $e->getMessage());
        }

        View::redirect($base . '/admin/resellers');
    }

    public function adjustCredits(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenantId = (int) $ctx['tenant']['id'];
        $base = $ctx['basePath'];

        $resellerId = (int) ($_POST['reseller_id'] ?? 0);
        $actionType = (string) ($_POST['action_type'] ?? 'add');
        $amount     = abs((float) ($_POST['amount'] ?? 0));
        $note       = trim((string) ($_POST['note'] ?? ''));

        if ($resellerId <= 0 || $amount <= 0) {
            Session::flash('error', 'Informe um valor válido maior que zero.');
            View::redirect($base . '/admin/resellers');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, username, credits FROM sub_resellers WHERE id = :id AND tenant_id = :t FOR UPDATE');
            $stmt->execute([':id' => $resellerId, ':t' => $tenantId]);
            $reseller = $stmt->fetch();

            if (!$reseller) {
                throw new RuntimeException('Sub-revendedor não encontrado nesta loja.');
            }

            $delta = $actionType === 'remove' ? -$amount : $amount;
            $newBalance = (float) $reseller['credits'] + $delta;
            if ($newBalance < 0) {
                throw new RuntimeException('Saldo insuficiente para remover esse valor.');
            }

            $upd = $pdo->prepare('UPDATE sub_resellers SET credits = :c WHERE id = :id AND tenant_id = :t');
            $upd->execute([':c' => $newBalance, ':id' => $resellerId, ':t' => $tenantId]);

            $tx = $pdo->prepare(
                'INSERT INTO credit_transactions (tenant_id, sub_reseller_id, amount, type, note)
                 VALUES (:t, :r, :a, :type, :note)'
            );
            $tx->execute([
                ':t'    => $tenantId,
                ':r'    => $resellerId,
                ':a'    => $delta,
                ':type' => $actionType === 'remove' ? 'admin_remove' : 'admin_add',
                ':note' => $note !== '' ? $note : ($actionType === 'remove' ? 'Remoção manual pelo dono' : 'Recarga manual pelo dono'),
            ]);

            Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'adjust_credits', "Ajuste de {$delta} créditos para '{$reseller['username']}'. Novo saldo: {$newBalance}.");
            $pdo->commit();
            Session::flash('success', "Saldo de '{$reseller['username']}' atualizado para {$newBalance} créditos.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Session::flash('error', $e->getMessage());
        }

        View::redirect($base . '/admin/resellers');
    }

    public function toggleResellerBan(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenantId = (int) $ctx['tenant']['id'];
        $base = $ctx['basePath'];

        $resellerId = (int) ($_POST['reseller_id'] ?? 0);
        $stmt = $pdo->prepare(
            'UPDATE sub_resellers SET is_banned = NOT is_banned WHERE id = :id AND tenant_id = :t RETURNING username, is_banned'
        );
        $stmt->execute([':id' => $resellerId, ':t' => $tenantId]);
        $row = $stmt->fetch();

        if ($row) {
            $status = $row['is_banned'] ? 'pausado/banido' : 'reativado';
            Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'toggle_reseller', "Sub-revendedor '{$row['username']}' foi {$status}.");
            Session::flash('success', "Sub-revendedor '{$row['username']}' {$status}.");
        }

        View::redirect($base . '/admin/resellers');
    }

    public function products(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $stmt = $pdo->prepare('SELECT * FROM product_prices WHERE tenant_id = :t ORDER BY app_id ASC, id ASC');
        $stmt->execute([':t' => $tenantId]);
        $rows = $stmt->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['app_id']][] = $row;
        }

        View::render('tenant/admin/products', [
            'title'     => 'Produtos e Preços — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'tenant_admin',
            'activeNav' => 'products',
            'apps'      => ProductCatalog::apps(),
            'grouped'   => $grouped,
            'success'   => Session::flash('success'),
            'error'     => Session::flash('error'),
        ], 'tenant_panel');
    }

    public function saveProducts(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenantId = (int) $ctx['tenant']['id'];
        $base = $ctx['basePath'];

        $prices = $_POST['prices'] ?? [];
        if (!is_array($prices)) {
            View::redirect($base . '/admin/products');
        }

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                'UPDATE product_prices
                 SET credit_cost = :cost, is_enabled = :enabled
                 WHERE id = :id AND tenant_id = :t'
            );

            foreach ($prices as $id => $item) {
                $cost = max(0.01, (float) ($item['credit_cost'] ?? 1.00));
                $enabled = !empty($item['is_enabled']) ? 'true' : 'false';
                $upd->execute([
                    ':cost'    => $cost,
                    ':enabled' => $enabled,
                    ':id'      => (int) $id,
                    ':t'       => $tenantId,
                ]);
            }

            Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'update_products', 'Atualizou catálogo de produtos e preços.');
            $pdo->commit();
            Session::flash('success', 'Preços e produtos atualizados com sucesso!');
        } catch (Throwable $e) {
            $pdo->rollBack();
            Session::flash('error', 'Erro ao salvar produtos: ' . $e->getMessage());
        }

        View::redirect($base . '/admin/products');
    }

    public function downloads(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $stmt = $pdo->prepare('SELECT * FROM store_links WHERE tenant_id = :t ORDER BY sort_order ASC, id DESC');
        $stmt->execute([':t' => $tenantId]);

        View::render('tenant/admin/downloads', [
            'title'     => 'Downloads & Links — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'tenant_admin',
            'activeNav' => 'downloads',
            'links'     => $stmt->fetchAll(),
            'success'   => Session::flash('success'),
            'error'     => Session::flash('error'),
        ], 'tenant_panel');
    }

    public function createDownload(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenantId = (int) $ctx['tenant']['id'];
        $base = $ctx['basePath'];

        $title = trim((string) ($_POST['title'] ?? ''));
        $cat   = trim((string) ($_POST['category'] ?? 'apk'));
        $url   = trim((string) ($_POST['url'] ?? ''));
        $desc  = trim((string) ($_POST['description'] ?? ''));
        $badge = trim((string) ($_POST['badge_text'] ?? ''));

        if ($title === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            Session::flash('error', 'Informe um título e uma URL válida (https://...).');
            View::redirect($base . '/admin/downloads');
        }
        if (!in_array($cat, ['apk', 'tutorial', 'group', 'tool'], true)) {
            $cat = 'apk';
        }

        $stmt = $pdo->prepare(
            'INSERT INTO store_links (tenant_id, title, category, url, description, badge_text)
             VALUES (:t, :title, :cat, :url, :desc, :badge)'
        );
        $stmt->execute([
            ':t'     => $tenantId,
            ':title' => mb_substr($title, 0, 120),
            ':cat'   => $cat,
            ':url'   => $url,
            ':desc'  => $desc !== '' ? mb_substr($desc, 0, 255) : null,
            ':badge' => $badge !== '' ? mb_substr($badge, 0, 40) : null,
        ]);

        Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'add_download_link', "Adicionou link/download '{$title}'.");
        Session::flash('success', 'Link/Download adicionado para seus sub-revendedores!');
        View::redirect($base . '/admin/downloads');
    }

    public function deleteDownload(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenantId = (int) $ctx['tenant']['id'];
        $base = $ctx['basePath'];

        $linkId = (int) ($_POST['link_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM store_links WHERE id = :id AND tenant_id = :t');
        $stmt->execute([':id' => $linkId, ':t' => $tenantId]);

        Session::flash('success', 'Item removido.');
        View::redirect($base . '/admin/downloads');
    }

    public function keys(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $q = trim((string) ($_GET['q'] ?? ''));
        $appFilter = (int) ($_GET['app_id'] ?? 0);

        $sql = 'SELECT k.*, s.username AS reseller_username
                FROM keys k
                JOIN sub_resellers s ON s.id = k.sub_reseller_id AND s.tenant_id = k.tenant_id
                WHERE k.tenant_id = :t';
        $params = [':t' => $tenantId];

        if ($q !== '') {
            $sql .= ' AND (k.user_key ILIKE :q OR s.username ILIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($appFilter > 0) {
            $sql .= ' AND k.app_id = :app_id';
            $params[':app_id'] = $appFilter;
        }
        $sql .= ' ORDER BY k.created_at DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        View::render('tenant/admin/keys', [
            'title'     => 'Todas as Keys — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'tenant_admin',
            'activeNav' => 'keys',
            'keys'      => $stmt->fetchAll(),
            'apps'      => ProductCatalog::apps(),
            'q'         => $q,
            'appFilter' => $appFilter,
        ], 'tenant_panel');
    }

    public function logs(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $stmt = $pdo->prepare('SELECT * FROM logs WHERE tenant_id = :t ORDER BY created_at DESC LIMIT 200');
        $stmt->execute([':t' => $tenantId]);

        View::render('tenant/admin/logs', [
            'title'     => 'Logs da Loja — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'tenant_admin',
            'activeNav' => 'logs',
            'logs'      => $stmt->fetchAll(),
        ], 'tenant_panel');
    }

    public function settings(array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];

        View::render('tenant/admin/settings', [
            'title'     => 'Estúdio White-Label — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'tenant_admin',
            'activeNav' => 'settings',
            'success'   => Session::flash('success'),
            'error'     => Session::flash('error'),
        ], 'tenant_panel');
    }

    public function saveSettings(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $base = $ctx['basePath'];

        $storeName       = trim((string) ($_POST['store_name'] ?? $tenant['store_name']));
        $storeSlogan     = trim((string) ($_POST['store_slogan'] ?? ''));
        $welcomeMessage  = trim((string) ($_POST['welcome_message'] ?? ''));
        $footerText      = trim((string) ($_POST['footer_text'] ?? ''));
        $color           = trim((string) ($_POST['primary_color'] ?? $tenant['primary_color']));
        $secondaryColor  = trim((string) ($_POST['secondary_color'] ?? ($tenant['secondary_color'] ?? $color)));
        $bgTheme         = trim((string) ($_POST['bg_theme'] ?? 'midnight'));
        $cardStyle       = trim((string) ($_POST['card_style'] ?? 'glass'));
        $fontFamily      = trim((string) ($_POST['font_family'] ?? 'Inter'));
        $borderRadius    = trim((string) ($_POST['border_radius'] ?? 'rounded'));
        $navLayout       = trim((string) ($_POST['nav_layout'] ?? 'sidebar'));
        $loginLayout     = trim((string) ($_POST['login_layout'] ?? 'centered'));
        $annText         = trim((string) ($_POST['announcement_text'] ?? ''));
        $annType         = trim((string) ($_POST['announcement_type'] ?? 'info'));
        $whatsapp        = trim((string) ($_POST['support_whatsapp'] ?? ''));
        $telegram        = trim((string) ($_POST['support_telegram'] ?? ''));
        $discord         = trim((string) ($_POST['support_discord'] ?? ''));
        $pixKey          = trim((string) ($_POST['pix_key'] ?? ''));
        $pixHolder       = trim((string) ($_POST['pix_holder_name'] ?? ''));
        $rechargeInstr   = trim((string) ($_POST['recharge_instructions'] ?? ''));
        $allowSelf       = !empty($_POST['allow_self_register']);
        $customDom       = strtolower(trim((string) ($_POST['custom_domain'] ?? '')));

        if ($storeName === '') {
            Session::flash('error', 'O nome da loja não pode ficar vazio.');
            View::redirect($base . '/admin/settings');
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
        if (!isset(ThemeStudio::borderRadii()[$borderRadius])) {
            $borderRadius = 'rounded';
        }
        if (!isset(ThemeStudio::navLayouts()[$navLayout])) {
            $navLayout = 'sidebar';
        }
        if (!isset(ThemeStudio::loginLayouts()[$loginLayout])) {
            $loginLayout = 'centered';
        }
        if (!in_array($annType, ['info', 'success', 'warning', 'promo'], true)) {
            $annType = 'info';
        }
        if ($customDom !== '' && !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $customDom)) {
            Session::flash('error', 'Domínio personalizado inválido (ex: painel.seudominio.com).');
            View::redirect($base . '/admin/settings');
        }

        $iconPath    = !empty($_POST['remove_icon']) ? null : $tenant['icon_path'];
        $bannerPath  = !empty($_POST['remove_banner']) ? null : $tenant['banner_path'];
        $loginBgPath = !empty($_POST['remove_login_bg']) ? null : ($tenant['login_bg_path'] ?? null);

        try {
            if (!empty($_FILES['icon'])) {
                $uploadedIcon = Upload::image($_FILES['icon'], 'icons', 2 * 1024 * 1024, $pdo);
                if ($uploadedIcon !== null) {
                    $iconPath = $uploadedIcon;
                }
            }
            if (!empty($_FILES['banner'])) {
                $uploadedBanner = Upload::image($_FILES['banner'], 'banners', 4 * 1024 * 1024, $pdo);
                if ($uploadedBanner !== null) {
                    $bannerPath = $uploadedBanner;
                }
            }
            if (!empty($_FILES['login_bg'])) {
                $uploadedLoginBg = Upload::image($_FILES['login_bg'], 'login_bg', 4 * 1024 * 1024, $pdo);
                if ($uploadedLoginBg !== null) {
                    $loginBgPath = $uploadedLoginBg;
                }
            }
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
            View::redirect($base . '/admin/settings');
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE tenants
                 SET store_name = :store_name,
                     store_slogan = :slogan,
                     welcome_message = :welcome,
                     footer_text = :footer,
                     primary_color = :color,
                     secondary_color = :secondary_color,
                     bg_theme = :bg_theme,
                     card_style = :card_style,
                     font_family = :font_family,
                     border_radius = :border_radius,
                     nav_layout = :nav_layout,
                     login_layout = :login_layout,
                     icon_path = :icon,
                     banner_path = :banner,
                     login_bg_path = :login_bg,
                     announcement_text = :ann_text,
                     announcement_type = :ann_type,
                     support_whatsapp = :wa,
                     support_telegram = :tg,
                     support_discord = :dc,
                     pix_key = :pix_key,
                     pix_holder_name = :pix_holder,
                     recharge_instructions = :recharge_instr,
                     allow_self_register = :allow_self,
                     custom_domain = :custom_domain
                 WHERE id = :id'
            );
            $stmt->execute([
                ':store_name'      => $storeName,
                ':slogan'          => $storeSlogan !== '' ? mb_substr($storeSlogan, 0, 160) : null,
                ':welcome'         => $welcomeMessage !== '' ? $welcomeMessage : null,
                ':footer'          => $footerText !== '' ? mb_substr($footerText, 0, 180) : null,
                ':color'           => $color,
                ':secondary_color' => $secondaryColor,
                ':bg_theme'        => $bgTheme,
                ':card_style'      => $cardStyle,
                ':font_family'     => $fontFamily,
                ':border_radius'   => $borderRadius,
                ':nav_layout'      => $navLayout,
                ':login_layout'    => $loginLayout,
                ':icon'            => $iconPath,
                ':banner'          => $bannerPath,
                ':login_bg'        => $loginBgPath,
                ':ann_text'        => $annText !== '' ? $annText : null,
                ':ann_type'        => $annType,
                ':wa'              => $whatsapp !== '' ? mb_substr($whatsapp, 0, 255) : null,
                ':tg'              => $telegram !== '' ? mb_substr($telegram, 0, 255) : null,
                ':dc'              => $discord !== '' ? mb_substr($discord, 0, 255) : null,
                ':pix_key'         => $pixKey !== '' ? mb_substr($pixKey, 0, 180) : null,
                ':pix_holder'      => $pixHolder !== '' ? mb_substr($pixHolder, 0, 120) : null,
                ':recharge_instr'  => $rechargeInstr !== '' ? $rechargeInstr : null,
                ':allow_self'      => $allowSelf ? 'true' : 'false',
                ':custom_domain'   => $customDom !== '' ? $customDom : null,
                ':id'              => $tenantId,
            ]);

            Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'update_settings', 'Atualizou Estúdio White-Label e configurações da loja.');
            Session::flash('success', 'Design White-Label e configurações da loja salvos no banco de dados!');
        } catch (Throwable $e) {
            Session::flash('error', 'Erro ao salvar (verifique se o domínio personalizado já não está em uso).');
        }

        View::redirect($base . '/admin/settings');
    }

    public function apiSettings(array $ctx): void
    {
        $this->requireAdmin($ctx);
        $tenant = $ctx['tenant'];

        $hasToken = !empty($tenant['api_token_enc']);
        $maskedToken = $hasToken ? ('tok_••••••••' . ($tenant['api_token_last4'] ?? '****')) : '';

        View::render('tenant/admin/api_settings', [
            'title'       => 'Integração API — ' . $tenant['store_name'],
            'tenant'      => $tenant,
            'base'        => $ctx['basePath'],
            'role'        => 'tenant_admin',
            'activeNav'   => 'api_settings',
            'hasToken'    => $hasToken,
            'maskedToken' => $maskedToken,
            'success'     => Session::flash('success'),
            'error'       => Session::flash('error'),
        ], 'tenant_panel');
    }

    public function saveApiSettings(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $base = $ctx['basePath'];

        $newToken = trim((string) ($_POST['api_token'] ?? ''));
        $prefix   = trim((string) ($_POST['default_prefix'] ?? ''));
        $panel    = trim((string) ($_POST['default_panel_name'] ?? ''));
        $maxReset = max(0, min(50, (int) ($_POST['max_resets_per_key'] ?? 2)));

        if ($prefix !== '' && !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $prefix)) {
            Session::flash('error', 'Prefixo padrão inválido. Use até 20 caracteres (A-Z, 0-9, _ ou -).');
            View::redirect($base . '/admin/api-settings');
        }
        if (mb_strlen($panel) > 80) {
            Session::flash('error', 'Nome do painel padrão deve ter no máximo 80 caracteres.');
            View::redirect($base . '/admin/api-settings');
        }

        $apiTokenEnc = $tenant['api_token_enc'];
        $apiLast4    = $tenant['api_token_last4'];
        $apiStatus   = $tenant['api_status'];

        if ($newToken !== '' && !str_starts_with($newToken, 'tok_••••')) {
            $apiTokenEnc = Crypto::encrypt($newToken);
            $apiLast4 = substr($newToken, -4);
            $test = (new GeneratorApiClient())->testConnection($newToken);
            $apiStatus = $test['ok'] ? 'connected' : 'invalid';
        }

        $stmt = $pdo->prepare(
            'UPDATE tenants
             SET api_token_enc = :enc,
                 api_token_last4 = :last4,
                 api_status = :status,
                 default_prefix = :prefix,
                 default_panel_name = :panel,
                 max_resets_per_key = :max_resets
             WHERE id = :id'
        );
        $stmt->execute([
            ':enc'        => $apiTokenEnc,
            ':last4'      => $apiLast4,
            ':status'     => $apiStatus,
            ':prefix'     => $prefix !== '' ? $prefix : null,
            ':panel'      => $panel !== '' ? $panel : null,
            ':max_resets' => $maxReset,
            ':id'         => $tenantId,
        ]);

        Logger::log($pdo, $tenantId, 'tenant_admin', $tenantId, 'update_api_settings', 'Atualizou configurações da API Token.');
        Session::flash('success', 'Configurações de Integração API salvas com segurança (AES-256-GCM).');
        View::redirect($base . '/admin/api-settings');
    }

    public function testSavedApiConnection(PDO $pdo, array $ctx): void
    {
        $this->requireAdmin($ctx);
        Csrf::verifyRequest();
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $raw = file_get_contents('php://input');
        $json = is_string($raw) ? json_decode($raw, true) : null;
        $candidate = trim((string) ($json['token'] ?? ''));

        $tokenToTest = '';
        $usingSaved = false;

        if ($candidate !== '' && !str_starts_with($candidate, 'tok_••••')) {
            $tokenToTest = $candidate;
        } elseif (!empty($tenant['api_token_enc'])) {
            try {
                $tokenToTest = Crypto::decrypt((string) $tenant['api_token_enc']);
                $usingSaved = true;
            } catch (Throwable $e) {
                View::json(['ok' => false, 'message' => 'Erro ao descriptografar token salvo.'], 500);
            }
        }

        if ($tokenToTest === '') {
            View::json(['ok' => false, 'message' => 'Nenhum API Token configurado para testar.'], 400);
        }

        $res = (new GeneratorApiClient())->testConnection($tokenToTest);
        if ($usingSaved) {
            $newStatus = $res['ok'] ? 'connected' : 'invalid';
            $upd = $pdo->prepare('UPDATE tenants SET api_status = :s WHERE id = :id');
            $upd->execute([':s' => $newStatus, ':id' => $tenantId]);
        }

        View::json($res, $res['ok'] ? 200 : 422);
    }

    public function logout(array $ctx): void
    {
        $tenantId = (int) $ctx['tenant']['id'];
        Session::logoutTenantAdmin($tenantId);
        View::redirect('/owner-login');
    }
}
