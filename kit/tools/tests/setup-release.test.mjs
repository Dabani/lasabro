import { test } from 'node:test';
import assert from 'node:assert/strict';
import { composerPackages } from '../release.mjs';
import { repoPayload, reposToCreate } from '../setup-release.mjs';

test('only the missing repositories are created, one per Composer package', () => {
  const all = composerPackages();
  assert.equal(all.length, 23);
  assert.equal(new Set(all.map((p) => p.repo)).size, 23);
  const todo = reposToCreate(all, new Set(['lasabro-framework', 'lasabro-core']));
  assert.equal(todo.length, 21);
  assert.ok(!todo.some((p) => p.repo === 'lasabro-core'));
});
test('a split repository is public, empty and has no issue tracker of its own', () => {
  const p = repoPayload({ repo: 'lasabro-hr', dir: 'plugins/hr', name: 'lasabro/hr' });
  assert.equal(p.name, 'lasabro-hr'); assert.equal(p.private, false); assert.equal(p.auto_init, false); assert.equal(p.has_issues, false);
  assert.match(p.description, /Read-only split of plugins\/hr/);
});
