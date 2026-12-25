<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HostingCheck extends Command
{
    protected $signature = 'travelhub:preflight';

    protected $description = 'Check that TravelHub is ready for production hosting';

    /** @var array<int, array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    private int $failures = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $this->checkEnvironment();
        $this->checkDatabase();
        $this->checkStorage();
        $this->checkUploadLimits();
        $this->checkFrontendAssets();
        $this->checkServices();

        $this->table(['Status', 'Check', 'Details'], $this->rows);
        $passed = count($this->rows) - $this->failures - $this->warnings;
        $this->newLine();
        $this->line("Summary: {$passed} passed, {$this->warnings} warnings, {$this->failures} failures.");

        if ($this->failures > 0) {
            $this->error('Fix the FAIL items above before going live.');

            return self::FAILURE;
        }

        $this->info($this->warnings > 0
            ? 'No blocking problems found. Review the warnings above.'
            : 'All hosting checks passed.');

        return self::SUCCESS;
    }

    private function markPass(string $check, string $detail = ''): void
    {
        $this->rows[] = ['PASS', $check, $detail];
    }

    private function markWarn(string $check, string $detail): void
    {
        $this->warnings++;
        $this->rows[] = ['WARN', $check, $detail];
    }

    private function markFail(string $check, string $detail): void
    {
        $this->failures++;
        $this->rows[] = ['FAIL', $check, $detail];
    }

    private function assert(string $check, bool $condition, string $pass, string $fail, bool $warningOnly = false): void
    {
        if ($condition) {
            $this->markPass($check, $pass);
        } elseif ($warningOnly) {
            $this->markWarn($check, $fail);
        } else {
            $this->markFail($check, $fail);
        }
    }

    private function checkEnvironment(): void
    {
        $this->assert('PHP version', PHP_VERSION_ID >= 80200, PHP_VERSION, 'PHP 8.2 or newer is required');

        $required = ['ctype', 'curl', 'dom', 'fileinfo', 'mbstring', 'openssl', 'session', 'tokenizer', 'xml', 'xmlwriter'];
        if (in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $required[] = 'pdo_mysql';
        }
        $missing = array_values(array_filter($required, fn (string $extension): bool => ! extension_loaded($extension)));
        $this->assert('PHP extensions', $missing === [], 'All required extensions loaded', 'Missing: '.implode(', ', $missing));

        $recommended = array_values(array_filter(['intl', 'zip'], fn (string $extension): bool => ! extension_loaded($extension)));
        if ($recommended !== []) {
            $this->markWarn('Recommended extensions', 'Not loaded: '.implode(', ', $recommended));
        } else {
            $this->markPass('Recommended extensions', 'intl, zip loaded');
        }

        $env = app()->environment();
        $this->assert('APP_ENV', $env === 'production', 'production', "Currently '{$env}'; set APP_ENV=production in .env");
        $this->assert('APP_DEBUG', ! config('app.debug'), 'disabled', 'Debug mode is on; set APP_DEBUG=false');

        $url = (string) config('app.url');
        $https = str_starts_with($url, 'https://');
        $this->assert('APP_URL', $https, $url, "Expected an https:// URL; currently '{$url}'");

        $this->assert('APP_KEY', filled(config('app.key')), 'set', 'Empty APP_KEY; run php artisan key:generate --force');

        $secureCookie = (bool) config('session.secure');
        $this->assert(
            'Secure session cookie',
            $secureCookie,
            'SESSION_SECURE_COOKIE=true',
            'Set SESSION_SECURE_COOKIE=true once HTTPS is active',
            warningOnly: ! $https,
        );

        $logLevel = strtolower((string) config('logging.channels.daily.level', 'debug'));
        $this->assert(
            'Log level',
            ! in_array($logLevel, ['debug', 'info'], true),
            $logLevel,
            "LOG_LEVEL={$logLevel}; use warning in production",
            warningOnly: true,
        );
    }

    private function checkDatabase(): void
    {
        $connection = (string) config('database.default');
        if (! in_array($connection, ['mysql', 'mariadb'], true)) {
            $this->markWarn('Database driver', "Using '{$connection}'; MySQL/MariaDB is recommended for production");
        } else {
            $this->markPass('Database driver', $connection);
        }

        try {
            DB::connection()->getPdo();
            $this->markPass('Database connection', $connection);
        } catch (Throwable $e) {
            $this->markFail('Database connection', 'Cannot connect: '.$e->getMessage());

            return;
        }

        $tables = [
            'users', 'sessions', 'cache', 'jobs', 'notifications',
            'password_reset_tokens', 'provinces', 'fuel_prices', 'places', 'messages',
        ];
        $missing = array_values(array_filter(
            $tables,
            fn (string $table): bool => ! Schema::hasTable($table),
        ));
        $this->assert(
            'Database migrations',
            $missing === [],
            'All application tables exist',
            'Missing tables: '.implode(', ', $missing).'. Run php artisan migrate --force',
        );
    }

    private function checkStorage(): void
    {
        $paths = [
            'storage/logs' => storage_path('logs'),
            'storage/framework/views' => storage_path('framework/views'),
            'storage/framework/cache' => storage_path('framework/cache'),
            'storage/app/public' => storage_path('app/public'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];
        $unwritable = [];
        foreach ($paths as $label => $path) {
            if (! is_dir($path) || ! is_writable($path)) {
                $unwritable[] = $label;
            }
        }
        $this->assert(
            'Writable directories',
            $unwritable === [],
            'storage and bootstrap/cache are writable',
            'Not writable: '.implode(', ', $unwritable),
        );

        $link = public_path('storage');
        $target = realpath($link);
        $this->assert(
            'Storage link',
            is_link($link) || is_dir($link) || ($target !== false && is_dir($target)),
            'public/storage exists',
            'Missing public/storage; run php artisan storage:link',
        );

        $this->assert(
            'Public web root',
            ! file_exists(public_path('.env')),
            'No .env inside public/',
            'A .env file exists inside public/! Remove it and rotate secrets',
        );

        $installers = array_map('basename', glob(base_path('install-*.php')) ?: []);
        $this->assert(
            'One-time installers',
            $installers === [],
            'No install-*.php scripts in project root',
            'Remove before hosting: '.implode(', ', $installers),
            warningOnly: true,
        );
    }

    private function checkUploadLimits(): void
    {
        $upload = $this->iniBytes((string) ini_get('upload_max_filesize'));
        $post = $this->iniBytes((string) ini_get('post_max_size'));
        $uploadOk = $upload >= 20 * 1024 * 1024;
        $postOk = $post >= 25 * 1024 * 1024;

        $this->assert(
            'PHP upload limits',
            $uploadOk && $postOk,
            'upload_max_filesize='.ini_get('upload_max_filesize').', post_max_size='.ini_get('post_max_size'),
            'Too low for 20 MB chat uploads; mount deploy/php-uploads.ini so upload_max_filesize>=25M and post_max_size>=32M',
        );
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);
        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function checkFrontendAssets(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $manifest = null;
        if (is_file($manifestPath)) {
            $manifest = json_decode((string) file_get_contents($manifestPath), true);
        }
        if (! is_array($manifest)) {
            $this->markFail('Vite manifest', 'Missing or invalid public/build/manifest.json; run npm ci && npm run build');

            return;
        }

        $entries = ['resources/css/app.css', 'resources/js/app.js'];
        $missing = [];
        foreach ($entries as $entry) {
            $file = $manifest[$entry]['file'] ?? null;
            if (! is_string($file) || ! is_file(public_path('build/'.$file))) {
                $missing[] = $entry;
            }
        }
        $this->assert(
            'Built assets',
            $missing === [],
            'CSS and JS build files present',
            'Missing built files for: '.implode(', ', $missing).'. Run npm ci && npm run build',
        );

        $broadcaster = (string) config('broadcasting.default');
        $reverb = config('broadcasting.connections.reverb', []);
        if ($broadcaster !== 'reverb') {
            return;
        }

        $jsFile = $manifest['resources/js/app.js']['file'] ?? null;
        if (! is_string($jsFile) || ! is_file(public_path('build/'.$jsFile))) {
            return;
        }
        $js = (string) file_get_contents(public_path('build/'.$jsFile));
        $key = (string) ($reverb['key'] ?? '');

        if ($key !== '' && ! str_contains($js, $key)) {
            $this->markFail(
                'Frontend Reverb key',
                'Built JS does not contain REVERB_APP_KEY. Rebuild with npm run build (server) or npm run build:hosting (locally)',
            );
        } else {
            $this->markPass('Frontend Reverb key', 'Matches REVERB_APP_KEY');
        }

        $appHost = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        if (preg_match('/wsHost\s*:\s*["\']([^"\']+)["\']/', $js, $match)) {
            $wsHost = $match[1];
            $local = in_array($wsHost, ['localhost', '127.0.0.1'], true);
            $appLocal = in_array($appHost, ['localhost', '127.0.0.1', ''], true);
            if ($local && ! $appLocal) {
                $this->markFail(
                    'Frontend WebSocket host',
                    "Built JS points WebSocket to '{$wsHost}'. Rebuild with npm run build:hosting -- --domain={$appHost} --key=<REVERB_APP_KEY>",
                );
            } elseif ($wsHost !== $appHost && ! $appLocal) {
                $this->markWarn('Frontend WebSocket host', "Built JS uses '{$wsHost}' while APP_URL host is '{$appHost}'. Confirm Nginx proxies /app for the WebSocket host");
            } else {
                $this->markPass('Frontend WebSocket host', $wsHost);
            }
        }
    }

    private function checkServices(): void
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array', 'null'], true)) {
            $this->markWarn('Mail', "MAIL_MAILER={$mailer}; verification and password reset emails will not be delivered");
        } else {
            $password = (string) config('mail.mailers.smtp.password', '');
            $username = (string) config('mail.mailers.smtp.username', '');
            $placeholder = $password === '' || str_contains($password, 'replace-with') || str_contains($username, 'your-gmail-address');
            $this->assert(
                'Mail credentials',
                ! $placeholder,
                "Mailer: {$mailer}",
                'Configure MAIL_USERNAME and MAIL_PASSWORD (Gmail requires an App Password)',
                warningOnly: true,
            );
        }

        $broadcaster = (string) config('broadcasting.default');
        if ($broadcaster !== 'reverb') {
            $this->markWarn('Real-time chat', "BROADCAST_CONNECTION={$broadcaster}; WebSocket chat is disabled and only HTTP fallback is available");
        } else {
            $reverb = config('broadcasting.connections.reverb', []);
            $values = [(string) ($reverb['app_id'] ?? ''), (string) ($reverb['key'] ?? ''), (string) ($reverb['secret'] ?? '')];
            $placeholder = array_filter($values, fn (string $value): bool => $value === '' || str_starts_with($value, 'generate-a-') || str_starts_with($value, 'replace-with'));
            $this->assert(
                'Reverb credentials',
                $placeholder === [],
                'REVERB_APP_ID, REVERB_APP_KEY and REVERB_APP_SECRET are set',
                'Missing or placeholder Reverb credentials; run php artisan reverb:install or generate random values',
            );
        }

        $weatherKey = (string) config('travel.weather_key', '');
        $this->assert(
            'Weather API key',
            $weatherKey !== '' && ! str_starts_with($weatherKey, 'replace-with'),
            'OPENWEATHER_KEY is set',
            'OPENWEATHER_KEY is empty; weather pages will show the unavailable fallback',
            warningOnly: true,
        );

        $geocodingAgent = (string) config('travel.geocoding_user_agent', '');
        $this->assert(
            'Geocoding user agent',
            $geocodingAgent !== '' && ! str_contains($geocodingAgent, 'your-domain.com') && ! str_contains($geocodingAgent, 'travelhub.example.com'),
            'GEOCODING_USER_AGENT is configured',
            'Set GEOCODING_USER_AGENT with a real contact email/URL for OpenStreetMap Nominatim',
            warningOnly: true,
        );
    }
}
