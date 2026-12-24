<?php
$tv = ThemeStudio::resolveVars($tenant);
$isAdmin = ($role ?? '') === 'tenant_admin';
$isTopbar = ($tv['nav_layout'] === 'topbar');
$isMasterLogged = Session::masterAdmin() !== null;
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="<?= View::e($tv['font_url']) ?>" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
  <style>
    :root {
      --primary: <?= View::e($tv['primary']) ?>;
      --primary-rgb: <?= View::e($tv['primary_rgb']) ?>;
      --secondary: <?= View::e($tv['secondary']) ?>;
      --secondary-rgb: <?= View::e($tv['secondary_rgb']) ?>;
      --bg-main: <?= View::e($tv['bg_main']) ?>;
      --bg-surface: <?= View::e($tv['bg_surface']) ?>;
      --font-main: <?= $tv['font_css'] ?>;
      --radius-lg: <?= View::e($tv['radius_lg']) ?>;
      --radius-md: <?= View::e($tv['radius_md']) ?>;
    }
  </style>
</head>
<body data-card-style="<?= View::e($tv['card_style']) ?>">

<?php if ($isMasterLogged): ?>
  <div style="background:linear-gradient(90deg, #7c3aed, #ec4899); color:#fff; padding:7px 18px; font-size:12.5px; font-weight:700; display:flex; justify-content:space-between; align-items:center;">
    <span>👑 Modo Super Admin Master ativo — visualizando loja "<?= View::e($tenant['store_name']) ?>"</span>
    <a href="/master/tenants" style="background:rgba(0,0,0,0.28); padding:4px 10px; border-radius:8px;">← Voltar ao Painel Master</a>
  </div>
<?php endif; ?>

