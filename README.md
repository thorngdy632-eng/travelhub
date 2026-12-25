# TravelHub Cambodia

A Laravel 12 travel information and community web app for Cambodia. It combines fuel price tracking for all 25 provinces, free weather and currency tools, places and emergency contacts, favorites, profile photos, admin user management, Google Authenticator 2FA, real-time chat and four languages (English, Khmer, Chinese, French).

## Features

- **Authentication:** Laravel Breeze (Blade) registration, login, email verification (signed link + 6-digit code form, automatic fallback when SMTP is unavailable in production), password reset, profile editing and password confirmation; admin role manages users at `/admin/users` and can manually verify unverified users.
- **Admin superuser:** `/admin` Admin Control Center with system stats/tools, `/admin/messages` Message Moderation, and full admin policy overrides (manage users, all places, fuel prices and edit/delete any chat message).
- **Two-factor authentication:** TOTP via `pragmarx/google2fa` with an inline SVG QR code on `/2fa`, one-time recovery codes and a `/2fa/challenge` gate for every page.
- **Real-time chat:** Laravel Reverb + Laravel Echo + Pusher protocol; private one-to-one conversations, unread badges, online presence, typing indicator, read receipts, media, forwarding and live notifications on `/chat`.
- **Localization:** `en`, `km`, `fr`, `zh` JSON translations in `resources/lang/`, session-persisted language switcher (`/language/{locale}`), Khmer font/line-height styling, and `App\Support\Khmer` for Khmer digits, riel and dates.
- **Weather, currency and fuel:** OpenWeatherMap weather (`/weather`, cached 10 minutes), keyless exchange rates from open.er-api.com (`/currency`, cached 1 hour), local fuel price CRUD (`/fuel`) with latest price cards, 30-day high/low/average and weekly/monthly trend charts, and both Motorbike/Car fuel estimates.
- **Places and community:** Explore attractions, hotels and emergency contacts (`/places`) with address/Google Plus Code auto-geocoding, photo uploads, favorites, dashboard widgets and avatar uploads; responsive layouts for phones in portrait and landscape.

## Requirements

- PHP 8.2+ with `mbstring`, `openssl`, `curl`, `fileinfo`, `xml`, `xmlwriter`, `dom`, `ctype`, `tokenizer`, `session` and `pdo_mysql` (or `pdo_sqlite` for local use); `intl` and `zip` are recommended.
- Composer 2
- Node.js 20.19+ or 22.12+ (Vite 7) and npm
- MySQL/MariaDB (production) or SQLite (local default in `.env.example`)

## Local setup

```bash
composer install
copy .env.example .env            # Linux/macOS: cp .env.example .env
php artisan key:generate
```

Edit `.env`:

