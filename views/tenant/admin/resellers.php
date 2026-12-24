<h1 style="margin:0 0 18px;">Gerenciar Sub-Revendedores</h1>

<div class="grid-2" style="margin-bottom:22px; align-items:start;">
  <form method="POST" action="<?= View::e($base) ?>/admin/resellers/create" class="glass-card">
    <?= Csrf::field() ?>
    <h3 style="margin-top:0;">Criar Sub-Revendedor</h3>
    <div class="form-group">
      <label class="form-label">Usuário</label>
      <input type="text" name="username" class="form-control" required pattern="[A-Za-z0-9_.-]{3,40}" placeholder="ex: sub_lucas">
    </div>
    <div class="form-group">
      <label class="form-label">Senha</label>
      <input type="password" name="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
    </div>
    <div class="form-group">
      <label class="form-label">Créditos Iniciais</label>
      <input type="number" name="credits" step="0.01" min="0" value="0" class="form-control">
    </div>
    <button type="submit" class="btn-primary">Criar Conta</button>
  </form>

  <form method="POST" action="<?= View::e($base) ?>/admin/resellers/credits" class="glass-card">
    <?= Csrf::field() ?>
    <h3 style="margin-top:0;">Adicionar / Remover Créditos</h3>
    <div class="form-group">
      <label class="form-label">Sub-Revendedor</label>
      <select name="reseller_id" class="form-control" required>
        <option value="">Selecione...</option>
        <?php foreach ($resellers as $r): ?>
          <option value="<?= (int) $r['id'] ?>"><?= View::e($r['username']) ?> (Saldo: <?= number_format((float) $r['credits'], 2, ',', '.') ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Operação</label>
        <select name="action_type" class="form-control">
          <option value="add">Adicionar (+)</option>
          <option value="remove">Remover (-)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Quantidade</label>
        <input type="number" name="amount" step="0.01" min="0.01" required class="form-control" placeholder="10.00">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Observação (opcional)</label>
      <input type="text" name="note" class="form-control" placeholder="Ex: Recarga via PIX">
    </div>
    <button type="submit" class="btn-primary">Aplicar Ajuste</button>
  </form>
</div>

<div class="glass-card">
  <h3 style="margin-top:0;">Lista de Sub-Revendedores</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Usuário</th>
          <th>Saldo</th>
          <th>Keys</th>
          <th>Status</th>
          <th>Ação</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($resellers)): ?>
          <tr><td colspan="5" style="color:var(--text-muted);">Nenhum sub-revendedor cadastrado.</td></tr>
        <?php else: ?>
          <?php foreach ($resellers as $r): ?>
            <tr>
              <td><strong><?= View::e($r['username']) ?></strong></td>
              <td><?= number_format((float) $r['credits'], 2, ',', '.') ?></td>
              <td><?= (int) $r['total_keys'] ?></td>
              <td>
                <?php if ($r['is_banned']): ?>
                  <span class="badge badge-danger">Pausado/Banido</span>
                <?php else: ?>
                  <span class="badge badge-success">Ativo</span>
                <?php endif; ?>
              </td>
              <td>
                <form method="POST" action="<?= View::e($base) ?>/admin/resellers/toggle-ban" style="display:inline;">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="reseller_id" value="<?= (int) $r['id'] ?>">
                  <button type="submit" class="btn-secondary btn-sm <?= $r['is_banned'] ? '' : 'btn-danger' ?>">
                    <?= $r['is_banned'] ? 'Reativar' : 'Pausar/Banir' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
