# TravelHub Cambodia - Hosting and Deployment Guide

This guide takes the Laravel 12 TravelHub application from a local checkout to a live HTTPS site with every assignment feature working:

1. Laravel authentication (register, login, email verification, password reset, profile, admin users)
2. Google Authenticator two-factor authentication with QR code and recovery codes
3. Real-time chat over WebSockets with Laravel Reverb
4. Localization in English, Khmer, French and Chinese (including Khmer fonts and the `App\Support\Khmer` helper)
5. Free weather (OpenWeatherMap), currency conversion (open.er-api.com) and fuel price trends
6. Places with photo uploads, address/Plus Code auto-geocoding, favorites, profile photos and dashboard widgets
7. Admin Control Center (`/admin`) and Message Moderation (`/admin/messages`) with full superuser permissions
8. Motorbike/car fuel estimates, live notification bell with read-clearing, and phone-responsive layouts

A VPS (Ubuntu + Nginx + PHP-FPM + MySQL + Supervisor) is the recommended target because Reverb needs a long-running process. Shared cPanel hosting also works, with a limitation explained in section 5.

---

## 1. Requirements

| Component | Requirement |
| --- | --- |
| PHP | 8.2 or newer (8.2 / 8.3 recommended), `memory_limit` 256M+ |
| PHP extensions | `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `xmlwriter`; `intl` and `zip` recommended |
| Composer | 2.x |
| Node.js | 20.19+ or 22.12+ (required by Vite 7), npm included. Only needed to build front-end assets |
| Database | MySQL 8 or MariaDB 10.6+ with `utf8mb4` / `utf8mb4_unicode_ci` (the Laravel default) |
| Web server | Nginx (sample in `deploy/nginx.conf.example`) or Apache/LiteSpeed with `mod_rewrite` |
| Process control | Supervisor or systemd for Reverb (and optionally the queue worker) |
| Network | Outbound HTTPS for OpenWeatherMap, open.er-api.com, OpenStreetMap Nominatim geocoding, SMTP and package installs. Visitors' browsers load Bootstrap, Bootstrap Icons, Google Fonts and Chart.js from public CDNs |
| TLS | HTTPS certificate (Let's Encrypt / Certbot or host AutoSSL) |

> The 2FA QR code is rendered as inline SVG by `bacon/bacon-qr-code` using PHP's `xmlwriter` extension; `gd` is not required. Confirm on the server with `php -m | grep -i xmlwriter` and `composer check-platform-reqs`.

### Non-negotiable rules

- **The web server document root must be the `public/` folder.** Never expose the project root: `.env`, `storage/`, `vendor/`, `database/` and logs must stay outside the web root.
- **Never run `php artisan migrate:fresh`, `migrate:reset` or `db:wipe` on the live database.** Existing users, provinces and the 3,000 fuel price rows must be preserved. Use only `php artisan migrate --force` (after taking a backup).
- **Never commit the real `.env` or paste its secrets into Git, screenshots or chat.**
- **Keep the production `APP_KEY` stable.** 2FA secrets and recovery codes are encrypted with it; changing `APP_KEY` locks every enrolled user out of their authenticator setup.
- **Vite variables are baked into the JavaScript at build time.** Set the production `VITE_REVERB_*` values before `npm run build`, or rebuild after changing them. Changing them in `.env` alone does nothing until a rebuild.
- After editing `.env` on the server, rebuild caches: `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
- Run `php artisan travelhub:preflight` on the server after configuring `.env`, building assets and running migrations. It checks environment/security settings, PHP extensions, database tables, writable storage, the storage link, built Vite assets (including whether the Reverb key and WebSocket host were baked in correctly), mail and Reverb credentials. Fix every `FAIL` before opening the site.

---

## 2. Production `.env`

Start from the production template `deploy/env.production.example` (copy it to `.env` in the project root) and replace the placeholders. The effective values are:

