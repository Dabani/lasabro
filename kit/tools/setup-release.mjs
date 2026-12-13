#!/usr/bin/env node
/**
 * One-time (and repeatable) setup of what a release publishes to. Dependency-free, Node 20+. Every command is a DRY RUN until you add --yes.
 *
 *   node kit/tools/setup-release.mjs check              who you are on GitHub, which split repositories exist, which npm names are free
 *   node kit/tools/setup-release.mjs repos [--yes]      create the missing split repositories (public, empty)
 *   node kit/tools/setup-release.mjs packagist [--yes]  register the repositories on Packagist (they must already hold a commit: run the first release's split first)
 *   node kit/tools/setup-release.mjs packagist --update [--yes]   ask Packagist to re-read them (the release workflow does this)
 *
 * Environment:
 *   GITHUB_TOKEN        check/repos: a classic personal access token with the `public_repo` scope (delete it afterwards)
 *   PACKAGIST_USERNAME  packagist: your Packagist user name
 *   PACKAGIST_TOKEN     packagist: the API token of packagist.org/profile (not your password)
 * See docs/RELEASING.md for where each one comes from.
 */
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { composerPackages, npmPackages } from './release.mjs';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const config = JSON.parse(readFileSync(join(root, 'kit/tools/release.config.json'), 'utf8'));
const GH = 'https://api.github.com';

/** What has to be created: pure, so it is testable. existing = Set of repository names that already exist. */
export function reposToCreate(packages, existing) { return packages.filter((p) => !existing.has(p.repo)); }

export function repoPayload(pkg, cfg = config) {
  return {
    name: pkg.repo, private: false, auto_init: false, has_issues: false, has_wiki: false, has_projects: false,
    homepage: `https://github.com/${cfg.github.owner}/${cfg.github.monorepo}`,
    description: `Read-only split of ${pkg.dir} (${pkg.name}) from ${cfg.github.owner}/${cfg.github.monorepo}. Please send issues and pull requests there.`,
  };
}

async function gh(token, method, path, body) {
  const r = await fetch(GH + path, { method, headers: { Authorization: `Bearer ${token}`, Accept: 'application/vnd.github+json', 'X-GitHub-Api-Version': '2022-11-28', 'User-Agent': 'lasabro-setup-release' }, body: body ? JSON.stringify(body) : undefined });
  const text = await r.text();
  return { status: r.status, data: text ? JSON.parse(text) : null };
}

async function main() {
  const [cmd] = process.argv.slice(2); const yes = process.argv.includes('--yes');
  const pkgs = composerPackages(root); const owner = config.github.owner;
  if (!['check', 'repos', 'packagist'].includes(cmd)) { console.log('usage: setup-release.mjs check | repos [--yes] | packagist [--update] [--yes]'); process.exit(1); }

  if (cmd === 'packagist') {
    const { PACKAGIST_USERNAME: u, PACKAGIST_TOKEN: t } = process.env;
    if (!u || !t) throw new Error('set PACKAGIST_USERNAME and PACKAGIST_TOKEN (packagist.org > your profile > Show API Token)');
    const update = process.argv.includes('--update'); let bad = 0;
    for (const p of pkgs) {
      const url = `https://github.com/${owner}/${p.repo}`;
      if (!yes) { console.log(`[dry run] ${update ? 'update' : 'register'} ${p.name} <- ${url}`); continue; }
      const r = await fetch(`https://packagist.org/api/${update ? 'update-package' : 'create-package'}?username=${encodeURIComponent(u)}&apiToken=${encodeURIComponent(t)}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ repository: { url } }) });
      const ok = r.status === 200 || r.status === 202; if (!ok) bad++;
      console.log(`${ok ? '✔' : '✘'} ${p.name} (${r.status})${ok ? '' : ' ' + (await r.text()).slice(0, 200)}`);
    }
    if (!yes) console.log('\nNothing sent. Add --yes.');
    process.exit(bad ? 1 : 0);
  }

  const token = process.env.GITHUB_TOKEN;
  if (!token) throw new Error('set GITHUB_TOKEN (a classic personal access token with the public_repo scope)');
  const me = await gh(token, 'GET', '/user');
  if (me.status !== 200) throw new Error(`GitHub refused the token (${me.status}): ${me.data?.message}`);
  const isUser = me.data.login.toLowerCase() === owner.toLowerCase();
  console.log(`Signed in as ${me.data.login}; repositories go to ${isUser ? 'your account' : 'the organization'} ${owner}.`);

  const existing = new Set();
  for (const p of pkgs) { const r = await gh(token, 'GET', `/repos/${owner}/${p.repo}`); if (r.status === 200) existing.add(p.repo); }
  const todo = reposToCreate(pkgs, existing);

  if (cmd === 'check') {
    console.log(`\nSplit repositories: ${existing.size} of ${pkgs.length} exist${todo.length ? `; missing: ${todo.map((p) => p.repo).join(', ')}` : ''}`);
    console.log('\nnpm names (404 = free; the @lasabro scope itself needs an npm organization named "lasabro"):');
    for (const p of npmPackages(root)) { const r = await fetch(`https://registry.npmjs.org/${p.name.replace('/', '%2f')}`, { method: 'HEAD' }); console.log(`  ${p.name.padEnd(32)} ${r.status === 404 ? 'free' : r.status === 200 ? 'TAKEN (published already)' : r.status}`); }
    return;
  }

  console.log(`${existing.size} repositories already exist, ${todo.length} to create.`);
  let bad = 0;
  for (const p of todo) {
    if (!yes) { console.log(`[dry run] create ${owner}/${p.repo}`); continue; }
    const r = await gh(token, 'POST', isUser ? '/user/repos' : `/orgs/${owner}/repos`, repoPayload(p));
    if (r.status === 201) console.log(`✔ created ${owner}/${p.repo}`); else { bad++; console.log(`✘ ${p.repo}: ${r.status} ${r.data?.message ?? ''}`); }
  }
  if (!yes && todo.length) console.log('\nNothing created. Add --yes.');
  process.exit(bad ? 1 : 0);
}
if (process.argv[1] === fileURLToPath(import.meta.url)) main().catch((e) => { console.error(`✘ ${e.message}`); process.exit(1); });
