<div style="max-width: 480px; margin: 28px auto;">
  <div class="glass-card">
    <span class="badge badge-primary" style="margin-bottom:10px;">Configuração Única Inicial</span>
    <h2 style="margin:0 0 6px;">Criar Conta Super Admin (Dono do SaaS)</h2>
    <p style="color:var(--text-muted); font-size:13.5px; margin-top:0;">
      Esta tela só aparece uma única vez enquanto nenhum Super Admin existe no banco. Com esta conta você controla todas as lojas, revendedores e configurações da plataforma.
    </p>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= View::e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/master/setup">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label class="form-label">Seu Nome</label>
        <input type="text" name="name" class="form-control" required placeholder="Administrador Geral">
      </div>
      <div class="form-group">
        <label class="form-label">E-mail de Acesso Master</label>
        <input type="email" name="email" class="form-control" required placeholder="admin@seudominio.com">
      </div>
      <div class="form-group">
        <label class="form-label">Senha Forte</label>
        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
      </div>
      <button type="submit" class="btn-primary" style="width:100%;">Ativar Super Admin Master</button>
    </form>
  </div>
</div>