```dotenv
APP_NAME="TravelHub Cambodia"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://travelhub.example.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

# Behind Cloudflare / a load balancer / a reverse proxy, set * only when PHP
# is not directly reachable, or list the proxy IPs: TRUSTED_PROXIES=10.0.0.1
TRUSTED_PROXIES=

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=travelhub
DB_USERNAME=travelhub
DB_PASSWORD=use-a-long-random-password

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

BROADCAST_CONNECTION=reverb

# Mail - Gmail SMTP with an App Password (see section 6)
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=your-gmail-address@gmail.com
MAIL_PASSWORD=your-16-character-google-app-password
MAIL_FROM_ADDRESS="your-gmail-address@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"

# Laravel Reverb - internal address used by PHP on the same server
REVERB_APP_ID=generate-a-number
REVERB_APP_KEY=generate-a-random-key
REVERB_APP_SECRET=generate-a-random-secret
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

# Vite build-time values - public browser WebSocket endpoint
VITE_APP_NAME="${APP_NAME}"
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="travelhub.example.com"
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https

# Free OpenWeatherMap key: https://home.openweathermap.org/api_keys
OPENWEATHER_KEY=your-openweather-api-key

# Fuel estimates in litres per 100 km (defaults: 2.5 motorbike / 6.5 car)
TRAVEL_MOTORBIKE_FUEL_L_PER_100KM=2.5
TRAVEL_CAR_FUEL_L_PER_100KM=6.5

# OpenStreetMap Nominatim User-Agent (must include real contact info)
GEOCODING_USER_AGENT="TravelHub Cambodia (admin@travelhub.example.com)"

# Only used when `php artisan db:seed` creates the demo accounts on a NEW database
DEMO_ADMIN_PASSWORD=set-a-strong-password-before-seeding
DEMO_LOCAL_PASSWORD=set-a-strong-password-before-seeding
DEMO_TRAVELER_PASSWORD=set-a-strong-password-before-seeding
```

Generate the Reverb credentials once on the server (any random values work as long as the app and the Reverb daemon read the same `.env`):

```bash
php -r "echo random_int(100000, 999999), PHP_EOL;"
openssl rand -hex 16   # REVERB_APP_KEY
openssl rand -hex 16   # REVERB_APP_SECRET
```

Notes:

- `REVERB_HOST`, `REVERB_PORT` and `REVERB_SCHEME` are the **internal** address PHP uses to post events to Reverb. With Nginx on the same server, keep `127.0.0.1:8080` / `http`.
- `VITE_REVERB_HOST`, `VITE_REVERB_PORT` and `VITE_REVERB_SCHEME` are the **public** browser address. Use your domain, `443` and `https` on HTTPS hosting. Nginx proxies `/app` to `127.0.0.1:8080`.
- `SESSION_SECURE_COOKIE=true` requires HTTPS. If you test over plain HTTP first, set it to `false` temporarily, then switch back to `true` once TLS works.
- `OPENWEATHER_KEY` is optional at boot: without a valid key the weather widgets show "Weather unavailable" instead of crashing. Add the key to make them live.
- Currency conversion uses `https://open.er-api.com/v6/latest/USD` and needs no key. Fuel prices are stored locally in MySQL.

---

## 3. VPS deployment (Ubuntu + Nginx + PHP-FPM + MySQL + Supervisor)

Commands below assume Ubuntu 24.04 with PHP 8.3; on Ubuntu 22.04 use `php8.2-*` and `/run/php/php8.2-fpm.sock`. Adjust the domain `travelhub.example.com` and path `/var/www/travelhub` to your own.

### 3.1 Install server packages

```bash
sudo apt update
sudo apt install -y nginx mysql-server supervisor certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-intl
# Composer: https://getcomposer.org/download/
# Node.js 22 LTS: https://nodejs.org/en/download (or NodeSource)
```

Create the database and a dedicated MySQL user:

```sql
CREATE DATABASE travelhub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'travelhub'@'localhost' IDENTIFIED BY 'use-a-long-random-password';
GRANT ALL PRIVILEGES ON travelhub.* TO 'travelhub'@'localhost';
FLUSH PRIVILEGES;
```

### 3.2 Upload the project

Put the project outside the web root, for example `/var/www/travelhub` (git clone or rsync; never upload a local `.env` over the production one). Then set permissions:

```bash
cd /var/www/travelhub
sudo chown -R $USER:www-data .
sudo find storage bootstrap/cache -type d -exec chmod 775 {} +
sudo find storage bootstrap/cache -type f -exec chmod 664 {} +
chmod 640 .env
```

### 3.3 Install PHP dependencies and build front-end assets

```bash
cd /var/www/travelhub
composer install --no-dev --optimize-autoloader
composer check-platform-reqs

cp .env.example .env
nano .env                      # paste the production values from section 2
php artisan key:generate --force

npm ci                         # use `npm ci --include=dev` if NODE_ENV=production is set
npm run build                  # bakes the VITE_REVERB_* values from .env into public/build
```

Verify `public/build/manifest.json` and `public/build/assets/` exist. If you change any `VITE_*` value later, run `npm run build` again. When building on a different machine whose `.env` still points to localhost, use the helper instead so the production WebSocket settings are baked in:

```bash
npm ci
npm run build:hosting -- --domain=travelhub.example.com --key=<REVERB_APP_KEY> --port=443 --scheme=https
```

### 3.4 Migrate without destroying data

```bash
# Backup first (replace credentials as needed)
mysqldump -u travelhub -p travelhub > ~/travelhub-backup-$(date +%F).sql

php artisan migrate --force
```

