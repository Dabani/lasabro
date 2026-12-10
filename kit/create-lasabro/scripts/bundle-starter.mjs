// Copies ../starter into ./starter so the published package carries its template. Run by `npm pack` / `npm publish` (prepack).
import { cpSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
const here = join(dirname(fileURLToPath(import.meta.url)), '..');
rmSync(join(here, 'starter'), { recursive: true, force: true });
cpSync(join(here, '..', 'starter'), join(here, 'starter'), { recursive: true, filter: (s) => !/README\.md$|starter\.base\.json$/.test(s) });
console.log('starter bundled');
