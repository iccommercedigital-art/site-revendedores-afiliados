<h1 style="margin:0 0 18px;">Configurações Globais do SaaS & Controle de Acesso</h1>

<div class="grid-2" style="align-items:start;">
  <form method="POST" action="/master/settings" class="glass-card">
    <?= Csrf::field() ?>
    <h3 style="margin-top:0;">Identidade da Plataforma & Landing Page</h3>

    <div class="form-group">
      <label class="form-label">Nome da Plataforma SaaS</label>
      <input type="text" name="platform_name" class="form-control" required value="<?= View::e($settings['platform_name'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Badge Superior da Landing Page</label>
      <input type="text" name="hero_badge" class="form-control" value="<?= View::e($settings['hero_badge'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Título Principal (Hero)</label>
      <input type="text" name="hero_title" class="form-control" value="<?= View::e($settings['hero_title'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Subtítulo da Landing Page</label>
      <textarea name="hero_subtitle" rows="3" class="form-control"><?= View::e($settings['hero_subtitle'] ?? '') ?></textarea>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Cor Primária da Plataforma</label>
        <input type="color" name="platform_primary_color" value="<?= View::e($settings['platform_primary_color'] ?? '#f0283c') ?>" class="form-control" style="height:42px; padding:4px;">
      </div>
      <div class="form-group">
        <label class="form-label">Link de Suporte/Contato Oficial</label>
        <input type="url" name="support_url" class="form-control" value="<?= View::e($settings['support_url'] ?? '') ?>" placeholder="https://wa.me/55...">
      </div>
    </div>

    <hr style="border:0; border-top:1px solid var(--border-subtle); margin:18px 0;">
    <h3 style="margin-top:0;">Regras para Criação de Novas Lojas</h3>

    <div class="form-group" style="display:flex; align-items:center; gap:10px;">
      <input type="checkbox" id="allowPubReg" name="allow_public_store_register" value="1" <?= ($settings['allow_public_store_register'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
      <label for="allowPubReg" style="cursor:pointer; font-size:14px;">Permitir cadastro público de novas lojas em <span class="mono">/register</span></label>
    </div>

    <div class="form-group" style="display:flex; align-items:center; gap:10px;">
      <input type="checkbox" id="reqInvite" name="require_invite_code" value="1" <?= ($settings['require_invite_code'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
      <label for="reqInvite" style="cursor:pointer; font-size:14px;">Exigir Código de Convite para criar loja (exclusivo para seus revendedores)</label>
    </div>

    <div class="form-group">
      <label class="form-label">Código de Convite Oficial</label>
      <input type="text" name="invite_code" class="form-control mono" value="<?= View::e($settings['invite_code'] ?? '') ?>" placeholder="Ex: REVENDEDOR-VIP-2026">
    </div>

    <hr style="border:0; border-top:1px solid var(--border-subtle); margin:18px 0;">
    <h3 style="margin-top:0;">Comunicado Global (Broadcast)</h3>
    <div class="form-group">
      <label class="form-label">Mensagem exibida no topo do painel de TODOS os Donos de Loja</label>
      <textarea name="global_broadcast" rows="2" class="form-control" placeholder="Deixe em branco para ocultar..."><?= View::e($settings['global_broadcast'] ?? '') ?></textarea>
    </div>

    <button type="submit" class="btn-primary" style="width:100%;">Salvar Configurações Globais</button>
  </form>

  <div style="display:flex; flex-direction:column; gap:18px;">
    <form method="POST" action="/master/settings/account" class="glass-card">
      <?= Csrf::field() ?>
      <input type="hidden" name="admin_action" value="change_pw">
      <h3 style="margin-top:0;">Alterar Minha Senha Master</h3>
      <div class="form-group">
        <label class="form-label">Nova Senha</label>
        <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
      </div>
      <button type="submit" class="btn-primary">Atualizar Minha Senha</button>
    </form>

    <form method="POST" action="/master/settings/account" class="glass-card">
      <?= Csrf::field() ?>
      <input type="hidden" name="admin_action" value="add_admin">
      <h3 style="margin-top:0;">Adicionar Outro Super Admin</h3>
      <div class="form-group">
        <label class="form-label">Nome</label>
        <input type="text" name="name" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">E-mail</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Senha</label>
        <input type="password" name="password" class="form-control" required minlength="6">
      </div>
      <button type="submit" class="btn-secondary">Adicionar Administrador</button>
    </form>

    <div class="glass-card">
      <h3 style="margin-top:0;">Super Admins Cadastrados</h3>
      <?php foreach ($admins as $adm): ?>
        <div style="padding:8px 0; border-bottom:1px solid var(--border-subtle); font-size:13.5px;">
          <strong><?= View::e($adm['name']) ?></strong> — <span class="mono" style="color:var(--text-muted);"><?= View::e($adm['email']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