- **Existing database with live data:** run only `php artisan migrate --force`. Do not seed and never use `migrate:fresh` / `db:wipe`.
- **Brand-new empty database:** set strong `DEMO_ADMIN_PASSWORD`, `DEMO_LOCAL_PASSWORD` and `DEMO_TRAVELER_PASSWORD` in `.env` before seeding, then run:

```bash
php artisan db:seed --force
```

This creates the demo admin/local person/traveler accounts, 25 provinces, places and the 3,000 sample fuel price rows (25 provinces x 4 fuel types x 30 days). Passwords come from `DEMO_ADMIN_PASSWORD` / `DEMO_LOCAL_PASSWORD` / `DEMO_TRAVELER_PASSWORD`; if unset the development defaults (`admin@123` / `password` / `password`) are used. Change the demo passwords after first login if you used default values.

### 3.5 Storage link and caches

```bash
php artisan storage:link
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan travelhub:preflight
```

The storage link makes profile photos under `storage/app/public/avatars` available at `/storage/avatars/...`. Fix any `FAIL` reported by the preflight check, then run `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache` again if you changed `.env` or rebuilt assets.

### 3.6 Nginx and HTTPS

Copy the sample configuration and edit `server_name`, `root`, PHP-FPM socket and log paths:

```bash
sudo cp deploy/nginx.conf.example /etc/nginx/sites-available/travelhub
sudo nano /etc/nginx/sites-available/travelhub
sudo ln -s /etc/nginx/sites-available/travelhub /etc/nginx/sites-enabled/travelhub
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Then enable HTTPS:

```bash
sudo certbot --nginx -d travelhub.example.com
```

Certbot adds the `listen 443 ssl` block and HTTP-to-HTTPS redirect. Confirm `.env` has `APP_URL=https://travelhub.example.com`, `SESSION_SECURE_COOKIE=true`, and the public `VITE_REVERB_*` values (with `https` / `443`), then rebuild if anything changed:

```bash
npm run build
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

The sample Nginx config contains:

- `root /var/www/travelhub/public` and `try_files` front-controller routing
- `fastcgi_param HTTPS $https if_not_empty;` so Laravel detects HTTPS behind Nginx
- a `location /app` block that upgrades WebSocket connections and proxies them to Reverb on `127.0.0.1:8080`
- a deny rule for dotfiles other than `/.well-known`

If you put Cloudflare (or another CDN/proxy) in front of Nginx, set the SSL/TLS mode to **Full (strict)** and set `TRUSTED_PROXIES` appropriately: `*` only when the origin cannot be reached directly, otherwise a comma-separated list of proxy IPs. Re-check `APP_URL` and `SESSION_SECURE_COOKIE=true`.

### 3.7 Run Reverb and the queue worker with Supervisor

```bash
sudo apt install -y supervisor
sudo cp deploy/supervisor.conf.example /etc/supervisor/conf.d/travelhub.conf
sudo nano /etc/supervisor/conf.d/travelhub.conf   # adjust path and user if needed
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

Expected processes: `travelhub-reverb` and `travelhub-queue` in `RUNNING` state.

Check Reverb directly on the server:

```bash
curl http://127.0.0.1:8080/up
```

It should return a JSON health response (`{"health":"OK"}`). Reverb logs to `/var/www/travelhub/storage/logs/reverb.log` (configured in the sample). Also useful:

```bash
php artisan reverb:start --help        # shows --host / --port / --debug options
sudo supervisorctl restart travelhub-reverb travelhub-queue
```

The queue worker is optional for the current feature set because real-time events use `ShouldBroadcastNow` and chat notifications use the database; keep it running if you add queued jobs later. Do not run `php artisan reverb:start` manually in production while Supervisor is managing the same port.

---

## 4. Verify every feature after deployment

Run this smoke checklist on the live HTTPS URL (use two browsers or a normal + private window for chat):

