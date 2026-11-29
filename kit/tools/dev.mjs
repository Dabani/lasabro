#!/usr/bin/env node
/**
 * LASABRO dev launcher: starts everything an edition needs in one terminal, stops it all on Ctrl+C.
 *
 *   node kit/tools/dev.mjs --edition enterprise
 *   node kit/tools/dev.mjs --edition enterprise --schedule      also run the scheduler
 *   node kit/tools/dev.mjs --edition enterprise --no-reverb     skip Reverb
 *   node kit/tools/dev.mjs --edition enterprise --no-web        backend services only
 *
 * Layout (by convention):
 *   editions/<edition>/api   Laravel API, served by Laragon's Apache at http://api.<edition>.lasabro.test
 *   editions/<edition>/web   Vite frontend, at http://<edition>.lasabro.test (port below)
 * Optional editions/<edition>/dev.json overrides the ports:  { "vitePort": 5174, "reverbPort": 8081 }
 *
 * The PHP API itself is NOT started here: Laragon's web server already serves it (no "php artisan serve").
 */
import { spawn, spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { lookup } from 'node:dns/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import http from 'node:http';
import net from 'node:net';
import https from 'node:https';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const argv = process.argv.slice(2);
const opt = (name, fallback) => {
  const i = argv.indexOf(`--${name}`);
  return i >= 0 && argv[i + 1] && !argv[i + 1].startsWith('--') ? argv[i + 1] : fallback;
};
const has = (name) => argv.includes(`--${name}`);

const edition = opt('edition', 'enterprise');
const editionDir = path.join(root, 'editions', edition);
const apiDir = path.join(editionDir, 'api');
const webDir = path.join(editionDir, 'web');
for (const dir of [apiDir, webDir]) {
  if (!existsSync(dir)) {
    console.error(`Missing folder: ${dir}`);
    process.exit(1);
  }
}

let cfg = { vitePort: 5173, reverbPort: 8080 };
const cfgFile = path.join(editionDir, 'dev.json');
if (existsSync(cfgFile)) cfg = { ...cfg, ...JSON.parse(readFileSync(cfgFile, 'utf8')) };

const webHost = `${edition}.lasabro.test`;
const apiHost = `api.${edition}.lasabro.test`;
const isWin = process.platform === 'win32';

// HTTPS for the frontend dev server: used automatically when a certificate made by mkcert exists in <repo>/.certs
//   .certs/<edition>.lasabro.test.pem  and  .certs/<edition>.lasabro.test-key.pem      (--http forces plain http)
const certFile = path.join(root, '.certs', `${edition}.lasabro.test.pem`);
const keyFile = path.join(root, '.certs', `${edition}.lasabro.test-key.pem`);
const useHttps = existsSync(certFile) && existsSync(keyFile) && !has('http');
const scheme = useHttps ? 'https' : 'http';
const apiUrl = process.env.VITE_API_URL || `http://${apiHost}`;   // what the Vite proxy forwards to

// ---- what to run -------------------------------------------------------------------------------
const services = [
  // queue:listen (not work) so code changes are picked up without a restart
  { name: 'queue', color: 36, cwd: apiDir, cmd: 'php artisan queue:listen --tries=1' },
];
if (!has('no-reverb')) {
  if (existsSync(path.join(apiDir, 'vendor', 'laravel', 'reverb'))) {
    services.push({ name: 'reverb', color: 35, cwd: apiDir, cmd: `php artisan reverb:start --port=${cfg.reverbPort}` });
  } else {
    console.warn('! laravel/reverb is not installed in the API: skipping Reverb');
  }
}
if (has('schedule')) {
  services.push({ name: 'schedule', color: 33, cwd: apiDir, cmd: 'php artisan schedule:work' });
}
if (!has('no-web')) {
  services.push({
    name: 'web', color: 32, cwd: webDir,
    cmd: `npm run dev -- --port ${cfg.vitePort} --strictPort`,
    env: {
      VITE_API_URL: apiUrl,   // plain http by default (server-to-server on this machine)
      ...(useHttps ? { VITE_DEV_HTTPS_CERT: certFile, VITE_DEV_HTTPS_KEY: keyFile } : {}),
    },
  });
}

// ---- preflight ---------------------------------------------------------------------------------
for (const host of [webHost, apiHost]) {
  try {
    const { address } = await lookup(host);
    if (address !== '127.0.0.1') console.warn(`! ${host} resolves to ${address}, expected 127.0.0.1`);
  } catch {
    console.warn(`! ${host} does not resolve: add  127.0.0.1  ${host}  to C:\\Windows\\System32\\drivers\\etc\\hosts (as administrator)`);
  }
}

// ---- run ---------------------------------------------------------------------------------------
const children = [];
let alive = 0;
let stopping = false;

function run(service) {
  const child = spawn(service.cmd, { cwd: service.cwd, env: { ...process.env, ...service.env }, shell: true });
  children.push(child);
  alive++;
  const tag = `\x1b[${service.color}m[${service.name}]\x1b[0m`;
  const pipe = (stream, out) => stream.on('data', (buf) => {
    for (const line of buf.toString().split(/\r?\n/)) if (line.trim()) out.write(`${tag} ${line}\n`);
  });
  pipe(child.stdout, process.stdout);
  pipe(child.stderr, process.stderr);
  child.on('exit', (code) => {
    alive--;
    if (!stopping) console.log(`${tag} exited with code ${code}`);
    if (alive === 0) process.exit(code ?? 0);
  });
}

function stop() {
  if (stopping) return;
  stopping = true;
  console.log('\nStopping all services ...');
  for (const child of children) {
    if (child.exitCode !== null) continue;
    if (isWin) spawnSync('taskkill', ['/pid', String(child.pid), '/T', '/F']);
    else child.kill('SIGTERM');
  }
  setTimeout(() => process.exit(0), 1500);
}
process.on('SIGINT', stop);
process.on('SIGTERM', stop);

// refuse to start when a port is still held by an earlier run (a second Vite/Reverb would fail or, worse, a stale one would keep answering)
const portTaken = (port) => new Promise((resolve) => {
  const sock = net.connect({ port, host: '127.0.0.1' });
  sock.once('connect', () => { sock.destroy(); resolve(true); });
  sock.once('error', () => resolve(false));
});
const needed = [];
if (services.some((x) => x.name === 'web')) needed.push(['frontend (Vite)', cfg.vitePort]);
if (services.some((x) => x.name === 'reverb')) needed.push(['Reverb', cfg.reverbPort]);
const busy = [];
for (const [label, port] of needed) if (await portTaken(port)) busy.push(`${label} port ${port}`);
if (busy.length) {
  console.error(`\nCannot start: ${busy.join(' and ')} already in use (an earlier launcher run is probably still alive).`);
  console.error('Close that terminal, or free the ports (cmd):');
  console.error('  for /f "tokens=5" %a in (\'netstat -ano ^| findstr LISTENING ^| findstr ":' + cfg.vitePort + ' :' + cfg.reverbPort + '"\') do taskkill /PID %a /F /T');
  process.exit(1);
}

console.log(`LASABRO ${edition}
  frontend  ${scheme}://${webHost}:${cfg.vitePort}
  api       ${apiUrl}   (served by Laragon)
  services  ${services.map((s) => s.name).join(', ')}
  Ctrl+C stops everything${useHttps ? '' : '\n  (no certificate in .certs/: running on plain http)'}
`);
services.forEach(run);

function probe(url) {
  return new Promise((resolve, reject) => {
    const lib = url.startsWith('https') ? https : http;
    const req = lib.get(url, { rejectUnauthorized: false, timeout: 4000 }, (res) => { res.resume(); resolve(res.statusCode); });
    req.on('timeout', () => req.destroy(new Error('timeout')));
    req.on('error', reject);
  });
}

// quick health check once everything had time to start
setTimeout(async () => {
  const checks = [['API', `${apiUrl}/api/v1/public/config`]];
  if (!has('no-web')) checks.push(['Frontend', `${scheme}://127.0.0.1:${cfg.vitePort}/`]);
  for (const [label, url] of checks) {
    try {
      const status = await probe(url);
      console.log(`check ${label}: HTTP ${status}  ${url}`);
    } catch (e) {
      console.log(`check ${label}: FAILED  ${url}  (${e.code || e.message})`);
    }
  }
}, 6000);