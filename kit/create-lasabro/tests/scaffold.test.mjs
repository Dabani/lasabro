import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, readFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { scaffold, slugify, describe, resolvePlugins, starterDir } from '../src/scaffold.mjs';

const starter = JSON.parse(readFileSync(join(starterDir(), 'starter.json'), 'utf8'));
const tmp = () => mkdtempSync(join(tmpdir(), 'lasabro-'));

test('names become identifiers', () => {
  assert.equal(slugify('LASABRO Sports'), 'sports');
  assert.equal(slugify('Kiyovu Sports Club'), 'kiyovu-sports-club');
  assert.equal(describe('Sports').edition_name, 'LASABRO Sports');
  assert.equal(describe('LASABRO Sports').edition_name, 'LASABRO Sports');
  assert.throws(() => describe('1'), /identifier/);
  assert.throws(() => describe('Sports', { primary: 'green' }), /primary/);
});

test('requirements are added to the requested plugins', () => {
  const p = resolvePlugins(starter, ['payroll']);
  for (const need of ['core', 'plugin-manager', 'hr', 'attendance', 'approvals', 'payroll']) assert.ok(p.includes(need), need);
  assert.throws(() => resolvePlugins(starter, ['nope']), /Unknown plugin/);
});

test('a standalone edition has no leftover token and the right dependencies', () => {
  const t = tmp();
  const r = scaffold({ name: 'Sports', target: t, plugins: ['hr'] });
  const composer = JSON.parse(readFileSync(join(t, 'api/composer.json'), 'utf8'));
  assert.equal(composer.require['lasabro/framework'], '^1.0');
  assert.equal(composer.require['lasabro/hr'], '^1.0');
  assert.equal(composer.repositories, undefined);
  const web = JSON.parse(readFileSync(join(t, 'web/package.json'), 'utf8'));
  assert.equal(web.name, 'lasabro-sports-web');
  assert.equal(web.dependencies['@lasabro/hr-react'], '^1.0.0');
  assert.equal(web.dependencies['@lasabro/core-react'], '^1.0.0');
  assert.equal(web.dependencies['@lasabro/ui'], '^1.0.0');
  for (const f of ['web/index.html', 'web/vite.config.ts', 'api/config/edition.php', 'api/database/seeders/EditionSeeder.php', 'api/.env.example']) {
    const text = readFileSync(join(t, f), 'utf8');
    assert.ok(!/\{\{(edition|package|primary|secondary|year)\w*\}\}/.test(text), `${f} still has a token`);
  }
  assert.match(readFileSync(join(t, 'web/index.html'), 'utf8'), /<title>LASABRO Sports<\/title>/);
  assert.match(readFileSync(join(t, 'web/vite.config.ts'), 'utf8'), /sports\.lasabro\.test/);
  assert.match(readFileSync(join(t, 'api/.env.example'), 'utf8'), /LASABRO_EDITION=sports/);
  assert.ok(existsSync(join(t, 'web/.gitignore')) && !existsSync(join(t, 'web/_gitignore')));
  assert.ok(existsSync(join(t, 'web/src/App.tsx')) && existsSync(join(t, 'web/public/favicon.svg')));
  assert.ok(r.plugins.includes('plugin-manager'));
});

test('a monorepo edition points Composer at the checkout', () => {
  const repo = tmp(); const t = join(repo, 'editions/sports');
  scaffold({ name: 'Sports', target: t, mode: 'monorepo', repoRoot: repo });
  const composer = JSON.parse(readFileSync(join(t, 'api/composer.json'), 'utf8'));
  assert.equal(composer.require['lasabro/framework'], '@dev');
  assert.deepEqual(composer.repositories.map((r) => r.url), ['../../../kit/framework', '../../../plugins/*']);
  assert.equal(JSON.parse(readFileSync(join(t, 'web/package.json'), 'utf8')).dependencies['@lasabro/ui'], '*');
});

test('it refuses to overwrite', () => {
  const t = tmp();
  scaffold({ name: 'Sports', target: t });
  assert.throws(() => scaffold({ name: 'Sports', target: t }), /already exists/);
});