| # | Feature | Steps | Expected |
| --- | --- | --- | --- |
| 1 | Auth and verification | Open `/register`, create an account, check email, click the verification link; log out, log in, use `/forgot-password` | Verification email arrives (SMTP configured), unverified users are blocked from `/dashboard`, `/fuel`, `/chat`, etc., password reset works |
| 2 | Demo accounts and admin | Log in as admin (seeded) and open `/dashboard`, `/admin/users` | Dashboard widgets render; admin sees user management and can add/edit/delete fuel prices and places |
| 3 | Two-factor authentication | Log in, open `/2fa`, scan the QR with Google Authenticator, submit the 6-digit code, save the recovery codes, log out and back in | QR is rendered, login redirects to `/2fa/challenge`, a valid code or one unused recovery code passes, each recovery code works once, disabling needs the current password |
| 4 | Real-time chat | Log in as two verified users in two browsers, open `/chat`, start/select a conversation, send a message, open the conversation as the other user | Message appears live without refresh, online indicator turns Online, typing indicator and Read tick update over Reverb; messages are still stored in the database |
| 5 | Localization | Use the language switcher in the navbar to pick Khmer (ខ្មែរ), English, French and Chinese | Interface strings change (session-persisted), Khmer headings/nav/buttons render with Kantumruy Pro / Noto Sans Khmer fonts and proper line-height |
| 6 | Weather | Open `/weather` and `/weather?city=Siem+Reap`; check the dashboard widget | With a valid `OPENWEATHER_KEY`: temperature, icon, description, humidity and wind appear. Without a key or with a bad city: a friendly "Weather unavailable"/"No weather for ..." message appears, not a 500 error |
| 7 | Currency | Open `/currency?amount=100&from=USD&to=KHR` | Converted amount and "Per 1 USD" table render from open.er-api.com; result is cached for 1 hour; API outage shows a graceful message |
| 8 | Fuel prices and trends | Open `/fuel`; change province and fuel type filters | Latest price cards, daily change, 30-day high/low/average and weekly/monthly trend charts render; 3,000 rows seeded on a new install; existing live rows remain after in-place migration |
| 9 | Profile, photos, places | Update profile at `/profile`, upload a photo, open `/places`, favorite a place, view emergency contacts | Photo uploads and is visible through `/storage/...`; favorites and places work |
| 10 | Health and tests | `curl -I https://travelhub.example.com/up`; on the server run `php artisan test --compact` | `/up` returns 200; test suite passes (tests use in-memory SQLite and never touch the live MySQL data) |
| 11 | Admin control center and moderation | Log in as admin, open `/admin`, `/admin/messages`, edit/delete another user’s message | Stats/tools render; search/filter/delete works; admin sees Edit/Delete on other users’ messages |
| 12 | Places: address, Plus Code and photo | Add a place with address `HWHH+QH Serei Saophoan`, upload a photo | Coordinates auto-fill to `13.579438, 102.928938`; photo loads from `/storage/places/...` |
| 13 | Fuel modes and notifications | Open `/places`; send a message from another account while on `/dashboard`; open the chat | Both Motorbike and Car estimates show; bell badge appears live, clears after viewing chat, and returns on the next message |

If you check the dashboard while logged in as the seeded admin, the dashboard also shows weather, exchange rates and fuel summaries.

---

## 5. Shared hosting / cPanel

Shared hosting works for everything except a reliable Reverb daemon, which most shared plans disallow.

### 5.1 Setup

1. In cPanel **MultiPHP Manager**, select PHP 8.2 or newer for the domain. In **Select PHP Version / Extensions**, enable `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `xml`, `xmlwriter`, `dom`, `session`, `ctype`, `tokenizer` and preferably `intl` and `zip`. (`gd` is not needed.)
2. Upload the project **outside** `public_html`, e.g. `/home/USER/travelhub` (exclude local `.env`, `node_modules`, `public/build`, `public/storage`). Never place `.env` inside `public_html`.
3. In cPanel **Domains**, set the domain/subdomain **Document Root** to `/home/USER/travelhub/public`. This is the recommended and safest setup.
   - If the host does not let you change the document root, keep the app in `/home/USER/travelhub` and make `public_html` point to the `public` folder (symlink) or ask the host to set the docroot. Do not upload the whole Laravel project into `public_html`.
4. Open cPanel **Terminal** (SSH) and run the same steps as a VPS:

```bash
cd ~/travelhub
composer install --no-dev --optimize-autoloader
composer check-platform-reqs
cp .env.example .env
nano .env                      # production values from section 2; use https domain in VITE_REVERB_* if Reverb is available
php artisan key:generate --force
# If Node is available on the host:
npm ci && npm run build
php artisan migrate --force    # existing live DB: migrate only, never fresh/wipe
# New empty DB only, after setting strong DEMO_* passwords in .env:
# php artisan db:seed --force
php artisan storage:link
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan travelhub:preflight
```

5. HTTPS: enable AutoSSL / Let's Encrypt in cPanel and force HTTPS redirect. Set `APP_URL=https://...` and `SESSION_SECURE_COOKIE=true`.
6. Apache/LiteSpeed already reads `public/.htaccess` (included). Make sure `mod_rewrite` is enabled and `.htaccess` overrides are allowed.

### 5.2 No SSH or Node on the host

- **Build assets locally and upload `public/build`:**

  ```powershell
  npm ci
  npm run build:hosting -- --domain=travelhub.example.com --key=<REVERB_APP_KEY> --port=443 --scheme=https
  ```

  Use the same `REVERB_APP_KEY` as on the server; the helper bakes the public domain, port and scheme into `public/build` even though your local `.env` points to localhost. Upload the whole `public/build` folder (including `manifest.json` and `assets/`) to the server. Do not upload `node_modules`. On Linux/macOS the same helper works with `npm run build:hosting -- --domain=... --key=...`.
