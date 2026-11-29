#!/usr/bin/env python3
"""Draft extraction plans from a few anchors per module (route files, service folder, provider, seeders, commands) and the class reference graph.

  python analyze_modules.py --root <monorepo> [--modules modules.json] [--write] [--only a,b]

Controllers come from the module's route files; classes in Models, Resources, Exports, Imports, Jobs, Events, Mail, Observers, Rules and Casts
follow the module when only that module uses them (repeated until nothing changes). Anything also used by the host or another module is left
where it is and listed, so you can decide. Capabilities (Approvals, Rules, Files, Hr, Clients) and other modules it uses become `requires`.
It prints a summary; with --write it writes plans/<slug>.plan.json for lasabro_extract.py.
"""
import argparse
import json
import re
import subprocess
import sys
from pathlib import Path

MOVABLE = {  # directory -> (plan destination, namespace suffix)
    'app/Models': ('src/Models', 'Models'),
    'app/Http/Controllers/Api/V1': ('src/Http/Controllers', 'Http\\Controllers'),
    'app/Http/Resources/Api/V1': ('src/Http/Resources', 'Http\\Resources'),
    'app/Exports': ('src/Exports', 'Exports'),
    'app/Imports': ('src/Imports', 'Imports'),
    'app/Jobs': ('src/Jobs', 'Jobs'),
    'app/Events': ('src/Events', 'Events'),
    'app/Mail': ('src/Mail', 'Mail'),
    'app/Observers': ('src/Observers', 'Observers'),
    'app/Rules': ('src/Rules', 'Rules'),
    'app/Casts': ('src/Casts', 'Casts'),
    'app/Services': ('src/Services', 'Services'),          # only the files directly in app/Services; sub-folders are listed as service_dirs
}
CAPABILITIES = [  # (capability, regex on the FQCN of a host class)
    ('Lasabro.Approvals', r'^App\\Services\\Approvals\\|^App\\Models\\Approval'),
    ('Lasabro.Rules', r'^App\\Services\\Rules\\|^App\\Models\\(Rule[A-Z]|Legal|PolicyRule)'),
    ('Lasabro.Files', r'^App\\Models\\File[A-Z]|^App\\Services\\(Files?\\|FileService|ClamAv)'),
    ('Lasabro.Hr', r'^App\\Models\\(Employee|Position|Grade|Employment)|^App\\Services\\Hr\\'),
    ('Lasabro.Clients', r'^App\\Models\\Client'),
]


