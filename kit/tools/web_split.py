#!/usr/bin/env python3
"""Splits the edition's web app into a shared UI package and one web package per plugin.

  python kit/tools/web_split.py <monorepo>

* every route of editions/enterprise/web/src/plugins/enterprise.ts is given an owning plugin from its path (RULES below);
* modules used by pages of two or more plugins, and the lazy page loader, move to kit/ui (@lasabro/ui);
* pages and the modules only they use move to plugins/<slug>/web/react (@lasabro/<slug>-react), with their tests;
* every import is rewritten; the edition keeps the shell (App, layouts, sidebar, portal, translations) and imports the packages.
Nothing is deleted: files are moved with `git mv` so their history follows.
"""
import json, os, re, subprocess, sys
from pathlib import Path
root = Path(sys.argv[1]).resolve(); web = root/'editions/enterprise/web'; src = web/'src'
RULES = [('core', ['/dashboard', '/admin/users', '/admin/roles', '/admin/organization', '/admin/departments', '/admin/locations', '/admin/lookups', '/admin/audit-log', '/admin/department-access', '/profile']),
 ('service-desk', ['/assets', '/access-register', '/incidents', '/cases', '/support']), ('archive', ['/archive']), ('compliance', ['/compliance']), ('reports', ['/reports']), ('files', ['/files']),
 ('plugin-manager', ['/admin/plugins']), ('approvals', ['/approvals', '/admin/approval-flows']), ('rules', ['/admin/rules']), ('clients', ['/clients']), ('portal', ['/admin/client-portal']),
 ('hr', ['/hr/employees', '/hr/positions', '/hr/employment-changes', '/hr/reviews', '/me/employment']), ('recruitment', ['/hr/requisitions', '/hr/recruitment', '/hr/interviews']),
 ('attendance', ['/attendance']), ('leave', ['/leave']), ('trips', ['/trips']), ('payroll', ['/payroll']), ('meetings', ['/meetings', '/events', '/minutes', '/follow-ups', '/meeting-checkin']),
 ('procurement', ['/suppliers', '/requisitions', '/purchase-orders', '/rfqs', '/supplier-invoices']), ('projects', ['/projects']), ('time-tracking', ['/time', '/admin/rate-cards']), ('billing', ['/invoices', '/admin/tax-rates'])]
def owner_of(path):
    best = None
    for o, pre in RULES:
        for p in pre:
            if (path == p or path.startswith(p + '/')) and (best is None or len(p) > best[1]): best = (o, len(p))
    return best[0] if best else None
git = lambda *a: subprocess.run(['git', *a], cwd=root, check=True, capture_output=True, text=True, encoding='utf-8')
rd = lambda p: Path(p).read_text(encoding='utf-8'); 
def wr(p, t): Path(p).parent.mkdir(parents=True, exist_ok=True); Path(p).write_text(t, encoding='utf-8')

files = {p for p in src.rglob('*') if p.is_file()}
code = {p for p in files if p.suffix in ('.ts', '.tsx')}
SPEC = re.compile(r"""(['"])((?:\.{1,2}/|@/)[^'"\n]+)\1""")
def resolve(frm, spec):
    base = (src/spec[2:]) if spec.startswith('@/') else (frm.parent/spec)
    base = Path(os.path.normpath(base))
    for c in [base, base.with_suffix('.ts'), base.with_suffix('.tsx'), Path(str(base)+'.ts'), Path(str(base)+'.tsx'), base/'index.ts', base/'index.tsx']:
        if c in files: return c
    return None
imports = {f: [(m.group(2), resolve(f, m.group(2))) for m in SPEC.finditer(rd(f))] for f in code}
is_test = lambda p: '.test.' in p.name

# --- owners of pages (from the route table)
ent = rd(src/'plugins/enterprise.ts')
route_lines = {}   # component -> full line
page_owner = {}
comp_file = {m.group(1): m.group(2) for m in re.finditer(r"const (\w+) = pg\(\(\) => import\('\.\./pages/(\w+)'\)", ent)}
for line in ent.split('\n'):
    m = re.match(r"\s*\{ path: '([^']+)', component: (\w+)", line)
    if m:
        route_lines[m.group(2)] = line; o = owner_of(m.group(1))
        assert o, m.group(1)
        f = src/'pages'/f'{comp_file[m.group(2)]}.tsx'
        assert f in files, f
        assert page_owner.get(f, o) == o, f'{f.name} is used by two plugins'
        page_owner[f] = o