- **Dependency folder:** if the host has no Composer, run `composer install --no-dev --optimize-autoloader` on a machine matching the server PHP version (PHP 8.2+ with the extensions listed in section 1), then upload the `vendor` folder. Confirm with `composer check-platform-reqs` on the server.
- **Running artisan without Terminal:** add a temporary cPanel **Cron Job** (every 5 minutes) such as `cd /home/USER/travelhub && /usr/local/bin/php artisan migrate --force >> storage/logs/deploy.log 2>&1`, wait for it to run once, then remove it. Use the actual PHP binary path from cPanel's PHP Selector. Do the same for `config:cache`, `route:cache`, `view:cache`, `storage:link` and `travelhub:preflight` (its table is written to `storage/logs/deploy.log`). Check `storage/logs/deploy.log` and `storage/logs/laravel.log` for results.

### 5.3 Reverb on shared hosting

Reverb is a long-running daemon (`php artisan reverb:start`) listening on `127.0.0.1:8080`. Most shared hosts kill long-running processes or block custom ports. Options:

- Host on a VPS with Supervisor and Nginx `/app` proxy (recommended, fully documented above).
- If the host allows background processes over SSH, you may start Reverb under `tmux`/`screen` or `nohup` (not as reliable as Supervisor), and the `/app` WebSocket proxy still has to be configured at the web server level (usually impossible on shared cPanel).
- Without Reverb, the chat page still works over normal HTTP: messages are saved to the database and displayed, `ChatController` catches broadcast failures so sending never returns a 500 error, and `resources/js/echo.js` only boots Echo when a Reverb key is present. Live delivery, online status, typing indicators and live read ticks require the WebSocket server.

If you cannot run Reverb at all, present the chat feature as stored HTTP chat on that host, or move to a VPS for the live demo.

---

## 6. Feature-specific setup notes

### Authentication and mail

New registrations implement `MustVerifyEmail`; verification and password-reset emails need working SMTP. Pre-seeded demo accounts are created already verified. If the host blocks outbound SMTP on port 465, try port 587 with `MAIL_SCHEME=smtp` and `MAIL_PORT=587`, or use your provider's SMTP details. After editing mail values run `php artisan config:clear` (or rebuild `config:cache`).

**Email verification code form:** registration sends both a signed verification link and a 6-digit code (valid 15 minutes). The `/verify-email` page includes a **Verification code** input, a **Verify Email** button and **Resend Verification Email**. If mail delivery fails, the page and resend action now show a clear error instead of failing silently. Test the server mailer after configuring `.env` and caches:

```bash
php artisan optimize:clear && php artisan config:cache
php artisan travelhub:test-mail you@example.com
```

Check that `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=465`, `MAIL_USERNAME` and `MAIL_FROM_ADDRESS` are the same Gmail address, and `MAIL_PASSWORD` is a 16-character Google **App Password with no spaces** (not the normal Gmail password). Also check Gmail spam/updates tabs and `storage/logs/laravel.log`.

If SMTP cannot be fixed immediately on hosting and you intentionally want new accounts verified automatically, add this to the server `.env` and rebuild caches:

```dotenv
AUTO_VERIFY_EMAIL=true
```

```bash
php artisan optimize:clear && php artisan config:cache
```

Production defaults to `AUTO_VERIFY_EMAIL=false` so real email verification is enforced; set it back to `false` once mail works. Existing currently-unverified accounts can be verified by an admin from `/admin/users` (**Verify email** button) or with:

```bash
php artisan tinker --execute="\App\Models\User::where('email','you@example.com')->update(['email_verified_at'=>now(),'email_verification_code'=>null,'email_verification_code_expires_at'=>null]);"
```

Production also defaults **`AUTO_VERIFY_ON_MAIL_FAILURE=true`**: when `MAIL_MAILER=log`/placeholder credentials or SMTP sending fails, registration and `/verify-email` verify the account automatically instead of trapping the user (with the notice “Email delivery is unavailable, so your account was verified automatically.”). Set `AUTO_VERIFY_ON_MAIL_FAILURE=false` if you require strict email verification even during SMTP outages. If you run Docker, recreate the container after editing `.env` (`docker compose up -d --force-recreate app`) before `optimize:clear` and `config:cache` so container environment values refresh.

**Reset a password from the server console** when email is unavailable:

```bash
docker compose exec app php artisan travelhub:reset-password you@example.com
# prompts securely for the new password; or non-interactive:
docker compose exec app php artisan travelhub:reset-password you@example.com --password="NewStrongPassword123!"
```

Admins can also reset any user's password directly from the website: **Admin → Users → Reset Password** (no email required). Logged-in users can change their own password at **Profile → Update Password** using their current password.

**Local/demo direct password reset:** when `APP_ENV=local` (or `ALLOW_DIRECT_PASSWORD_RESET=true`), `/forgot-password` shows a direct form (email + new password + confirmation) and resets without sending email. It defaults to **false in production**; do not enable it on a public site because anyone who knows an email could change that password.

