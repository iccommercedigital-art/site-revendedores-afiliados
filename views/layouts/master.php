<?php
$primary = $settings['platform_primary_color'] ?? '#f0283c';
$primaryRgb = View::hexToRgb($primary);
$platformName = $settings['platform_name'] ?? 'KeyPanel SaaS';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= View::e($title ?? 'Super Admin Master') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
  <style>
    :root {
      --primary: <?= View::e($primary) ?>;
      --primary-rgb: <?= View::e($primaryRgb) ?>;
      --font-main: 'Plus Jakarta Sans', system-ui, sans-serif;
    }
  </style>
</head>
<body>
  <div class="topbar-mobile">
    <div style="display:flex; align-items:center; gap:10px; font-weight:800;">
      <span class="badge badge-primary">MASTER</span>
      <span><?= View::e($platformName) ?></span>
    </div>
    <button type="button" class="hamburger-btn" id="sidebarToggle" aria-label="Menu">☰</button>
  </div>

  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="app-shell">
    <aside class="sidebar" id="appSidebar">
      <div class="sidebar-brand">
        <div class="brand-avatar" style="background: linear-gradient(135deg, var(--primary), #8b5cf6);">👑</div>
        <div style="min-width:0;">
          <div style="font-weight:800; font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
            <?= View::e($platformName) ?>
          </div>
          <div style="font-size:11.5px; color:var(--text-muted);">
            Super Admin • <?= View::e($master['name'] ?? '') ?>
          </div>
        </div>
      </div>

      <nav class="sidebar-nav">
        <a href="/master" class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">Visão Geral do SaaS</a>
        <a href="/master/tenants" class="nav-link <?= ($activeNav ?? '') === 'tenants' ? 'active' : '' ?>">Todas as Lojas (Tenants)</a>
        <a href="/master/settings" class="nav-link <?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>">Configurações & Convites</a>
      </nav>

      <div style="border-top:1px solid var(--border-subtle); padding-top:12px; display:flex; flex-direction:column; gap:8px;">
        <a href="/" target="_blank" class="btn-secondary btn-sm">Ver Landing Page</a>
        <a href="/master/logout" class="btn-secondary btn-sm btn-danger">Sair do Super Admin</a>
      </div>
    </aside>

    <main class="main-area">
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
