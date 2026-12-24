<?php
$primary = $tenant['primary_color'] ?? '#f0283c';
$primaryRgb = View::hexToRgb($primary);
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
<body style="display:flex; align-items:center; justify-content:center; padding: 24px 16px;">
  <div style="width:100%; max-width: 480px;">
    <?php if (!empty($tenant['banner_path'])): ?>
      <img src="<?= View::e($tenant['banner_path']) ?>" alt="Banner" class="store-banner" style="margin-bottom: 16px;">
    <?php endif; ?>

    <div class="glass-card">
      <div style="display:flex; align-items:center; gap:12px; margin-bottom: 18px;">
        <?php if (!empty($tenant['icon_path'])): ?>
          <img src="<?= View::e($tenant['icon_path']) ?>" alt="Logo" style="width:48px; height:48px; border-radius:12px; object-fit:cover; border:1px solid var(--border-subtle);">
        <?php else: ?>
          <div class="brand-avatar" style="width:48px; height:48px; font-size:20px;">
            <?= View::e(mb_strtoupper(mb_substr($tenant['store_name'], 0, 1))) ?>
          </div>
        <?php endif; ?>
        <div>
          <h1 style="margin:0; font-size:20px;"><?= View::e($tenant['store_name']) ?></h1>
          <div style="font-size:12.5px; color:var(--text-muted);">Painel de Sub-Revendedores</div>
        </div>
      </div>

      <?= $content ?>
    </div>
  </div>
  <script src="/assets/js/app.js"></script>
</body>
</html>