### Gmail App Password (fixes SMTP 535 BadCredentials)

1. Enable 2-Step Verification on the Google account.
2. Open <https://myaccount.google.com/apppasswords> and create an App Password (16 characters). Remove spaces if Google shows them in groups.
3. Set `MAIL_USERNAME` to the Gmail address, `MAIL_PASSWORD` to the App Password, and `MAIL_FROM_ADDRESS` to the same Gmail address (Gmail rejects mismatched senders).
4. Use `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=465`.
5. Rebuild config cache. A normal Gmail password will always fail with 535; only an App Password works.

Test on the server with a real address:

```bash
php artisan tinker --execute="Mail::raw('TravelHub mail test', fn (\$m) => \$m->to('you@example.com')->subject('TravelHub test'));"
```

### Two-factor authentication

- Uses `pragmarx/google2fa` + `bacon/bacon-qr-code`; QR codes are generated as inline SVG on `/2fa`.
- No `gd` extension, external 2FA service or key is needed (`xmlwriter`/`xml` must be enabled).
- Secrets and recovery codes are encrypted with `APP_KEY`; keep `APP_KEY` unchanged and back it up securely.
- OTP replay protection uses the cache store; with `CACHE_STORE=database` the `cache` table is created by `php artisan migrate --force`.

### Reverb WebSocket chat

- Server `.env` internal: `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`, `REVERB_SCHEME=http`, `REVERB_SERVER_HOST=127.0.0.1`, `REVERB_SERVER_PORT=8080`.
- Browser build-time: `VITE_REVERB_APP_KEY` (same as `REVERB_APP_KEY`), `VITE_REVERB_HOST=travelhub.example.com`, `VITE_REVERB_PORT=443`, `VITE_REVERB_SCHEME=https`, then `npm run build` on the server or `npm run build:hosting -- --domain=travelhub.example.com --key=<REVERB_APP_KEY>` locally.
- Run `php artisan travelhub:preflight` after building: it verifies the built JS contains `REVERB_APP_KEY` and that the WebSocket host matches `APP_URL`.
- Nginx: `location /app` proxies WebSocket upgrades to `http://127.0.0.1:8080` (see `deploy/nginx.conf.example`).
- Supervisor: `php artisan reverb:start --host=127.0.0.1 --port=8080` (see `deploy/supervisor.conf.example`).
- `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET` must match between `.env` and the Reverb process (the process reads the same `.env`). After rotating any of them, rebuild config cache, restart Reverb, and re-run `npm run build` for the public key.

### Localization and Khmer support

- Languages: `en`, `km`, `zh`, `fr`; translations live in `resources/lang/{en,km,zh,fr}.json` and are switched through `/language/{locale}` (session-persisted).
- Keep the same keys in all four JSON files; `tests/Feature/LocalizationTest.php` enforces matching non-empty keys.
- Khmer font families (`Kantumruy Pro`, `Noto Sans Khmer`) load from Google Fonts in the layouts, with system fallbacks; clients need access to `fonts.googleapis.com` for the exact typeface.
- `App\Support\Khmer` provides Khmer digit conversion, riel formatting and Khmer dates (`Khmer::number()`, `Khmer::riel()`, `Khmer::date()`), covered by `tests/Unit/KhmerTest.php`. You can use it in Blade when displaying Khmer numerics/currency.

### Weather, currency, geocoding and fuel

