import { test } from 'node:test';
import assert from 'node:assert/strict';
import { cpSync, mkdtempSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { applyMetadata, composerPackages, metadataProblems, npmPackages, problems, publishOrder, setVersion } from '../release.mjs';

test('the real repository has an acyclic publish order, dependencies first', () => {
  const order = publishOrder(npmPackages()).map((p) => p.name);
  assert.ok(order.indexOf('@lasabro/kit') < order.indexOf('@lasabro/kit-react'));
  assert.ok(order.indexOf('@lasabro/ui') < order.indexOf('@lasabro/hr-react'));
  assert.equal(order.at(-1), 'create-lasabro');
});
test('every plugin and the framework are split', () => {
  const names = composerPackages().map((c) => c.name);
  assert.ok(names.includes('lasabro/framework') && names.includes('lasabro/core') && names.includes('lasabro/payroll'));
});
test('a cycle is reported', () => {
  assert.throws(() => publishOrder([{ name: 'a', deps: { b: '*' } }, { name: 'b', deps: { a: '*' } }]), /cycle/);
});
test('set-version rewrites versions and internal ranges only', () => {
  const root = mkdtempSync(join(tmpdir(), 'rel-'));
  mkdirSync(join(root, 'kit/tools'), { recursive: true });
  cpSync(new URL('../release.config.json', import.meta.url), join(root, 'kit/tools/release.config.json'));
  for (const [dir, name, deps] of [['kit/web-core', '@lasabro/kit', {}], ['kit/ui', '@lasabro/ui', { '@lasabro/kit': '*', react: '^19.0.0' }]]) {
    mkdirSync(join(root, dir), { recursive: true });
    writeFileSync(join(root, dir, 'package.json'), JSON.stringify({ name, version: '0.1.0', dependencies: deps }));
  }
  assert.equal(setVersion(root, '1.0.0'), 2);
  const ui = JSON.parse(readFileSync(join(root, 'kit/ui/package.json'), 'utf8'));
  assert.equal(ui.version, '1.0.0'); assert.equal(ui.dependencies['@lasabro/kit'], '^1.0.0'); assert.equal(ui.dependencies.react, '^19.0.0');
  assert.deepEqual(problems(root), []);
  assert.throws(() => setVersion(root, 'one'), /version must/);
});

test('metadata makes every package publishable with provenance, and the check notices when it is missing', () => {
  const root = mkdtempSync(join(tmpdir(), 'rel-'));
  mkdirSync(join(root, 'kit/tools'), { recursive: true });
  cpSync(new URL('../release.config.json', import.meta.url), join(root, 'kit/tools/release.config.json'));
  mkdirSync(join(root, 'kit/ui'), { recursive: true });
  writeFileSync(join(root, 'kit/ui/package.json'), JSON.stringify({ name: '@lasabro/ui', version: '1.0.0' }));
  assert.equal(metadataProblems(root).length, 2);
  assert.equal(applyMetadata(root), 1);
  assert.deepEqual(metadataProblems(root), []);
  const p = JSON.parse(readFileSync(join(root, 'kit/ui/package.json'), 'utf8'));
  assert.equal(p.repository.url, 'git+https://github.com/Dabani/lasabro.git'); assert.equal(p.repository.directory, 'kit/ui'); assert.equal(p.license, 'MIT');
  assert.equal(applyMetadata(root), 0);
});

test('the split command runs in dry-run mode and lists every Composer package', async () => {
  const { execFileSync } = await import('node:child_process');
  const out = execFileSync('node', [new URL('../release.mjs', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1'), 'split', 'v1.0.0'], { encoding: 'utf8' });
  assert.equal(out.trim().split('\n').filter((l) => l.startsWith('[dry run]')).length, 23);
  assert.ok(!/x-access-token/.test(out));
});
