#!/usr/bin/env python3
"""Moves the web translations of every plugin into its web package.

  python kit/tools/web_i18n_split.py <monorepo>

1. Loads the final dictionary of every language (base files, bundle files in their merge order, feature files).
2. Finds who uses each key: a literal key in a plugin's code, a dynamic family (`leave.status.${x}`), a menu code the plugin declares.
3. Writes each plugin's keys to plugins/<plugin>/web/react/src/i18n/<plugin>.ts, keys used by several plugins to kit/ui/src/i18n/common.ts,
   and the rest to the edition (src/i18n/features/app.ts); removes the moved lines from the base dictionaries and deletes the bundle files.
4. Loads everything again and refuses to finish unless every language's dictionary is identical to the original.
"""
import json, os, re, subprocess, sys
from pathlib import Path
root = Path(sys.argv[1]).resolve(); web = root/'editions/enterprise/web'; i18n = web/'src/i18n'
LANGS = ['en', 'fr', 'rw', 'sw']
rd = lambda p: Path(p).read_text(encoding='utf-8')
def wr(p, t): Path(p).parent.mkdir(parents=True, exist_ok=True); Path(p).write_text(t, encoding='utf-8')
git = lambda *a: subprocess.run(['git', *a], cwd=root, check=True, capture_output=True, text=True, encoding='utf-8')

DUMP = r'''
import { readdirSync, existsSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
const [edition, ...extra] = process.argv.slice(2);
const L = ['en', 'fr', 'rw', 'sw'];
const load = async (f) => (await import(pathToFileURL(f).href)).default;
const key = (p) => { const m = /(?:bundle|patch)0*(\d+)([a-z]*)\.ts/.exec(p); return m ? [Number(m[1]), m[2]] : [1e9, p]; };
const out = { en: {}, fr: {}, rw: {}, sw: {} }, owner = {};
for (const l of L) Object.assign(out[l], await load(`${edition}/${l}.ts`));
for (const k of Object.keys(out.en)) owner[k] = `${edition}/en.ts`;
const bundles = readdirSync(edition).filter((f) => /^(bundle|patch)\d/.test(f) && f.endsWith('.ts') && !f.includes('.test.')).sort((a, b) => { const [na, sa] = key(a), [nb, sb] = key(b); return na - nb || sa.localeCompare(sb); }).map((f) => `${edition}/${f}`);
const feats = existsSync(`${edition}/features`) ? readdirSync(`${edition}/features`).filter((f) => f.endsWith('.ts') && !f.includes('.test.')).sort().map((f) => `${edition}/features/${f}`) : [];
for (const f of [...bundles, ...feats, ...extra]) { const d = await load(f); for (const l of L) Object.assign(out[l], d[l] ?? {}); for (const k of Object.keys(d.en ?? {})) owner[k] = f; }
console.log(JSON.stringify({ merged: out, owner }));
'''
Path('/tmp/dump_i18n.mjs').write_text(DUMP)
def dump(extra=()):
    r = subprocess.run(['node', '--experimental-strip-types', '/tmp/dump_i18n.mjs', str(i18n), *map(str, extra)], capture_output=True, text=True, encoding='utf-8')
    if r.returncode: raise SystemExit('dump failed: ' + r.stderr[-400:])
    return json.loads(r.stdout)
before = dump(); merged = before['merged']; keys = list(merged['en'])

# ---------- ownership
def web_owner(p):
    s = p.as_posix()
    if '/kit/ui/' in s: return 'ui'
    m = re.search(r'plugins/([^/]+)/web/react/', s)
    return m.group(1) if m else 'edition'
srcs = []
for base in [root/'kit/ui/src', web/'src', *sorted((root/'plugins').glob('*/web/react/src'))]:
    for f in base.rglob('*'):
        if f.suffix in ('.ts', '.tsx') and '.test.' not in f.name and '/i18n/' not in f.as_posix(): srcs.append((web_owner(f), rd(f)))
keyset = set(keys); owners = {k: set() for k in keys}
LIT = re.compile(r"""['"`]([A-Za-z0-9_][A-Za-z0-9_.\-]*)['"`]""")
DYN = re.compile(r"""['"`]([A-Za-z0-9_][A-Za-z0-9_.\-]*\.)(?:\$\{|['"`]\s*\+)""")
prefixes = {}
for o, t in srcs:
    for m in LIT.finditer(t):
        if m.group(1) in keyset: owners[m.group(1)].add(o)
    for m in DYN.finditer(t):
        if len(m.group(1)) > 3: prefixes.setdefault(o, set()).add(m.group(1))