<?php if ($isTopbar): ?>
  <!-- MODO NAVEGAÇÃO HORIZONTAL (TOPBAR) -->
  <header class="topbar-layout-header">
    <div class="topbar-layout-inner">
      <div style="display:flex; align-items:center; gap:12px;">
        <?php if (!empty($tenant['icon_path'])): ?>
          <img src="<?= View::e($tenant['icon_path']) ?>" alt="Logo" style="width:38px; height:38px; border-radius:var(--radius-md); object-fit:cover;">
        <?php else: ?>
          <div class="brand-avatar" style="width:38px; height:38px;"><?= View::e(mb_strtoupper(mb_substr($tenant['store_name'], 0, 1))) ?></div>
        <?php endif; ?>
        <div>
          <div style="font-weight:800; font-size:15.5px;"><?= View::e($tenant['store_name']) ?></div>
          <?php if (!empty($tenant['store_slogan'])): ?>
            <div style="font-size:11.5px; color:var(--text-muted);"><?= View::e($tenant['store_slogan']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <nav class="topbar-nav-pills">
        <?php if ($isAdmin): ?>
          <a href="<?= View::e($base) ?>/admin" class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
          <a href="<?= View::e($base) ?>/admin/resellers" class="nav-link <?= ($activeNav ?? '') === 'resellers' ? 'active' : '' ?>">Sub-Revendas</a>
          <a href="<?= View::e($base) ?>/admin/products" class="nav-link <?= ($activeNav ?? '') === 'products' ? 'active' : '' ?>">Produtos</a>
          <a href="<?= View::e($base) ?>/admin/downloads" class="nav-link <?= ($activeNav ?? '') === 'downloads' ? 'active' : '' ?>">Downloads</a>
          <a href="<?= View::e($base) ?>/admin/keys" class="nav-link <?= ($activeNav ?? '') === 'keys' ? 'active' : '' ?>">Keys</a>
          <a href="<?= View::e($base) ?>/admin/logs" class="nav-link <?= ($activeNav ?? '') === 'logs' ? 'active' : '' ?>">Logs</a>
          <a href="<?= View::e($base) ?>/admin/settings" class="nav-link <?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>">🎨 Estúdio</a>
          <a href="<?= View::e($base) ?>/admin/api-settings" class="nav-link <?= ($activeNav ?? '') === 'api_settings' ? 'active' : '' ?>">API</a>
        <?php else: ?>
          <a href="<?= View::e($base) ?>/panel" class="nav-link <?= ($activeNav ?? '') === 'generate' ? 'active' : '' ?>">Gerar Keys</a>
          <a href="<?= View::e($base) ?>/keys" class="nav-link <?= ($activeNav ?? '') === 'my_keys' ? 'active' : '' ?>">Minhas Keys</a>
          <a href="<?= View::e($base) ?>/downloads" class="nav-link <?= ($activeNav ?? '') === 'downloads' ? 'active' : '' ?>">Downloads</a>
          <a href="<?= View::e($base) ?>/credits" class="nav-link <?= ($activeNav ?? '') === 'credits' ? 'active' : '' ?>">Créditos & Recarga</a>
        <?php endif; ?>
      </nav>

      <div style="display:flex; align-items:center; gap:10px;">
        <?php if (!$isAdmin && isset($reseller)): ?>
          <span class="badge badge-primary" style="padding:7px 12px; font-size:13px;">
            Saldo: <?= number_format((float) $reseller['credits'], 2, ',', '.') ?> cr
          </span>
          <a href="<?= View::e($base) ?>/logout" class="btn-secondary btn-sm btn-danger">Sair</a>
        <?php else: ?>
          <a href="<?= View::e($base) ?>/login" target="_blank" class="btn-secondary btn-sm">Ver Loja</a>
          <a href="<?= View::e($base) ?>/admin/logout" class="btn-secondary btn-sm btn-danger">Sair</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="main-area-wide">
    <?php if (!empty($tenant['banner_path'])): ?>
      <img src="<?= View::e($tenant['banner_path']) ?>" alt="Banner da loja" class="store-banner" style="margin-bottom: 22px;">
    <?php endif; ?>

    <?php if (!$isAdmin && !empty($tenant['announcement_text'])): ?>
      <div class="announcement-bar type-<?= View::e($tenant['announcement_type'] ?? 'info') ?>">
        <span style="font-size:18px;">📢</span>
        <div><?= nl2br(View::e($tenant['announcement_text'])) ?></div>
      </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?= View::e($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= View::e($error) ?></div>
    <?php endif; ?>

    <?= $content ?>

    <?php if (!empty($tenant['footer_text'])): ?>
      <div style="margin-top:36px; padding-top:18px; border-top:1px solid var(--border-subtle); text-align:center; font-size:12.5px; color:var(--text-muted);">
        <?= View::e($tenant['footer_text']) ?>
      </div>
    <?php endif; ?>
  </main>

<?php else: ?>
  <!-- MODO NAVEGAÇÃO LATERAL (SIDEBAR) -->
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
        <div class="glass-card" style="padding:12px 14px; border-radius:var(--radius-md);">
          <div style="font-size:11.5px; color:var(--text-muted);">Saldo Disponível</div>
          <div style="font-size:20px; font-weight:800; color:#fff;">
            <?= number_format((float) $reseller['credits'], 2, ',', '.') ?> <span style="font-size:12px; color:var(--text-muted);">créditos</span>
          </div>
          <a href="<?= View::e($base) ?>/credits" style="font-size:12px; color:var(--primary); font-weight:700; display:inline-block; margin-top:4px;">+ Recarregar saldo</a>
        </div>
      <?php endif; ?>

      <nav class="sidebar-nav">
        <?php if ($isAdmin): ?>
          <a href="<?= View::e($base) ?>/admin" class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
          <a href="<?= View::e($base) ?>/admin/resellers" class="nav-link <?= ($activeNav ?? '') === 'resellers' ? 'active' : '' ?>">Sub-Revendedores</a>
          <a href="<?= View::e($base) ?>/admin/products" class="nav-link <?= ($activeNav ?? '') === 'products' ? 'active' : '' ?>">Produtos e Preços</a>
          <a href="<?= View::e($base) ?>/admin/downloads" class="nav-link <?= ($activeNav ?? '') === 'downloads' ? 'active' : '' ?>">Downloads & Links</a>
          <a href="<?= View::e($base) ?>/admin/keys" class="nav-link <?= ($activeNav ?? '') === 'keys' ? 'active' : '' ?>">Todas as Keys</a>
          <a href="<?= View::e($base) ?>/admin/logs" class="nav-link <?= ($activeNav ?? '') === 'logs' ? 'active' : '' ?>">Logs da Loja</a>
          <a href="<?= View::e($base) ?>/admin/settings" class="nav-link <?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>">🎨 Estúdio White-Label</a>
          <a href="<?= View::e($base) ?>/admin/api-settings" class="nav-link <?= ($activeNav ?? '') === 'api_settings' ? 'active' : '' ?>">Integração API</a>
        <?php else: ?>
          <a href="<?= View::e($base) ?>/panel" class="nav-link <?= ($activeNav ?? '') === 'generate' ? 'active' : '' ?>">Gerar Keys</a>
          <a href="<?= View::e($base) ?>/keys" class="nav-link <?= ($activeNav ?? '') === 'my_keys' ? 'active' : '' ?>">Minhas Keys</a>
          <a href="<?= View::e($base) ?>/downloads" class="nav-link <?= ($activeNav ?? '') === 'downloads' ? 'active' : '' ?>">Downloads & Tutoriais</a>
          <a href="<?= View::e($base) ?>/credits" class="nav-link <?= ($activeNav ?? '') === 'credits' ? 'active' : '' ?>">Créditos & Recarga</a>
        <?php endif; ?>
      </nav>

      <?php if (!$isAdmin && (!empty($tenant['support_whatsapp']) || !empty($tenant['support_telegram']) || !empty($tenant['support_discord']))): ?>
        <div style="border-top:1px solid var(--border-subtle); padding-top:12px;">
          <div style="font-size:11px; text-transform:uppercase; color:var(--text-muted); margin-bottom:8px; font-weight:700;">Suporte da Loja</div>
          <div class="support-chips">
            <?php if (!empty($tenant['support_whatsapp'])): ?>
              <a href="<?= View::e($tenant['support_whatsapp']) ?>" target="_blank" class="btn-secondary btn-sm" style="flex:1;">WhatsApp</a>
            <?php endif; ?>
            <?php if (!empty($tenant['support_telegram'])): ?>
              <a href="<?= View::e($tenant['support_telegram']) ?>" target="_blank" class="btn-secondary btn-sm" style="flex:1;">Telegram</a>
            <?php endif; ?>
            <?php if (!empty($tenant['support_discord'])): ?>
              <a href="<?= View::e($tenant['support_discord']) ?>" target="_blank" class="btn-secondary btn-sm" style="flex:1;">Discord</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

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

      <?php if (!$isAdmin && !empty($tenant['announcement_text'])): ?>
        <div class="announcement-bar type-<?= View::e($tenant['announcement_type'] ?? 'info') ?>">
          <span style="font-size:18px;">📢</span>
          <div><?= nl2br(View::e($tenant['announcement_text'])) ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= View::e($success) ?></div>
      <?php endif; ?>
      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= View::e($error) ?></div>
      <?php endif; ?>

      <?= $content ?>

      <?php if (!empty($tenant['footer_text'])): ?>
        <div style="margin-top:36px; padding-top:18px; border-top:1px solid var(--border-subtle); text-align:center; font-size:12.5px; color:var(--text-muted);">
          <?= View::e($tenant['footer_text']) ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
<?php endif; ?>

  <script src="/assets/js/app.js"></script>
</body>
</html>
