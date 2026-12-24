<h1 style="margin:0 0 18px;">Minhas Keys</h1>

<form method="GET" action="<?= View::e($base) ?>/keys" class="glass-card" style="margin-bottom:18px; display:flex; flex-wrap:wrap; gap:12px; align-items:end;">
  <div style="flex:1; min-width:200px;">
    <label class="form-label">Buscar chave</label>
    <input type="text" name="q" value="<?= View::e($q) ?>" class="form-control" placeholder="Digite parte da chave...">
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
          <th>Produto</th>
          <th>Plano</th>
          <th>Resets</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($keys)): ?>
          <tr><td colspan="5" style="color:var(--text-muted);">Você ainda não gerou nenhuma key.</td></tr>
        <?php else: ?>
          <?php $maxResets = (int) $tenant['max_resets_per_key']; ?>
          <?php foreach ($keys as $k): ?>
            <tr>
              <td class="mono"><strong><?= View::e($k['user_key']) ?></strong></td>
              <td><?= View::e(ProductCatalog::appName((int) $k['app_id'])) ?></td>
              <td><?= View::e($k['duration_label']) ?></td>
              <td id="reset-count-<?= (int) $k['id'] ?>"><?= (int) $k['reset_count'] ?> / <?= $maxResets ?></td>
              <td style="display:flex; flex-wrap:wrap; gap:6px;">
                <button type="button" class="btn-secondary btn-sm" data-copy="<?= View::e($k['user_key']) ?>">Copiar</button>
                <button type="button" class="btn-secondary btn-sm" onclick="viewKeyInfo(<?= (int) $k['id'] ?>)">Ver Status</button>
                <button type="button" class="btn-secondary btn-sm"
                        onclick="resetHwid(<?= (int) $k['id'] ?>, this)"
                        <?= (int) $k['reset_count'] >= $maxResets ? 'disabled style="opacity:0.45; cursor:not-allowed;"' : '' ?>>
                  Resetar HWID
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal de Status da Key -->
<div class="modal-overlay" id="keyInfoModal">
  <div class="glass-card modal-box">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <h3 style="margin:0;">Status da Key</h3>
      <button type="button" class="btn-secondary btn-sm" onclick="document.getElementById('keyInfoModal').classList.remove('open')">Fechar</button>
    </div>
    <div id="keyInfoBody" style="font-size:14px;">Carregando...</div>
  </div>
</div>

<script>
const csrfToken = <?= json_encode(Csrf::token()) ?>;

async function viewKeyInfo(keyId) {
  const modal = document.getElementById('keyInfoModal');
  const body = document.getElementById('keyInfoBody');
  modal.classList.add('open');
  body.innerHTML = 'Consultando gerador principal...';

  try {
    const res = await fetch(<?= json_encode($base . '/keys/info') ?> + '?id=' + encodeURIComponent(keyId));
    const d = await res.json();
    if (d.status !== 'success') {
      body.innerHTML = `<div class="alert alert-error">${escapeHtml(d.message || 'Erro ao consultar chave.')}</div>`;
      return;
    }

    const devices = Array.isArray(d.devices) && d.devices.length
      ? d.devices.map(dev => `<div class="mono" style="font-size:12px; padding:6px 0; border-bottom:1px solid var(--border-subtle);">#${dev.index} UID: ${escapeHtml(dev.uid)} | IP: ${escapeHtml(dev.ip)} | ${escapeHtml(dev.device_info)}</div>`).join('')
      : '<div style="color:var(--text-muted);">Nenhum dispositivo conectado.</div>';

    body.innerHTML = `
      <div style="display:grid; gap:8px;">
        <div><strong>Key:</strong> <span class="mono">${escapeHtml(d.key)}</span></div>
        <div><strong>Produto:</strong> ${escapeHtml(d.product || '')}</div>
        <div><strong>Duração:</strong> ${escapeHtml(d.duration || '')}</div>
        <div><strong>Ativa:</strong> ${d.active ? 'Sim' : 'Não'} | <strong>Expirada:</strong> ${d.expired ? 'Sim' : 'Não'}</div>
        <div><strong>Criada em:</strong> ${escapeHtml(d.created_at || '-')}</div>
        <div><strong>Expira em:</strong> ${escapeHtml(d.expires_at || '-')}</div>
        <div><strong>Dispositivos (${d.connected_devices ?? 0}/${d.max_devices ?? 1}):</strong></div>
        <div>${devices}</div>
      </div>
    `;
  } catch {
    body.innerHTML = '<div class="alert alert-error">Erro de rede ao consultar status.</div>';
  }
}

async function resetHwid(keyId, btn) {
  if (!confirm('Deseja resetar o HWID/IP desta chave?')) return;
  btn.disabled = true;
  try {
    const res = await fetch(<?= json_encode($base . '/keys/reset') ?>, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': csrfToken
      },
      body: JSON.stringify({ key_id: keyId })
    });
    const d = await res.json();
    alert(d.message || (d.status === 'success' ? 'Resetado!' : 'Erro'));
    if (d.status === 'success') {
      const cell = document.getElementById('reset-count-' + keyId);
      if (cell) cell.textContent = `${d.reset_count} / ${d.max_resets}`;
      if (d.reset_count < d.max_resets) btn.disabled = false;
    } else {
      btn.disabled = false;
    }
  } catch {
    alert('Erro de rede ao resetar HWID.');
    btn.disabled = false;
  }
}

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
</script>
