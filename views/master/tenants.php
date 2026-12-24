<h1 style="margin:0 0 18px;">Gerenciar Todas as Lojas (Tenants)</h1>

<details class="glass-card" style="margin-bottom:20px;">
  <summary style="cursor:pointer; font-weight:700; font-size:15px;">+ Criar Nova Loja Manualmente pelo Super Admin</summary>
  <form method="POST" action="/master/tenants/create" style="margin-top:16px;">
    <?= Csrf::field() ?>
    <div class="grid-3">
      <div class="form-group">
        <label class="form-label">Nome da Loja</label>
        <input type="text" name="store_name" class="form-control" required placeholder="Ex: Alpha Keys">
      </div>
      <div class="form-group">
        <label class="form-label">Slug (/p/slug)</label>
        <input type="text" name="slug" class="form-control mono" required pattern="[a-z0-9-]{3,30}" placeholder="alpha-keys">
      </div>
      <div class="form-group">
        <label class="form-label">Cor Inicial</label>
        <input type="color" name="primary_color" value="#f0283c" class="form-control" style="height:42px; padding:4px;">
      </div>
      <div class="form-group">
        <label class="form-label">Nome do Dono</label>
        <input type="text" name="owner_name" class="form-control" required placeholder="Nome do revendedor">
      </div>
      <div class="form-group">
        <label class="form-label">E-mail do Dono</label>
        <input type="email" name="owner_email" class="form-control" required placeholder="revendedor@email.com">
      </div>
      <div class="form-group">
        <label class="form-label">Senha Inicial</label>
        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
      </div>
    </div>
    <button type="submit" class="btn-primary">Criar Loja Agora</button>
  </form>
</details>

<form method="GET" action="/master/tenants" class="glass-card" style="margin-bottom:18px; display:flex; gap:12px; flex-wrap:wrap; align-items:end;">
  <div style="flex:1; min-width:240px;">
    <label class="form-label">Buscar loja, slug, domínio, nome ou e-mail do dono</label>
    <input type="text" name="q" value="<?= View::e($q) ?>" class="form-control" placeholder="Pesquisar...">
  </div>
  <button type="submit" class="btn-primary">Buscar</button>
</form>

<div class="glass-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID / Loja</th>
          <th>Dono</th>
          <th>Design</th>
          <th>Sub-Revendas / Keys</th>
          <th>Status</th>
          <th>Controles Master</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tenants)): ?>
          <tr><td colspan="6" style="color:var(--text-muted);">Nenhuma loja encontrada.</td></tr>
        <?php else: ?>
          <?php foreach ($tenants as $t): ?>
            <tr>
              <td>
                <div style="font-weight:800;">#<?= (int) $t['id'] ?> — <?= View::e($t['store_name']) ?></div>
                <a href="/p/<?= View::e($t['slug']) ?>/login" target="_blank" class="mono" style="font-size:12px; color:var(--primary);">/p/<?= View::e($t['slug']) ?> ↗</a>
                <?php if (!empty($t['custom_domain'])): ?>
                  <div class="mono" style="font-size:11.5px; color:#34d399;"><?= View::e($t['custom_domain']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div><?= View::e($t['owner_name']) ?></div>
                <div class="mono" style="font-size:12px; color:var(--text-muted);"><?= View::e($t['owner_email']) ?></div>
              </td>
              <td>
                <div style="display:flex; align-items:center; gap:6px; font-size:12px;">
                  <span style="width:14px; height:14px; border-radius:4px; background:<?= View::e($t['primary_color']) ?>;"></span>
                  <span><?= View::e($t['card_style'] ?? 'glass') ?> • <?= View::e($t['bg_theme'] ?? 'midnight') ?></span>
                </div>
              </td>
              <td>
                <div><strong><?= (int) $t['resellers_count'] ?></strong> sub-revendedores</div>
                <div style="font-size:12px; color:var(--text-muted);"><?= (int) $t['keys_count'] ?> keys • <?= number_format((float) $t['total_credits'], 2, ',', '.') ?> cr</div>
              </td>
              <td>
                <?php if ($t['is_active']): ?>
                  <span class="badge badge-success">Ativa</span>
                <?php else: ?>
                  <span class="badge badge-danger">Suspensa</span>
                <?php endif; ?>
              </td>
              <td>
                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                  <form method="POST" action="/master/tenants/impersonate">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="tenant_id" value="<?= (int) $t['id'] ?>">
                    <button type="submit" class="btn-primary btn-sm">Acessar Painel</button>
                  </form>

                  <form method="POST" action="/master/tenants/toggle">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="tenant_id" value="<?= (int) $t['id'] ?>">
                    <button type="submit" class="btn-secondary btn-sm">
                      <?= $t['is_active'] ? 'Suspender' : 'Reativar' ?>
                    </button>
                  </form>

                  <button type="button" class="btn-secondary btn-sm" onclick="openPwReset(<?= (int) $t['id'] ?>, <?= View::e(json_encode($t['store_name'])) ?>)">Senha</button>

                  <form method="POST" action="/master/tenants/delete" onsubmit="return confirm('ATENÇÃO: Excluir permanentemente esta loja e todas as keys/sub-revendedores dela?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="tenant_id" value="<?= (int) $t['id'] ?>">
                    <button type="submit" class="btn-secondary btn-sm btn-danger">Excluir</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-overlay" id="pwResetModal">
  <div class="glass-card modal-box" style="max-width:420px;">
    <h3 style="margin-top:0;">Redefinir Senha do Dono</h3>
    <p id="pwResetStoreLabel" style="color:var(--text-muted); font-size:13.5px;"></p>
    <form method="POST" action="/master/tenants/reset-password">
      <?= Csrf::field() ?>
      <input type="hidden" name="tenant_id" id="pwResetTenantId">
      <div class="form-group">
        <label class="form-label">Nova Senha</label>
        <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
      </div>
      <div style="display:flex; gap:8px; justify-content:flex-end;">
        <button type="button" class="btn-secondary" onclick="document.getElementById('pwResetModal').classList.remove('open')">Cancelar</button>
        <button type="submit" class="btn-primary">Salvar Nova Senha</button>
      </div>
    </form>
  </div>
</div>

<script>
function openPwReset(id, name) {
  document.getElementById('pwResetTenantId').value = id;
  document.getElementById('pwResetStoreLabel').textContent = 'Loja: ' + name;
  document.getElementById('pwResetModal').classList.add('open');
}
</script>
