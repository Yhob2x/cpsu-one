# 13 – Deployment Guide

## Purpose

Explains how to deploy, update, back up and roll back CPSU ONE on a Linux VPS.

## Scope

Covers server requirements, packages, PHP, MySQL, Nginx, PHP-FPM, TLS, environment configuration, migrations, queue, scheduler, permissions, backup, deployment, rollback and troubleshooting.

**The Linux distribution has not been confirmed.** Commands are given for Debian/Ubuntu (`apt`) and RHEL-family systems (`dnf`) where they differ. Adjust package names to the chosen distribution.

**This procedure has not yet been executed on a real server.** Validate it on a staging VPS first.

## Requirements served

Phase 6 deployment items (doc 15) and NFR-04 (secrets).

## Target architecture

```mermaid
flowchart TD
    I[Internet] -->|HTTPS 443| NG["Nginx<br/>TLS, static files, root = current/public"]
    NG -->|FastCGI| FPM[PHP 8.3-FPM]
    FPM --> APP["Laravel app<br/>/var/www/cpsu-one/current"]
    APP --> DB[(MySQL 8 / MariaDB<br/>cpsu_one)]
    SUP[Supervisor] --> QW["queue:work"] --> APP
    CRON["cron: schedule:run every minute"] --> APP
    APP --> MAIL["Mail relay (pending)"]
```

## Deployment flow

```mermaid
flowchart LR
    G["git: tagged release"] --> R["releases/<timestamp>"]
    R --> C["composer install --no-dev"]
    C --> B["npm ci && npm run build"]
    B --> L["link shared/.env and shared/storage"]
    L --> M["php artisan migrate --force"]
    M --> O["config, route, view cache"]
    O --> S["switch current symlink"]
    S --> F["reload php-fpm, queue:restart"]
    F --> V{smoke test OK?}
    V -- no --> RB["point current back to previous release"]
```

## 1. Server requirements (initial sizing; confirm against expected load)

- 2 vCPU, 4 GB RAM, 40 GB SSD. Sizing is pending: the number of employees and the peak concurrency are not known.
- A public DNS name (for example `one.<university-domain>`, to be confirmed) and outbound SMTP to the university's mail relay.

## 2. Packages

