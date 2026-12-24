<h1 style="margin:0 0 6px;">Downloads, APKs & Tutoriais</h1>
<p style="color:var(--text-muted); font-size:14px; margin:0 0 20px;">
  Arquivos oficiais, instaladores atualizados e tutoriais disponibilizados por <strong><?= View::e($tenant['store_name']) ?></strong>.
</p>

<?php if (empty($links)): ?>
  <div class="glass-card">
    <p style="margin:0; color:var(--text-muted);">O administrador desta loja ainda não publicou links de download ou tutoriais.</p>
  </div>
<?php else: ?>
  <?php
  $catIcons = [
      'apk'      => '📱 APK / Loader',
      'tutorial' => '🎬 Tutorial',
      'tool'     => '🛠️ Ferramenta',
      'group'    => '💬 Comunidade VIP',
  ];
  ?>
  <div class="grid-3">
    <?php foreach ($links as $lnk): ?>
      <div class="glass-card" style="display:flex; flex-direction:column; justify-content:space-between; gap:14px;">
        <div>
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
            <span style="font-size:12px; color:var(--text-muted); font-weight:700;">
              <?= View::e($catIcons[$lnk['category']] ?? '📦 Arquivo') ?>
            </span>
            <?php if (!empty($lnk['badge_text'])): ?>
              <span class="badge badge-primary"><?= View::e($lnk['badge_text']) ?></span>
            <?php endif; ?>
          </div>
          <h3 style="margin:0 0 6px; font-size:17px;"><?= View::e($lnk['title']) ?></h3>
          <?php if (!empty($lnk['description'])): ?>
            <p style="margin:0; font-size:13.5px; color:var(--text-muted);"><?= View::e($lnk['description']) ?></p>
          <?php endif; ?>
        </div>

        <div style="display:flex; gap:8px;">
          <a href="<?= View::e($lnk['url']) ?>" target="_blank" rel="noopener" class="btn-primary btn-sm" style="flex:1;">Baixar / Acessar ↗</a>
          <button type="button" class="btn-secondary btn-sm" data-copy="<?= View::e($lnk['url']) ?>">Copiar Link</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
