<div class="glass-card" style="max-width:520px; margin:48px auto; text-align:center;">
  <span class="badge badge-danger" style="margin-bottom:12px;">Loja Temporariamente Indisponível</span>
  <h1 style="margin:0 0 10px; font-size:26px;"><?= View::e($tenant['store_name'] ?? 'Loja Suspensa') ?></h1>
  <p style="color:var(--text-muted); margin-bottom:20px;">
    <?= View::e($tenant['suspended_reason'] ?? 'Esta loja encontra-se temporariamente suspensa pela administração da plataforma.') ?>
  </p>
  <a href="/" class="btn-secondary">Voltar à Página Inicial</a>
</div>
