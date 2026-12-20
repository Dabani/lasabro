#!/usr/bin/env node
/**
 * Builds kit/starter from the pieces that must stay identical to the Enterprise edition, so the starter never drifts:
 *   - the web shell files listed in SHELL are copied verbatim from editions/enterprise/web (branding strings are turned into {{tokens}});
 *   - kit/starter/starter.json gets the plugin catalogue read from plugins/<name>/composer.json (package, npm package, tier, requires);
 *   - kit/starter/web/package.base.json is derived from the Enterprise web package.json (everything except the plugin screens).
 * Files that exist only in the starter (App.tsx, README, api overlay) are written by hand and left alone.
 *
 *   node kit/tools/build-starter.mjs           write
 *   node kit/tools/build-starter.mjs --check   exit 1 when the committed starter differs from a fresh build (CI)
 */
import { cpSync, existsSync, mkdirSync, readdirSync, readFileSync, writeFileSync, statSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const ent = join(root, 'editions/enterprise/web');
const out = join(root, 'kit/starter');
const check = process.argv.includes('--check');
/** Text is compared and generated with LF endings: on Windows git may check files out with CRLF. */
const lf = (text) => text.replace(/\r\n/g, '\n');
const isText = (buf) => !buf.includes(0);

const SHELL = [
  'index.html', 'tsconfig.json', 'vite.config.ts', 'scripts/check-bundle-size.mjs',
  'src/main.tsx', 'src/styles.css', 'src/kit/KitRoot.tsx', 'src/kit/manifestClient.ts',
  'src/layouts/AppLayout.tsx', 'src/layouts/RailLayout.tsx', 'src/layouts/index.ts', 'src/pages/LoginPage.tsx', 'src/pages/PasswordPages.tsx',
  'src/components/InstallPrompt.tsx', 'src/components/NoActivePlugins.tsx', 'src/components/NotificationBell.tsx',
  'src/components/OfflineBanner.tsx', 'src/components/PasswordChecklist.tsx', 'src/components/RequirePermission.tsx',
  'src/components/RouteBoundary.tsx', 'src/components/ShellHeader.tsx', 'src/components/SidebarMenu.tsx', 'src/components/UpdatePrompt.tsx',
  'src/lib/passwordRules.ts', 'src/i18n/index.ts', 'src/i18n/slice.ts', 'src/i18n/vite-slices.d.ts',
  'src/i18n/en.ts', 'src/i18n/fr.ts', 'src/i18n/rw.ts', 'src/i18n/sw.ts', 'src/i18n/features/app.ts',
];
const PUBLIC_DIR = 'public';
const entApi = join(root, 'editions/enterprise/api');
/** API files a plain Laravel skeleton lacks or has different, copied verbatim from the Enterprise API. (routes/channels.php is the starter's own: the Enterprise one needs the service-desk plugin.) */
const API_SHELL = ['bootstrap/app.php', 'routes/api.php', 'config/sanctum.php', 'config/broadcasting.php', 'config/reverb.php'];
/** What the Enterprise API requires beyond a skeleton and the lasabro/* packages: the plugins use these but do not declare them yet. */
const SKELETON_REQUIRE = new Set(['php', 'laravel/framework', 'laravel/tinker']);

/** Branding of the Enterprise edition becomes tokens. Each replacement must match, or the shell changed and this list needs a look. */
const TOKENS = {
  'index.html': [['LASABRO Enterprise: modular operations platform', '{{edition_name}}: modular operations platform'], ['<title>LASABRO Enterprise</title>', '<title>{{edition_name}}</title>']],
  'vite.config.ts': [
    ["'https://api.enterprise.lasabro.test'", "'https://api.{{edition_domain}}'"], ["['enterprise.lasabro.test']", "['{{edition_domain}}']"],
    ["name: 'LASABRO Enterprise'", "name: '{{edition_name}}'"], ["description: 'LASABRO Enterprise: modular operations platform'", "description: '{{edition_name}}: modular operations platform'"],
    ["theme_color: '#3773b8'", "theme_color: '{{primary}}'"],
  ],
};

const files = new Map();   // relative path under kit/starter -> content (string) | { copyFrom }
for (const rel of SHELL) {
  let text = lf(readFileSync(join(ent, rel), 'utf8'));
  for (const [from, to] of TOKENS[rel] ?? []) {
    if (!text.includes(from)) { console.error(`✘ ${rel}: expected text not found: ${from}`); process.exit(2); }
    text = text.split(from).join(to);
  }
  files.set(`web/${rel}${TOKENS[rel] ? '.stub' : ''}`, text);   // only files that carry {{tokens}} of ours are stubs: JSX and i18n use {{ }} too
}

// API shell
for (const rel of API_SHELL) files.set(`api/${rel}`, lf(readFileSync(join(entApi, rel), 'utf8')));
{ // config/auth.php: the Enterprise one adds a client guard that needs the clients plugin
  let auth = lf(readFileSync(join(entApi, 'config/auth.php'), 'utf8'));
  for (const line of ["use Lasabro\\Clients\\Models\\ClientIdentity;\n", "        'client' => ['driver' => 'session', 'provider' => 'client_identities'],\n", "        'client_identities' => ['driver' => 'eloquent', 'model' => ClientIdentity::class],\n"]) {
    if (!auth.includes(line)) { console.error(`✘ api/config/auth.php: expected line not found: ${line.trim()}`); process.exit(2); }
    auth = auth.replace(line, '');
  }
  files.set('api/config/auth.php', auth);
}

// plugin catalogue
const catalogue = {};
for (const name of readdirSync(join(root, 'plugins')).sort()) {
  const f = join(root, 'plugins', name, 'composer.json');
  if (!existsSync(f)) continue;
  const c = JSON.parse(readFileSync(f, 'utf8'));
  const m = c.extra.lasabro;
  catalogue[name] = { id: m.id, title: m.title, tier: m.tier ?? 'domain', composer: c.name, npm: m.frontends?.react ?? null, requires: Object.keys(m.requires ?? {}) };
}
const idToName = Object.fromEntries(Object.entries(catalogue).map(([n, p]) => [p.id, n]));
for (const p of Object.values(catalogue)) p.requires = p.requires.map((id) => idToName[id]).filter(Boolean);

const starter = JSON.parse(readFileSync(join(out, 'starter.base.json'), 'utf8'));
starter.plugins.catalogue = catalogue;
const entComposer = JSON.parse(readFileSync(join(entApi, 'composer.json'), 'utf8'));
starter.api = { require: Object.fromEntries(Object.entries(entComposer.require).filter(([k]) => !SKELETON_REQUIRE.has(k) && !k.startsWith('lasabro/'))) };
files.set('starter.json', JSON.stringify(starter, null, 2) + '\n');

// web package
const pkg = JSON.parse(readFileSync(join(ent, 'package.json'), 'utf8'));
const lasabroUi = ['@lasabro/kit', '@lasabro/kit-react', '@lasabro/ui'];
const deps = Object.fromEntries(Object.entries(pkg.dependencies).filter(([k]) => !k.startsWith('@lasabro/') || lasabroUi.includes(k)));
const base = { name: '{{package_name}}-web', private: true, version: '0.1.0', type: 'module', scripts: pkg.scripts, dependencies: deps, devDependencies: pkg.devDependencies };
files.set('web/package.base.json', JSON.stringify(base, null, 2) + '\n');

let drift = 0;
const write = (rel, content) => {
  const p = join(out, rel);
  if (check) { if (!existsSync(p) || lf(readFileSync(p, 'utf8')) !== content) { console.error(`✘ drift: kit/starter/${rel}`); drift++; } return; }
  mkdirSync(dirname(p), { recursive: true });
  writeFileSync(p, content);
};
for (const [rel, content] of files) write(rel, content);

// public assets: copied as they are; compared exactly when binary, ignoring line endings when text (an SVG may be checked out with CRLF)
const sameFile = (a, b) => (isText(a) && isText(b) ? lf(a.toString('utf8')) === lf(b.toString('utf8')) : a.equals(b));
function* walk(d) { for (const n of readdirSync(d)) { const p = join(d, n); if (statSync(p).isDirectory()) yield* walk(p); else yield p; } }
if (existsSync(join(ent, PUBLIC_DIR))) {
  for (const p of walk(join(ent, PUBLIC_DIR))) {
    const rel = relative(ent, p).split('\\').join('/');
    if (check) { const q = join(out, 'web', rel); if (!existsSync(q) || !sameFile(readFileSync(q), readFileSync(p))) { console.error(`✘ drift: kit/starter/web/${rel}`); drift++; } }
    else { mkdirSync(dirname(join(out, 'web', rel)), { recursive: true }); cpSync(p, join(out, 'web', rel)); }
  }
}
if (check) { console.log(drift ? `${drift} file(s) differ: run node kit/tools/build-starter.mjs` : 'starter is in step with the Enterprise web shell'); process.exit(drift ? 1 : 0); }
console.log(`starter built: ${files.size} generated files, ${Object.keys(catalogue).length} plugins in the catalogue`);
