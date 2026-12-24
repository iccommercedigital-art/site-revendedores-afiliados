<h1 style="margin:0 0 18px;">Produtos e Preços (Créditos Internos)</h1>

<form method="POST" action="<?= View::e($base) ?>/admin/products">
  <?= Csrf::field() ?>
  <div class="grid-2" style="margin-bottom:20px;">
    <?php foreach ($apps as $appId => $app): ?>
      <?php $plans = $grouped[(int) $appId] ?? []; ?>
      <div class="glass-card">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
          <h3 style="margin:0;"><?= View::e($app['name']) ?></h3>
          <span class="badge badge-primary">app_id: <?= (int) $appId ?></span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Plano</th><th>Custo (Créditos)</th><th>Ativo</th></tr>
            </thead>
            <tbody>
              <?php foreach ($plans as $p): ?>
                <tr>
                  <td><?= View::e($p['label']) ?> <span class="mono" style="font-size:11px; color:var(--text-muted);">(<?= View::e($p['plan_key']) ?>)</span></td>
                  <td>
                    <input type="number" step="0.01" min="0.01" class="form-control" style="padding:7px 10px; max-width:110px;"
                           name="prices[<?= (int) $p['id'] ?>][credit_cost]"
                           value="<?= View::e((string) $p['credit_cost']) ?>">
                  </td>
                  <td>
                    <input type="checkbox" name="prices[<?= (int) $p['id'] ?>][is_enabled]" value="1" <?= !empty($p['is_enabled']) ? 'checked' : '' ?> style="width:18px; height:18px;">
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <button type="submit" class="btn-primary">Salvar Produtos e Preços</button>
</form>