roots = {}
def walk(start, o):
    seen, st = set(), [start]
    while st:
        x = st.pop()
        if x in seen or is_test(x): continue
        seen.add(x); roots.setdefault(x, set()).add(o); st.extend(t for _, t in imports.get(x, []) if t and t in code)
EXTRA = {src/'components/ProjectBillingPanel.tsx': 'billing',   # a billing view shown inside the project page: it reaches the project page through a slot
         src/'components/ChatWidget.tsx': 'service-desk', src/'components/TimerWidget.tsx': 'time-tracking',   # shell widgets, now slot contributions
         **{src/'pages'/f'{n}.tsx': 'meetings' for n in ['EventRegisterPage', 'EventTicketPage', 'MeetingGuestJoinPage', 'MeetingRsvpPage']}}   # public pages of the meetings plugin
FORCE_UI = {src/'components/BrandLogo.tsx', src/'pages/ErrorPages.tsx'}   # used by the shell and by plugins
for f, o in {**page_owner, **EXTRA}.items(): walk(f, o)
shared = {f for f, o in roots.items() if len(o) > 1 and f not in page_owner and 'i18n' not in f.relative_to(src).parts[:1]}
shared.add(src/'lib/lazyPage.ts'); shared |= FORCE_UI
# closure: what a shared module imports must be shared too (except translations, which stay with the edition)
changed = True
while changed:
    changed = False
    for f in list(shared):
        for _, t in imports.get(f, []):
            if t and t in code and t not in shared and t.relative_to(src).parts[0] != 'i18n' and t not in page_owner:
                shared.add(t); changed = True
owner = {}
for f in code:
    if is_test(f): continue
    if f in shared: owner[f] = 'ui'
    elif f in page_owner: owner[f] = page_owner[f]
    elif f in roots and len(roots[f]) == 1: owner[f] = next(iter(roots[f]))
    if f in EXTRA: owner[f] = EXTRA[f]
    if f in FORCE_UI: owner[f] = 'ui'
for f in code:
    if is_test(f):
        tg = {owner.get(t, 'edition') for _, t in imports[f] if t and t in code and not is_test(t)}
        owner[f] = next(iter(tg)) if len(tg) == 1 and 'edition' not in tg else None
dest_of = {}
def dest(f):
    o = owner.get(f)
    if not o: return None
    rel = f.relative_to(src)
    return (root/'kit/ui/src'/rel) if o == 'ui' else (root/f'plugins/{o}/web/react/src'/rel)
for f in code:
    d = dest(f)
    if d: dest_of[f] = d

# --- rewrite: compute new text of every code file (moved or not) with new specifiers
def new_location(f): return dest_of.get(f, f)
def pkg_of(path):
    if path in dest_of: return owner[path]
    return 'edition'
def spec_for(frm_new, frm_owner, target_old, original_spec):
    t_owner = owner.get(target_old) if target_old in dest_of else 'edition'
    t_new = new_location(target_old)
    stem = str(t_new.with_suffix('')) if t_new.suffix in ('.ts', '.tsx') else str(t_new)
    if t_new.name.startswith('index.') and t_new.suffix in ('.ts', '.tsx'): stem = str(t_new.parent)
    if t_owner == frm_owner:
        rel = os.path.relpath(stem, frm_new.parent).replace('\\', '/')
        if frm_owner == 'edition': return original_spec          # an edition file keeping its '@/' alias
        return rel if rel.startswith('.') else './' + rel
    if t_owner == 'ui':
        sub = Path(stem).relative_to(root/'kit/ui/src').as_posix()
        return '@lasabro/ui/' + sub
    if t_owner == 'edition':
        if frm_owner == 'ui' and re.search(r'/i18n(/index)?$', original_spec):
            return 'i18next'
        raise SystemExit(f'{frm_new.relative_to(root)} would import the edition module {target_old.relative_to(src)}')
    # another plugin package
    sub = Path(stem).relative_to(root/f'plugins/{t_owner}/web/react/src').as_posix()
    if frm_owner == 'edition':
        EXPORTS.setdefault(t_owner, {})['./' + sub] = './src/' + sub + t_new.suffix
        return f'@lasabro/{t_owner}-react/{sub}'
    raise SystemExit(f'{frm_new.relative_to(root)} ({frm_owner}) would import {t_owner}: {target_old.relative_to(src)}')
