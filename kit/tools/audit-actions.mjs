#!/usr/bin/env node
/**
 * Lists the audit action codes written by the PHP code (AuditLogger::log('entity.verb', ...)) that the dashboard cannot describe
 * in words yet, i.e. whose entity or verb has no text in plugins/core/web/react/src/i18n/activity.ts (English block).
 *
 *   node kit/tools/audit-actions.mjs            report
 *   node kit/tools/audit-actions.mjs --check    exit 1 when an ENTITY is missing (a verb may fall back to its last word)
 *
 * Add the missing words to kit/tools/activity-labels.py (it generates activity.ts) in all four languages.
 */
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const SKIP = new Set(['node_modules', 'vendor', '.git', 'storage', 'baseline']);
function* walk(dir) {
  for (const n of readdirSync(dir)) {
    if (SKIP.has(n)) continue;
    const p = join(dir, n);
    const s = statSync(p);
    if (s.isDirectory()) yield* walk(p); else if (n.endsWith('.php')) yield p;
  }
}

const codes = new Set();
for (const dir of ['plugins', 'editions', 'kit']) {
  for (const f of walk(join(root, dir))) {
    for (const m of readFileSync(f, 'utf8').matchAll(/AuditLogger::log\(\s*'([a-z0-9_]+\.[a-z0-9_]*)'/g)) codes.add(m[1]);
  }
}

const src = readFileSync(join(root, 'plugins/core/web/react/src/i18n/activity.ts'), 'utf8');
const en = src.slice(src.indexOf('const en: D = {'), src.indexOf('const fr: D = {'));
const have = new Set([...en.matchAll(/'(activity\.[aev]\.[^']+)'/g)].map((m) => m[1]));

const noEntity = new Set(); const noVerb = []; let dynamic = 0;
for (const c of [...codes].sort()) {
  const [e, v = ''] = [c.slice(0, c.indexOf('.')), c.slice(c.indexOf('.') + 1)];
  if (c.endsWith('_')) { dynamic++; continue; }   // a prefix of a code built at run time (event.expense_<outcome>)
  if (have.has(`activity.a.${c}`)) continue;
  if (!have.has(`activity.e.${e}`)) noEntity.add(e);
  const last = v.split('_').filter(Boolean).pop() ?? v;
  if (v !== '' && !have.has(`activity.v.${v}`) && !have.has(`activity.v.${last}`)) noVerb.push(c);
}
console.log(`${codes.size} action codes found in PHP (${dynamic} are only prefixes of codes built at run time and are not checked)`);
console.log(`entities without a label: ${noEntity.size ? [...noEntity].join(', ') : 'none'}`);
console.log(`codes whose verb has no label (shown with the verb as plain words): ${noVerb.length}`);
for (const c of noVerb) console.log(`  ${c}`);
if (process.argv.includes('--check') && noEntity.size) process.exit(1);
