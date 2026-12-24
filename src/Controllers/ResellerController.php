<?php

declare(strict_types=1);

/**
 * Painel do Sub-Revendedor (sub_reseller).
 * Isolamento estrito por tenant_id + sub_reseller_id e geração atômica com FOR UPDATE.
 */
final class ResellerController
{
    private function requireReseller(PDO $pdo, array $ctx): array
    {
        $tenantId = (int) $ctx['tenant']['id'];
        $base = $ctx['basePath'];
        $auth = Session::subReseller($tenantId);

        if ($auth === null) {
            View::redirect($base . '/login');
        }

        $stmt = $pdo->prepare('SELECT * FROM sub_resellers WHERE id = :id AND tenant_id = :t LIMIT 1');
        $stmt->execute([
            ':id' => (int) $auth['sub_reseller_id'],
            ':t'  => $tenantId,
        ]);
        $reseller = $stmt->fetch();

        if (!$reseller || (bool) $reseller['is_banned']) {
            Session::logoutSubReseller($tenantId);
            Session::flash('error', 'Sua conta foi suspensa ou não existe mais.');
            View::redirect($base . '/login');
        }

        return $reseller;
    }

    public function panel(PDO $pdo, array $ctx): void
    {
        $reseller = $this->requireReseller($pdo, $ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $stmt = $pdo->prepare(
            'SELECT * FROM product_prices
             WHERE tenant_id = :t AND is_enabled = TRUE
             ORDER BY app_id ASC, id ASC'
        );
        $stmt->execute([':t' => $tenantId]);
        $rows = $stmt->fetchAll();

        $catalog = [];
        foreach ($rows as $row) {
            $appId = (int) $row['app_id'];
            if (!isset($catalog[$appId])) {
                $catalog[$appId] = [
                    'app_id' => $appId,
                    'name'   => ProductCatalog::appName($appId),
                    'plans'  => [],
                ];
            }
            $catalog[$appId]['plans'][] = $row;
        }

        $generatedKeys = $_SESSION['_just_generated_keys'] ?? null;
        unset($_SESSION['_just_generated_keys']);

        View::render('tenant/reseller/generate', [
            'title'         => 'Gerar Keys — ' . $tenant['store_name'],
            'tenant'        => $tenant,
            'base'          => $ctx['basePath'],
            'role'          => 'sub_reseller',
            'activeNav'     => 'generate',
            'reseller'      => $reseller,
            'catalog'       => array_values($catalog),
            'generatedKeys' => $generatedKeys,
            'success'       => Session::flash('success'),
            'error'         => Session::flash('error'),
        ], 'tenant_panel');
    }

    public function generateKey(PDO $pdo, array $ctx): void
    {
        $reseller = $this->requireReseller($pdo, $ctx);
        Csrf::verifyRequest();

        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $resellerId = (int) $reseller['id'];
        $base = $ctx['basePath'];

        $appId    = (int) ($_POST['app_id'] ?? 0);
        $planKey  = trim((string) ($_POST['plan_key'] ?? ''));
        $quantity = max(1, min(50, (int) ($_POST['quantity'] ?? 1)));

        if (empty($tenant['api_token_enc'])) {
            Session::flash('error', 'Esta loja ainda não configurou o API Token do gerador.');
            View::redirect($base . '/panel');
        }

        try {
            $apiToken = Crypto::decrypt((string) $tenant['api_token_enc']);
            $parsedPlan = ProductCatalog::parsePlanKey($planKey);
        } catch (Throwable $e) {
            Session::flash('error', 'Erro na configuração do plano ou token da loja.');
            View::redirect($base . '/panel');
        }

        // Busca preço ativo do plano para este tenant
        $priceStmt = $pdo->prepare(
            'SELECT * FROM product_prices
             WHERE tenant_id = :t AND app_id = :app AND plan_key = :pk AND is_enabled = TRUE
             LIMIT 1'
        );
        $priceStmt->execute([
            ':t'   => $tenantId,
            ':app' => $appId,
            ':pk'  => $planKey,
        ]);
        $priceRow = $priceStmt->fetch();

        if (!$priceRow) {
            Session::flash('error', 'Produto ou plano indisponível nesta loja.');
            View::redirect($base . '/panel');
        }

        $totalCost = round((float) $priceRow['credit_cost'] * $quantity, 2);

        $pdo->beginTransaction();
        try {
            // Trava atômica na linha do sub-revendedor
            $lockStmt = $pdo->prepare(
                'SELECT credits, is_banned FROM sub_resellers
                 WHERE id = :id AND tenant_id = :t
                 FOR UPDATE'
            );
            $lockStmt->execute([':id' => $resellerId, ':t' => $tenantId]);
            $locked = $lockStmt->fetch();

            if (!$locked || (bool) $locked['is_banned']) {
                throw new RuntimeException('Conta suspensa ou não encontrada.');
            }

            if ((float) $locked['credits'] < $totalCost) {
                throw new RuntimeException(
                    sprintf('Saldo insuficiente. Necessário: %.2f créditos | Seu saldo: %.2f créditos.', $totalCost, (float) $locked['credits'])
                );
            }

            // Chama CreateKeyAPI.php exclusivamente pelo backend
            $apiParams = [
                'app_id'   => $appId,
                'duration' => $parsedPlan['duration'],
                'unit'     => $parsedPlan['unit'],
                'quantity' => $quantity,
            ];

            if (!empty($tenant['default_prefix'])) {
                $apiParams['prefix'] = $tenant['default_prefix'];
            }
            if (!empty($tenant['default_panel_name'])) {
                $apiParams['panel_name'] = $tenant['default_panel_name'];
            }

            $apiRes = (new GeneratorApiClient())->createKeys($apiToken, $apiParams);
            if (!$apiRes['transport_ok']) {
                throw new RuntimeException($apiRes['message']);
            }

            $data = $apiRes['data'];
            if (($data['status'] ?? '') !== 'success') {
                throw new RuntimeException((string) ($data['message'] ?? 'Erro retornado pelo gerador principal.'));
            }

            $keysList = $data['keys'] ?? [];
            if (!is_array($keysList) || empty($keysList)) {
                if (!empty($data['key'])) {
                    $keysList = [(string) $data['key']];
                } else {
                    throw new RuntimeException('O gerador retornou sucesso, mas nenhuma chave foi recebida.');
                }
            }

            // Só debita o saldo interno após status === "success"
            $upd = $pdo->prepare(
                'UPDATE sub_resellers SET credits = credits - :cost WHERE id = :id AND tenant_id = :t'
            );
            $upd->execute([':cost' => $totalCost, ':id' => $resellerId, ':t' => $tenantId]);

            $insKey = $pdo->prepare(
                'INSERT INTO keys (
                    tenant_id, sub_reseller_id, user_key, app_id, duration_label,
                    prefix_used, panel_name_used, reset_count, status
                 ) VALUES (
                    :t, :r, :k, :app, :dur, :prefix, :panel, 0, :status
                 )'
            );

            foreach ($keysList as $kStr) {
                $insKey->execute([
                    ':t'      => $tenantId,
                    ':r'      => $resellerId,
                    ':k'      => (string) $kStr,
                    ':app'    => $appId,
                    ':dur'    => (string) $priceRow['label'],
                    ':prefix' => $tenant['default_prefix'] ?: null,
                    ':panel'  => $tenant['default_panel_name'] ?: null,
                    ':status' => 'active',
                ]);
            }

            $tx = $pdo->prepare(
                'INSERT INTO credit_transactions (tenant_id, sub_reseller_id, amount, type, note)
                 VALUES (:t, :r, :a, :type, :note)'
            );
            $tx->execute([
                ':t'    => $tenantId,
                ':r'    => $resellerId,
                ':a'    => -$totalCost,
                ':type' => 'key_generation',
                ':note' => sprintf('%dx %s (%s)', count($keysList), ProductCatalog::appName($appId), $priceRow['label']),
            ]);

            Logger::log(
                $pdo,
                $tenantId,
                'sub_reseller',
                $resellerId,
                'generate_keys',
                sprintf("Gerou %d key(s) de %s (%s) por %.2f créditos.", count($keysList), ProductCatalog::appName($appId), $priceRow['label'], $totalCost)
            );

            $pdo->commit();

            $_SESSION['_just_generated_keys'] = $keysList;
            Session::flash('success', count($keysList) . ' chave(s) gerada(s) com sucesso!');
        } catch (Throwable $e) {
            $pdo->rollBack();
            Session::flash('error', $e->getMessage());
        }

        View::redirect($base . '/panel');
    }

