/**
 * Creates a LASABRO edition from the starter template. Dependency-free (Node 20+).
 * The PHP twin is Lasabro\Framework\Support\EditionScaffolder: both follow docs/STARTER-KIT.md and must stay in step.
 */
import { cpSync, existsSync, mkdirSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { basename, dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

export const HERE = dirname(fileURLToPath(import.meta.url));

/** The starter folder: bundled next to this package once published (prepack), or the monorepo's kit/starter while developing. */
export function starterDir() {
  for (const p of [join(HERE, '..', 'starter'), join(HERE, '..', '..', 'starter')]) if (existsSync(join(p, 'starter.json'))) return p;
  throw new Error('starter template not found (run `npm run prepack` in kit/create-lasabro)');
}

export function slugify(s) {
  return String(s).normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/^lasabro[\s-]+/, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}

/** Name given by the person ("Sports", "LASABRO Sports", "Kiyovu Sports Club") => the values the templates need. */
/** What a person types as the name, without the spaces and the one pair of quotes people add at a prompt ("LASABRO Church"). */
export function cleanName(raw) {
  let s = String(raw ?? '').trim();
  const m = s.match(/^["'\u201c\u201d\u2018\u2019](.*)["'\u201c\u201d\u2018\u2019]$/s);
  if (m) s = m[1].trim();
  return s;
}

/** The name ends up in .env, PHP, TypeScript and HTML files, where quotes and symbols mean different things: only plain characters are accepted. */
const NAME_OK = /^[\p{L}\p{N}][\p{L}\p{N} .\-]*$/u;

export function describe(rawName, opts = {}) {
  const name = cleanName(rawName);
  if (!NAME_OK.test(name)) throw new Error(`"${name}" is not a valid edition name: use letters, digits, spaces, dots and dashes (no quotes, apostrophes or other symbols).`);
  const id = opts.id ?? slugify(name);
  if (!/^[a-z][a-z0-9-]{1,40}$/.test(id)) throw new Error(`"${name}" gives the identifier "${id}": use 2 to 41 letters, digits or dashes, starting with a letter.`);
  const hex = /^#[0-9a-fA-F]{6}$/;
  for (const k of ['primary', 'secondary']) if (opts[k] !== undefined && !hex.test(opts[k])) throw new Error(`${k} must look like #177306`);
  const display = /^lasabro\b/i.test(name) ? name : `LASABRO ${name}`;
  return { edition_name: display, edition_id: id, edition_domain: `${id}.lasabro.test`, package_name: `lasabro-${id}`, year: String(new Date().getFullYear()), primary: opts.primary, secondary: opts.secondary };
}

/** Requested plugins plus everything they require, in catalogue order. Throws on an unknown plugin. */
export function resolvePlugins(starter, requested) {
  const cat = starter.plugins.catalogue;
  const seen = new Set();
  const visit = (n) => {
    if (!cat[n]) throw new Error(`Unknown plugin "${n}". Available: ${Object.keys(cat).join(', ')}`);
    if (seen.has(n)) return;
    seen.add(n);
    cat[n].requires.forEach(visit);
  };
  [...starter.plugins.default, ...requested].forEach(visit);
  return Object.keys(cat).filter((n) => seen.has(n));
}

const fill = (text, tokens) => text.replace(/\{\{(\w+)\}\}/g, (m, k) => (tokens[k] !== undefined ? tokens[k] : m));
const dot = (name) => (name.startsWith('_') ? '.' + name.slice(1) : name);

function* files(dir) {
  for (const n of readdirSync(dir).sort()) { const p = join(dir, n); if (statSync(p).isDirectory()) yield* files(p); else yield p; }
}

/**
 * @param {{ name: string, target: string, plugins?: string[], mode?: 'standalone'|'monorepo', repoRoot?: string, primary?: string, secondary?: string, id?: string, version?: string }} o
 * target: the folder that receives api/ and web/. monorepo: the edition folder inside a LASABRO checkout (repoRoot = checkout root).
 * @returns {{ plugins: string[], tokens: object, written: string[] }}
 */
export function scaffold(o) {
  const dir = starterDir();
  const starter = JSON.parse(readFileSync(join(dir, 'starter.json'), 'utf8'));
  const tokens = describe(o.name, o);
  tokens.primary ??= starter.defaults.primary;
  tokens.secondary ??= starter.defaults.secondary;
  const mode = o.mode ?? 'standalone';
  const plugins = resolvePlugins(starter, o.plugins ?? []);
  const lasabroVersion = mode === 'monorepo' ? '*' : (o.version ?? '^1.0.0');
  const written = [];

  // Files of the Laravel skeleton that LASABRO replaces (its users table is created by Lasabro.Core)
  for (const rel of starter.skeleton?.remove ?? []) rmSync(join(o.target, 'api', rel), { force: true });

  for (const src of files(dir)) {
    const rel = relative(dir, src).split('\\').join('/');
    if (['starter.json', 'starter.base.json', 'README.md', 'web/package.base.json'].includes(rel)) continue;
    const parts = rel.split('/').map(dot);
    let outRel = parts.join('/');
    if (rel === 'api/_env.edition') continue;                          // appended below
    const stub = outRel.endsWith('.stub');
    if (stub) outRel = outRel.slice(0, -5);
    const out = join(o.target, outRel);
    if (existsSync(out) && !o.force) throw new Error(`${out} already exists (choose another folder or use --force)`);
    mkdirSync(dirname(out), { recursive: true });
    if (stub || basename(out) === '.env.example') writeFileSync(out, fill(readFileSync(src, 'utf8'), tokens));
    else cpSync(src, out);
    written.push(outRel);
  }

  // web/package.json
  const base = JSON.parse(fill(readFileSync(join(dir, 'web/package.base.json'), 'utf8'), tokens));
  for (const k of Object.keys(base.dependencies)) if (k.startsWith('@lasabro/')) base.dependencies[k] = lasabroVersion;
  for (const n of plugins) { const npm = starter.plugins.catalogue[n].npm; if (npm) base.dependencies[npm] = lasabroVersion; }
  base.dependencies = Object.fromEntries(Object.entries(base.dependencies).sort(([a], [b]) => a.localeCompare(b)));
  writeFileSync(join(o.target, 'web/package.json'), JSON.stringify(base, null, 2) + '\n'); written.push('web/package.json');

  // api: env lines and the composer.json that lists the plugins
  const envLines = fill(readFileSync(join(dir, 'api/_env.edition'), 'utf8'), tokens);
  mkdirSync(join(o.target, 'api'), { recursive: true });
  // `composer create-project --no-scripts` does not create .env: make it from .env.example (with our lines) when it is missing
  const envExample = join(o.target, 'api', '.env.example');
  const hadEnvExample = existsSync(envExample);
  writeFileSync(envExample, (hadEnvExample ? readFileSync(envExample, 'utf8') : '') + envLines);
  const envFile = join(o.target, 'api', '.env');
  if (existsSync(envFile)) writeFileSync(envFile, readFileSync(envFile, 'utf8') + envLines);
  else cpSync(envExample, envFile);
  const composerFile = join(o.target, 'api/composer.json');
  const composer = existsSync(composerFile) ? JSON.parse(readFileSync(composerFile, 'utf8')) : { name: `lasabro/${tokens.edition_id}`, type: 'project', require: { php: '^8.3' }, autoload: { 'psr-4': { 'App\\': 'app/', 'Database\\Seeders\\': 'database/seeders/' } }, 'minimum-stability': 'stable', 'prefer-stable': true };
  composer.require ??= {};
  const want = mode === 'monorepo' ? '@dev' : '^1.0';
  composer.require['lasabro/framework'] = want;
  for (const n of plugins) composer.require[starter.plugins.catalogue[n].composer] = want;
  Object.assign(composer.require, Object.fromEntries(Object.entries(starter.api?.require ?? {}).filter(([k]) => !(k in composer.require))));
  composer.require = Object.fromEntries(Object.entries(composer.require).sort(([a], [b]) => (a === 'php' ? -1 : b === 'php' ? 1 : a.localeCompare(b))));
  if (mode === 'monorepo') {
    const up = relative(join(o.target, 'api'), o.repoRoot ?? '').split('\\').join('/');
    composer.repositories = [
        {
          type: 'path',
          url: `${up}/kit/framework`,
          options: {
            symlink: true,
            versions: {
              'lasabro/framework': '1.x-dev',
            },
          },
        },
        { type: 'path', url: `${up}/plugins/*`, options: { symlink: true } },
      ];
  }
  writeFileSync(composerFile, JSON.stringify(composer, null, 4) + '\n'); written.push('api/composer.json');

  return { plugins, tokens, written };
}
