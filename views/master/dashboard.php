<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:20px;">
  <div>
    <h1 style="margin:0;">Controle Global da Plataforma</h1>
    <div style="color:var(--text-muted); font-size:14px;">Monitoramento em tempo real de todas as lojas, sub-revendedores e chaves geradas.</div>
  </div>
  <a href="/master/tenants" class="btn-primary">Gerenciar Lojas</a>
</div>

<div class="grid-4" style="margin-bottom:22px;">
  <div class="glass-card">
    <div class="stat-label">Vendas / Keys Hoje</div>
    <div class="stat-value"><?= (int) ($stats['keys_today'] ?? 0) ?></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Vendas / Keys (7 dias)</div>
    <div class="stat-value"><?= (int) ($stats['keys_7d'] ?? 0) ?></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Vendas / Keys (30 dias)</div>
    <div class="stat-value"><?= (int) ($stats['keys_30d'] ?? 0) ?></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Volume Total de Keys</div>
    <div class="stat-value"><?= (int) $stats['total_keys'] ?></div>
  </div>
</div>

<div class="grid-3" style="margin-bottom:22px;">
  <div class="glass-card">
    <div class="stat-label">Lojas Criadas (Ativas)</div>
    <div class="stat-value"><?= (int) $stats['total_tenants'] ?> <span style="font-size:14px; color:#34d399;">(<?= (int) $stats['active_tenants'] ?> ativas)</span></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Lojas com API Conectada</div>
    <div class="stat-value"><?= (int) $stats['connected_apis'] ?></div>
  </div>
  <div class="glass-card">
    <div class="stat-label">Sub-Revendedores / Créditos</div>
    <div class="stat-value"><?= (int) $stats['total_resellers'] ?> <span style="font-size:14px; color:var(--text-muted);">(<?= number_format((float) $stats['total_credits'], 2, ',', '.') ?> cr)</span></div>
  </div>
</div>

<?php if (!empty($topProducts)): ?>
<div class="glass-card" style="margin-bottom:22px;">
  <h3 style="margin-top:0;">Volume de Vendas por Produto</h3>
  <div style="display:flex; flex-wrap:wrap; gap:10px;">
    <?php foreach ($topProducts as $tp): ?>
      <div style="padding:10px 14px; border-radius:var(--radius-md); border:1px solid var(--border-subtle); background:rgba(255,255,255,0.03);">
        <div style="font-size:12px; color:var(--text-muted);"><?= View::e(ProductCatalog::appName((int) $tp['app_id'])) ?></div>
        <div style="font-size:20px; font-weight:800;"><?= (int) $tp['total'] ?> <span style="font-size:12px; font-weight:500;">keys</span></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="glass-card" style="margin-bottom:22px;">
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
    <h3 style="margin:0;">Top Lojas em Atividade</h3>
    <a href="/master/tenants" class="btn-secondary btn-sm">Ver Todas</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Loja</th>
          <th>Dono</th>
          <th>Sub-Revendas</th>
          <th>Keys</th>
          <th>API</th>
          <th>Status</th>
          <th>Acesso Rápido</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($topStores)): ?>
          <tr><td colspan="7" style="color:var(--text-muted);">Nenhuma loja cadastrada ainda.</td></tr>
        <?php else: ?>
          <?php foreach ($topStores as $st): ?>
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:8px;">
                  <span style="width:12px; height:12px; border-radius:50%; background:<?= View::e($st['primary_color']) ?>;"></span>
                  <strong><?= View::e($st['store_name']) ?></strong>
                  <span class="mono" style="font-size:12px; color:var(--text-muted);">/p/<?= View::e($st['slug']) ?></span>
                </div>
              </td>
              <td><?= View::e($st['owner_name']) ?><br><span style="font-size:11.5px; color:var(--text-muted);"><?= View::e($st['owner_email']) ?></span></td>
              <td><?= (int) $st['resellers_count'] ?></td>
              <td><strong><?= (int) $st['keys_count'] ?></strong></td>
              <td>
                <span class="badge <?= ($st['api_status'] === 'connected') ? 'badge-success' : 'badge-warning' ?>">
                  <?= $st['api_status'] === 'connected' ? 'Conectada' : 'Pendente' ?>
                </span>
              </td>
              <td>
                <span class="badge <?= $st['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                  <?= $st['is_active'] ? 'Ativa' : 'Suspensa' ?>
                </span>
              </td>
              <td>
                <form method="POST" action="/master/tenants/impersonate" style="display:inline;">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="tenant_id" value="<?= (int) $st['id'] ?>">
                  <button type="submit" class="btn-secondary btn-sm">Entrar como Dono</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-2">
  <div class="glass-card">
    <h3 style="margin-top:0;">Últimas Keys Geradas no SaaS</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Loja</th><th>Key</th><th>Produto</th></tr>
        </thead>
        <tbody>
          <?php if (empty($globalKeys)): ?>
            <tr><td colspan="3" style="color:var(--text-muted);">Nenhuma key gerada ainda.</td></tr>
          <?php else: ?>
            <?php foreach ($globalKeys as $gk): ?>
              <tr>
                <td><strong><?= View::e($gk['store_name']) ?></strong><br><span style="font-size:11px; color:var(--text-muted);"><?= View::e($gk['reseller_username']) ?></span></td>
                <td class="mono"><?= View::e($gk['user_key']) ?></td>
                <td><?= View::e(ProductCatalog::appName((int) $gk['app_id'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="glass-card">
    <h3 style="margin-top:0;">Auditoria Global</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Loja</th><th>Ação</th><th>Detalhe</th></tr>
        </thead>
        <tbody>
          <?php if (empty($globalLogs)): ?>
            <tr><td colspan="3" style="color:var(--text-muted);">Sem logs globais.</td></tr>
          <?php else: ?>
            <?php foreach ($globalLogs as $gl): ?>
              <tr>
                <td><strong><?= View::e($gl['store_name']) ?></strong></td>
                <td><span class="badge badge-primary"><?= View::e($gl['action']) ?></span></td>
                <td><?= View::e($gl['description']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
