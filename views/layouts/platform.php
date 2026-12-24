<?php
$pSettings = $settings ?? [];
$platformName = $pSettings['platform_name'] ?? Env::get('APP_NAME', 'KeyPanel SaaS');
$primary = $pSettings['platform_primary_color'] ?? '#f0283c';
$primaryRgb = View::hexToRgb($primary);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= View::e($title ?? $platformName) ?></title>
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
  <header style="border-bottom: 1px solid var(--border-subtle); background: rgba(17,19,28,0.85); backdrop-filter: blur(12px); position: sticky; top: 0; z-index: 30;">
    <div class="container" style="display:flex; align-items:center; justify-content:space-between; height:68px; gap:12px;">
      <a href="/" style="display:flex; align-items:center; gap:10px; font-weight:800; font-size:18px;">
        <span style="width:34px; height:34px; border-radius:10px; background:linear-gradient(135deg, var(--primary), var(--secondary)); display:inline-flex; align-items:center; justify-content:center;">
          <?= View::e(mb_strtoupper(mb_substr($platformName, 0, 1))) ?>
        </span>
        <span><?= View::e($platformName) ?></span>
      </a>
      <nav style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <?php if (Session::masterAdmin() !== null): ?>
          <a href="/master" class="badge badge-primary" style="padding:7px 12px;">👑 Painel Master</a>
        <?php else: ?>
          <a href="/master" class="btn-secondary btn-sm" title="Acesso Super Admin">Admin Global</a>
        <?php endif; ?>
        <a href="/owner-login" class="btn-secondary btn-sm">Entrar como Dono</a>
        <a href="/register" class="btn-primary btn-sm">Criar Minha Loja</a>
      </nav>
    </div>
  </header>

  <main class="container" style="padding-top: 32px; padding-bottom: 64px;">
    <?= $content ?>
  </main>

  <footer style="border-top: 1px solid var(--border-subtle); padding: 22px 0; text-align:center; color:var(--text-muted); font-size:13px;">
    <div class="container" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
      <span>© <?= date('Y') ?> <?= View::e($platformName) ?> — Plataforma Multi-Tenant White-Label</span>
      <div style="display:flex; gap:14px;">
        <?php if (!empty($pSettings['support_url'])): ?>
          <a href="<?= View::e($pSettings['support_url']) ?>" target="_blank" style="color:var(--primary); font-weight:600;">Suporte Oficial</a>
        <?php endif; ?>
        <a href="/master">Super Admin</a>
      </div>
    </div>
  </footer>

  <script src="/assets/js/app.js"></script>
</body>
</html>
