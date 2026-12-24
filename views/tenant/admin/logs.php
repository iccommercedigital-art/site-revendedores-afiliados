<h1 style="margin:0 0 18px;">Logs de Auditoria da Loja</h1>

<div class="glass-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Data/Hora</th>
          <th>Ator</th>
          <th>Ação</th>
          <th>Descrição</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="4" style="color:var(--text-muted);">Nenhum log registrado.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td style="color:var(--text-muted); white-space:nowrap;"><?= View::e(substr((string) $l['created_at'], 0, 19)) ?></td>
              <td><span class="badge badge-warning"><?= View::e($l['actor_type']) ?></span></td>
              <td class="mono"><?= View::e($l['action']) ?></td>
              <td><?= View::e($l['description']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
