<?php
$p = $settings ?? [];
$closed = ($p['allow_public_store_register'] ?? '1') !== '1';
$requireInvite = ($p['require_invite_code'] ?? '0') === '1';
$presets = ThemeStudio::colorPresets();
$bgThemes = ThemeStudio::bgThemes();
$cardStyles = ThemeStudio::cardStyles();
$fonts = ThemeStudio::fonts();
$loginLayouts = ThemeStudio::loginLayouts();
$navLayouts = ThemeStudio::navLayouts();
$currentPrimary = $old['primary_color'] ?? '#f0283c';
$currentSecondary = $old['secondary_color'] ?? '#ff6b4a';
?>
<div style="max-width: 1080px; margin: 0 auto;">
  <h1 style="margin: 0 0 6px;">Criar Minha Loja White-Label</h1>
  <p style="color:var(--text-muted); margin: 0 0 22px;">Personalize a experiência completa dos seus sub-revendedores e conecte seu API Token.</p>

  <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= View::e($error) ?></div>
  <?php endif; ?>

  <?php if ($closed): ?>
    <div class="glass-card" style="text-align:center; padding:36px;">
      <h3 style="margin-top:0;">Cadastro Público Temporariamente Fechado</h3>
      <p style="color:var(--text-muted);">Novas lojas estão sendo liberadas exclusivamente pelo administrador da plataforma.</p>
      <a href="/owner-login" class="btn-primary">Já tenho loja — Fazer Login</a>
    </div>
  <?php else: ?>
    <div class="grid-2" style="align-items: start;">
      <form method="POST" action="/register" enctype="multipart/form-data" class="glass-card" id="onboardingForm">
        <?= Csrf::field() ?>

        <?php if ($requireInvite): ?>
          <div class="form-group" style="padding:14px; border-radius:12px; border:1px solid rgba(245,158,11,0.4); background:rgba(245,158,11,0.08);">
            <label class="form-label" style="color:#fbbf24;">Código de Convite de Revendedor *</label>
            <input type="text" name="invite_code" class="form-control mono" required placeholder="Cole o código fornecido pelo administrador">
          </div>
        <?php endif; ?>

        <h3 style="margin-top:0;">Passo 1 — Conta e Loja</h3>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Seu Nome</label>
            <input type="text" name="owner_name" class="form-control" required value="<?= View::e($old['owner_name'] ?? '') ?>" placeholder="João Silva">
          </div>
          <div class="form-group">
            <label class="form-label">Seu E-mail</label>
            <input type="email" name="owner_email" class="form-control" required value="<?= View::e($old['owner_email'] ?? '') ?>" placeholder="voce@email.com">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Senha do Painel Admin</label>
          <input type="password" name="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Nome da Loja</label>
            <input type="text" name="store_name" id="storeNameInput" class="form-control" required value="<?= View::e($old['store_name'] ?? '') ?>" placeholder="Ex: Cyber Keys VIP">
          </div>
          <div class="form-group">
            <label class="form-label">Slogan / Subtítulo (opcional)</label>
            <input type="text" name="store_slogan" id="storeSloganInput" class="form-control" value="<?= View::e($old['store_slogan'] ?? '') ?>" placeholder="Ex: Entrega imediata 24/7">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Slug da URL (<span class="mono">/p/seu-slug</span>)</label>
          <input type="text" name="slug" id="slugInput" class="form-control mono" required pattern="[a-z0-9-]{3,30}" value="<?= View::e($old['slug'] ?? '') ?>" placeholder="ex: cyber-keys">
          <div id="slugFeedback" style="font-size:12px; margin-top:6px; color:var(--text-muted);">Apenas letras minúsculas, números e hífen (3 a 30 caracteres).</div>
        </div>

        <hr style="border:0; border-top:1px solid var(--border-subtle); margin:20px 0;">

        <h3 style="margin-top:0;">Passo 2 — Design & Identidade Visual</h3>
        <div class="form-group">
          <label class="form-label">Presets de Cores & Gradiente</label>
          <div class="color-presets" style="margin-bottom:10px;">
            <?php foreach ($presets as $pr): ?>
              <button type="button" class="color-swatch"
                      data-color="<?= View::e($pr['primary']) ?>"
                      data-secondary="<?= View::e($pr['secondary']) ?>"
                      title="<?= View::e($pr['name']) ?>"
                      style="background: linear-gradient(135deg, <?= View::e($pr['primary']) ?>, <?= View::e($pr['secondary']) ?>);"></button>
            <?php endforeach; ?>
          </div>
          <div class="grid-2">
            <div>
              <label class="form-label" style="font-size:11.5px;">Cor Primária</label>
              <input type="color" name="primary_color" id="colorPicker" value="<?= View::e($currentPrimary) ?>" class="form-control" style="height:40px; padding:4px; cursor:pointer;">
            </div>
            <div>
              <label class="form-label" style="font-size:11.5px;">Cor Secundária (Gradiente)</label>
              <input type="color" name="secondary_color" id="secondaryPicker" value="<?= View::e($currentSecondary) ?>" class="form-control" style="height:40px; padding:4px; cursor:pointer;">
            </div>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Tema de Fundo</label>
            <select name="bg_theme" id="bgThemeSelect" class="form-control">
              <?php foreach ($bgThemes as $k => $info): ?>
                <option value="<?= View::e($k) ?>" data-bg="<?= View::e($info['bg_main']) ?>" <?= ($old['bg_theme'] ?? 'midnight') === $k ? 'selected' : '' ?>>
                  <?= View::e($info['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Estilo dos Cards</label>
            <select name="card_style" id="cardStyleSelect" class="form-control">
              <?php foreach ($cardStyles as $k => $label): ?>
                <option value="<?= View::e($k) ?>" <?= ($old['card_style'] ?? 'glass') === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Tipografia</label>
            <select name="font_family" class="form-control">
              <?php foreach ($fonts as $k => $info): ?>
                <option value="<?= View::e($k) ?>" <?= ($old['font_family'] ?? 'Inter') === $k ? 'selected' : '' ?>><?= View::e($info['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Layout da Tela de Login</label>
            <select name="login_layout" class="form-control">
              <?php foreach ($loginLayouts as $k => $label): ?>
                <option value="<?= View::e($k) ?>" <?= ($old['login_layout'] ?? 'centered') === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Navegação do Painel</label>
          <select name="nav_layout" class="form-control">
            <?php foreach ($navLayouts as $k => $label): ?>
              <option value="<?= View::e($k) ?>" <?= ($old['nav_layout'] ?? 'sidebar') === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Ícone / Logo (máx 2MB)</label>
            <input type="file" name="icon" id="iconInput" accept="image/png,image/jpeg,image/webp" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Banner (máx 4MB)</label>
            <input type="file" name="banner" id="bannerInput" accept="image/png,image/jpeg,image/webp" class="form-control">
          </div>
        </div>

        <hr style="border:0; border-top:1px solid var(--border-subtle); margin:20px 0;">

        <h3 style="margin-top:0;">Passo 3 — Conectar API Token</h3>
        <div class="form-group">
          <label class="form-label">API Token (gerado em geradorproxy.online)</label>
          <div style="display:flex; gap:8px;">
            <input type="password" name="api_token" id="apiTokenInput" class="form-control mono" placeholder="Cole seu API Token (opcional agora)">
            <button type="button" class="btn-secondary btn-sm" id="testTokenBtn">Testar Conexão</button>
          </div>
          <div id="tokenTestResult" style="font-size:12.5px; margin-top:6px;"></div>
        </div>

        <button type="submit" class="btn-primary" style="width:100%; margin-top:10px;">Criar Minha Loja Agora</button>
      </form>

      <!-- Preview ao vivo -->
      <div id="livePreviewCard" class="glass-card" style="position: sticky; top: 88px; transition: all 0.2s ease;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
          <span style="font-size:12px; text-transform:uppercase; letter-spacing:0.05em; color:var(--text-muted); font-weight:700;">Preview ao Vivo</span>
          <span class="badge badge-primary" id="previewStyleBadge">glass</span>
        </div>

        <div id="previewBannerBox" class="store-banner-placeholder" style="height:130px; margin-bottom:14px; overflow:hidden; padding:0;">
          <img id="previewBannerImg" src="" alt="" style="display:none; width:100%; height:100%; object-fit:cover;">
          <span id="previewBannerText" style="color:var(--text-muted); font-size:13px;">Banner da Loja (1200x300)</span>
        </div>

        <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
          <div id="previewIconBox" class="brand-avatar" style="width:48px; height:48px; overflow:hidden;">
            <img id="previewIconImg" src="" alt="" style="display:none; width:100%; height:100%; object-fit:cover;">
            <span id="previewIconLetter">S</span>
          </div>
          <div>
            <div id="previewStoreName" style="font-weight:800; font-size:18px;">Sua Loja VIP</div>
            <div id="previewSlogan" style="font-size:12.5px; color:var(--text-muted);">Painel Oficial de Sub-Revendedores</div>
            <div id="previewUrl" class="mono" style="font-size:11.5px; color:var(--text-muted); margin-top:2px;">/p/sua-loja</div>
          </div>
        </div>

        <button type="button" id="previewBtn" class="btn-primary" style="width:100%; pointer-events:none;">Gerar Key Instantânea</button>
      </div>
    </div>

    <script>
    (function () {
      const csrf = <?= json_encode(Csrf::token()) ?>;
      const slugInput = document.getElementById('slugInput');
      const slugFeedback = document.getElementById('slugFeedback');
      const storeNameInput = document.getElementById('storeNameInput');
      const storeSloganInput = document.getElementById('storeSloganInput');
      const previewStoreName = document.getElementById('previewStoreName');
      const previewSlogan = document.getElementById('previewSlogan');
      const previewIconLetter = document.getElementById('previewIconLetter');
      const previewUrl = document.getElementById('previewUrl');
      const colorPicker = document.getElementById('colorPicker');
      const secondaryPicker = document.getElementById('secondaryPicker');
      const bgThemeSelect = document.getElementById('bgThemeSelect');
      const cardStyleSelect = document.getElementById('cardStyleSelect');
      const livePreviewCard = document.getElementById('livePreviewCard');
      const previewStyleBadge = document.getElementById('previewStyleBadge');
      const previewBtn = document.getElementById('previewBtn');
      const previewIconBox = document.getElementById('previewIconBox');
      const previewBannerBox = document.getElementById('previewBannerBox');

      function updateVisualPreview() {
        const p = colorPicker.value;
        const s = secondaryPicker.value;
        const bgOpt = bgThemeSelect.options[bgThemeSelect.selectedIndex];
        const bgHex = bgOpt ? bgOpt.dataset.bg : '#090a0f';
        const style = cardStyleSelect.value;

        previewStyleBadge.textContent = style;
        previewBtn.style.background = `linear-gradient(135deg, ${p}, ${s})`;
        previewBtn.style.boxShadow = `0 8px 22px ${p}55`;
        previewIconBox.style.background = `linear-gradient(135deg, ${p}55, ${s}44)`;
        previewBannerBox.style.background = `linear-gradient(135deg, ${p}45, ${s}25, ${bgHex})`;
        livePreviewCard.style.background = bgHex;

        if (style === 'neon') {
          livePreviewCard.style.borderColor = p;
          livePreviewCard.style.boxShadow = `0 0 28px ${p}33`;
        } else if (style === 'aurora') {
          livePreviewCard.style.background = `linear-gradient(155deg, ${p}22, ${s}14, ${bgHex})`;
          livePreviewCard.style.borderColor = `${p}55`;
        } else {
          livePreviewCard.style.borderColor = 'rgba(255,255,255,0.1)';
          livePreviewCard.style.boxShadow = '0 14px 36px rgba(0,0,0,0.4)';
        }
      }

      document.querySelectorAll('.color-swatch').forEach(btn => {
        btn.addEventListener('click', () => {
          colorPicker.value = btn.dataset.color;
          secondaryPicker.value = btn.dataset.secondary || btn.dataset.color;
          document.querySelectorAll('.color-swatch').forEach(x => x.classList.remove('active'));
          btn.classList.add('active');
          updateVisualPreview();
        });
      });

      colorPicker.addEventListener('input', updateVisualPreview);
      secondaryPicker.addEventListener('input', updateVisualPreview);
      bgThemeSelect.addEventListener('change', updateVisualPreview);
      cardStyleSelect.addEventListener('change', updateVisualPreview);
      updateVisualPreview();

      storeNameInput.addEventListener('input', () => {
        const val = storeNameInput.value.trim() || 'Sua Loja VIP';
        previewStoreName.textContent = val;
        previewIconLetter.textContent = val.charAt(0).toUpperCase();
      });

      storeSloganInput.addEventListener('input', () => {
        previewSlogan.textContent = storeSloganInput.value.trim() || 'Painel Oficial de Sub-Revendedores';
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
          img.src = URL.createObjectURL(file);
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
  <?php endif; ?>
</div>
