<?php
$primary = $tenant['primary_color'] ?? '#f0283c';
$primaryRgb = View::hexToRgb($primary);
$isAdmin = ($role ?? '') === 'tenant_admin';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= View::e($title ?? $tenant['store_name']) ?></title>
  <?php if (!empty($tenant['icon_path'])): ?>
    <link rel="icon" href="<?= View::e($tenant['icon_path']) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="/assets/css/app.css">
  <style>
    :root {
      --primary: <?= View::e($primary) ?>;
      --primary-rgb: <?= View::e($primaryRgb) ?>;
    }
  </style>
</head>
<body>
  <div class="topbar-mobile">
    <div style="display:flex; align-items:center; gap:10px; font-weight:700;">
      <?php if (!empty($tenant['icon_path'])): ?>
        <img src="<?= View::e($tenant['icon_path']) ?>" alt="Logo" style="width:30px; height:30px; border-radius:8px; object-fit:cover;">
      <?php endif; ?>
      <span><?= View::e($tenant['store_name']) ?></span>
    </div>
    <button type="button" class="hamburger-btn" id="sidebarToggle" aria-label="Menu">☰</button>
  </div>

  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="app-shell">
    <aside class="sidebar" id="appSidebar">
      <div class="sidebar-brand">
        <?php if (!empty($tenant['icon_path'])): ?>
          <img src="<?= View::e($tenant['icon_path']) ?>" alt="Logo">
        <?php else: ?>
          <div class="brand-avatar"><?= View::e(mb_strtoupper(mb_substr($tenant['store_name'], 0, 1))) ?></div>
        <?php endif; ?>
        <div style="min-width:0;">
          <div style="font-weight:800; font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
            <?= View::e($tenant['store_name']) ?>
          </div>
          <div style="font-size:11.5px; color:var(--text-muted);">
            <?= $isAdmin ? 'Dono da Loja' : ('Sub: ' . View::e($reseller['username'] ?? '')) ?>
          </div>
        </div>
      </div>

      <?php if (!$isAdmin && isset($reseller)): ?>
        <div class="glass-card" style="padding:12px 14px; border-radius:12px;">
          <div style="font-size:11.5px; color:var(--text-muted);">Saldo Disponível</div>
          <div style="font-size:20px; font-weight:800; color:#fff;">
            <?= number_format((float) $reseller['credits'], 2, ',', '.') ?> <span style="font-size:12px; color:var(--text-muted);">créditos</span>
          </div>
        </div>
      <?php endif; ?>

      <nav class="sidebar-nav">
        <?php if ($isAdmin): ?>
          <a href="<?= View::e($base) ?>/admin" class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
          <a href="<?= View::e($base) ?>/admin/resellers" class="nav-link <?= ($activeNav ?? '') === 'resellers' ? 'active' : '' ?>">Sub-Revendedores</a>
          <a href="<?= View::e($base) ?>/admin/products" class="nav-link <?= ($activeNav ?? '') === 'products' ? 'active' : '' ?>">Produtos e Preços</a>
          <a href="<?= View::e($base) ?>/admin/keys" class="nav-link <?= ($activeNav ?? '') === 'keys' ? 'active' : '' ?>">Todas as Keys</a>
          <a href="<?= View::e($base) ?>/admin/logs" class="nav-link <?= ($activeNav ?? '') === 'logs' ? 'active' : '' ?>">Logs da Loja</a>
          <a href="<?= View::e($base) ?>/admin/settings" class="nav-link <?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>">Identidade Visual</a>
          <a href="<?= View::e($base) ?>/admin/api-settings" class="nav-link <?= ($activeNav ?? '') === 'api_settings' ? 'active' : '' ?>">Integração API</a>
        <?php else: ?>
          <a href="<?= View::e($base) ?>/panel" class="nav-link <?= ($activeNav ?? '') === 'generate' ? 'active' : '' ?>">Gerar Keys</a>
          <a href="<?= View::e($base) ?>/keys" class="nav-link <?= ($activeNav ?? '') === 'my_keys' ? 'active' : '' ?>">Minhas Keys</a>
          <a href="<?= View::e($base) ?>/credits" class="nav-link <?= ($activeNav ?? '') === 'credits' ? 'active' : '' ?>">Extrato de Créditos</a>
        <?php endif; ?>
      </nav>

      <div style="border-top:1px solid var(--border-subtle); padding-top:12px; display:flex; flex-direction:column; gap:8px;">
        <?php if ($isAdmin): ?>
          <a href="<?= View::e($base) ?>/login" target="_blank" class="btn-secondary btn-sm">Abrir Login Sub-Revenda</a>
          <a href="<?= View::e($base) ?>/admin/logout" class="btn-secondary btn-sm btn-danger">Sair do Admin</a>
        <?php else: ?>
          <a href="<?= View::e($base) ?>/logout" class="btn-secondary btn-sm btn-danger">Sair</a>
        <?php endif; ?>
      </div>
    </aside>

    <main class="main-area">
      <?php if (!empty($tenant['banner_path'])): ?>
        <img src="<?= View::e($tenant['banner_path']) ?>" alt="Banner da loja" class="store-banner" style="margin-bottom: 22px;">
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= View::e($success) ?></div>
      <?php endif; ?>
      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= View::e($error) ?></div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>

  <script src="/assets/js/app.js"></script>
</body>
</html>