- Weather: create a free key at <https://home.openweathermap.org/api_keys>, set `OPENWEATHER_KEY`, rebuild config cache. A new key can take up to a couple of hours to activate. Results are cached for 10 minutes; only successful responses are cached and errors are logged without exposing the key.
- Currency: no key required; fetches `open.er-api.com` and caches for 1 hour; needs outbound HTTPS (`curl` + `openssl`).
- Fuel: stored in MySQL (`provinces`, `fuel_prices`), charts use local data. Sample data is generated only by `php artisan db:seed --force` on a new database. Both Motorbike (`TRAVEL_MOTORBIKE_FUEL_L_PER_100KM`, default 2.5) and Car (`TRAVEL_CAR_FUEL_L_PER_100KM`, default 6.5) estimates are shown together; the legacy `TRAVEL_FUEL_L_PER_100KM` is still accepted as the motorbike fallback.
- Geocoding: place address lookup uses OpenStreetMap Nominatim over HTTPS (`nominatim.openstreetmap.org`). Set `GEOCODING_USER_AGENT` to a real contact email/URL as required by Nominatim's usage policy. Results are cached for 30 days; if the API is blocked, full Plus Codes and manual coordinates/current location still work and users see a friendly message.
- Place photos: uploaded to `storage/app/public/places` (JPG/PNG/WebP up to 4 MB). Run `php artisan storage:link` and keep `storage/app/public` writable. Seeded place images live in `public/images/places`.
- Uploads and **413 Request Entity Too Large**: chat media can be up to 20 MB, place photos 4 MB and profile photos 2 MB. Nginx must allow at least `client_max_body_size 32m;` (the sample `deploy/nginx.conf.example` uses 32 MB) and PHP must have `upload_max_filesize >= 25M` and `post_max_size >= 32M`. For Docker, mount `deploy/php-uploads.ini` into the app container:
  ```yaml
  services:
    app:
      volumes:
        - ./deploy/php-uploads.ini:/usr/local/etc/php/conf.d/zz-uploads.ini:ro
  ```
  Then `docker compose up -d --force-recreate app` and verify with `docker compose exec app php -i | grep -E 'upload_max_filesize|post_max_size'`.
  The repository includes `docker-compose.override.yml`, which adds this mount automatically to the `app` service when you run `docker compose` from the project root. Do not replace your server's existing `docker-compose.yml` with hard-coded DB passwords; keep its database/volume settings and let the override add the PHP config mount. After recreating `app`, restart/recreate `web` (Nginx) too if needed so it resolves the new container.
  If Nginx runs on the host, edit `/etc/nginx/sites-available/travelhub` and run `sudo nginx -t && sudo systemctl reload nginx`; if Nginx runs in Docker, edit its mounted config (for example `docker/nginx/default.conf`) and reload that container. Verify Nginx accepts the body size with `docker compose exec web nginx -T 2>/dev/null | grep client_max_body_size`.
- Admin tools: `/admin` shows system statistics/tools and `/admin/messages` provides moderation across all conversations; admin can edit/delete any message and manage all users, places and fuel prices. These routes are protected by `UserPolicy` and `MessagePolicy` admin checks.
- Notifications: unread message notifications are stored in the `notifications` table and update live through Reverb/Echo; opening a conversation marks matching notifications read so the bell badge clears until a new message arrives. Run the migration cleanup and keep Reverb/Supervisor running for live updates.
- If the server blocks outbound HTTPS, weather, currency and street-address geocoding show their graceful fallback messages until outbound access is allowed.

---

## 7. Troubleshooting

| Symptom | Check / fix |
| --- | --- |
| Not sure what is misconfigured | Run `php artisan travelhub:preflight` on the server; fix every `FAIL` (env, extensions, database, storage, built assets, Reverb, mail) |
| 500 error after deploy | `tail -n 100 storage/logs/laravel.log`; verify `.env` permissions/values, `APP_KEY`, PHP version/extensions; check `storage` and `bootstrap/cache` writable by the web server user |
| 413 Request Entity Too Large (nginx) | Nginx rejected the upload before Laravel. In the Nginx `server` block set `client_max_body_size 32m;` (see `deploy/nginx.conf.example`), test/reload Nginx, and mount `deploy/php-uploads.ini` into Docker app at `/usr/local/etc/php/conf.d/zz-uploads.ini:ro` (or set `upload_max_filesize=25M` and `post_max_size=32M`), then recreate the app container. App limits: chat 20 MB, place photo 4 MB, profile photo 2 MB |
| Blank page or "Vite manifest not found" | Run `npm ci && npm run build`; make sure `public/build/manifest.json` is uploaded; clear config/view caches |
| CSS/JS works on localhost but not on the domain | The JS was built with local `VITE_REVERB_HOST=localhost`; set the public domain/443/https and run `npm run build` again (or `npm run build:hosting -- --domain=... --key=...` locally); `travelhub:preflight` detects this |
| 419 Page Expired | Run migrations (sessions table), check `APP_URL`, `SESSION_DOMAIN=null`, and `SESSION_SECURE_COOKIE=true` only on HTTPS; clear browser cookies and config cache |
| SMTP 535 BadCredentials | Use a Gmail App Password (not the account password), `MAIL_USERNAME` = `MAIL_FROM_ADDRESS`, rebuild config cache |
| Forgot password shows “Network error” / mail server unreachable | Your browser’s network is irrelevant — the **Docker app container** must reach Gmail on the internet. Test inside the container: `docker compose exec app php -r '$f=@fsockopen("smtp.gmail.com",465,$e,$s,8); echo $f ? "465 OK\n" : "465 FAIL: $s\n";'` and repeat for port `587`. If `587 OK`, set `MAIL_PORT=587` and `MAIL_SCHEME=smtp`, recreate app, clear/cache config, and test mail. If both fail, outbound SMTP ports are blocked by the host/network firewall: allowed ports 465/587 or use a relay that supports 587/2525. The app now times out after `MAIL_TIMEOUT` (default 10s) and shows a clear error instead of hanging |
| Registration says “verification link/code sent” but no email arrives | Run `php artisan optimize:clear && php artisan config:cache`, then `php artisan travelhub:test-mail you@example.com`; fix `MAIL_*` (App Password, same Gmail sender), check spam and `storage/logs/laravel.log`. The `/verify-email` page also accepts the 6-digit code. If mail is unavailable, admin can verify the user in `/admin/users`, or set `AUTO_VERIFY_EMAIL=true` in `.env` and rebuild config cache |
| Verification code rejected | Codes expire after 15 minutes and resending replaces the old code; click **Resend Verification Email** and use the newest 6-digit code or the email link |
| 2FA QR area is empty | Confirm PHP `xmlwriter`/`xml` are enabled (`php -m`), run `composer check-platform-reqs` and `composer install --no-dev --optimize-autoloader` on the server; clear view/config cache |
| 2FA codes stopped working | `APP_KEY` was changed; restore the previous `APP_KEY` or have users disable/re-enroll (disable requires password) |
| Chat messages do not appear live | `sudo supervisorctl status`; `curl http://127.0.0.1:8080/up`; Nginx `/app` proxy config and `nginx -t`; browser console check for `wss://your-domain/app/...`; verify production `VITE_REVERB_*` were used for `npm run build`; check `storage/logs/laravel.log` and `storage/logs/reverb.log` |
| Chat works but shows everyone Offline | Same Reverb/Vite checks as above; Echo does not boot when the Vite key was baked empty |
| Weather says unavailable | `OPENWEATHER_KEY` missing, not yet activated, or outbound HTTPS blocked; clear config cache after editing `.env` |
| Currency table empty | Outbound HTTPS to `open.er-api.com` blocked, or API temporarily unavailable; retry after cache expiry |
| Profile photo does not load | Run `php artisan storage:link`; confirm `public/storage` symlink exists and points to `storage/app/public`; fix storage permissions |
| 502 Bad Gateway | PHP-FPM is not running or `fastcgi_pass` socket path in Nginx does not match `php -i | grep 'Configure Command'` / `/run/php/phpX.Y-fpm.sock` |
| Permission denied writing logs/cache/sessions | `chown -R deploy:www-data storage bootstrap/cache`; directories `775`, files `664` |

