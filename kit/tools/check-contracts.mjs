#!/usr/bin/env node
/**
 * Checks every plugin (plugins/<name>/composer.json) and the theme presets against kit/contracts/*.schema.json.
 * A small validator for the keywords the schemas use (type, required, properties, additionalProperties, pattern, enum, items,
 * uniqueItems, minLength, minimum, maximum), so the check needs no npm package.
 *   node kit/tools/check-contracts.mjs
 */
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const json = (p) => JSON.parse(readFileSync(p, 'utf8'));

export function validate(schema, value, path = '$') {
  const errors = [];
  const type = (v) => (Array.isArray(v) ? 'array' : v === null ? 'null' : Number.isInteger(v) ? 'integer' : typeof v);
  if (schema.enum && !schema.enum.includes(value)) errors.push(`${path}: must be one of ${schema.enum.join(', ')}`);
  if (schema.type) {
    const ok = schema.type === 'number' ? typeof value === 'number' : type(value) === schema.type;
    if (!ok) return [`${path}: must be ${schema.type}`];
  }
  if (typeof value === 'string') {
    if (schema.minLength && value.length < schema.minLength) errors.push(`${path}: too short`);
    if (schema.pattern && !new RegExp(schema.pattern).test(value)) errors.push(`${path}: "${value}" does not match ${schema.pattern}`);
  }
  if (typeof value === 'number') {
    if (schema.minimum !== undefined && value < schema.minimum) errors.push(`${path}: below ${schema.minimum}`);
    if (schema.maximum !== undefined && value > schema.maximum) errors.push(`${path}: above ${schema.maximum}`);
  }
  if (Array.isArray(value)) {
    if (schema.uniqueItems && new Set(value).size !== value.length) errors.push(`${path}: items must be unique`);
    if (schema.items) value.forEach((v, i) => errors.push(...validate(schema.items, v, `${path}[${i}]`)));
  }
  if (value && typeof value === 'object' && !Array.isArray(value)) {
    for (const k of schema.required ?? []) if (!(k in value)) errors.push(`${path}: "${k}" is required`);
    for (const [k, v] of Object.entries(value)) {
      if (schema.properties?.[k]) errors.push(...validate(schema.properties[k], v, `${path}.${k}`));
      else if (schema.additionalProperties === false) errors.push(`${path}: unknown property "${k}"`);
      else if (typeof schema.additionalProperties === 'object') errors.push(...validate(schema.additionalProperties, v, `${path}.${k}`));
    }
  }
  return errors;
}

function main() {
  const manifestSchema = json(join(root, 'kit/contracts/manifest.schema.json'));
  const themeSchema = json(join(root, 'kit/contracts/theme-tokens.schema.json'));
  let bad = 0; let count = 0;
  const report = (label, errs) => { count++; if (errs.length) { bad++; console.error(`✘ ${label}\n  ${errs.join('\n  ')}`); } };

  for (const name of readdirSync(join(root, 'plugins')).sort()) {
    const file = join(root, 'plugins', name, 'composer.json');
    if (!existsSync(file)) continue;
    const c = json(file);
    const m = c.extra?.lasabro;
    const errs = m ? validate(manifestSchema, m, 'extra.lasabro') : ['extra.lasabro is missing'];
    if (c.type !== 'lasabro-plugin') errs.push('type must be "lasabro-plugin"');
    if (m && c.name !== `lasabro/${name}`) errs.push(`name "${c.name}" must be lasabro/${name}`);
    if (m && m.frontends?.react) {
      const web = join(root, 'plugins', name, 'web/react/package.json');
      if (!existsSync(web)) errs.push('frontends.react is declared but web/react/package.json does not exist');
      else if (json(web).name !== m.frontends.react) errs.push(`web package is "${json(web).name}", manifest says "${m.frontends.react}"`);
    }
    report(`plugins/${name}`, errs);
  }

  const theme = readFileSync(join(root, 'kit/web-core/src/theme.ts'), 'utf8');
  for (const m of theme.matchAll(/'?([\w-]+)'?:\s*\{\s*\n?\s*tokens:\s*(\{[^}]*\})/g)) {
    // eslint-disable-next-line no-new-func
    const tokens = new Function(`const FONT='x'; return (${m[2].replace(/fontFamily: FONT/, "fontFamily: 'x'")});`)();
    report(`theme preset ${m[1]}`, validate(themeSchema, tokens, 'tokens'));
  }
  console.log(`${count - bad} of ${count} checked items satisfy the contracts`);
  process.exit(bad ? 1 : 0);
}
if (process.argv[1] === fileURLToPath(import.meta.url)) main();