for o, ps in prefixes.items():
    for p in ps:
        for k in keys:
            if k.startswith(p): owners[k].add(o)
# menu labels: the plugin that declares the menu code
menu_owner = {}
for d in (root/'plugins').iterdir():
    f = d/'resources/menu.php'
    if f.exists():
        for code in re.findall(r"'([a-z0-9_.]+)'", rd(f)): menu_owner[code] = d.name
core_menu = rd(root/'plugins/core/database/seeders/MenuAndWidgetSeeder.php') if (root/'plugins/core/database/seeders/MenuAndWidgetSeeder.php').exists() else ''
for code in set(re.findall(r"\['([a-z0-9_.]+)',\s*(?:null|'[a-z0-9_.]+'),\s*'Icon", core_menu)): menu_owner.setdefault(code, 'core')
dest = {}
for k in keys:
    o = set(owners[k])
    if k.startswith('menu.') and k[5:] in menu_owner and not (o - {'edition'}) | {menu_owner[k[5:]]} - {menu_owner[k[5:]]}:
        o = {menu_owner[k[5:]]}
    elif k.startswith('menu.') and k[5:] in menu_owner:
        o = {menu_owner[k[5:]]}
    plug = {x for x in o if x not in ('edition', 'ui')}
    if not o: dest[k] = 'edition'
    elif len(o) == 1 and plug: dest[k] = next(iter(plug))
    elif o == {'edition'}: dest[k] = 'edition'
    else: dest[k] = 'ui'
import collections
print('keys by destination:', dict(collections.Counter(dest.values()).most_common()))
if '--dry-run' in sys.argv: sys.exit(0)

# ---------- write slices
def q(s): return "'" + s.replace('\\', '\\\\').replace("'", "\\'").replace('\n', '\\n') + "'"
def slice_file(path, title, ks):
    lines = [f"// {title}. fr / rw / sw: first pass, they need native review.", "type D = Record<string, string>;", ""]
    for l in LANGS:
        lines.append(f"const {l}: D = {{")
        lines += [f"  {q(k)}: {q(merged[l][k])}," for k in ks if k in merged[l]]
        lines += ["};", ""]
    lines.append("export default { en, fr, rw, sw };")
    wr(path, '\n'.join(lines) + '\n')
by_dest = collections.defaultdict(list)
for k in keys: by_dest[dest[k]].append(k)
written = []
for d, ks in by_dest.items():
    if d == 'edition': continue
    if d == 'ui': p = root/'kit/ui/src/i18n/common.ts'; title = 'Texts shared by several plugins or used by the shared components'
    else: p = root/f'plugins/{d}/web/react/src/i18n/{d}.ts'; title = f'Texts of the {d} screens'
    slice_file(p, title, ks); written.append(p)
# edition: keys that stay, those defined in the base files remain there, the others go to features/app.ts
base_owner = {k: before['owner'][k].endswith('/en.ts') for k in keys}
edition_extra = [k for k in by_dest['edition'] if not base_owner[k]]
for f in list((i18n/'features').glob('*.ts')): 
    if '.test.' not in f.name: git('rm', '-q', str(f.relative_to(root)))
slice_file(i18n/'features/app.ts', 'Texts of the application shell', edition_extra)
moved_from_base = {k for k in keys if base_owner[k] and dest[k] != 'edition'}
for l in LANGS:
    p = i18n/f'{l}.ts'; kept = []
    for line in rd(p).split('\n'):
        m = re.match(r"\s+'((?:[^'\\]|\\.)*)':", line)
        if m and m.group(1).replace("\\'", "'") in moved_from_base: continue
        kept.append(line)
    wr(p, '\n'.join(kept))
for f in sorted(i18n.glob('*.ts')):
    if re.match(r'(bundle|patch)\d', f.name) or re.match(r'bundles\d*\.test\.ts', f.name): git('rm', '-q', str(f.relative_to(root)))
# ---------- verify
after = dump([*written, i18n/'features/app.ts'])
if after['merged'] != merged:
    for l in LANGS:
        a, b = after['merged'][l], merged[l]
        print(l, 'lost', [k for k in b if k not in a][:5], 'changed', [k for k in b if k in a and a[k] != b[k]][:5], 'added', [k for k in a if k not in b][:5])
    raise SystemExit('the dictionaries are not identical: stop')
json.dump({k: dest[k] for k in keys}, open(root/'kit/tools/plans/web.i18n-owners.json', 'w'), indent=0, sort_keys=True)
print('identical dictionaries for', {l: len(after['merged'][l]) for l in LANGS}, '; slices:', len(written) + 1)
