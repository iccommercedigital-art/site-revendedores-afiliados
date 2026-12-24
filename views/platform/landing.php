<?php
$p = $settings ?? [];
?>
<section class="glass-card" style="padding: 48px 34px; text-align: center; margin-bottom: 28px; background: linear-gradient(155deg, rgba(var(--primary-rgb), 0.14) 0%, rgba(255,255,255,0.03) 60%);">
  <?php if (!empty($p['hero_badge'])): ?>
    <span class="badge badge-primary" style="margin-bottom: 14px;"><?= View::e($p['hero_badge']) ?></span>
  <?php endif; ?>
  <h1 style="font-size: clamp(28px, 4.2vw, 46px); margin: 0 0 16px; line-height: 1.13; max-width: 820px; margin-left:auto; margin-right:auto;">
    <?= View::e($p['hero_title'] ?? 'Crie seu próprio painel de revenda de keys em minutos') ?>
  </h1>
  <p style="max-width: 700px; margin: 0 auto 28px; color: var(--text-muted); font-size: 16px;">
    <?= View::e($p['hero_subtitle'] ?? '') ?>
  </p>
  <div style="display:flex; flex-wrap:wrap; gap:12px; justify-content:center;">
    <?php if (($p['allow_public_store_register'] ?? '1') === '1'): ?>
      <a href="/register" class="btn-primary">Criar Minha Loja White-Label</a>
    <?php endif; ?>
    <a href="/owner-login" class="btn-secondary">Entrar como Dono de Loja</a>
  </div>
</section>

<div class="grid-3" style="margin-bottom: 22px;">
  <div class="glass-card">
    <span class="badge badge-primary" style="margin-bottom:10px;">Estúdio de Design</span>
    <h3 style="margin:0 0 8px;">Identidade 100% Única</h3>
    <p style="color:var(--text-muted); margin:0; font-size:14px;">
      Escolha entre 4 estilos de cards (Glass, Cyber Neon, Minimal, Aurora), 5 temas de fundo, 5 fontes Google, menu lateral ou superior e 3 layouts de tela de login.
    </p>
  </div>
  <div class="glass-card">
    <span class="badge badge-success" style="margin-bottom:10px;">Operação Completa</span>
    <h3 style="margin:0 0 8px;">PIX, Suporte & Downloads</h3>
    <p style="color:var(--text-muted); margin:0; font-size:14px;">
      Configure sua própria chave PIX para recarga de sub-revendedores, mural de avisos, botões de WhatsApp/Telegram/Discord e central de download de APKs e tutoriais.
    </p>
  </div>
  <div class="glass-card">
    <span class="badge badge-warning" style="margin-bottom:10px;">Segurança Máxima</span>
    <h3 style="margin:0 0 8px;">AES-256-GCM & Transações Atômicas</h3>
    <p style="color:var(--text-muted); margin:0; font-size:14px;">
      API Token criptografado no PostgreSQL, geração atômica com trava de saldo, reset de HWID configurável e suporte pronto para domínio próprio via CNAME.
    </p>
  </div>
</div>
