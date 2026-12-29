// Copies every Lucide icon the views reference from the lucide-static package
// (ISC licence) into resources/svg/lucide, so the app renders icons server-side
// without needing node_modules at runtime. Run: npm run icons:sync
import { readFileSync, writeFileSync, readdirSync, statSync, existsSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const src = join(root, 'node_modules/lucide-static/icons');
const dest = join(root, 'resources/svg/lucide');
const extra = (process.env.ICONS || '').split(',').filter(Boolean);

function walk(dir, out = []) {
    for (const f of readdirSync(dir)) {
        const p = join(dir, f);
        statSync(p).isDirectory() ? walk(p, out) : out.push(p);
    }
    return out;
}

const names = new Set(extra);
const files = [...walk(join(root, 'resources/views')), ...walk(join(root, 'app'))].filter((f) => /\.(php)$/.test(f));
const patterns = [/<x-icon\s+name="([a-z0-9-]+)"/g, /icon(?:Name)?['"]?\s*(?:=>|:)\s*['"]([a-z0-9-]+)['"]/g, /\['[^'\]]*',\s*'[a-z0-9.*-]+',\s*'([a-z0-9-]+)'/g, /data-icon="([a-z0-9-]+)"/g, /\sicon="([a-z0-9-]+)"/g];
for (const f of files) {
    const text = readFileSync(f, 'utf8');
    for (const re of patterns) for (const m of text.matchAll(re)) names.add(m[1]);
}
if (!existsSync(dest)) mkdirSync(dest, { recursive: true });
let copied = 0; const missing = [];
for (const n of [...names].sort()) {
    const from = join(src, `${n}.svg`);
    if (!existsSync(from)) { missing.push(n); continue; }
    writeFileSync(join(dest, `${n}.svg`), readFileSync(from));
    copied++;
}
console.log(`icons: ${copied} synced${missing.length ? `, not in Lucide: ${missing.join(', ')}` : ''}`);
