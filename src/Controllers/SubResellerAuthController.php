<?php

declare(strict_types=1);

/**
 * Autenticação de Sub-Revendedores isolada por tenant_id.
 */
final class SubResellerAuthController
{
    public function showLogin(array $ctx): void
    {
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $base = $ctx['basePath'];

        if (Session::subReseller($tenantId) !== null) {
            View::redirect($base . '/panel');
        }

        View::render('tenant/auth/login', [
            'title'  => 'Entrar — ' . $tenant['store_name'],
            'tenant' => $tenant,
            'base'   => $base,
            'error'  => Session::flash('error'),
            'success'=> Session::flash('success'),
        ], 'tenant_auth');
    }

    public function login(PDO $pdo, array $ctx): void
    {
        Csrf::verifyRequest();
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $base = $ctx['basePath'];

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare(
            'SELECT * FROM sub_resellers WHERE tenant_id = :tenant_id AND LOWER(username) = LOWER(:username) LIMIT 1'
        );
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':username'  => $username,
        ]);
        $reseller = $stmt->fetch();

        if (!$reseller || !password_verify($password, (string) $reseller['password_hash'])) {
            Session::flash('error', 'Usuário ou senha inválidos.');
            View::redirect($base . '/login');
        }

        if ((bool) $reseller['is_banned']) {
            Session::flash('error', 'Sua conta está pausada/suspensa pelo administrador da loja.');
            View::redirect($base . '/login');
        }

        Session::loginSubReseller($tenantId, (int) $reseller['id'], (string) $reseller['username']);
        Logger::log($pdo, $tenantId, 'sub_reseller', (int) $reseller['id'], 'reseller_login', "Sub-revendedor '{$reseller['username']}' entrou.");

        View::redirect($base . '/panel');
    }

    public function showRegister(array $ctx): void
    {
        $tenant = $ctx['tenant'];
        $base = $ctx['basePath'];

        View::render('tenant/auth/register', [
            'title'  => 'Criar Conta — ' . $tenant['store_name'],
            'tenant' => $tenant,
            'base'   => $base,
            'error'  => Session::flash('error'),
        ], 'tenant_auth');
    }

    public function register(PDO $pdo, array $ctx): void
    {
        Csrf::verifyRequest();
        $tenant = $ctx['tenant'];
        $tenantId = (int) $tenant['id'];
        $base = $ctx['basePath'];

        if (!(bool) $tenant['allow_self_register']) {
            Session::flash('error', 'O autocadastro está desativado nesta loja. Solicite sua conta ao dono.');
            View::redirect($base . '/register');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username)) {
            Session::flash('error', 'Usuário deve ter entre 3 e 40 caracteres (letras, números, _, ., -).');
            View::redirect($base . '/register');
        }
        if (strlen($password) < 6) {
            Session::flash('error', 'A senha deve ter pelo menos 6 caracteres.');
            View::redirect($base . '/register');
        }

        $check = $pdo->prepare('SELECT 1 FROM sub_resellers WHERE tenant_id = :tenant_id AND LOWER(username) = LOWER(:username) LIMIT 1');
        $check->execute([':tenant_id' => $tenantId, ':username' => $username]);
        if ($check->fetchColumn()) {
            Session::flash('error', 'Este nome de usuário já existe nesta loja.');
            View::redirect($base . '/register');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO sub_resellers (tenant_id, username, password_hash, credits, is_banned)
             VALUES (:tenant_id, :username, :password_hash, 0.00, FALSE)
             RETURNING id'
        );
        $stmt->execute([
            ':tenant_id'     => $tenantId,
            ':username'      => $username,
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $resellerId = (int) $stmt->fetchColumn();
        Logger::log($pdo, $tenantId, 'sub_reseller', $resellerId, 'reseller_self_register', "Sub-revendedor '{$username}' se cadastrou.");

        Session::loginSubReseller($tenantId, $resellerId, $username);
        View::redirect($base . '/panel');
    }

    public function logout(array $ctx): void
    {
        $tenantId = (int) $ctx['tenant']['id'];
        Session::logoutSubReseller($tenantId);
        View::redirect($ctx['basePath'] . '/login');
    }
}
