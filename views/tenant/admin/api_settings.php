<h1 style="margin:0 0 18px;">Integração API — Gerador Principal</h1>

<div class="glass-card" style="max-width:740px;">
  <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:20px;">
    <div>
      <div style="font-size:13px; color:var(--text-muted);">Status da Conexão com <span class="mono">geradorproxy.online</span></div>
      <div style="margin-top:6px;" id="apiStatusBadge">
        <?php if (($tenant['api_status'] ?? '') === 'connected'): ?>
          <span class="badge badge-success">Conectada</span>
        <?php else: ?>
          <span class="badge badge-danger">Não configurada / Inválida</span>
        <?php endif; ?>
      </div>
    </div>
    <button type="button" class="btn-secondary" id="testSavedBtn">Testar Conexão com Gerador</button>
  </div>

  <div id="apiTestOutput" style="margin-bottom:14px; font-size:13.5px;"></div>

  <form method="POST" action="<?= View::e($base) ?>/admin/api-settings">
    <?= Csrf::field() ?>

    <div class="form-group">
      <label class="form-label">API Token (armazenado com criptografia AES-256-GCM)</label>
      <div style="display:flex; gap:8px;">
        <input type="password" name="api_token" id="apiTokenField" class="form-control mono"
               value="<?= View::e($maskedToken) ?>"
               placeholder="Cole aqui seu API Token do geradorproxy.online">
        <button type="button" class="btn-secondary btn-sm" data-toggle-pw="apiTokenField">Exibir</button>
      </div>
      <div style="font-size:12px; color:var(--text-muted); margin-top:6px;">
        <?php if ($hasToken): ?>
          Token salvo exibido mascarado. Só será sobrescrito se você digitar um novo token.
        <?php else: ?>
          Nenhum token salvo ainda. Cole o token da sua conta no gerador principal.
        <?php endif; ?>
      </div>
    </div>

    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Prefixo Padrão (opcional, máx 20 chars)</label>
        <input type="text" name="default_prefix" maxlength="20" pattern="[A-Za-z0-9_-]*" class="form-control mono"
               value="<?= View::e($tenant['default_prefix'] ?? '') ?>" placeholder="Ex: MINHALOJA">
      </div>
      <div class="form-group">
        <label class="form-label">Nome do Painel Padrão (opcional, máx 80 chars)</label>
        <input type="text" name="default_panel_name" maxlength="80" class="form-control"
               value="<?= View::e($tenant['default_panel_name'] ?? '') ?>" placeholder="Ex: MINHA LOJA VIP">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Resets gratuitos por Key (padrão: 2)</label>
      <input type="number" name="max_resets_per_key" min="0" max="50" class="form-control" style="max-width:160px;"
             value="<?= (int) ($tenant['max_resets_per_key'] ?? 2) ?>">
    </div>

    <button type="submit" class="btn-primary">Salvar Integração API</button>
  </form>
</div>

<script>
document.getElementById('testSavedBtn').addEventListener('click', async () => {
  const out = document.getElementById('apiTestOutput');
  const badge = document.getElementById('apiStatusBadge');
  const token = document.getElementById('apiTokenField').value.trim();

  out.textContent = 'Validando conexão com o gerador...';
  out.style.color = 'var(--text-muted)';

  try {
    const res = await fetch(<?= json_encode($base . '/admin/api-settings/test') ?>, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': <?= json_encode(Csrf::token()) ?>
      },
      body: JSON.stringify({ token })
    });
    const data = await res.json();
    out.textContent = data.message || (data.ok ? 'Conectado!' : 'Falha na conexão.');
    out.style.color = data.ok ? '#34d399' : '#f87171';
    badge.innerHTML = data.ok
      ? '<span class="badge badge-success">Conectada</span>'
      : '<span class="badge badge-danger">Não configurada / Inválida</span>';
  } catch {
    out.textContent = 'Erro de rede ao testar conexão.';
    out.style.color = '#f87171';
  }
});
</script>
