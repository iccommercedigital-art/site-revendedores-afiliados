# KeyPanel SaaS — Plataforma Multi-Tenant White-Label de Revenda de Keys

Plataforma web SaaS Multi-Tenant em **PHP 8.3+ & PostgreSQL**, pronta para produção, onde qualquer revendedor cria seu próprio painel white-label em minutos (nome da loja, cor primária dinâmica, ícone, banner e API Token criptografado com **AES-256-GCM** conectado a `https://geradorproxy.online`).

## Requisitos
- PHP 8.2+ (extensões: `pdo_pgsql`, `curl`, `openssl`, `fileinfo`)
- PostgreSQL 14+
- Apache (`mod_rewrite`) ou Nginx

## Instalação Rápida

1. **Configure o `.env`:**
   ```bash
   cp .env.example .env
   ```
   Gere uma chave AES-256-GCM de 32 bytes (64 chars hex) para `TOKEN_ENC_KEY`:
   ```bash
   php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
   ```
   Preencha `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` e `TOKEN_ENC_KEY` no `.env`.

2. **Crie o banco PostgreSQL e execute a migração:**
   ```bash
   createdb keypanel_saas
   php database/migrate.php
   ```

3. **Ambiente Local (desenvolvimento):**
   ```bash
   php -S localhost:8000 -t public server.php
   ```
   Acesse `http://localhost:8000`.

## Deploy em Produção

### DocumentRoot
Aponte o `DocumentRoot` (Apache) ou `root` (Nginx) **exclusivamente** para a pasta `public/`.

### Exemplo Nginx
```nginx
server {
    listen 80;
    server_name meusite.com *.meusite.com;
    root /var/www/keypanel/public;
    index index.php;

    location /uploads/ {
        location ~ \.php$ { deny all; }
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

### Domínio Personalizado via CNAME
1. O dono da loja configura o domínio (ex: `painel.sualoja.com`) em **Identidade Visual -> Domínio Personalizado** e cria um registro DNS `CNAME` apontando para o domínio principal da plataforma.
2. O `TenantResolver` verifica `$_SERVER['HTTP_HOST']` contra `tenants.custom_domain` automaticamente antes de resolver por `/p/{slug}`.

## Segurança Implementada
- **Isolamento estrito:** Todas as tabelas possuem `tenant_id` obrigatório e a sessão separa `tenant_admin` e `sub_reseller` por `tenant_id`.
- **Criptografia:** API Tokens são criptografados com **AES-256-GCM** (`Crypto.php`) e nunca retornam em texto puro para o frontend.
- **Transações Atômicas:** Geração de keys usa `SELECT ... FOR UPDATE` e só debita créditos se `CreateKeyAPI.php` retornar `status === "success"`.
- **CSRF, XSS & Uploads:** Tokens CSRF em todos os POSTs, escape HTML via `View::e()`, validação real de imagens (`getimagesize` + `finfo`) e bloqueio de execução PHP em `public/uploads/.htaccess`.
