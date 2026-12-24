<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= View::e($title ?? 'KeyPanel SaaS') ?></title>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
  <header style="border-bottom: 1px solid var(--border-subtle); background: rgba(17,19,28,0.85); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 30;">
    <div class="container" style="display:flex; align-items:center; justify-content:space-between; height:68px;">
      <a href="/" style="display:flex; align-items:center; gap:10px; font-weight:800; font-size:18px;">
        <span style="width:32px; height:32px; border-radius:10px; background:var(--primary); display:inline-flex; align-items:center; justify-content:center;">K</span>
        <span><?= View::e(Env::get('APP_NAME', 'KeyPanel SaaS')) ?></span>
      </a>
      <nav style="display:flex; align-items:center; gap:10px;">
        <a href="/owner-login" class="btn-secondary btn-sm">Entrar como Dono</a>
        <a href="/register" class="btn-primary btn-sm">Criar Minha Loja</a>
      </nav>
    </div>
  </header>

  <main class="container" style="padding-top: 32px; padding-bottom: 64px;">
    <?= $content ?>
  </main>

  <script src="/assets/js/app.js"></script>
</body>
</html>