def rel(p, root):
    return str(Path(p).relative_to(root)).replace('\\', '/')


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--root', required=True)
    ap.add_argument('--modules', default=None)
    ap.add_argument('--write', action='store_true')
    ap.add_argument('--edges', action='store_true', help='also list which module uses which other module\'s classes')
    ap.add_argument('--only', default='')
    ap.add_argument('--api', default='editions/enterprise/api')
    a = ap.parse_args()
    root = Path(a.root).resolve()
    api = root / a.api
    tools = root / 'kit/tools'
    modules = json.loads(Path(a.modules or tools / 'modules.json').read_text(encoding='utf-8'))
    host_keep = set(modules.pop('_host_keep', []))   # shared helpers that stay in the host whatever uses them
    only = [x for x in a.only.split(',') if x]
    # modules that already have a plugin are finished: they are not analysed again, their classes count as plugin code
    modules = {k: v for k, v in modules.items() if not (root / 'plugins' / (k if k != 'time' else 'time-tracking') / 'composer.json').exists()}

    r = subprocess.run(['php', str(tools / 'refcheck.php'), str(api), '--graph', f'--extra={root / "plugins"}', f'--extra={root / "kit/framework/src"}'], text=True, capture_output=True)
    if r.returncode not in (0, 1):
        sys.exit(r.stderr)
    graph = json.loads(r.stdout)['graph']
    decl = {}          # FQCN -> file
    for f, g in graph.items():
        for c in g['declares']:
            decl[c] = f
    users = {}         # FQCN -> set(files using it)
    for f, g in graph.items():
        for c in g['uses']:
            if decl.get(c) != f:
                users.setdefault(c, set()).add(f)

    owner = {}         # file -> module slug
    seed_files = {}
    for slug, m in modules.items():
        files = set()
        for rf in m.get('routes', []):
            text = (api / rf).read_text(encoding='utf-8')
            for ctl in set(re.findall(r'\bV1\\(\w+)::class', text)):
                p = f"app/Http/Controllers/Api/V1/{ctl}.php"
                if p in graph:
                    files.add(p)
        for blk in m.get('route_blocks', []):
            for ctl in blk['controllers']:
                p = f"app/Http/Controllers/Api/V1/{ctl}.php"
                if p not in graph:
                    sys.exit(f"{slug}: controller {ctl} not found")
                files.add(p)
        for d in m.get('service_dirs', []):
            files |= {f for f in graph if f.startswith(d + '/')}
        if m.get('provider'):
            files.add(f"app/Providers/{m['provider']}.php")
        for c in m.get('claim', []):          # classes that belong to the module although host code also uses them (those host files get contracts later)
            if f"{c}.php" not in graph:
                sys.exit(f"{slug}: claimed class {c} not found")
            files.add(f"{c}.php")
        files |= {f"database/seeders/{s}.php" for s in m['seeders']}
        files |= {f"app/Console/Commands/{c}.php" for c in m['commands']}
        for f in files:
            if f not in graph:
                sys.exit(f"{slug}: anchor {f} not found")
            if f in owner and owner[f] != slug:
                sys.exit(f"{f} is claimed by both {owner[f]} and {slug}")
            owner[f] = slug
        seed_files[slug] = files

    movable_files = {f for f in graph for d in MOVABLE if f.startswith(d + '/') and f.count('/') == d.count('/') + 1}
    order = list(modules)
    seeds = set().union(*seed_files.values())
    for slug, m in modules.items():
        seeds |= {rf for rf in m.get('routes', []) if rf in graph}          # a module's route files move with it
    cand = movable_files - seeds - {f"{h}.php" for h in host_keep}

    def in_plugin(path):
        return '/plugins/' in path.replace('\\', '/') or path.startswith('plugins/')

    plugin_ids = {}
    for comp in sorted((root / 'plugins').glob('*/composer.json')):
        meta = json.loads(comp.read_text(encoding='utf-8')).get('extra', {}).get('lasabro', {})
        if meta.get('id'):
            plugin_ids[comp.parent.name] = meta['id']

    # 1. A candidate that any file outside the modules (host code, config, host routes) uses stays in the host ...
    pinned, why = set(), {}
    for f in cand:
        for c in graph[f]['declares']:
            hosts = sorted(u for u in users.get(c, ()) if not u.startswith(('tests/', 'database/seeders/')) and u not in seeds and u not in cand and not in_plugin(u))
            if hosts:
                pinned.add(f)
                why[f] = hosts
    # 2. ... and so does everything a pinned class uses (it now behaves like host code).
    changed = True
    while changed:
        changed = False
        for f in list(pinned):
            for c in graph[f]['uses']:
                t = decl.get(c)
                if t in cand and t not in pinned:
                    pinned.add(t)
                    why[t] = [f'(used by {Path(f).stem}, which stays)']
                    changed = True
    # 3. The rest goes to the first module (in dependency order) that reaches it from its own files.
    free = cand - pinned
    blocked = {}
    for slug in order:
        stack, seen = list(seed_files[slug] | {rf for rf in modules[slug].get('routes', []) if rf in graph}), set()
        while stack:
            f = stack.pop()
            for c in graph[f]['uses']:
                t = decl.get(c)
                if t in free and t not in seen:
                    seen.add(t)
                    stack.append(t)
        for t in seen:
            if t not in owner:
                owner[t] = slug
    for f in pinned:
        blocked[f] = ['host']

    if a.edges:
        edges = {}
        for f, o in owner.items():
            if o not in modules:
                continue
            for c in graph[f]['uses']:
                t = decl.get(c)
                if t and owner.get(t) in modules and owner[t] != o:
                    edges.setdefault((o, owner[t]), set()).add(f"{Path(f).stem} -> {c.split(chr(92))[-1]}")
        print("\nCross-module references (who uses whose classes):")
        for (x, y), v in sorted(edges.items()):
            print(f"  {x} -> {y}: {', '.join(sorted(v)[:6])}{' ...' if len(v) > 6 else ''}")

    out = {}
    for slug, m in modules.items():
        if only and slug not in only:
            continue
        files = sorted(f for f, o in owner.items() if o == slug)
        classes = []
        root_dir = m.get('service_root') or (m['service_dirs'][0] if len(m.get('service_dirs', [])) == 1 else None)
        groups = {}
        for f in files:
            if f.startswith(('routes/', 'database/', 'app/Console/Commands/', 'app/Providers/')):
                continue                                   # handled by the dedicated plan fields
            groups.setdefault(str(Path(f).parent).replace('\\', '/'), []).append(Path(f).stem)
        for d2, stems in sorted(groups.items()):
            if d2 in MOVABLE:
                to, ns = MOVABLE[d2]
            elif d2.startswith('app/Services'):
                if root_dir and (d2 == root_dir or d2.startswith(root_dir + '/')):
                    rel = d2[len(root_dir):].strip('/')
                else:
                    rel = d2[len('app/Services'):].strip('/')
                to = 'src/Services' + ('/' + rel if rel else '')
                ns = 'Services' + ('\\' + rel.replace('/', '\\') if rel else '')
            else:
                rel = d2[len('app/'):] if d2.startswith('app/') else d2
                to, ns = 'src/' + rel, rel.replace('/', '\\')
            classes.append({'from': d2, 'include': sorted(stems), 'to': to, 'ns': ns})
        if m['commands']:
            classes.append({'from': 'app/Console/Commands', 'include': m['commands'], 'to': 'src/Console', 'ns': 'Console'})
        classes.append({'from': 'database/seeders', 'include': m['seeders'], 'to': 'database/seeders', 'ns': 'Database\\Seeders'})

        # capabilities and other modules used by the module's files
        needs, other = set(), set()
        for f in files:
            for c in graph[f]['uses']:
                tf = decl.get(c)
                if tf is None or owner.get(tf) == slug:
                    continue
                if in_plugin(tf):
                    m_ = re.search(r'plugins/([^/]+)/', tf.replace('\\', '/'))
                    if m_ and m_.group(1) in plugin_ids:
                        needs.add(plugin_ids[m_.group(1)])
                    continue
                if owner.get(tf):
                    other.add(owner[tf])
                    continue
                for cap, rx in CAPABILITIES:
                    if re.search(rx, c):
                        needs.add(cap)
        requires = {'Lasabro.Core': '^1.0'}
        requires.update({c: '^1.0' for c in sorted(needs)})
        requires.update({modules[o]['id']: '^1.0' for o in sorted(other)})

        # menu codes created by the module's seeders
        codes = set()
        for s in m['seeders']:
            text = (api / f"database/seeders/{s}.php").read_text(encoding='utf-8')
            codes |= set(re.findall(r"MenuItem::updateOrCreate\(\['code' => '([a-z_.]+)'", text))
            codes |= set(re.findall(r"\['([a-z_]+(?:\.[a-z_]+)*)',\s*'Icon[A-Za-z0-9]+',\s*'/", text))
            codes |= set(re.findall(r"\['([a-z_]+(?:\.[a-z_]+)*)',\s*'[a-z_.]+',\s*'Icon[A-Za-z0-9]+',\s*'/", text))
            for code, parent in re.findall(r"\['([a-z_]+(?:\.[a-z_]+)*)',\s*(null|'[a-z_.]+'),\s*'Icon[A-Za-z0-9]+'", text):
                if parent == 'null' or '.' in parent or parent.strip("'") in codes:   # a colour such as 'blue' is not a parent
                    codes.add(code)
        plan = {
            'id': m['id'], 'slug': slug if slug != 'time' else 'time-tracking', 'namespace': m['namespace'], 'title': m['title'], 'tier': 'domain',
            'description': m['description'], 'requires': requires, 'suggests': {}, 'frontends': {},
            'declares': ['seeders', 'menu'], 'menu': sorted(codes), 'classes': classes,
            'provider': ({'from': f"app/Providers/{m['provider']}.php"} if m.get('provider') else {'generate': m['id'].split('.')[1] + 'ServiceProvider', 'commands': m.get('commands', []), **m.get('provider_spec', {})}),
            'routes': ({'files': m['routes']} if m.get('routes') else {'blocks': [{'name': slug if slug != 'time' else 'time-tracking', **b} for b in m['route_blocks']]}),
            'migrations': [], 'lang': [f"*/{x}.php" for x in m['lang']], 'lang_blocks': m.get('lang_blocks', {}), 'tests': m['tests'],
            'host_remove_lines': ({
                'routes/api.php': [rf"require __DIR__ \. '/{re.escape(Path(x).name)}';" for x in m['routes']],
                'bootstrap/providers.php': [rf"App\\Providers\\{m['provider']}::class,"],
            } if m.get('provider') else {}),
        }
        for old_prov in m.get('retire_provider', []):
            plan['delete_files'] = plan.get('delete_files', []) + [f"app/Providers/{old_prov}.php"]
            plan['host_remove_lines'].setdefault('bootstrap/providers.php', []).append(rf"App\\Providers\\{old_prov}::class,")
        for dep in m.get('requires_extra', []):
            plan['requires'][dep] = '^1.0'
        if m.get('widgets_auto', True):
            wcodes = set()
            for sd in m['seeders']:
                wcodes |= set(re.findall(r"\['([a-z_]+)',\s*'(?:stat_card|list|chart|shortcut)'", (api / f"database/seeders/{sd}.php").read_text(encoding='utf-8')))
            if wcodes:
                plan['widgets'] = sorted(wcodes)
                plan['declares'].append('widgets')
        mig = []
        for pat in m['migrations']:
            hits = sorted((api / 'database/migrations').glob(f"*_{pat}.php"))
            if not hits:
                sys.exit(f"{slug}: no migration *_{pat}.php")
            mig += [h.name for h in hits]
        plan['migrations'] = mig
        out[slug] = (plan, files)

        counts = {d.split('/')[-1] if 'Resources' not in d else 'Resources': len([1 for c in classes if c['from'] == d for _ in c['include']]) for d in MOVABLE if any(c['from'] == d for c in classes)}
        print(f"\n== {m['id']}  ({len(files)} files; requires {', '.join(k.replace('Lasabro.', '') for k in requires)})")
        print("   " + ', '.join(f"{k}:{v}" for k, v in counts.items()) + f"; services:{sum(1 for f in files if f.startswith('app/Services/'))}; menu codes:{len(codes)}")
        if a.write:
            (tools / 'plans').mkdir(exist_ok=True)
            (tools / 'plans' / f"{plan['slug']}.plan.json").write_text(json.dumps(plan, indent=2) + '\n', encoding='utf-8')

    mods_using = {}
    for f in pinned:
        for c in graph[f]['declares']:
            for u in users.get(c, ()):
                if owner.get(u) in modules:
                    mods_using.setdefault(f, set()).add(owner[u])
    shared = {f: sorted(v) for f, v in mods_using.items()}
    if shared:
        print("\nUsed by a module but kept in the host because host code uses them too (platform classes; decide by hand if any should move):")
        for f, who in sorted(shared.items()):
            print(f"   {f}: used by {', '.join(who)}   <- kept by: {', '.join(Path(x).stem if not x.startswith('(') else x for x in why.get(f, [])[:3])}")


if __name__ == '__main__':
    main()