---

## 8. Routine update / redeploy

```bash
cd /var/www/travelhub
php artisan down --retry=60
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # required when JS/CSS/VITE_* changed
php artisan migrate --force      # never migrate:fresh / db:wipe
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan travelhub:preflight
sudo supervisorctl restart travelhub-reverb travelhub-queue
sudo systemctl reload php8.3-fpm
php artisan up
```

## 9. Security checklist

- [ ] `php artisan travelhub:preflight` reports 0 failures
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`
- [ ] Document root points to `public/`; `.env` is not web-accessible (`https://domain/.env` must 404)
- [ ] Strong database password and changed demo account passwords (or strong `DEMO_*` values set before first seed)
- [ ] HTTPS working and forced; `SESSION_SECURE_COOKIE=true`; `APP_URL` uses `https://`
- [ ] `APP_KEY` backed up securely and kept stable
- [ ] SMTP uses an App Password, not the main mailbox password
- [ ] Reverb listens on `127.0.0.1:8080` (not publicly exposed); only `/app` is proxied by Nginx
- [ ] `OPENWEATHER_KEY` kept only in `.env`
- [ ] Regular database and `.env` backups stored off-server; one-time installer scripts removed from the project
- [ ] After any `.env` change: `php artisan optimize:clear` then rebuild caches

---

## 10. Quick hosting package

Create a clean upload archive from the project root:

```bash
npm run package:hosting
# smaller archive without vendor/ (if the server runs Composer):
npm run package:hosting -- --no-vendor
```

This writes `travelhub-hosting.zip` containing the application, `vendor/`, `public/build`, `deploy/` templates and `DEPLOYMENT.md`, while excluding `.env`, local logs/caches, `node_modules`, tests and `public/storage`. Upload and extract it **outside** `public_html`, point the domain document root to `public/`, then:

1. Copy `deploy/env.production.example` to `.env` and fill in production DB, HTTPS domain, mail, Reverb and OpenWeather/geocoding values.
2. Rebuild front-end assets for your live domain if Reverb is used: run `npm ci && npm run build` on the server, or locally run `npm run build:hosting -- --domain=your-domain.com --key=<REVERB_APP_KEY> --port=443 --scheme=https` and upload `public/build`.
3. Run `php artisan key:generate --force` (only for a new app key), `php artisan migrate --force` (**never** `migrate:fresh` on live data), `php artisan storage:link`, then `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
4. Run `php artisan travelhub:preflight` and fix every `FAIL` before going live. For an empty database only, run `php artisan db:seed --force` after setting strong `DEMO_*` passwords.

For cPanel/shared hosting, see section 5; if Node is unavailable on the host, build `public/build` locally with `build:hosting` and upload that folder.
