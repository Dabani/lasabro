import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { validate } from '../check-contracts.mjs';

const schema = JSON.parse(readFileSync(new URL('../../contracts/manifest.schema.json', import.meta.url), 'utf8'));
const ok = { id: 'Lasabro.Hr', provider: 'Lasabro\\Hr\\HrServiceProvider', tier: 'domain', requires: { 'Lasabro.Core': '^1.0' }, declares: ['menu'] };

test('a valid manifest passes', () => assert.deepEqual(validate(schema, ok), []));
test('a bad id, tier, unknown key and duplicate declares are all reported', () => {
  const errs = validate(schema, { ...ok, id: 'hr', tier: 'other', colour: 'red', declares: ['menu', 'menu'] });
  assert.equal(errs.length, 4, errs.join('\n'));
});
test('provider and id are required', () => assert.equal(validate(schema, {}).length, 2));
