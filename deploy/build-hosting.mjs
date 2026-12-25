#!/usr/bin/env node
/**
 * Build front-end assets for hosting with the public Reverb (WebSocket)
 * settings baked into public/build.
 *
 * Usage (from the project root):
 *   npm run build:hosting -- --domain=travelhub.example.com --key=<REVERB_APP_KEY>
 *   npm run build:hosting -- --domain=travelhub.example.com --key=<REVERB_APP_KEY> --port=443 --scheme=https
 *
 * On a server where .env already contains the production VITE_REVERB_* values,
 * a plain `npm run build` uses those values directly. This helper is for
 * machines whose .env still points to localhost (common when building locally
 * and uploading public/build to shared hosting).
 */
import { spawnSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const args = {};
const raw = process.argv.slice(2);
for (let i = 0; i < raw.length; i++) {
    if (!raw[i].startsWith('--')) continue;
    const [key, ...rest] = raw[i].slice(2).split('=');
    args[key] = rest.length ? rest.join('=') : raw[i + 1] && !raw[i + 1].startsWith('--') ? raw[++i] : 'true';
}

const domain = args.domain || process.env.VITE_REVERB_HOST;
const key = args.key || process.env.VITE_REVERB_APP_KEY;
const port = args.port || process.env.VITE_REVERB_PORT || '443';
const scheme = args.scheme || process.env.VITE_REVERB_SCHEME || 'https';

if (!domain || !key || domain === 'true' || key === 'true') {
    console.error('Usage: npm run build:hosting -- --domain=your-domain.com --key=<REVERB_APP_KEY> [--port=443] [--scheme=https]');
    console.error('You can also export VITE_REVERB_HOST and VITE_REVERB_APP_KEY in the environment.');
    process.exit(1);
}

if (domain === 'localhost' || domain === '127.0.0.1') {
    console.warn('WARNING: building for a local WebSocket host; use your public domain for a live site.');
}

const viteBin = path.join(root, 'node_modules', 'vite', 'bin', 'vite.js');
if (!existsSync(viteBin)) {
    console.error('Vite is not installed. Run "npm ci" first.');
    process.exit(1);
}

console.log(`Building front-end assets for ${scheme}://${domain} (WebSocket port ${port})...`);

const result = spawnSync(process.execPath, [viteBin, 'build'], {
    cwd: root,
    stdio: 'inherit',
    env: {
        ...process.env,
        VITE_REVERB_HOST: domain,
        VITE_REVERB_APP_KEY: key,
        VITE_REVERB_PORT: String(port),
        VITE_REVERB_SCHEME: scheme,
    },
});

if (result.status !== 0) {
    console.error('Build failed. Make sure dependencies are installed with "npm ci".');
}

process.exit(result.status ?? 1);
