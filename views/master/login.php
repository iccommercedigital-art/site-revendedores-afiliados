<div style="max-width: 440px; margin: 28px auto;">
  <div class="glass-card">
    <span class="badge badge-primary" style="margin-bottom:10px;">Área Privada</span>
    <h2 style="margin:0 0 6px;">Painel do Proprietário</h2>
    <p style="color:var(--text-muted); font-size:13.5px; margin-top:0;">Acesso exclusivo do dono da plataforma para controle de vendas e lojas.</p>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= View::e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/master/login">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label class="form-label">E-mail Master</label>
        <input type="email" name="email" class="form-control" required placeholder="admin@seudominio.com">
      </div>
      <div class="form-group">
        <label class="form-label">Senha</label>
        <input type="password" name="password" class="form-control" required placeholder="Sua senha">
      </div>
      <button type="submit" class="btn-primary" style="width:100%;">Entrar no Painel Master</button>
    </form>
  </div>
</div>
