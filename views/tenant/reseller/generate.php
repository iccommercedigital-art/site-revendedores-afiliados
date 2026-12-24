<h1 style="margin:0 0 18px;">Gerar Keys</h1>

<?php if (!empty($generatedKeys)): ?>
  <div class="glass-card" style="margin-bottom:20px; border-color: rgba(16, 185, 129, 0.45);">
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <strong>Chaves Geradas Agora</strong>
      <button type="button" class="btn-secondary btn-sm" data-copy="<?= View::e(implode("\n", $generatedKeys)) ?>">Copiar Todas</button>
    </div>
    <div style="display:flex; flex-direction:column; gap:8px;">
      <?php foreach ($generatedKeys as $gk): ?>
        <div style="display:flex; align-items:center; justify-content:space-between; background:rgba(0,0,0,0.3); padding:10px 14px; border-radius:10px;">
          <span class="mono" style="font-weight:700;"><?= View::e($gk) ?></span>
          <button type="button" class="btn-secondary btn-sm" data-copy="<?= View::e($gk) ?>">Copiar</button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php if (empty($catalog)): ?>
  <div class="glass-card">
    <p style="margin:0; color:var(--text-muted);">Nenhum produto habilitado nesta loja no momento.</p>
  </div>
<?php else: ?>
  <form method="POST" action="<?= View::e($base) ?>/generate" class="glass-card" style="max-width:620px;">
    <?= Csrf::field() ?>

    <div class="form-group">
      <label class="form-label">Produto</label>
      <select name="app_id" id="appSelect" class="form-control" required>
        <?php foreach ($catalog as $item): ?>
          <option value="<?= (int) $item['app_id'] ?>"><?= View::e($item['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label">Plano / Duração</label>
      <select name="plan_key" id="planSelect" class="form-control" required></select>
    </div>

    <div class="form-group">
      <label class="form-label">Quantidade (1 a 50)</label>
      <input type="number" name="quantity" id="qtyInput" min="1" max="50" value="1" class="form-control" required>
    </div>

    <div class="glass-card" style="padding:14px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center;">
      <span style="color:var(--text-muted); font-size:14px;">Total a debitar</span>
      <strong id="totalCostLabel" style="font-size:20px;">0,00 créditos</strong>
    </div>

    <button type="submit" class="btn-primary" style="width:100%;">Gerar Key(s) Agora</button>
  </form>

  <script>
  (function () {
    const catalog = <?= json_encode($catalog, JSON_UNESCAPED_UNICODE) ?>;
    const appSelect = document.getElementById('appSelect');
    const planSelect = document.getElementById('planSelect');
    const qtyInput = document.getElementById('qtyInput');
    const totalLabel = document.getElementById('totalCostLabel');

    function populatePlans() {
      const appId = parseInt(appSelect.value, 10);
      const app = catalog.find(a => a.app_id === appId);
      planSelect.innerHTML = '';
      if (!app) return;
      app.plans.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.plan_key;
        opt.dataset.cost = p.credit_cost;
        opt.textContent = `${p.label} — ${parseFloat(p.credit_cost).toFixed(2).replace('.', ',')} créditos`;
        planSelect.appendChild(opt);
      });
      updateTotal();
    }

    function updateTotal() {
      const selected = planSelect.options[planSelect.selectedIndex];
      const cost = selected ? parseFloat(selected.dataset.cost || '0') : 0;
      const qty = Math.max(1, Math.min(50, parseInt(qtyInput.value || '1', 10)));
      const total = (cost * qty).toFixed(2).replace('.', ',');
      totalLabel.textContent = `${total} créditos`;
    }

    appSelect.addEventListener('change', populatePlans);
    planSelect.addEventListener('change', updateTotal);
    qtyInput.addEventListener('input', updateTotal);
    populatePlans();
  })();
  </script>
<?php endif; ?>