| Purpose         | Debian/Ubuntu                                                             | RHEL family                                          |
| --------------- | ------------------------------------------------------------------------- | ---------------------------------------------------- |
| Web server      | `nginx`                                                                   | `nginx`                                              |
| PHP 8.3 + FPM   | `php8.3-fpm php8.3-cli` (from the distribution or the ondrej/php PPA)     | `php php-fpm` from AppStream or Remi `php:remi-8.3`  |
| PHP extensions  | `php8.3-{mysql,mbstring,xml,curl,zip,bcmath,intl,gd}`                     | `php-{mysqlnd,mbstring,xml,curl,zip,bcmath,intl,gd}` |
| Database        | `mysql-server` or `mariadb-server`                                        | `mysql-server` or `mariadb-server`                   |
| Process manager | `supervisor`                                                              | `supervisor` (EPEL)                                  |
| Tools           | `git unzip curl`                                                          | `git unzip curl`                                     |
| TLS             | `certbot python3-certbot-nginx` (or the university's certificate process) | same (EPEL)                                          |

**Required PHP extensions:** ctype, curl, dom, fileinfo, filter, gd (icons), hash, intl, mbstring, openssl, pcre, pdo_mysql, session, tokenizer, xml, zip, bcmath.

**Composer 2:** install from getcomposer.org with signature verification.

**Node.js:** 22 LTS or newer, at build time only. It is not needed at runtime if assets are built in CI and copied.

## 3. MySQL

```sql
CREATE DATABASE cpsu_one CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cpsu_one'@'127.0.0.1' IDENTIFIED BY '<strong generated password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON cpsu_one.* TO 'cpsu_one'@'127.0.0.1';
FLUSH PRIVILEGES;
```

- Bind MySQL to `127.0.0.1`.
- Never use `root` from the application.
- Run `mysql_secure_installation`.

## 4. Directory layout and permissions

```text
/var/www/cpsu-one/
├── current -> releases/20261210T0900
├── releases/
└── shared/
    ├── .env              (owner: deploy, group: www-data, mode 640)
    └── storage/          (group www-data writable: 2775)
```

- The application files are owned by a `deploy` user. The PHP-FPM user (`www-data` or `nginx`) needs write access only to `storage/` and `bootstrap/cache/`.
- `chmod -R g+w shared/storage releases/*/bootstrap/cache`.

## 5. Nginx (only `public/` is web-accessible)

```nginx
server {
    listen 443 ssl http2;
    server_name one.example.invalid;          # replace with the confirmed hostname
    root /var/www/cpsu-one/current/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/one.example.invalid/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/one.example.invalid/privkey.pem;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Strict-Transport-Security "max-age=31536000" always;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location = /sw.js { add_header Cache-Control "no-cache"; try_files $uri =404; }
    location /build/ { expires 1y; add_header Cache-Control "public, immutable"; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # path differs per distribution
    }

    location ~ /\.(?!well-known) { deny all; }
}
server { listen 80; server_name one.example.invalid; return 301 https://$host$request_uri; }
```

`sw.js` must not be cached long, or employees keep an old service worker.

## 6. PHP-FPM

In the pool configuration (`www.conf`):

- `user`/`group` = the web user
- `pm = dynamic`
- `pm.max_children` sized to RAM (about 40 MB per worker)
- `php_admin_value[expose_php] = Off`

In `php.ini` for production:

- `opcache.enable=1`
- `opcache.validate_timestamps=0` (then reload FPM on every deploy)
- `display_errors=Off`

## 7. TLS

Use certbot (`certbot --nginx -d <host>`) or the university's certificate authority. HTTPS is mandatory: service workers and secure cookies require it.

## 8. Environment (`shared/.env`)

Start from `.env.example`, then set:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<host>`
- `APP_KEY` (`php artisan key:generate --show`)
- the `DB_*` values from step 3
- `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`
- `LOG_LEVEL=warning`
- `MAIL_*` for the university relay
- `CPSU_EMAIL_DOMAIN` once confirmed, and `CPSU_LOCAL_LOGIN=true`.
- `MICROSOFT_TENANT_ID`, `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET` for Messages (Teams chat), below. Leave them empty to keep Messages off.

### Messages (Microsoft Teams chat)

Done once by the CPSU Microsoft 365 administrator in the Microsoft Entra admin center. It costs nothing.

1. **App registrations > New registration**: name `CPSU ONE`, _Accounts in this organizational directory only_ (single tenant), redirect URI type **Web**: `https://<host>/chat/connect/callback`.
2. **API permissions > Add > Microsoft Graph > Delegated**: `User.Read`, `User.ReadBasic.All` (colleagues' profile photos), `Chat.ReadWrite`, `Files.ReadWrite` (file attachments, kept in the sender's OneDrive like Teams does), `offline_access`. Choose **Grant admin consent for CPSU** so employees are not asked one by one.
3. **Certificates & secrets > New client secret**. Put its _Value_ in `MICROSOFT_CLIENT_SECRET`, the _Application (client) ID_ in `MICROSOFT_CLIENT_ID` and the _Directory (tenant) ID_ in `MICROSOFT_TENANT_ID`. Note the secret's expiry date: Messages stops connecting when it expires.

Each employee then opens **Messages** and selects **Connect Microsoft Teams** once. CPSU ONE only uses Graph endpoints that are not billed (its own chats and messages); new messages appear within about 10 seconds because the page checks for them instead of using paid change notifications.

## 9. First deployment

```bash
cd /var/www/cpsu-one/releases && git clone --depth 1 --branch <tag> <repo-url> 20261210T0900
cd 20261210T0900
ln -s ../../shared/.env .env && rm -rf storage && ln -s ../../shared/storage storage
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force   # roles & permissions only
php artisan cpsu:bible-import    # daily verse text from database/data (local file, no network; safe to re-run)
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
ln -sfn /var/www/cpsu-one/releases/20261210T0900 /var/www/cpsu-one/current
sudo systemctl reload php8.3-fpm   # service name differs per distribution
```

Then create the first super administrator with tinker:

```bash
php artisan tinker
>>> $u = App\Models\User::create(['name' => '…', 'email' => '…', 'password' => Str::password(32)]);
>>> $u->markEmailAsVerified(); $u->roles()->attach(App\Models\Role::where('slug','super-admin')->value('id'));
>>> Password::sendResetLink(['email' => $u->email]);
```

Never run the `DevelopmentSeeder` in production.

## 10. Queue worker and scheduler

- **Queue:** `QUEUE_CONNECTION=database`. Supervisor program:
    ```ini
    [program:cpsu-one-queue]
    command=php /var/www/cpsu-one/current/artisan queue:work --sleep=3 --tries=3 --max-time=3600
    user=www-data
    autostart=true
    autorestart=true
    stopwaitsecs=3600
    ```
- **Scheduler:** add `* * * * * www-data cd /var/www/cpsu-one/current && php artisan schedule:run >> /dev/null 2>&1` to `/etc/cron.d/cpsu-one`. It runs `hris:sync` hourly, which deactivates employees suspended in HRIS; without this cron they keep password and passkey sign-in.

## 11. Updates

Repeat step 9 in a new release folder, skipping the seeding and the super-administrator creation, then run `php artisan queue:restart`. `cpsu:bible-import` is needed only once (or when `database/data/bible-kjv.json.gz` changes); running it again does no harm.

## 12. Backup

- **Database:** `mysqldump --single-transaction --routines cpsu_one | gzip > /backup/cpsu_one-$(date +%F).sql.gz`, nightly. Keep copies off the server, encrypted.
- **Files:** `shared/.env` (store separately and securely) and `shared/storage/app`.
- **Test a restore** into a scratch database at least monthly.
- The retention period is pending (doc 12).

## 13. Rollback

1. Code: `ln -sfn releases/<previous> current`, then reload PHP-FPM and run `queue:restart`.
2. Database (only if the release added migrations): `php artisan migrate:rollback --step=<n>`, run from the **new** release before switching back. Or restore the pre-deploy dump if a migration is not safely reversible.
3. Always take a database dump immediately before `migrate --force`.

## 14. Troubleshooting

| Symptom                                       | Check                                                                                                    |
| --------------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| 500 error, blank page                         | `storage/logs/laravel.log`; permissions on `storage/` and `bootstrap/cache/`; `php artisan config:clear` |
| "Vite manifest not found"                     | `npm run build` did not run, or `public/build` is missing                                                |
| Changes to `.env` ignored                     | `php artisan config:cache` again                                                                         |
| Employees not receiving setup or reset emails | `MAIL_*` settings, relay allow-list, queue worker running                                                |
| Old UI after deploy                           | `sw.js` served with long cache headers, or opcache not reloaded                                          |
| Login loops back to login                     | `APP_URL` or HTTPS mismatch, `SESSION_SECURE_COOKIE` on plain HTTP, or the account is inactive           |
| 419 Page Expired                              | Session expired, or the session cookie domain is wrong (`SESSION_DOMAIN`)                                |

## Dependencies

A VPS, DNS, TLS, the university mail relay and the deploy user's SSH access.

## Pending decisions

- The Linux distribution and hosting provider.
- The hostname.
- The mail relay.
- The backup destination and retention period.
- Who has server access.
- The monitoring and alerting tool.
