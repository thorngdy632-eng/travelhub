#!/usr/bin/env node
/**
 * Create a clean hosting archive for TravelHub Cambodia.
 *
 * Usage:
 *   npm run package:hosting
 *   npm run package:hosting -- --no-vendor
 *   npm run package:hosting -- --output=travelhub-hosting.zip
 *
 * Excludes local secrets (.env), node_modules, tests, logs, caches and
 * public/storage. Includes vendor/ and public/build/ by default so the
 * package can run on shared hosting without Composer/Node.
 */
import { cpSync, existsSync, mkdirSync, readdirSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const args = {};
const raw = process.argv.slice(2);
for (let i = 0; i < raw.length; i++) {
    if (!raw[i].startsWith('--')) continue;
    const [key, ...rest] = raw[i].slice(2).split('=');
    args[key] = rest.length ? rest.join('=') : raw[i + 1] && !raw[i + 1].startsWith('--') ? raw[++i] : 'true';
}

const includeVendor = !('no-vendor' in args);
const output = path.resolve(root, args.output || 'travelhub-hosting.zip');
const stage = path.join(tmpdir(), `travelhub-hosting-${Date.now()}`);

const rootDirExcludes = new Set([
    '.git', '.idea', '.vscode', '.fleet', '.nova', '.zed',
    'node_modules', 'tests', '.phpunit.cache',
]);
const rootFileExcludes = new Set([
    '.env', '.env.backup', '.env.production', '.phpunit.result.cache', 'note.txt',
]);
const contentDirExcludes = new Set([
    'storage/logs',
    'storage/framework/cache',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/app/public',
    'public/storage',
    'public/hot',
]);

function shouldSkipFile(rel, name) {
    if (rootFileExcludes.has(rel)) return true;
    if (rel.startsWith('database/') && name.endsWith('.sqlite')) return true;
    if (rel.startsWith('bootstrap/cache/') && name.endsWith('.php')) return true;
    if (rel === '.phpunit.result.cache' || name === '.DS_Store' || name === 'Thumbs.db') return true;
    return false;
}

function copyTree(src, destRoot, rel = '') {
    for (const entry of readdirSync(src, { withFileTypes: true })) {
        const entryRel = rel ? `${rel}/${entry.name}` : entry.name;
        if (!rel && rootDirExcludes.has(entry.name)) continue;
        if (!rel && entry.name === 'vendor' && !includeVendor) continue;
        if (!rel && entry.name.endsWith('.zip')) continue;
        if (contentDirExcludes.has(entryRel)) continue;
        if (shouldSkipFile(entryRel, entry.name)) continue;

        const srcPath = path.join(src, entry.name);
        const destPath = path.join(destRoot, entryRel);

        if (entry.isSymbolicLink()) continue;

        if (entry.isDirectory()) {
            mkdirSync(destPath, { recursive: true });
            copyTree(srcPath, destRoot, entryRel);
        } else if (entry.isFile()) {
            mkdirSync(path.dirname(destPath), { recursive: true });
            cpSync(srcPath, destPath);
        }
    }
}

try {
    rmSync(stage, { recursive: true, force: true });
    mkdirSync(stage, { recursive: true });
    copyTree(root, stage);

    for (const dir of [
        'storage/logs',
        'storage/framework/cache',
        'storage/framework/sessions',
        'storage/framework/views',
        'storage/app/public/avatars',
        'storage/app/public/chat',
        'storage/app/public/places',
        'bootstrap/cache',
    ]) {
        const target = path.join(stage, dir);
        mkdirSync(target, { recursive: true });
        writeFileSync(path.join(target, '.gitignore'), '*\n!.gitignore\n');
    }

    writeFileSync(path.join(stage, 'HOSTING-QUICKSTART.txt'), [
        'TravelHub Cambodia - Hosting Quick Start',
        '==========================================',
        '',
        '1. Extract this archive OUTSIDE public_html (e.g. /home/USER/travelhub).',
        '2. Point the domain document root to the "public" folder.',
        '3. Copy deploy/env.production.example to .env and fill in:',
        '   - APP_URL, DB_* (MySQL), MAIL_* (Gmail App Password)',
        '   - REVERB_* and VITE_REVERB_* (production domain, port 443, https)',
        '   - OPENWEATHER_KEY, GEOCODING_USER_AGENT with a real contact email',
        '   - strong DEMO_* passwords before seeding a NEW database only',
        '4. If Reverb is used and assets must target your domain, rebuild:',
        '   npm ci && npm run build   OR   npm run build:hosting -- --domain=your-domain.com --key=<REVERB_APP_KEY>',
        '5. Run: php artisan migrate --force   (NEVER migrate:fresh/db:wipe on live data)',
        '   Empty DB only: php artisan db:seed --force after setting DEMO_* passwords.',
        '6. Run: php artisan storage:link',
        '   php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache',
        '7. Run: php artisan travelhub:preflight   and fix every FAIL before going live.',
        '',
        'The archive excludes .env, node_modules, tests, local logs/caches and public/storage.',
        'Full guide: DEPLOYMENT.md',
        '',
    ].join('\n'));

    mkdirSync(path.dirname(output), { recursive: true });
    rmSync(output, { force: true });

    let result;
    if (process.platform === 'win32') {
        result = spawnSync('tar.exe', ['-a', '-c', '-f', output, '-C', stage, ...readdirSync(stage)], { stdio: 'inherit' });
        if (result.error || result.status !== 0) {
            result = spawnSync('powershell.exe', [
                '-NoProfile', '-Command',
                `Compress-Archive -Path "${stage}\\*" -DestinationPath "${output}" -Force`,
            ], { stdio: 'inherit' });
        }
    } else {
        result = spawnSync('zip', ['-r', '-q', output, '.'], { cwd: stage, stdio: 'inherit' });
        if (result.error) {
            console.error('The "zip" command is required (install zip) or run on Windows with tar.exe.');
        }
    }

    if (result.error || result.status !== 0) {
        console.error('Failed to create the hosting archive.');
        process.exit(result.status ?? 1);
    }

    const size = statSync(output).size;
    console.log(`Created ${path.relative(root, output) || output} (${(size / 1024 / 1024).toFixed(1)} MB)`);
    console.log(includeVendor ? 'Included vendor/ (no Composer required on host).' : 'Excluded vendor/ (run composer install --no-dev on host).');
    console.log('Next: extract outside public_html, configure .env, migrate --force, storage:link, cache, travelhub:preflight.');
} finally {
    rmSync(stage, { recursive: true, force: true });
}