- Database: keep `DB_CONNECTION=sqlite` (create `database/database.sqlite` if missing) or set `DB_CONNECTION=mysql` and the `DB_*` values for MySQL.
- Mail: locally the app defaults to `MAIL_MAILER=log` (emails go to `storage/logs/laravel.log`) and `AUTO_VERIFY_EMAIL=true` (new accounts are verified automatically, so you can register and enter the UI without SMTP). For real verification/reset emails, switch to `MAIL_MAILER=smtp` with a Gmail **App Password** (see below) and set `AUTO_VERIFY_EMAIL=false`.
- Weather: add a free `OPENWEATHER_KEY` from <https://openweathermap.org/api>. Without it the app still runs and shows "Weather unavailable".
- Reverb: `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET` must be set (any random strings are fine; `php artisan reverb:install` can generate them). For local development keep `REVERB_SERVER_HOST=127.0.0.1`, `REVERB_SERVER_PORT=8080`, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`, `REVERB_SCHEME=http` and the `VITE_REVERB_*` values pointing to `localhost` / `8080` / `http`.

Then install the app and build front-end assets:

```bash
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
```

Run the app in separate terminals:

```bash
php artisan serve          # http://127.0.0.1:8000 (redirects to /login or /dashboard)
php artisan reverb:start   # WebSocket server on 127.0.0.1:8080 (needed for live chat)
```

`npm run dev` is optional for front-end hot reloading; `npm run build` is required because the layouts load Vite assets. If you change `VITE_REVERB_*` values, run `npm run build` again because they are compiled into the JavaScript.

### Demo accounts (development seed)

- Admin: `admin@gmail.com` / `admin@123` (role `admin`, can manage users, fuel prices and places)
- Traveler: `traveler@travelhub.test` / `password`

Set `DEMO_ADMIN_PASSWORD` and `DEMO_TRAVELER_PASSWORD` in `.env` before running `php artisan db:seed` to override these defaults. Never keep the default passwords on a public site.

### Mail (Gmail App Password)

`MAIL_PASSWORD` must be a 16-character Google **App Password** (requires 2-Step Verification): <https://myaccount.google.com/apppasswords>. The regular Gmail password fails with SMTP error 535. Use `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=465` and make `MAIL_USERNAME` and `MAIL_FROM_ADDRESS` the same Gmail address. After editing `.env`, run `php artisan config:clear`.

## Tests

```bash
php artisan test --compact
```

The test suite runs against in-memory SQLite (configured in `phpunit.xml`) and never touches the local MySQL data. It covers authentication, email verification, 2FA/QR/recovery codes, chat and channel authorization, localization files and Khmer rendering, weather/currency pages, fuel prices/trends, places, profile photos, authorization and the Khmer helper.

## Hosting

See **[DEPLOYMENT.md](DEPLOYMENT.md)** for the full production guide:

- production `.env` template (`deploy/env.production.example`), Reverb/Vite values and credentials
- VPS setup with Ubuntu, Nginx (`deploy/nginx.conf.example`), Supervisor (`deploy/supervisor.conf.example`), HTTPS, storage link and caches
- shared hosting / cPanel steps, including building assets locally with `npm run build:hosting -- --domain=your-domain.com --key=<REVERB_APP_KEY> [--port=443] [--scheme=https]`
- clean hosting archive: `npm run package:hosting` → `travelhub-hosting.zip` (or `--no-vendor` for Composer-enabled hosts)
- readiness check on the server: `php artisan travelhub:preflight`
- non-destructive database steps (`php artisan migrate --force`; never `migrate:fresh` or `db:wipe`)
- feature-by-feature verification checklist and troubleshooting

## Project layout

| Path | Purpose |
| --- | --- |
| `routes/web.php`, `routes/auth.php`, `routes/travelhub.php`, `routes/features.php`, `routes/places.php`, `routes/admin.php`, `routes/language.php`, `routes/channels.php`, `routes/chat-channels.php` | Web, auth, travel, chat, admin, language and broadcast channel routes |
| `app/Http/Controllers/` | Auth, 2FA, chat, fuel, places, notifications, travel info, profile and admin controllers |
| `app/Services/` | Weather, exchange rate, geocoding, fuel price, dashboard, place insights and fuel summary logic |
| `app/Support/Khmer.php` | Khmer number, riel and date formatting helpers |
| `resources/lang/{en,km,fr,zh}.json` | Interface translations |
| `resources/views/` | Blade layouts and pages (including `admin/` dashboard and message moderation) |
| `resources/js/echo.js`, `resources/js/bootstrap.js` | Laravel Echo configuration for Reverb |
| `public/images/places/` | Local seed place photos |
| `database/seeders/DatabaseSeeder.php` | Provinces, places, demo users and 3,000 sample fuel price rows |
| `deploy/` | Production env template, Nginx (32 MB upload limit)/Supervisor examples, `php-uploads.ini` for PHP/Docker upload limits, hosting front-end build and `package-hosting.mjs` archive helper |
| `app/Console/Commands/HostingCheck.php` | `php artisan travelhub:preflight` production readiness check |
