<div style="max-width: 440px; margin: 24px auto;">
  <div class="glass-card">
    <h2 style="margin-top:0;">Entrar na Minha Loja</h2>
    <p style="color:var(--text-muted); font-size:14px; margin-top:-6px;">Acesse o painel de gerenciamento da sua loja de revenda.</p>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= View::e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/owner-login">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label class="form-label">E-mail</label>
        <input type="email" name="email" class="form-control" required placeholder="voce@email.com">
      </div>
      <div class="form-group">
        <label class="form-label">Senha</label>
        <input type="password" name="password" class="form-control" required placeholder="Sua senha">
      </div>
      <button type="submit" class="btn-primary" style="width:100%;">Entrar no Painel</button>
    </form>

    <div style="text-align:center; margin-top:16px; font-size:13.5px; color:var(--text-muted);">
      Ainda não tem loja? <a href="/register" style="color:var(--primary); font-weight:700;">Criar Minha Loja</a>
    </div>
  </div>
</div>
