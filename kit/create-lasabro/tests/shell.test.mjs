import { test } from 'node:test';
import assert from 'node:assert/strict';
import { quoteArg } from '../src/shell.mjs';

test('on Windows every argument is quoted, so cmd.exe keeps the ^ of ^13.0', () => {
  assert.equal(quoteArg('^13.0', 'win32'), '"^13.0"');
  assert.equal(quoteArg('LASABRO Demo', 'win32'), '"LASABRO Demo"');
  assert.equal(quoteArg('say "hi"', 'win32'), '"say \\"hi\\""');
});
test('elsewhere arguments are passed untouched (no shell is used)', () => {
  assert.equal(quoteArg('^13.0', 'linux'), '^13.0');
});
