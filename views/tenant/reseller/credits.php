<h1 style="margin:0 0 18px;">Créditos & Recarga de Saldo</h1>

<?php if (!empty($tenant['pix_key']) || !empty($tenant['recharge_instructions']) || !empty($tenant['support_whatsapp']) || !empty($tenant['support_telegram'])): ?>
  <div class="glass-card" style="margin-bottom:22px;">
    <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:start; gap:16px;">
      <div style="flex:1; min-width:260px;">
        <span class="badge badge-success" style="margin-bottom:10px;">Recarga via PIX</span>
        <h3 style="margin:0 0 8px;">Adicionar Créditos na Minha Conta</h3>

        <?php if (!empty($tenant['recharge_instructions'])): ?>
          <p style="color:var(--text-muted); font-size:14px; margin:0 0 14px;"><?= nl2br(View::e($tenant['recharge_instructions'])) ?></p>
        <?php endif; ?>

        <?php if (!empty($tenant['pix_key'])): ?>
          <div style="background:rgba(0,0,0,0.32); border:1px solid var(--border-subtle); border-radius:var(--radius-md); padding:12px 14px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px;">
            <div>
              <div style="font-size:11.5px; color:var(--text-muted);">Chave PIX <?= !empty($tenant['pix_holder_name']) ? ('— Titular: ' . View::e($tenant['pix_holder_name'])) : '' ?></div>
              <div class="mono" style="font-weight:800; font-size:15px; margin-top:2px;"><?= View::e($tenant['pix_key']) ?></div>
            </div>
            <button type="button" class="btn-primary btn-sm" data-copy="<?= View::e($tenant['pix_key']) ?>">Copiar Chave PIX</button>
          </div>
        <?php endif; ?>

        <div style="display:flex; flex-wrap:wrap; gap:8px;">
          <?php if (!empty($tenant['support_whatsapp'])): ?>
            <a href="<?= View::e($tenant['support_whatsapp']) ?>" target="_blank" class="btn-secondary btn-sm">Enviar Comprovante no WhatsApp ↗</a>
          <?php endif; ?>
          <?php if (!empty($tenant['support_telegram'])): ?>
            <a href="<?= View::e($tenant['support_telegram']) ?>" target="_blank" class="btn-secondary btn-sm">Falar no Telegram ↗</a>
          <?php endif; ?>
          <?php if (!empty($tenant['support_discord'])): ?>
            <a href="<?= View::e($tenant['support_discord']) ?>" target="_blank" class="btn-secondary btn-sm">Abrir Ticket no Discord ↗</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="glass-card">
  <h3 style="margin-top:0;">Histórico de Movimentações</h3>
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
