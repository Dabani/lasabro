import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, mkdirSync, writeFileSync, readFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { scaffold, slugify, describe, cleanName, resolvePlugins, starterDir } from '../src/scaffold.mjs';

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
  assert.match(readFileSync(join(t, 'api/.env'), 'utf8'), /LASABRO_EDITION=sports/);   // key:generate needs a .env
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
  assert.deepEqual(composer.repositories[0].options.versions, {
    'lasabro/framework': '1.x-dev',
  });
  assert.equal(JSON.parse(readFileSync(join(t, 'web/package.json'), 'utf8')).dependencies['@lasabro/ui'], '*');
});

test('it refuses to overwrite', () => {
  const t = tmp();
  scaffold({ name: 'Sports', target: t });
  assert.throws(() => scaffold({ name: 'Sports', target: t }), /already exists/);
});

test('an edition boots on a Laravel skeleton: its users migration is removed, the packages the plugins use are required, the auth config is LASABRO\'s', () => {
  const t = tmp();
  mkdirSync(join(t, 'api/database/migrations'), { recursive: true }); mkdirSync(join(t, 'api/config'), { recursive: true });
  const users = join(t, 'api/database/migrations/0001_01_01_000000_create_users_table.php');
  const cache = join(t, 'api/database/migrations/0001_01_01_000001_create_cache_table.php');
  writeFileSync(users, '<?php'); writeFileSync(cache, '<?php'); writeFileSync(join(t, 'api/config/auth.php'), '<?php // skeleton');
  writeFileSync(join(t, 'api/composer.json'), JSON.stringify({ require: { php: '^8.3', 'laravel/framework': '^13.17' } }));
  scaffold({ name: 'Sports', target: t, force: true });
  assert.ok(!existsSync(users) && existsSync(cache));
  const composer = JSON.parse(readFileSync(join(t, 'api/composer.json'), 'utf8'));
  for (const need of ['laravel/sanctum', 'stevebauman/purify', 'maatwebsite/excel', 'dompdf/dompdf', 'laravel/reverb']) assert.ok(composer.require[need], need);
  assert.equal(composer.require['laravel/framework'], '^13.17');
  const auth = readFileSync(join(t, 'api/config/auth.php'), 'utf8');
  assert.match(auth, /Lasabro\\Core\\Models\\User/); assert.ok(!/Clients/.test(auth));
  for (const f of ['bootstrap/app.php', 'routes/api.php', 'routes/channels.php', 'config/sanctum.php', 'database/seeders/DatabaseSeeder.php']) assert.ok(existsSync(join(t, 'api', f)), f);
});

test('a name typed with its quotes is the same name, and the edition gets the right identifier', () => {
  assert.equal(cleanName('  "LASABRO Church"  '), 'LASABRO Church');
  assert.equal(cleanName("'Church'"), 'Church');
  assert.equal(cleanName('\u201cLASABRO Church\u201d'), 'LASABRO Church');
  const d = describe('"LASABRO Church"');
  assert.equal(d.edition_name, 'LASABRO Church'); assert.equal(d.edition_id, 'church'); assert.equal(d.edition_domain, 'church.lasabro.test');
  assert.equal(describe('Eglise Saint-Jean 2').edition_name, 'LASABRO Eglise Saint-Jean 2');
  assert.equal(describe('Église').edition_name, 'LASABRO Église');
});

test('a name that would break the generated files is refused with a clear message', () => {
  for (const bad of ['Church\'s', 'A"B', 'Sports & Co', 'Back\\slash', '$HOME', 'a<b>', '', '   ', '"']) assert.throws(() => describe(bad), /not a valid edition name|identifier/, JSON.stringify(bad));
});

test('the generated env file parses: no quote ends up inside a quoted value', () => {
  const t = tmp();
  scaffold({ name: '"LASABRO Church"', target: t });
  const env = readFileSync(join(t, 'api/.env'), 'utf8');
  assert.match(env, /^LASABRO_EDITION=church$/m);
  assert.match(env, /^LASABRO_EDITION_NAME="LASABRO Church"$/m);
  for (const line of env.split('\n').filter((l) => /="/.test(l))) assert.equal((line.match(/"/g) ?? []).length, 2, line);
});