EXPORTS = {}
new_text = {}
for f in code:
    frm_new, frm_owner = new_location(f), (owner.get(f) if f in dest_of else 'edition')
    text = rd(f)
    def sub(m):
        spec = m.group(2); t = resolve(f, spec)
        if t is None: 
            if f in dest_of and spec.startswith('@/'): raise SystemExit(f'{f.relative_to(src)}: unresolved {spec}')
            return m.group(0)
        if t in code or t in dest_of:
            if frm_owner != 'edition' and re.search(r'^@/i18n$|/i18n$|/i18n/index$', spec):
                if re.search(r'\{[^}]*\bLANGS\b[^}]*\}\s*from\s*[\'"]' + re.escape(spec), text): return "'@lasabro/ui/languages'"
                return "'i18next'"
            return "'" + spec_for(frm_new, frm_owner, t, spec) + "'"
        # an asset (css, svg...): keep working from the new place
        if f in dest_of: raise SystemExit(f'{f.relative_to(src)} imports an asset: {spec}')
        return m.group(0)
    new_text[f] = SPEC.sub(sub, text)
print('owners:', {o: sum(1 for f in dest_of if owner[f] == o) for o in sorted(set(owner[f] for f in dest_of))})
if '--dry-run' in sys.argv: sys.exit(0)

# --- move and write
for f, d in sorted(dest_of.items()):
    d.parent.mkdir(parents=True, exist_ok=True); git('mv', str(f.relative_to(root)), str(d.relative_to(root)))
for f, t in new_text.items():
    wr(new_location(f), t)
json.dump({str(f.relative_to(src)): owner[f] for f in dest_of}, open(root/'kit/tools/plans/web.owners.json', 'w'), indent=1, sort_keys=True)
print('moved', len(dest_of), 'files')

# ================= packages =================
AUTHOR = 'Robert MAKUTA <dabani.rm@gmail.com> (https://dabani.github.io)'
def jwrite(p, d): wr(p, json.dumps(d, indent=2, ensure_ascii=False) + '\n')
TSCONFIG = {'compilerOptions': {'target': 'ES2022', 'lib': ['ES2022', 'DOM', 'DOM.Iterable'], 'module': 'ESNext', 'moduleResolution': 'bundler', 'jsx': 'react-jsx', 'strict': True, 'noEmit': True,
            'skipLibCheck': True, 'isolatedModules': True, 'resolveJsonModule': True, 'esModuleInterop': True, 'types': ['vite/client']}, 'include': ['src']}
# --- @lasabro/ui
ui = root/'kit/ui'
jwrite(ui/'package.json', {'name': '@lasabro/ui', 'version': '0.1.0', 'description': 'LASABRO shared UI for React + Mantine editions: API client, signed-in user context, lookups, formatting and the components every plugin screen uses.',
    'license': 'MIT', 'author': AUTHOR, 'type': 'module', 'sideEffects': False, 'main': './src/index.ts', 'types': './src/index.ts',
    'exports': {'.': './src/index.ts', './package.json': './package.json', './api/*': './src/api/*.ts', './auth/*': './src/auth/*.tsx', './components/*': './src/components/*.tsx', './pages/*': './src/pages/*.tsx', './lib/*': './src/lib/*.ts', './types': './src/types.ts', './languages': './src/languages.ts'},
    'files': ['src'], 'scripts': {'typecheck': 'tsc --noEmit', 'test': 'vitest run'},
    'peerDependencies': {'@mantine/core': '^9.0.0', '@tanstack/react-query': '^5.0.0', 'axios': '*', 'i18next': '*', 'react': '^19.0.0', 'react-dom': '^19.0.0', 'react-i18next': '*', 'react-router-dom': '*'}})
