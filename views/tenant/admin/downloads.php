<h1 style="margin:0 0 6px;">Central de Downloads, APKs & Tutoriais</h1>
<p style="color:var(--text-muted); font-size:14px; margin:0 0 18px;">
  Cadastre os links dos seus APKs, Mod Menus, Emuladores, Vídeos Tutoriais e Grupos VIP. Seus sub-revendedores verão tudo organizado no painel deles.
</p>

<div class="grid-2" style="align-items:start;">
  <form method="POST" action="<?= View::e($base) ?>/admin/downloads/create" class="glass-card">
    <?= Csrf::field() ?>
    <h3 style="margin-top:0;">+ Adicionar Novo Download ou Link</h3>

    <div class="form-group">
      <label class="form-label">Título</label>
      <input type="text" name="title" class="form-control" required placeholder="Ex: FFH4X APK Mod Atualizado">
    </div>

    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Categoria</label>
        <select name="category" class="form-control">
          <option value="apk">📱 APK / Loader / Mod</option>
          <option value="tutorial">🎬 Vídeo / Tutorial</option>
          <option value="tool">🛠️ Ferramenta / Emulador</option>
          <option value="group">💬 Grupo VIP / Comunidade</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Badge / Versão (opcional)</label>
        <input type="text" name="badge_text" class="form-control" maxlength="40" placeholder="Ex: v4.8 Anti-Ban">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">URL de Download ou Acesso (https://...)</label>
      <input type="url" name="url" class="form-control mono" required placeholder="https://mediafire.com/...">
    </div>

    <div class="form-group">
      <label class="form-label">Descrição curta (opcional)</label>
      <input type="text" name="description" class="form-control" maxlength="255" placeholder="Ex: Compatível com Android 11 a 15 sem root">
    </div>

    <button type="submit" class="btn-primary">Publicar na Central da Loja</button>
  </form>

  <div class="glass-card">
    <h3 style="margin-top:0;">Itens Publicados (<?= count($links) ?>)</h3>
    <?php if (empty($links)): ?>
      <p style="color:var(--text-muted); font-size:14px;">Nenhum link cadastrado ainda.</p>
    <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:10px;">
        <?php foreach ($links as $lnk): ?>
          <div style="padding:12px 14px; border-radius:var(--radius-md); border:1px solid var(--border-subtle); background:rgba(0,0,0,0.22); display:flex; justify-content:space-between; align-items:center; gap:10px;">
            <div style="min-width:0;">
              <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <strong><?= View::e($lnk['title']) ?></strong>
                <?php if (!empty($lnk['badge_text'])): ?>
                  <span class="badge badge-primary"><?= View::e($lnk['badge_text']) ?></span>
                <?php endif; ?>
              </div>
              <?php if (!empty($lnk['description'])): ?>
                <div style="font-size:12.5px; color:var(--text-muted); margin-top:3px;"><?= View::e($lnk['description']) ?></div>
              <?php endif; ?>
              <a href="<?= View::e($lnk['url']) ?>" target="_blank" class="mono" style="font-size:11.5px; color:var(--primary); display:inline-block; margin-top:3px;">Abrir link ↗</a>
            </div>
            <form method="POST" action="<?= View::e($base) ?>/admin/downloads/delete">
              <?= Csrf::field() ?>
              <input type="hidden" name="link_id" value="<?= (int) $lnk['id'] ?>">
              <button type="submit" class="btn-secondary btn-sm btn-danger">Remover</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
