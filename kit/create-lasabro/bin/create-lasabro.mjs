#!/usr/bin/env node
import { spawnSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { resolve, join } from 'node:path';
import { createInterface } from 'node:readline/promises';
import { cleanName, scaffold, slugify, starterDir } from '../src/scaffold.mjs';
import { quoteArg } from '../src/shell.mjs';
import { mkdirSync } from 'node:fs';
import { readFileSync } from 'node:fs';

const HELP = `create-lasabro: new LASABRO edition

  npm create lasabro@latest [folder] -- [options]
  npx create-lasabro [folder] [options]

  --name "LASABRO Sports"    display name (asked when missing)
  --plugins hr,leave,payroll plugins besides the defaults (core, plugin-manager); their requirements are added
  --primary #177306          colours (defaults: LASABRO green and red-brown)
  --secondary #731706
  --no-skeleton              do not run \`composer create-project laravel/laravel\` (api/ already holds a Laravel app)
  --install                  then run composer update, npm install and npm run plugins:sync
  --list                     list the available plugins and stop
  --monorepo <checkout>      depend on a LASABRO checkout (path repositories, `*` ranges) instead of the published packages
  --force                    write into a folder that already has files
`;

function parse(argv) {
  const o = { _: [] };
  for (let i = 0; i < argv.length; i++) {
    const a = argv[i];
    if (!a.startsWith('--')) { o._.push(a); continue; }
    const k = a.slice(2);
    if (['no-skeleton', 'install', 'force', 'list', 'help'].includes(k)) o[k] = true; else o[k] = argv[++i];
  }
  return o;
}
const run = (cmd, args, cwd) => {
  // Windows needs a shell for composer.bat / npm.cmd; one command string (quoted arguments) avoids Node's "shell option with args" warning
  const r = process.platform === 'win32'
    ? spawnSync([cmd, ...args.map((a) => quoteArg(a))].join(' '), { cwd, stdio: 'inherit', shell: true })
    : spawnSync(cmd, args, { cwd, stdio: 'inherit' });
  if (r.status !== 0) { console.error(`✘ ${cmd} ${args.join(' ')} failed`); process.exit(r.status ?? 1); }
};

const o = parse(process.argv.slice(2));
if (o.help) { console.log(HELP); process.exit(0); }
const starter = JSON.parse(readFileSync(join(starterDir(), 'starter.json'), 'utf8'));
if (o.list) { for (const [n, p] of Object.entries(starter.plugins.catalogue)) console.log(`${n.padEnd(16)} ${p.id.padEnd(24)} ${p.tier.padEnd(8)} requires: ${p.requires.join(', ') || '-'}`); process.exit(0); }

let name = cleanName(o.name);
if (!name) {
  const rl = createInterface({ input: process.stdin, output: process.stdout });
  name = cleanName(await rl.question('Name of the edition (for example LASABRO Sports): '));
  rl.close();
}
if (!name) { console.error('A name is required.'); process.exit(1); }
const target = resolve(o._[0] ?? slugify(name));

try {
  console.log(`Creating ${name} in ${target}`);
  if (!o['no-skeleton'] && !existsSync(join(target, 'api/artisan'))) {
    mkdirSync(target, { recursive: true });
    // absolute directory and a working folder that certainly exists: the call does not depend on `target` being the current folder
    run('composer', ['create-project', starter.skeleton.composer, join(target, 'api'), starter.skeleton.constraint, '--no-interaction', '--prefer-dist', '--no-scripts'], process.cwd());
  }
  const r = scaffold({ name, target, mode: o.monorepo ? 'monorepo' : 'standalone', repoRoot: o.monorepo ? resolve(o.monorepo) : undefined, plugins: o.plugins ? o.plugins.split(',').map((s) => s.trim()).filter(Boolean) : [], primary: o.primary, secondary: o.secondary, force: o.force || existsSync(join(target, 'api/artisan')) });
  console.log(`Plugins: ${r.plugins.join(', ')}`);
  if (o.install) {
    run('composer', ['update', '--no-interaction'], join(target, 'api'));
    run('npm', ['install'], join(target, 'web'));
    run('npm', ['run', 'plugins:sync'], join(target, 'web'));
  }
  console.log(`
Next steps
  cd ${join(target, 'api')}
${o.install ? '' : '  composer update && php artisan key:generate\n'}  php artisan migrate
  php artisan lasabro:plugin:activate --all
  php artisan db:seed --class=EditionSeeder        # first organization and administrator
  cd ../web ${o.install ? '' : '&& npm install && npm run plugins:sync '}&& npm run dev
`);
} catch (e) { console.error(`✘ ${e.message}`); process.exit(1); }
