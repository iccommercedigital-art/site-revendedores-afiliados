-- KeyPanel SaaS Multi-Tenant (PostgreSQL)
-- Schema completo v2 com Super Admin Global, Customização White-Label Avançada, Sessões e Mídia no Banco

CREATE TABLE IF NOT EXISTS platform_admins (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS platform_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS tenants (
    id BIGSERIAL PRIMARY KEY,
    owner_name VARCHAR(120) NOT NULL,
    owner_email VARCHAR(190) NOT NULL UNIQUE,
    owner_password_hash VARCHAR(255) NOT NULL,
    store_name VARCHAR(120) NOT NULL,
    slug VARCHAR(30) NOT NULL UNIQUE,
    custom_domain VARCHAR(255) UNIQUE NULL,
    primary_color VARCHAR(7) NOT NULL DEFAULT '#f0283c',
    secondary_color VARCHAR(7) NOT NULL DEFAULT '#ff6b4a',
    bg_theme VARCHAR(30) NOT NULL DEFAULT 'midnight',
    card_style VARCHAR(30) NOT NULL DEFAULT 'glass',
    font_family VARCHAR(40) NOT NULL DEFAULT 'Inter',
    border_radius VARCHAR(20) NOT NULL DEFAULT 'rounded',
    nav_layout VARCHAR(20) NOT NULL DEFAULT 'sidebar',
    login_layout VARCHAR(20) NOT NULL DEFAULT 'centered',
    icon_path VARCHAR(255) NULL,
    banner_path VARCHAR(255) NULL,
    login_bg_path VARCHAR(255) NULL,
    store_slogan VARCHAR(160) NULL,
    welcome_message TEXT NULL,
    footer_text VARCHAR(180) NULL,
    announcement_text TEXT NULL,
    announcement_type VARCHAR(20) NOT NULL DEFAULT 'info',
    support_whatsapp VARCHAR(255) NULL,
    support_telegram VARCHAR(255) NULL,
    support_discord VARCHAR(255) NULL,
    pix_key VARCHAR(180) NULL,
    pix_holder_name VARCHAR(120) NULL,
    recharge_instructions TEXT NULL,
    suspended_reason VARCHAR(255) NULL,
    api_token_enc TEXT NULL,
    api_token_last4 VARCHAR(8) NULL,
    api_status VARCHAR(20) NOT NULL DEFAULT 'unconfigured',
    default_prefix VARCHAR(20) NULL,
    default_panel_name VARCHAR(80) NULL,
    max_resets_per_key INTEGER NOT NULL DEFAULT 2,
    allow_self_register BOOLEAN NOT NULL DEFAULT TRUE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Migração incremental segura para bancos já existentes (v1 -> v2)
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS secondary_color VARCHAR(7) NOT NULL DEFAULT '#ff6b4a';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS bg_theme VARCHAR(30) NOT NULL DEFAULT 'midnight';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS card_style VARCHAR(30) NOT NULL DEFAULT 'glass';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS font_family VARCHAR(40) NOT NULL DEFAULT 'Inter';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS border_radius VARCHAR(20) NOT NULL DEFAULT 'rounded';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS nav_layout VARCHAR(20) NOT NULL DEFAULT 'sidebar';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS login_layout VARCHAR(20) NOT NULL DEFAULT 'centered';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS login_bg_path VARCHAR(255) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS store_slogan VARCHAR(160) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS welcome_message TEXT NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS footer_text VARCHAR(180) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS announcement_text TEXT NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS announcement_type VARCHAR(20) NOT NULL DEFAULT 'info';
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS support_whatsapp VARCHAR(255) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS support_telegram VARCHAR(255) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS support_discord VARCHAR(255) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS pix_key VARCHAR(180) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS pix_holder_name VARCHAR(120) NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS recharge_instructions TEXT NULL;
ALTER TABLE tenants ADD COLUMN IF NOT EXISTS suspended_reason VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS store_links (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    title VARCHAR(120) NOT NULL,
    category VARCHAR(40) NOT NULL DEFAULT 'apk',
    url TEXT NOT NULL,
    description VARCHAR(255) NULL,
    badge_text VARCHAR(40) NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_store_links_tenant ON store_links(tenant_id, sort_order ASC, id DESC);

CREATE TABLE IF NOT EXISTS sub_resellers (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    username VARCHAR(60) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    credits NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    is_banned BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_sub_resellers_tenant_username UNIQUE (tenant_id, username)
);

CREATE INDEX IF NOT EXISTS idx_sub_resellers_tenant ON sub_resellers(tenant_id);

CREATE TABLE IF NOT EXISTS product_prices (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    app_id INTEGER NOT NULL,
    plan_key VARCHAR(30) NOT NULL,
    label VARCHAR(80) NOT NULL,
    credit_cost NUMERIC(12, 2) NOT NULL DEFAULT 1.00,
    is_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_product_prices_tenant_app_plan UNIQUE (tenant_id, app_id, plan_key)
);

CREATE INDEX IF NOT EXISTS idx_product_prices_tenant ON product_prices(tenant_id);

CREATE TABLE IF NOT EXISTS keys (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    sub_reseller_id BIGINT NOT NULL REFERENCES sub_resellers(id) ON DELETE CASCADE,
    user_key VARCHAR(120) NOT NULL,
    app_id INTEGER NOT NULL,
    duration_label VARCHAR(60) NOT NULL,
    prefix_used VARCHAR(20) NULL,
    panel_name_used VARCHAR(80) NULL,
    reset_count INTEGER NOT NULL DEFAULT 0,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    expires_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_keys_tenant_reseller ON keys(tenant_id, sub_reseller_id);
CREATE INDEX IF NOT EXISTS idx_keys_tenant_key ON keys(tenant_id, user_key);

CREATE TABLE IF NOT EXISTS credit_transactions (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    sub_reseller_id BIGINT NOT NULL REFERENCES sub_resellers(id) ON DELETE CASCADE,
    amount NUMERIC(12, 2) NOT NULL,
    type VARCHAR(30) NOT NULL,
    note TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_credit_tx_tenant_reseller ON credit_transactions(tenant_id, sub_reseller_id);

CREATE TABLE IF NOT EXISTS logs (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    actor_type VARCHAR(30) NOT NULL,
    actor_id BIGINT NULL,
    action VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_logs_tenant_created ON logs(tenant_id, created_at DESC);

CREATE TABLE IF NOT EXISTS app_sessions (
    id VARCHAR(128) PRIMARY KEY,
    data TEXT NOT NULL,
    expires_at BIGINT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_app_sessions_expires ON app_sessions(expires_at);

CREATE TABLE IF NOT EXISTS media_files (
    id VARCHAR(32) PRIMARY KEY,
    mime_type VARCHAR(50) NOT NULL,
    data BYTEA NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
