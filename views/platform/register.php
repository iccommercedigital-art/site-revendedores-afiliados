<div style="max-width: 980px; margin: 0 auto;">
  <h1 style="margin: 0 0 6px;">Criar Minha Loja White-Label</h1>
  <p style="color:var(--text-muted); margin: 0 0 22px;">Configure sua conta, identidade visual e conexão com o gerador em 3 passos.</p>

  <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= View::e($error) ?></div>
  <?php endif; ?>

  <div class="grid-2" style="align-items: start;">
    <form method="POST" action="/register" enctype="multipart/form-data" class="glass-card" id="onboardingForm">
      <?= Csrf::field() ?>

      <h3 style="margin-top:0;">Passo 1 — Conta e Loja</h3>
      <div class="form-group">
        <label class="form-label">Nome completo / Usuário</label>
        <input type="text" name="owner_name" class="form-control" required value="<?= View::e($old['owner_name'] ?? '') ?>" placeholder="Ex: João Silva">
      </div>
      <div class="form-group">
        <label class="form-label">E-mail</label>
        <input type="email" name="owner_email" class="form-control" required value="<?= View::e($old['owner_email'] ?? '') ?>" placeholder="voce@email.com">
      </div>
      <div class="form-group">
        <label class="form-label">Senha</label>
        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
      </div>
      <div class="form-group">
        <label class="form-label">Nome da Loja</label>
        <input type="text" name="store_name" id="storeNameInput" class="form-control" required value="<?= View::e($old['store_name'] ?? '') ?>" placeholder="Ex: Cyber Keys VIP">
      </div>
      <div class="form-group">
        <label class="form-label">Slug da URL (<span class="mono">/p/seu-slug</span>)</label>
        <input type="text" name="slug" id="slugInput" class="form-control mono" required pattern="[a-z0-9-]{3,30}" value="<?= View::e($old['slug'] ?? '') ?>" placeholder="ex: cyber-keys">
        <div id="slugFeedback" style="font-size:12px; margin-top:6px; color:var(--text-muted);">Apenas letras minúsculas, números e hífen (3 a 30 caracteres).</div>
      </div>

      <hr style="border:0; border-top:1px solid var(--border-subtle); margin:20px 0;">

      <h3 style="margin-top:0;">Passo 2 — Identidade Visual</h3>
      <div class="form-group">
        <label class="form-label">Tema / Cor Primária</label>
        <div class="color-presets">
          <?php
          $presets = [
              '#f0283c' => 'Vermelho Neon',
              '#8b5cf6' => 'Roxo Cyber',
              '#3b82f6' => 'Azul Royal',
              '#10b981' => 'Verde Emerald',
              '#f59e0b' => 'Dourado',
          ];
          $currentColor = $old['primary_color'] ?? '#f0283c';
          foreach ($presets as $hex => $label): ?>
            <button type="button" class="color-swatch <?= strtolower($currentColor) === $hex ? 'active' : '' ?>" data-color="<?= $hex ?>" title="<?= View::e($label) ?>" style="background: <?= $hex ?>;"></button>
          <?php endforeach; ?>
          <input type="color" name="primary_color" id="colorPicker" value="<?= View::e($currentColor) ?>" style="width:42px; height:34px; border:none; background:transparent; cursor:pointer;">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Ícone / Logo (PNG/JPG/WEBP, máx 2MB)</label>
        <input type="file" name="icon" id="iconInput" accept="image/png,image/jpeg,image/webp" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Banner (PNG/JPG/WEBP, máx 4MB — recomendado 1200x300)</label>
        <input type="file" name="banner" id="bannerInput" accept="image/png,image/jpeg,image/webp" class="form-control">
      </div>

      <hr style="border:0; border-top:1px solid var(--border-subtle); margin:20px 0;">

      <h3 style="margin-top:0;">Passo 3 — Conectar API Token</h3>
      <div class="form-group">
        <label class="form-label">API Token (gerado em geradorproxy.online)</label>
        <div style="display:flex; gap:8px;">
          <input type="password" name="api_token" id="apiTokenInput" class="form-control mono" placeholder="Cole seu API Token aqui (opcional agora)">
          <button type="button" class="btn-secondary btn-sm" id="testTokenBtn">Testar Conexão</button>
        </div>
        <div id="tokenTestResult" style="font-size:12.5px; margin-top:6px;"></div>
      </div>

      <button type="submit" class="btn-primary" style="width:100%; margin-top:10px;">Criar Minha Loja</button>
    </form>

    <!-- Preview ao vivo -->
    <div class="glass-card" style="position: sticky; top: 88px;">
      <div style="font-size:12px; text-transform:uppercase; letter-spacing:0.05em; color:var(--text-muted); margin-bottom:12px; font-weight:700;">
        Preview ao Vivo da Loja
      </div>
      <div id="previewBannerBox" class="store-banner-placeholder" style="height:130px; margin-bottom:14px; overflow:hidden; padding:0;">
        <img id="previewBannerImg" src="" alt="" style="display:none; width:100%; height:100%; object-fit:cover;">
        <span id="previewBannerText" style="color:var(--text-muted); font-size:13px;">Banner da Loja (1200x300)</span>
      </div>

      <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
        <div id="previewIconBox" class="brand-avatar" style="width:46px; height:46px; overflow:hidden;">
          <img id="previewIconImg" src="" alt="" style="display:none; width:100%; height:100%; object-fit:cover;">
          <span id="previewIconLetter">L</span>
        </div>
        <div>
          <div id="previewStoreName" style="font-weight:800; font-size:18px;">Sua Loja VIP</div>
          <div id="previewUrl" class="mono" style="font-size:12px; color:var(--text-muted);">/p/sua-loja</div>
        </div>
      </div>

      <button type="button" id="previewBtn" class="btn-primary" style="width:100%; pointer-events:none;">Botão com Cor do Tema</button>
    </div>
  </div>
