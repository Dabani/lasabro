#!/usr/bin/env node
/**
 * Release helper of the monorepo (docs/RELEASING.md).
 *
 *   node kit/tools/release.mjs plan [--json]          what a release splits and publishes; exits 1 when versions or internal ranges disagree
 *   node kit/tools/release.mjs set-version 1.0.0      versions of every npm package and the `^1.0.0` ranges between them
 *   node kit/tools/release.mjs metadata               add repository/homepage/bugs/public access to every npm package (needed for `npm publish --provenance`)
 *   node kit/tools/release.mjs plan --strict          plan, and also fail when that metadata is missing (used by the release workflow)
 *   node kit/tools/release.mjs order                  npm publish order (dependencies first), one package directory per line
 *   node kit/tools/release.mjs split v1.0.0 [--push]  subtree-split every Composer package and tag it in its read-only repository (dry run without --push)
 */
import { execFileSync } from 'node:child_process';
import { existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const DEFAULT_ROOT = join(HERE, '..', '..');
const read = (p) => JSON.parse(readFileSync(p, 'utf8'));

function expand(root, pattern) {
  if (!pattern.includes('*')) return existsSync(join(root, pattern)) ? [pattern] : [];
  const [head, ...rest] = pattern.split('*');
  const tail = rest.join('*');
  const base = join(root, head);
  if (!existsSync(base)) return [];
  return readdirSync(base).sort().map((n) => `${head}${n}${tail}`).filter((p) => existsSync(join(root, p)));
}

export function npmPackages(root = DEFAULT_ROOT, config = read(join(root, 'kit/tools/release.config.json'))) {
  return config.npm.flatMap((p) => expand(root, p)).filter((d) => existsSync(join(root, d, 'package.json')))
    .map((dir) => ({ dir, ...pick(read(join(root, dir, 'package.json'))) }));
}
const pick = (p) => ({ name: p.name, version: p.version, deps: { ...p.dependencies, ...p.peerDependencies } });

export function composerPackages(root = DEFAULT_ROOT, config = read(join(root, 'kit/tools/release.config.json'))) {
  const out = [];
  for (const [dir, repo] of Object.entries(config.composer)) out.push({ dir, name: read(join(root, dir, 'composer.json')).name, repo: config.github.repoPrefix + repo });
  for (const dir of expand(root, config.composerPlugins)) {
    const c = join(root, dir, 'composer.json');
    if (existsSync(c)) out.push({ dir, name: read(c).name, repo: config.github.repoPrefix + dir.split('/').pop() });
  }
  return out;
}

/** Dependencies first. Throws on a cycle. */
export function publishOrder(pkgs) {
  const byName = new Map(pkgs.map((p) => [p.name, p]));
  const out = []; const state = new Map();
  const visit = (p, trail = []) => {
    if (state.get(p.name) === 2) return;
    if (state.get(p.name) === 1) throw new Error(`dependency cycle: ${[...trail, p.name].join(' -> ')}`);
    state.set(p.name, 1);
    for (const d of Object.keys(p.deps)) if (byName.has(d)) visit(byName.get(d), [...trail, p.name]);
    state.set(p.name, 2); out.push(p);
  };
  pkgs.forEach((p) => visit(p));
  return out;
}

export function problems(root = DEFAULT_ROOT) {
  const pkgs = npmPackages(root); const names = new Set(pkgs.map((p) => p.name));
  const versions = new Set(pkgs.map((p) => p.version));
  const errs = [];
  if (versions.size > 1) errs.push(`npm packages do not share one version: ${[...versions].join(', ')}`);
  const v = [...versions][0];
  for (const p of pkgs) for (const [d, range] of Object.entries(p.deps)) {
    if (names.has(d) && range !== '*' && range !== `^${v}`) errs.push(`${p.name} depends on ${d}@${range}, expected ^${v} (or * in the monorepo)`);
  }
  try { publishOrder(pkgs); } catch (e) { errs.push(e.message); }
  return errs;
}

/** What npm needs to publish with provenance and a public scope: repository (matching the GitHub repo that runs the workflow), homepage, bugs, license, public access. */
export function metadataFor(pkgDir, config) {
  const { owner, monorepo } = config.github; const base = `https://github.com/${owner}/${monorepo}`;
  return { repository: { type: 'git', url: `git+${base}.git`, directory: pkgDir }, homepage: `${base}#readme`, bugs: { url: `${base}/issues` }, publishConfig: { access: 'public' } };
}

export function applyMetadata(root) {
  const config = read(join(root, 'kit/tools/release.config.json')); let n = 0;
  for (const { dir } of npmPackages(root, config)) {
    const file = join(root, dir, 'package.json'); const p = read(file);
    const before = JSON.stringify(p);
    Object.assign(p, metadataFor(dir, config)); p.license ??= 'MIT';
    if (JSON.stringify(p) !== before) { writeFileSync(file, JSON.stringify(p, null, 2) + '\n'); n++; }
  }
  return n;
}

export function metadataProblems(root = DEFAULT_ROOT) {
  const config = read(join(root, 'kit/tools/release.config.json'));
  return npmPackages(root, config).flatMap(({ dir, name }) => {
    const p = read(join(root, dir, 'package.json')); const want = metadataFor(dir, config);
    const errs = [];
    if (p.repository?.url !== want.repository.url || p.repository?.directory !== dir) errs.push(`${name}: repository must be ${want.repository.url} (directory ${dir}): run node kit/tools/release.mjs metadata`);
    if (p.publishConfig?.access !== 'public') errs.push(`${name}: publishConfig.access must be public`);
    return errs;
  });
}

export function setVersion(root, version) {
  if (!/^\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?$/.test(version)) throw new Error('version must look like 1.0.0 or 1.0.0-rc.1');
  const pkgs = npmPackages(root); const names = new Set(pkgs.map((p) => p.name));
  for (const { dir } of pkgs) {
    const file = join(root, dir, 'package.json');
    const p = read(file);
    p.version = version;
    for (const k of ['dependencies', 'peerDependencies']) for (const d of Object.keys(p[k] ?? {})) if (names.has(d)) p[k][d] = `^${version}`;
    writeFileSync(file, JSON.stringify(p, null, 2) + '\n');
  }
  applyMetadata(root);
  return pkgs.length;
}

function main() {
  const [cmd, arg] = process.argv.slice(2);
  const root = DEFAULT_ROOT;
  if (cmd === 'plan') {
    const cfg = read(join(root, 'kit/tools/release.config.json'));
    const npm = publishOrder(npmPackages(root)); const composer = composerPackages(root); const errs = [...problems(root), ...(process.argv.includes('--strict') ? metadataProblems(root) : [])];
    if (process.argv.includes('--json')) { console.log(JSON.stringify({ composer, npm: npm.map(({ dir, name, version }) => ({ dir, name, version })), problems: errs })); }
    else {
      console.log(`Composer packages to split (${composer.length}) into github.com/${cfg.github.owner}/<repo>:`);
      for (const c of composer) console.log(`  ${c.dir.padEnd(24)} ${c.name.padEnd(26)} -> ${c.repo}`);
      console.log(`\nnpm packages in publish order (${npm.length}):`);
      for (const p of npm) console.log(`  ${p.name.padEnd(30)} ${p.version}  (${p.dir})`);
      console.log(errs.length ? `\n${errs.length} problem(s):\n  ${errs.join('\n  ')}` : '\nversions and ranges agree');
    }
    process.exit(errs.length ? 1 : 0);
  } else if (cmd === 'set-version') {
    console.log(`${setVersion(root, arg ?? '')} npm packages set to ${arg}`);
  } else if (cmd === 'metadata') {
    console.log(`${applyMetadata(root)} package.json file(s) updated (repository, homepage, bugs, public access)`);
  } else if (cmd === 'order') {
    publishOrder(npmPackages(root)).forEach((p) => console.log(p.dir));
  } else if (cmd === 'split') {
    if (!/^v\d+\.\d+\.\d+/.test(arg ?? '')) throw new Error('give the tag, for example v1.0.0');
    const cfg = read(join(root, 'kit/tools/release.config.json')); const push = process.argv.includes('--push');
    const token = process.env.SPLIT_TOKEN;
    if (push && !token) throw new Error('SPLIT_TOKEN (a token allowed to push to the split repositories) is not set');
    for (const c of composerPackages(root)) {
      const url = `https://x-access-token:${token ?? '<token>'}@github.com/${cfg.github.owner}/${c.repo}.git`;
      const show = (s) => s.replace(url, `https://github.com/${cfg.github.owner}/${c.repo}.git`);
      if (!push) { console.log(`[dry run] git subtree split --prefix=${c.dir}  ->  ${show(url)}  ${cfg.branch} + ${arg}`); continue; }
      const sha = execFileSync('git', ['subtree', 'split', `--prefix=${c.dir}`], { cwd: root, encoding: 'utf8' }).trim();
      const pushRef = (ref) => {
        try { execFileSync('git', ['push', '--force', url, ref], { cwd: root, stdio: 'pipe' }); }
        catch (e) { throw new Error(`push to ${cfg.github.owner}/${c.repo} failed: ${String(e.stderr || e.message).split(token).join('***').trim()}`); }
      };
      pushRef(`${sha}:refs/heads/${cfg.branch}`);
      pushRef(`${sha}:refs/tags/${arg}`);
      console.log(`✔ ${c.dir} -> ${cfg.github.owner}/${c.repo} ${arg} (${sha.slice(0, 7)})`);
    }
  } else { console.log('usage: release.mjs plan [--strict] | metadata | order | set-version <x.y.z> | split <vX.Y.Z> [--push]'); process.exit(1); }
}
if (process.argv[1] === fileURLToPath(import.meta.url)) { try { main(); } catch (e) { console.error(`✘ ${e.message}`); process.exit(1); } }
