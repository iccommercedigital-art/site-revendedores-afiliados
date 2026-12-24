<h1 style="margin:0 0 18px;">Extrato de Créditos</h1>

<div class="glass-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Data/Hora</th>
          <th>Tipo</th>
          <th>Valor</th>
          <th>Observação</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="4" style="color:var(--text-muted);">Nenhuma movimentação registrada.</td></tr>
        <?php else: ?>
          <?php foreach ($transactions as $t): ?>
            <?php $amt = (float) $t['amount']; ?>
            <tr>
              <td style="color:var(--text-muted);"><?= View::e(substr((string) $t['created_at'], 0, 19)) ?></td>
              <td><span class="badge <?= $amt >= 0 ? 'badge-success' : 'badge-warning' ?>"><?= View::e($t['type']) ?></span></td>
              <td style="font-weight:700; color:<?= $amt >= 0 ? '#34d399' : '#f87171' ?>;">
                <?= $amt >= 0 ? '+' : '' ?><?= number_format($amt, 2, ',', '.') ?>
              </td>
              <td><?= View::e($t['note'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