</div>

<script>
(function () {
  const csrf = <?= json_encode(Csrf::token()) ?>;
  const slugInput = document.getElementById('slugInput');
  const slugFeedback = document.getElementById('slugFeedback');
  const storeNameInput = document.getElementById('storeNameInput');
  const previewStoreName = document.getElementById('previewStoreName');
  const previewIconLetter = document.getElementById('previewIconLetter');
  const previewUrl = document.getElementById('previewUrl');
  const colorPicker = document.getElementById('colorPicker');
  const previewBtn = document.getElementById('previewBtn');
  const previewIconBox = document.getElementById('previewIconBox');
  const previewBannerBox = document.getElementById('previewBannerBox');

  function applyColor(hex) {
    colorPicker.value = hex;
    document.querySelectorAll('.color-swatch').forEach(s => {
      s.classList.toggle('active', s.dataset.color.toLowerCase() === hex.toLowerCase());
    });
    previewBtn.style.background = hex;
    previewBtn.style.boxShadow = `0 8px 22px ${hex}55`;
    previewIconBox.style.background = `${hex}33`;
    previewBannerBox.style.background = `linear-gradient(135deg, ${hex}40, rgba(17,19,28,0.95))`;
  }

  document.querySelectorAll('.color-swatch').forEach(btn => {
    btn.addEventListener('click', () => applyColor(btn.dataset.color));
  });
  colorPicker.addEventListener('input', (e) => applyColor(e.target.value));
  applyColor(colorPicker.value);

  storeNameInput.addEventListener('input', () => {
    const val = storeNameInput.value.trim() || 'Sua Loja VIP';
    previewStoreName.textContent = val;
    previewIconLetter.textContent = val.charAt(0).toUpperCase();
  });

  let slugTimer = null;
  slugInput.addEventListener('input', () => {
    const val = slugInput.value.trim().toLowerCase();
    previewUrl.textContent = '/p/' + (val || 'sua-loja');
    clearTimeout(slugTimer);
    if (val.length < 3) {
      slugFeedback.textContent = 'Mínimo 3 caracteres (a-z, 0-9, -).';
      slugFeedback.style.color = 'var(--text-muted)';
      return;
    }
    slugTimer = setTimeout(async () => {
      const res = await fetch('/api/check-slug?slug=' + encodeURIComponent(val));
      const data = await res.json();
      slugFeedback.textContent = data.reason;
      slugFeedback.style.color = data.available ? '#34d399' : '#f87171';
    }, 300);
  });

  function bindImagePreview(inputId, imgId, hideId) {
    const input = document.getElementById(inputId);
    const img = document.getElementById(imgId);
    const hide = document.getElementById(hideId);
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file) return;
      const url = URL.createObjectURL(file);
      img.src = url;
      img.style.display = 'block';
      if (hide) hide.style.display = 'none';
    });
  }
  bindImagePreview('iconInput', 'previewIconImg', 'previewIconLetter');
  bindImagePreview('bannerInput', 'previewBannerImg', 'previewBannerText');

  document.getElementById('testTokenBtn').addEventListener('click', async () => {
    const token = document.getElementById('apiTokenInput').value.trim();
    const out = document.getElementById('tokenTestResult');
    out.textContent = 'Testando conexão com geradorproxy.online...';
    out.style.color = 'var(--text-muted)';
    try {
      const res = await fetch('/api/test-token', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
        body: JSON.stringify({ token })
      });
      const data = await res.json();
      out.textContent = data.message || (data.ok ? 'Conectado!' : 'Falha na conexão.');
      out.style.color = data.ok ? '#34d399' : '#f87171';
    } catch {
      out.textContent = 'Erro de rede ao testar token.';
      out.style.color = '#f87171';
    }
  });
})();
</script>
