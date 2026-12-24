<?php if (!empty($error)): ?>
  <div class="alert alert-error"><?= View::e($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
  <div class="alert alert-success"><?= View::e($success) ?></div>
<?php endif; ?>

<form method="POST" action="<?= View::e($base) ?>/login">
  <?= Csrf::field() ?>
  <div class="form-group">
    <label class="form-label">Usuário</label>
    <input type="text" name="username" class="form-control" required placeholder="Seu usuário">
  </div>
  <div class="form-group">
    <label class="form-label">Senha</label>
    <input type="password" name="password" class="form-control" required placeholder="Sua senha">
  </div>
  <button type="submit" class="btn-primary" style="width:100%;">Entrar</button>
</form>

<?php if (!empty($tenant['allow_self_register'])): ?>
  <div style="text-align:center; margin-top:16px; font-size:13.5px; color:var(--text-muted);">
    Não possui conta? <a href="<?= View::e($base) ?>/register" style="color:var(--primary); font-weight:700;">Criar conta</a>
  </div>
<?php endif; ?>