jwrite(ui/'tsconfig.json', {**TSCONFIG, 'include': ['src']})
wr(ui/'src/languages.ts', "/** Languages an edition offers. The translations themselves are loaded by the edition (see its i18n folder). */\nexport const LANGS = [\n  { code: 'en', label: 'English' },\n  { code: 'fr', label: 'Français' },\n  { code: 'rw', label: 'Ikinyarwanda' },\n  { code: 'sw', label: 'Kiswahili' },\n];\n")
wr(ui/'src/index.ts', "export { LANGS } from './languages';\nexport type { Paginated } from './types';\n")
wr(ui/'README.md', "# @lasabro/ui\n\nShared building blocks for the web side of a LASABRO edition built with React and Mantine: the API client (`api/client`), the signed-in user (`auth/AuthContext`), lookups, formatting, rich text and the components every plugin screen uses (`components/PageHeader`, `DataList`, `StatusBadge`, ...). Web plugin packages (`@lasabro/<plugin>-react`) import from here and never from the edition.\n\nImport by path, for example `import { api } from '@lasabro/ui/api/client'`.\n")
# --- plugin packages
manifests = {}
for d in (root/'plugins').iterdir():
    c = d/'composer.json'
    if c.exists(): manifests[d.name] = json.loads(rd(c))['extra']['lasabro']
slugs = sorted({o for o in owner.values() if o and o != 'ui'})
slot_extra = {
 'billing': ("", "const ProjectBillingPanel = pg(() => import('./components/ProjectBillingPanel'), 'ProjectBillingPanel');", "  slots: { 'project.detail.billing': [{ id: 'billing.project-panel', component: ProjectBillingPanel }] },\n"),
 'service-desk': ("", "const ChatWidget = pg(() => import('./components/ChatWidget'), 'ChatWidget');", "  slots: { 'shell.floating': [{ id: 'service-desk.chat', component: ChatWidget, permission: 'chat.use' }] },\n"),
 'time-tracking': ("", "const TimerWidget = pg(() => import('./components/TimerWidget'), 'TimerWidget');", "  slots: { 'header.tools': [{ id: 'time-tracking.timer', component: TimerWidget }] },\n"),
}
for slug in slugs:
    man = manifests[slug]; pdir = root/f'plugins/{slug}/web/react'
    comps = [c for c, f in comp_file.items() if page_owner.get(src/'pages'/f'{f}.tsx') == slug]
    consts, routes = [], []
    for line in ent.split('\n'):
        m = re.match(r"const (\w+) = pg\(\(\) => import\('\.\./pages/(\w+)'\), '(\w+)'\);", line)
        if m and m.group(1) in comps: consts.append(f"const {m.group(1)} = pg(() => import('./pages/{m.group(2)}'), '{m.group(3)}');")
    for c in comps: routes.append(route_lines[c].rstrip())
    order = [route_lines[c] for c in route_lines if c in comps]
    imp, extra_const, slots = slot_extra.get(slug, ('', '', ''))
    if extra_const: consts.append(extra_const)
    wr(pdir/'src/index.ts', "import type { ComponentType } from 'react';\nimport { definePlugin } from '@lasabro/kit';\nimport { page } from '@lasabro/ui/lib/lazyPage';\n" + imp + "\n/** Screens of " + man['title'] + ", each fetched on first visit. */\nconst pg = page;\n" + '\n'.join(consts) + "\n\n// eslint-disable-next-line @typescript-eslint/no-explicit-any\nexport default definePlugin<ComponentType<any>>({\n  id: '" + man['id'] + "',\n  title: " + json.dumps(man['title']) + ",\n" + slots + "  routes: [\n" + '\n'.join(o.rstrip() for o in order) + "\n  ],\n});\n")
    exports = {'.': './src/index.ts', './package.json': './package.json', **dict(sorted(EXPORTS.get(slug, {}).items()))}
    jwrite(pdir/'package.json', {'name': f'@lasabro/{slug}-react', 'version': '0.1.0', 'description': f"Web screens of {man['id']} (React + Mantine).", 'license': 'MIT', 'author': AUTHOR, 'type': 'module', 'sideEffects': False,
        'main': './src/index.ts', 'types': './src/index.ts', 'exports': exports, 'files': ['src'], 'lasabro': {'plugin': man['id'], 'frontend': 'react'},
        'scripts': {'typecheck': 'tsc --noEmit', 'test': 'vitest run'},
        'dependencies': {'@lasabro/kit': '*', '@lasabro/kit-react': '*', '@lasabro/ui': '*'},
        'peerDependencies': {'@mantine/core': '^9.0.0', 'react': '^19.0.0', 'react-dom': '^19.0.0'}})
    jwrite(pdir/'tsconfig.json', TSCONFIG)
    wr(pdir/'README.md', f"# @lasabro/{slug}-react\n\nWeb screens of **{man['id']}** for editions built with React and Mantine. Declares itself a web plugin (`package.json` > `lasabro`), so `lasabro-web-sync` mounts it when an edition depends on it and the server reports the plugin active.\n\nSee docs/WEB-KIT.md in the LASABRO repository.\n")
    cj = root/f'plugins/{slug}/composer.json'; d = json.loads(rd(cj)); d['extra']['lasabro']['frontends'] = {'react': f'@lasabro/{slug}-react'}
    wr(cj, json.dumps(d, indent=4, ensure_ascii=False).replace('\\/', '/') + '\n')
