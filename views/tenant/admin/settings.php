<h1 style="margin:0 0 18px;">Identidade Visual e Configurações da Loja</h1>

<form method="POST" action="<?= View::e($base) ?>/admin/settings" enctype="multipart/form-data" class="glass-card" style="max-width:720px;">
  <?= Csrf::field() ?>

  <div class="form-group">
    <label class="form-label">Nome da Loja</label>
    <input type="text" name="store_name" class="form-control" required value="<?= View::e($tenant['store_name']) ?>">
  </div>

  <div class="form-group">
    <label class="form-label">Cor Primária</label>
    <div class="color-presets">
      <?php
      $presets = ['#f0283c', '#8b5cf6', '#3b82f6', '#10b981', '#f59e0b'];
      foreach ($presets as $hex): ?>
        <button type="button" class="color-swatch <?= strtolower($tenant['primary_color']) === $hex ? 'active' : '' ?>" onclick="document.getElementById('settingsColor').value='<?= $hex ?>'" style="background:<?= $hex ?>;"></button>
      <?php endforeach; ?>
      <input type="color" name="primary_color" id="settingsColor" value="<?= View::e($tenant['primary_color']) ?>" style="width:42px; height:34px; border:none; background:transparent; cursor:pointer;">
    </div>
  </div>

  <div class="grid-2">
    <div class="form-group">
      <label class="form-label">Novo Ícone / Logo (opcional, máx 2MB)</label>
      <input type="file" name="icon" accept="image/png,image/jpeg,image/webp" class="form-control">
    </div>
    <div class="form-group">
      <label class="form-label">Novo Banner (opcional, máx 4MB)</label>
      <input type="file" name="banner" accept="image/png,image/jpeg,image/webp" class="form-control">
    </div>
  </div>

  <div class="form-group">
    <label class="form-label">Domínio Personalizado (futuro CNAME, opcional)</label>
    <input type="text" name="custom_domain" class="form-control mono" value="<?= View::e($tenant['custom_domain'] ?? '') ?>" placeholder="ex: painel.sualoja.com">
  </div>

  <div class="form-group" style="display:flex; align-items:center; gap:10px;">
    <input type="checkbox" id="allowSelfReg" name="allow_self_register" value="1" <?= !empty($tenant['allow_self_register']) ? 'checked' : '' ?> style="width:18px; height:18px;">
    <label for="allowSelfReg" style="font-size:14px; cursor:pointer;">Permitir autocadastro de sub-revendedores em <span class="mono"><?= View::e($base) ?>/register</span></label>
  </div>

  <button type="submit" class="btn-primary">Salvar Alterações</button>
</form>
