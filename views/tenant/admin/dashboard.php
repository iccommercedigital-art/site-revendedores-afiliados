<?php if (!empty($globalBroadcast)): ?>
  <div class="announcement-bar" style="border-color: rgba(139, 92, 246, 0.5); background: linear-gradient(90deg, rgba(139, 92, 246, 0.2), rgba(236, 72, 153, 0.08));">
    <span class="badge badge-primary">Comunicado Oficial</span>
    <div><?= nl2br(View::e($globalBroadcast)) ?></div>
  </div>
<?php endif; ?>

<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px;">
  <div>
    <h1 style="margin:0;">Dashboard da Loja</h1>
    <div style="font-size:13.5px; color:var(--text-muted);">
      Estilo ativo: <strong><?= View::e($tenant['card_style'] ?? 'glass') ?></strong> • Fundo: <strong><?= View::e($tenant['bg_theme'] ?? 'midnight') ?></strong> • Fonte: <strong><?= View::e($tenant['font_family'] ?? 'Inter') ?></strong>
    </div>
  </div>
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a href="<?= View::e($base) ?>/admin/settings" class="btn-primary btn-sm">🎨 Personalizar Design da Loja</a>
    <a href="<?= View::e($base) ?>/admin/downloads" class="btn-secondary btn-sm">📥 Gerenciar Downloads</a>
  </div>
</div>

<div class="grid-4" style="margin-bottom:22px;">
  <div class="glass-card">
    <div class="stat-label">Sub-Revendedores</div>
    <div class="stat-value"><?= (int) $stats['resellers'] ?></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Keys Geradas</div>
    <div class="stat-value"><?= (int) $stats['keys'] ?></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Créditos em Circulação</div>
    <div class="stat-value"><?= number_format((float) $stats['credits'], 2, ',', '.') ?></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Integração API</div>
    <div style="margin-top:10px;">
      <?php if (($tenant['api_status'] ?? '') === 'connected'): ?>
        <span class="badge badge-success">Conectada</span>
      <?php else: ?>
        <a href="<?= View::e($base) ?>/admin/api-settings" class="badge badge-danger">Configurar API →</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="glass-card" style="margin-bottom:22px;">
  <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
    <div>
      <div style="font-weight:700;">Link Oficial de Acesso para seus Sub-Revendedores</div>
      <div class="mono" style="font-size:13px; color:var(--text-muted); margin-top:4px;">
        <?= View::e(rtrim(Env::get('APP_URL', 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')), '/') . $base . '/login') ?>
      </div>
    </div>
    <div style="display:flex; gap:8px;">
      <button type="button" class="btn-secondary btn-sm" data-copy="<?= View::e(rtrim(Env::get('APP_URL', 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')), '/') . $base . '/login') ?>">Copiar Link</button>
      <a href="<?= View::e($base) ?>/login" target="_blank" class="btn-primary btn-sm">Visualizar Tela de Login ↗</a>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="glass-card">
    <h3 style="margin-top:0;">Últimas Keys Geradas</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Key</th><th>Sub-Revendedor</th><th>Produto</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentKeys)): ?>
            <tr><td colspan="3" style="color:var(--text-muted);">Nenhuma key gerada ainda.</td></tr>
          <?php else: ?>
            <?php foreach ($recentKeys as $k): ?>
              <tr>
                <td class="mono"><?= View::e($k['user_key']) ?></td>
                <td><?= View::e($k['reseller_username']) ?></td>
                <td><?= View::e(ProductCatalog::appName((int) $k['app_id'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="glass-card">
    <h3 style="margin-top:0;">Atividade Recente</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Ação</th><th>Descrição</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentLogs)): ?>
            <tr><td colspan="2" style="color:var(--text-muted);">Sem logs registrados.</td></tr>
          <?php else: ?>
            <?php foreach ($recentLogs as $l): ?>
              <tr>
                <td><span class="badge badge-primary"><?= View::e($l['action']) ?></span></td>
                <td><?= View::e($l['description']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
