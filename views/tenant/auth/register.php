<?php if (!empty($error)): ?>
  <div class="alert alert-error"><?= View::e($error) ?></div>
<?php endif; ?>

<?php if (empty($tenant['allow_self_register'])): ?>
  <div class="alert alert-error">
    O autocadastro está desativado nesta loja. Solicite sua conta ao administrador.
  </div>
  <a href="<?= View::e($base) ?>/login" class="btn-secondary" style="width:100%;">Voltar para o Login</a>
<?php else: ?>
  <form method="POST" action="<?= View::e($base) ?>/register">
    <?= Csrf::field() ?>
    <div class="form-group">
      <label class="form-label">Escolha um usuário</label>
      <input type="text" name="username" class="form-control" required pattern="[A-Za-z0-9_.-]{3,40}" placeholder="ex: revendedor01">
    </div>
    <div class="form-group">
      <label class="form-label">Senha</label>
      <input type="password" name="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
    </div>
    <button type="submit" class="btn-primary" style="width:100%;">Criar Conta</button>
  </form>
  <div style="text-align:center; margin-top:16px; font-size:13.5px; color:var(--text-muted);">
    Já tem conta? <a href="<?= View::e($base) ?>/login" style="color:var(--primary); font-weight:700;">Fazer login</a>
  </div>
<?php endif; ?>
