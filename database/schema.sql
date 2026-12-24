-- KeyPanel SaaS Multi-Tenant (PostgreSQL)
-- Schema completo com isolamento estrito por tenant_id

CREATE TABLE IF NOT EXISTS tenants (
    id BIGSERIAL PRIMARY KEY,
    owner_name VARCHAR(120) NOT NULL,
    owner_email VARCHAR(190) NOT NULL UNIQUE,
    owner_password_hash VARCHAR(255) NOT NULL,
    store_name VARCHAR(120) NOT NULL,
    slug VARCHAR(30) NOT NULL UNIQUE,
    custom_domain VARCHAR(255) UNIQUE NULL,
    primary_color VARCHAR(7) NOT NULL DEFAULT '#f0283c',
    icon_path VARCHAR(255) NULL,
    banner_path VARCHAR(255) NULL,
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
