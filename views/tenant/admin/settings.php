<?php
$presets = ThemeStudio::colorPresets();
$bgThemes = ThemeStudio::bgThemes();
$cardStyles = ThemeStudio::cardStyles();
$fonts = ThemeStudio::fonts();
$radii = ThemeStudio::borderRadii();
$navLayouts = ThemeStudio::navLayouts();
$loginLayouts = ThemeStudio::loginLayouts();
?>
<div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; margin-bottom:18px;">
  <div>
    <h1 style="margin:0;">🎨 Estúdio White-Label & Customização da Loja</h1>
    <div style="color:var(--text-muted); font-size:13.5px;">Personalize cores, gradientes, estilo dos cards, fontes, layout da tela de login, mural de avisos e PIX.</div>
  </div>
  <a href="<?= View::e($base) ?>/login" target="_blank" class="btn-secondary btn-sm">Ver Tela de Login ao Vivo ↗</a>
</div>

<form method="POST" action="<?= View::e($base) ?>/admin/settings" enctype="multipart/form-data">
  <?= Csrf::field() ?>

  <div class="grid-2" style="align-items:start;">
    <div style="display:flex; flex-direction:column; gap:18px;">

      <!-- BLOCO 1: PALETA & TEMA VISUAL -->
      <div class="glass-card">
        <h3 style="margin-top:0;">1. Paleta de Cores, Fundo & Estilo Visual</h3>

        <div class="form-group">
          <label class="form-label">10 Temas Prontos (Clique para aplicar)</label>
          <div class="color-presets" style="margin-bottom:12px;">
            <?php foreach ($presets as $pr): ?>
              <button type="button" class="color-swatch"
                      onclick="setStudioColors('<?= View::e($pr['primary']) ?>', '<?= View::e($pr['secondary']) ?>')"
                      title="<?= View::e($pr['name']) ?>"
                      style="background: linear-gradient(135deg, <?= View::e($pr['primary']) ?>, <?= View::e($pr['secondary']) ?>);"></button>
            <?php endforeach; ?>
          </div>

          <div class="grid-2">
            <div>
              <label class="form-label">Cor Primária</label>
              <input type="color" name="primary_color" id="studioPrimary" value="<?= View::e($tenant['primary_color'] ?? '#f0283c') ?>" class="form-control" style="height:42px; padding:4px; cursor:pointer;">
            </div>
            <div>
              <label class="form-label">Cor Secundária (Gradiente)</label>
              <input type="color" name="secondary_color" id="studioSecondary" value="<?= View::e($tenant['secondary_color'] ?? ($tenant['primary_color'] ?? '#ff6b4a')) ?>" class="form-control" style="height:42px; padding:4px; cursor:pointer;">
            </div>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Tema de Fundo</label>
            <select name="bg_theme" class="form-control">
              <?php foreach ($bgThemes as $k => $info): ?>
                <option value="<?= View::e($k) ?>" <?= ($tenant['bg_theme'] ?? 'midnight') === $k ? 'selected' : '' ?>><?= View::e($info['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Estilo Visual dos Cards</label>
            <select name="card_style" class="form-control">
              <?php foreach ($cardStyles as $k => $label): ?>
                <option value="<?= View::e($k) ?>" <?= ($tenant['card_style'] ?? 'glass') === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Tipografia Google Fonts</label>
            <select name="font_family" class="form-control">
              <?php foreach ($fonts as $k => $info): ?>
                <option value="<?= View::e($k) ?>" <?= ($tenant['font_family'] ?? 'Inter') === $k ? 'selected' : '' ?>><?= View::e($info['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Formato dos Cantos (Bordas)</label>
            <select name="border_radius" class="form-control">
              <?php foreach ($radii as $k => $info): ?>
                <option value="<?= View::e($k) ?>" <?= ($tenant['border_radius'] ?? 'rounded') === $k ? 'selected' : '' ?>><?= View::e($info['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Layout de Navegação do Painel</label>
            <select name="nav_layout" class="form-control">
              <?php foreach ($navLayouts as $k => $label): ?>
                <option value="<?= View::e($k) ?>" <?= ($tenant['nav_layout'] ?? 'sidebar') === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Layout da Tela de Login</label>
            <select name="login_layout" class="form-control">
              <?php foreach ($loginLayouts as $k => $label): ?>
                <option value="<?= View::e($k) ?>" <?= ($tenant['login_layout'] ?? 'centered') === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <!-- BLOCO 2: IMAGENS & MARCA -->
      <div class="glass-card">
        <h3 style="margin-top:0;">2. Marca, Textos & Imagens (Salvos no Banco)</h3>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Nome da Loja</label>
            <input type="text" name="store_name" class="form-control" required value="<?= View::e($tenant['store_name']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Slogan / Subtítulo</label>
            <input type="text" name="store_slogan" class="form-control" value="<?= View::e($tenant['store_slogan'] ?? '') ?>" placeholder="Ex: O melhor painel VIP do Brasil">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Mensagem de Boas-vindas na Tela de Login (opcional)</label>
          <textarea name="welcome_message" rows="2" class="form-control" placeholder="Ex: Keys 100% automáticas 24h por dia. Faça login ou crie sua conta!"><?= View::e($tenant['welcome_message'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Texto de Rodapé Personalizado (opcional)</label>
          <input type="text" name="footer_text" class="form-control" value="<?= View::e($tenant['footer_text'] ?? '') ?>" placeholder="Ex: © 2026 Minha Loja VIP — Todos os direitos reservados">
        </div>

        <div class="grid-3">
          <div class="form-group">
            <label class="form-label">Ícone / Logo (2MB)</label>
            <input type="file" name="icon" accept="image/png,image/jpeg,image/webp" class="form-control">
            <?php if (!empty($tenant['icon_path'])): ?>
              <label style="font-size:12px; color:var(--text-muted); display:flex; align-items:center; gap:6px; margin-top:6px;">
                <input type="checkbox" name="remove_icon" value="1"> Remover logo atual
              </label>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label class="form-label">Banner do Topo (4MB)</label>
            <input type="file" name="banner" accept="image/png,image/jpeg,image/webp" class="form-control">
            <?php if (!empty($tenant['banner_path'])): ?>
              <label style="font-size:12px; color:var(--text-muted); display:flex; align-items:center; gap:6px; margin-top:6px;">
                <input type="checkbox" name="remove_banner" value="1"> Remover banner atual
              </label>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label class="form-label">Fundo do Login Split/Floating</label>
            <input type="file" name="login_bg" accept="image/png,image/jpeg,image/webp" class="form-control">
            <?php if (!empty($tenant['login_bg_path'])): ?>
              <label style="font-size:12px; color:var(--text-muted); display:flex; align-items:center; gap:6px; margin-top:6px;">
                <input type="checkbox" name="remove_login_bg" value="1"> Remover fundo atual
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div style="display:flex; flex-direction:column; gap:18px;">
      <!-- BLOCO 3: MURAL DE AVISOS & SUPORTE -->
      <div class="glass-card">
        <h3 style="margin-top:0;">3. Mural de Aviso & Canais de Atendimento</h3>

        <div class="grid-2">
          <div class="form-group" style="grid-column: span 2;">
            <label class="form-label">Aviso Fixado no Topo do Painel dos Sub-Revendedores</label>
            <textarea name="announcement_text" rows="2" class="form-control" placeholder="Ex: 🔥 Promoção hoje: Recarregue 50 créditos e ganhe +10 bônus!"><?= View::e($tenant['announcement_text'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Cor do Aviso</label>
            <select name="announcement_type" class="form-control">
              <option value="info" <?= ($tenant['announcement_type'] ?? 'info') === 'info' ? 'selected' : '' ?>>Destaque na Cor da Loja</option>
              <option value="success" <?= ($tenant['announcement_type'] ?? '') === 'success' ? 'selected' : '' ?>>Verde (Novidade / Online)</option>
              <option value="warning" <?= ($tenant['announcement_type'] ?? '') === 'warning' ? 'selected' : '' ?>>Amarelo (Aviso / Atenção)</option>
            </select>
          </div>
        </div>

        <div class="grid-3">
          <div class="form-group">
            <label class="form-label">Link WhatsApp</label>
            <input type="url" name="support_whatsapp" class="form-control" value="<?= View::e($tenant['support_whatsapp'] ?? '') ?>" placeholder="https://wa.me/55...">
          </div>
          <div class="form-group">
            <label class="form-label">Link Telegram</label>
            <input type="url" name="support_telegram" class="form-control" value="<?= View::e($tenant['support_telegram'] ?? '') ?>" placeholder="https://t.me/...">
          </div>
          <div class="form-group">
            <label class="form-label">Link Discord</label>
            <input type="url" name="support_discord" class="form-control" value="<?= View::e($tenant['support_discord'] ?? '') ?>" placeholder="https://discord.gg/...">
          </div>
        </div>
      </div>

      <!-- BLOCO 4: RECARGA PIX PARA SUB-REVENDEDORES -->
      <div class="glass-card">
        <h3 style="margin-top:0;">4. Dados de Recarga PIX (Exibido para Sub-Revendedores)</h3>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Sua Chave PIX (CPF, E-mail, Telefone ou Aleatória)</label>
            <input type="text" name="pix_key" class="form-control mono" value="<?= View::e($tenant['pix_key'] ?? '') ?>" placeholder="Ex: pix@sualoja.com">
          </div>
          <div class="form-group">
            <label class="form-label">Nome do Recebedor / Titular</label>
            <input type="text" name="pix_holder_name" class="form-control" value="<?= View::e($tenant['pix_holder_name'] ?? '') ?>" placeholder="Nome que aparece no banco">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Tabela de Pacotes / Instruções de Recarga</label>
          <textarea name="recharge_instructions" rows="3" class="form-control" placeholder="Ex: 1 Crédito = R$ 1,00 | Pacote 50 Créditos = R$ 45,00. Faça o PIX e envie o comprovante no WhatsApp informando seu usuário!"><?= View::e($tenant['recharge_instructions'] ?? '') ?></textarea>
        </div>
      </div>

      <!-- BLOCO 5: ACESSO & DOMÍNIO PRÓPRIO -->
      <div class="glass-card">
        <h3 style="margin-top:0;">5. Autocadastro & Domínio Personalizado</h3>
        <div class="form-group">
          <label class="form-label">Domínio Próprio via CNAME (opcional)</label>
          <input type="text" name="custom_domain" class="form-control mono" value="<?= View::e($tenant['custom_domain'] ?? '') ?>" placeholder="ex: painel.seudominio.com">
        </div>

        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
          <input type="checkbox" id="allowSelfReg" name="allow_self_register" value="1" <?= !empty($tenant['allow_self_register']) ? 'checked' : '' ?> style="width:18px; height:18px;">
          <label for="allowSelfReg" style="font-size:14px; cursor:pointer;">Permitir autocadastro de novos sub-revendedores em <span class="mono"><?= View::e($base) ?>/register</span></label>
        </div>

        <button type="submit" class="btn-primary" style="width:100%;">Salvar Todo o Design e Configurações</button>
      </div>
    </div>
  </div>
</form>

<script>
function setStudioColors(primary, secondary) {
  document.getElementById('studioPrimary').value = primary;
  document.getElementById('studioSecondary').value = secondary;
  document.documentElement.style.setProperty('--primary', primary);
  document.documentElement.style.setProperty('--secondary', secondary);
}
</script>
