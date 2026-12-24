<?php
$tv = ThemeStudio::resolveVars($tenant);
$loginLayout = $tv['login_layout'];
$bgImage = $tenant['login_bg_path'] ?: ($tenant['banner_path'] ?: '');
$slogan = $tenant['store_slogan'] ?: 'Painel Oficial de Sub-Revendedores';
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

<?php if ($loginLayout === 'split'): ?>
  <!-- Layout 2: Split Screen 50/50 -->
  <div class="auth-split-shell">
    <div class="auth-split-showcase" style="<?= $bgImage !== '' ? 'background-image:url(' . View::e($bgImage) . ');' : '' ?>">
      <div style="position:relative; z-index:2; max-width:520px;">
        <div style="display:flex; align-items:center; gap:14px; margin-bottom:18px;">
          <?php if (!empty($tenant['icon_path'])): ?>
            <img src="<?= View::e($tenant['icon_path']) ?>" alt="Logo" style="width:58px; height:58px; border-radius:var(--radius-md); object-fit:cover; border:2px solid rgba(255,255,255,0.25);">
          <?php else: ?>
            <div class="brand-avatar" style="width:58px; height:58px; font-size:24px;">
              <?= View::e(mb_strtoupper(mb_substr($tenant['store_name'], 0, 1))) ?>
            </div>
          <?php endif; ?>
          <div>
            <span class="badge badge-primary">Acesso Exclusivo</span>
            <h1 style="margin:6px 0 0; font-size:32px; line-height:1.15;"><?= View::e($tenant['store_name']) ?></h1>
          </div>
        </div>
        <p style="font-size:16px; color:#e2e8f0; margin:0 0 12px; font-weight:600;"><?= View::e($slogan) ?></p>
        <?php if (!empty($tenant['welcome_message'])): ?>
          <p style="font-size:14px; color:rgba(248,250,252,0.78); margin:0;"><?= nl2br(View::e($tenant['welcome_message'])) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="auth-split-form-side">
      <div style="width:100%; max-width:430px;">
        <div class="glass-card">
          <h2 style="margin:0 0 4px;"><?= View::e($tenant['store_name']) ?></h2>
          <p style="margin:0 0 20px; font-size:13.5px; color:var(--text-muted);"><?= View::e($slogan) ?></p>
          <?= $content ?>
        </div>
        <?php if (!empty($tenant['footer_text'])): ?>
          <div style="text-align:center; margin-top:16px; font-size:12px; color:var(--text-muted);"><?= View::e($tenant['footer_text']) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

<?php elseif ($loginLayout === 'floating'): ?>
  <!-- Layout 3: Imersivo Fullscreen -->
  <div style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px 16px; position:relative; <?= $bgImage !== '' ? 'background:url(' . View::e($bgImage) . ') center/cover no-repeat;' : '' ?>">
    <div style="position:absolute; inset:0; background:radial-gradient(circle at center, rgba(9,10,15,0.58), rgba(9,10,15,0.92)); backdrop-filter:blur(6px);"></div>
    <div style="position:relative; z-index:2; width:100%; max-width:460px;">
      <div class="glass-card" style="padding:30px 26px;">
        <div style="text-align:center; margin-bottom:20px;">
          <?php if (!empty($tenant['icon_path'])): ?>
            <img src="<?= View::e($tenant['icon_path']) ?>" alt="Logo" style="width:64px; height:64px; border-radius:var(--radius-md); object-fit:cover; border:2px solid rgba(var(--primary-rgb),0.5); margin-bottom:10px;">
          <?php else: ?>
            <div class="brand-avatar" style="width:64px; height:64px; font-size:26px; margin:0 auto 10px;">
              <?= View::e(mb_strtoupper(mb_substr($tenant['store_name'], 0, 1))) ?>
            </div>
          <?php endif; ?>
          <h1 style="margin:0; font-size:23px;"><?= View::e($tenant['store_name']) ?></h1>
          <div style="font-size:13px; color:var(--text-muted); margin-top:4px;"><?= View::e($slogan) ?></div>
          <?php if (!empty($tenant['welcome_message'])): ?>
            <div style="font-size:12.5px; color:var(--text-muted); margin-top:8px;"><?= nl2br(View::e($tenant['welcome_message'])) ?></div>
          <?php endif; ?>
        </div>
        <?= $content ?>
      </div>
      <?php if (!empty($tenant['footer_text'])): ?>
        <div style="text-align:center; margin-top:14px; font-size:12px; color:var(--text-muted);"><?= View::e($tenant['footer_text']) ?></div>
      <?php endif; ?>
    </div>
  </div>

<?php else: ?>
  <!-- Layout 1: Card Centralizado Clássico -->
  <div style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px 16px;">
    <div style="width:100%; max-width:480px;">
      <?php if (!empty($tenant['banner_path'])): ?>
        <img src="<?= View::e($tenant['banner_path']) ?>" alt="Banner" class="store-banner" style="margin-bottom: 16px;">
      <?php endif; ?>

      <div class="glass-card">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom: 16px;">
          <?php if (!empty($tenant['icon_path'])): ?>
            <img src="<?= View::e($tenant['icon_path']) ?>" alt="Logo" style="width:50px; height:50px; border-radius:var(--radius-md); object-fit:cover; border:1px solid var(--border-subtle);">
          <?php else: ?>
            <div class="brand-avatar" style="width:50px; height:50px; font-size:20px;">
              <?= View::e(mb_strtoupper(mb_substr($tenant['store_name'], 0, 1))) ?>
            </div>
          <?php endif; ?>
          <div>
            <h1 style="margin:0; font-size:20px;"><?= View::e($tenant['store_name']) ?></h1>
            <div style="font-size:12.5px; color:var(--text-muted);"><?= View::e($slogan) ?></div>
          </div>
        </div>

        <?php if (!empty($tenant['welcome_message'])): ?>
          <div style="font-size:13px; color:var(--text-muted); padding:10px 12px; border-radius:var(--radius-md); background:rgba(255,255,255,0.03); border:1px solid var(--border-subtle); margin-bottom:16px;">
            <?= nl2br(View::e($tenant['welcome_message'])) ?>
          </div>
        <?php endif; ?>

        <?= $content ?>
      </div>

      <?php if (!empty($tenant['footer_text'])): ?>
        <div style="text-align:center; margin-top:14px; font-size:12px; color:var(--text-muted);"><?= View::e($tenant['footer_text']) ?></div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

  <script src="/assets/js/app.js"></script>
</body>
</html>