    public function myKeys(PDO $pdo, array $ctx): void
    {
        $reseller = $this->requireReseller($pdo, $ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $resellerId = (int) $reseller['id'];

        $q = trim((string) ($_GET['q'] ?? ''));
        $appFilter = (int) ($_GET['app_id'] ?? 0);

        $sql = 'SELECT * FROM keys WHERE tenant_id = :t AND sub_reseller_id = :r';
        $params = [':t' => $tenantId, ':r' => $resellerId];

        if ($q !== '') {
            $sql .= ' AND user_key ILIKE :q';
            $params[':q'] = '%' . $q . '%';
        }
        if ($appFilter > 0) {
            $sql .= ' AND app_id = :app';
            $params[':app'] = $appFilter;
        }
        $sql .= ' ORDER BY created_at DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        View::render('tenant/reseller/keys', [
            'title'     => 'Minhas Keys — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'sub_reseller',
            'activeNav' => 'my_keys',
            'reseller'  => $reseller,
            'keys'      => $stmt->fetchAll(),
            'apps'      => ProductCatalog::apps(),
            'q'         => $q,
            'appFilter' => $appFilter,
        ], 'tenant_panel');
    }

    public function keyInfo(PDO $pdo, array $ctx): void
    {
        $reseller = $this->requireReseller($pdo, $ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $resellerId = (int) $reseller['id'];

        $keyId = (int) ($_GET['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM keys WHERE id = :id AND tenant_id = :t AND sub_reseller_id = :r LIMIT 1');
        $stmt->execute([':id' => $keyId, ':t' => $tenantId, ':r' => $resellerId]);
        $keyRow = $stmt->fetch();

        if (!$keyRow) {
            View::json(['status' => 'error', 'message' => 'Chave não encontrada na sua conta.'], 404);
        }
        if (empty($tenant['api_token_enc'])) {
            View::json(['status' => 'error', 'message' => 'API Token da loja não configurado.'], 400);
        }

        $apiToken = Crypto::decrypt((string) $tenant['api_token_enc']);
        $res = (new GeneratorApiClient())->getKeyInfo($apiToken, (string) $keyRow['user_key']);
        if (!$res['transport_ok']) {
            View::json(['status' => 'error', 'message' => $res['message']], 502);
        }

        $data = $res['data'];
        if (($data['status'] ?? '') === 'success' && !empty($data['expires_at'])) {
            $upd = $pdo->prepare('UPDATE keys SET expires_at = :exp WHERE id = :id AND tenant_id = :t');
            $upd->execute([':exp' => $data['expires_at'], ':id' => $keyId, ':t' => $tenantId]);
        }

        View::json($data, ($data['status'] ?? '') === 'success' ? 200 : 422);
    }

    public function resetKey(PDO $pdo, array $ctx): void
    {
        $reseller = $this->requireReseller($pdo, $ctx);
        Csrf::verifyRequest();

        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $resellerId = (int) $reseller['id'];
        $maxResets = (int) $tenant['max_resets_per_key'];

        $raw = file_get_contents('php://input');
        $json = is_string($raw) ? json_decode($raw, true) : null;
        $keyId = (int) ($json['key_id'] ?? $_POST['key_id'] ?? 0);

        $stmt = $pdo->prepare('SELECT * FROM keys WHERE id = :id AND tenant_id = :t AND sub_reseller_id = :r LIMIT 1');
        $stmt->execute([':id' => $keyId, ':t' => $tenantId, ':r' => $resellerId]);
        $keyRow = $stmt->fetch();

        if (!$keyRow) {
            View::json(['status' => 'error', 'message' => 'Chave não encontrada na sua conta.'], 404);
        }
        if ((int) $keyRow['reset_count'] >= $maxResets) {
            View::json(['status' => 'error', 'message' => "Limite de {$maxResets} reset(s) gratuito(s) atingido para esta chave."], 403);
        }
        if (empty($tenant['api_token_enc'])) {
            View::json(['status' => 'error', 'message' => 'API Token da loja não configurado.'], 400);
        }

        $apiToken = Crypto::decrypt((string) $tenant['api_token_enc']);
        $res = (new GeneratorApiClient())->resetKey($apiToken, (string) $keyRow['user_key']);
        if (!$res['transport_ok']) {
            View::json(['status' => 'error', 'message' => $res['message']], 502);
        }

        $data = $res['data'];
        if (($data['status'] ?? '') !== 'success') {
            View::json(['status' => 'error', 'message' => $data['message'] ?? 'Falha ao resetar HWID.'], 422);
        }

        $upd = $pdo->prepare('UPDATE keys SET reset_count = reset_count + 1 WHERE id = :id AND tenant_id = :t RETURNING reset_count');
        $upd->execute([':id' => $keyId, ':t' => $tenantId]);
        $newCount = (int) $upd->fetchColumn();

        Logger::log($pdo, $tenantId, 'sub_reseller', $resellerId, 'reset_hwid', "Resetou HWID da key {$keyRow['user_key']} ({$newCount}/{$maxResets}).");

        View::json([
            'status'      => 'success',
            'message'     => $data['message'] ?? 'HWID/IP resetado com sucesso!',
            'reset_count' => $newCount,
            'max_resets'  => $maxResets,
        ]);
    }

    public function credits(PDO $pdo, array $ctx): void
    {
        $reseller = $this->requireReseller($pdo, $ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $resellerId = (int) $reseller['id'];

        $stmt = $pdo->prepare(
            'SELECT * FROM credit_transactions
             WHERE tenant_id = :t AND sub_reseller_id = :r
             ORDER BY created_at DESC LIMIT 100'
        );
        $stmt->execute([':t' => $tenantId, ':r' => $resellerId]);

        View::render('tenant/reseller/credits', [
            'title'        => 'Créditos & Recarga — ' . $tenant['store_name'],
            'tenant'       => $tenant,
            'base'         => $ctx['basePath'],
            'role'         => 'sub_reseller',
            'activeNav'    => 'credits',
            'reseller'     => $reseller,
            'transactions' => $stmt->fetchAll(),
        ], 'tenant_panel');
    }

    public function downloads(PDO $pdo, array $ctx): void
    {
        $reseller = $this->requireReseller($pdo, $ctx);
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];

        $stmt = $pdo->prepare('SELECT * FROM store_links WHERE tenant_id = :t ORDER BY sort_order ASC, id DESC');
        $stmt->execute([':t' => $tenantId]);

        View::render('tenant/reseller/downloads', [
            'title'     => 'Downloads & Tutoriais — ' . $tenant['store_name'],
            'tenant'    => $tenant,
            'base'      => $ctx['basePath'],
            'role'      => 'sub_reseller',
            'activeNav' => 'downloads',
            'reseller'  => $reseller,
            'links'     => $stmt->fetchAll(),
        ], 'tenant_panel');
    }
}
