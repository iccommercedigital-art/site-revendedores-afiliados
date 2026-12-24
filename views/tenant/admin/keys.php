<h1 style="margin:0 0 18px;">Todas as Keys da Loja</h1>

<form method="GET" action="<?= View::e($base) ?>/admin/keys" class="glass-card" style="margin-bottom:18px; display:flex; flex-wrap:wrap; gap:12px; align-items:end;">
  <div style="flex:1; min-width:200px;">
    <label class="form-label">Buscar por key ou sub-revendedor</label>
    <input type="text" name="q" value="<?= View::e($q) ?>" class="form-control" placeholder="Digite a chave ou usuário...">
  </div>
  <div style="min-width:200px;">
    <label class="form-label">Produto</label>
    <select name="app_id" class="form-control">
      <option value="0">Todos os produtos</option>
      <?php foreach ($apps as $id => $a): ?>
        <option value="<?= (int) $id ?>" <?= $appFilter === (int) $id ? 'selected' : '' ?>><?= View::e($a['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn-primary">Filtrar</button>
</form>

<div class="glass-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Key</th>
          <th>Sub-Revendedor</th>
          <th>Produto</th>
          <th>Plano</th>
          <th>Resets</th>
          <th>Criada em</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($keys)): ?>
          <tr><td colspan="6" style="color:var(--text-muted);">Nenhuma key encontrada.</td></tr>
        <?php else: ?>
          <?php foreach ($keys as $k): ?>
            <tr>
              <td class="mono">
                <?= View::e($k['user_key']) ?>
                <button type="button" class="btn-secondary btn-sm" style="margin-left:6px;" data-copy="<?= View::e($k['user_key']) ?>">Copiar</button>
              </td>
              <td><?= View::e($k['reseller_username']) ?></td>
              <td><?= View::e(ProductCatalog::appName((int) $k['app_id'])) ?></td>
              <td><?= View::e($k['duration_label']) ?></td>
              <td><?= (int) $k['reset_count'] ?></td>
              <td style="color:var(--text-muted);"><?= View::e(substr((string) $k['created_at'], 0, 19)) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