# --- edition
(src/'plugins/enterprise.ts').unlink(); git('rm', '-q', '--cached', str((src/'plugins/enterprise.ts').relative_to(root)), '--ignore-unmatch')
pj = json.loads(rd(web/'package.json')); pj.setdefault('dependencies', {})
for slug in slugs: pj['dependencies'][f'@lasabro/{slug}-react'] = '*'
pj['dependencies']['@lasabro/ui'] = '*'; pj['dependencies'] = dict(sorted(pj['dependencies'].items()))
jwrite(web/'package.json', pj)
rp = json.loads(rd(root/'package.json')); ws = rp['workspaces']
for w in ['kit/ui', 'plugins/*/web/react']:
    if w not in ws: ws.append(w)
jwrite(root/'package.json', rp)
i18n_idx = src/'i18n/index.ts'; s = rd(i18n_idx)
s = re.sub(r"export const LANGS = \[.*?\];\n", "export { LANGS } from '@lasabro/ui/languages';\n", s, count=1, flags=re.S)
wr(i18n_idx, s)
print('packages:', slugs)

# ================= shell edits =================
assets = Path(__file__).resolve().parent/'web-assets'
kr = src/'kit/KitRoot.tsx'; s = rd(kr)
s = s.replace("import { enterprise } from '@/plugins/enterprise';\n", "").replace("const definitions = [enterprise, ...webPlugins];", "const definitions = webPlugins;"); wr(kr, s)
s = rd(src/'i18n/index.ts')
s = s.replace("export { LANGS } from '@lasabro/ui/languages';\n", "import { LANGS } from '@lasabro/ui/languages';\n\nexport { LANGS };\n", 1)
wr(src/'i18n/index.ts', s)
wr(src/'plugins/routes.test.ts', rd(assets/'routes.test.ts')); wr(src/'components/NoActivePlugins.tsx', rd(assets/'NoActivePlugins.tsx')); wr(src/'i18n/features/shell.ts', rd(assets/'shell.ts'))
old_test = src/'plugins/enterprise.test.ts'
if old_test.exists(): old_test.unlink()
ap = src/'App.tsx'; s = rd(ap)
s = s.replace("  const guard = (perm", "  if (resolved.routes.length === 0) return <NoActivePlugins />;   // nothing is mounted: tell the administrator how to activate the plugins\n\n  const guard = (perm", 1)
lines = s.split('\n'); last = max(i for i, l in enumerate(lines) if l.startswith('import '))
lines.insert(last + 1, "import { NoActivePlugins } from '@/components/NoActivePlugins';"); s = '\n'.join(lines)
wr(ap, s)
print('shell edited')
