#!/usr/bin/env python3
"""check-deps: a plugin may only use classes of plugins it declares.

  python kit/tools/check-deps.py [monorepo] [--strict]

For every plugin, each `Lasabro\\<Other>\\...` class it imports must belong to a plugin listed (directly or through its
requirements) under `requires`, or to a plugin listed under `suggests` (optional use, guarded by the container).
Also reports dependency cycles and requirements that nothing provides. Exit code 1 when --strict and anything is found.
"""
import json, re, sys
from pathlib import Path

root = Path(next((a for a in sys.argv[1:] if not a.startswith('--')), Path(__file__).resolve().parents[2])).resolve()
plugins = {}
for c in sorted((root / 'plugins').glob('*/composer.json')):
    d = json.loads(c.read_text(encoding='utf-8'))
    m = d['extra']['lasabro']
    ns = next(k.rstrip('\\') for k in d['autoload']['psr-4'] if not k.rstrip('\\').endswith('Seeders'))
    plugins[m['id']] = {'dir': c.parent, 'ns': ns, 'requires': list(m['requires']), 'suggests': list(m.get('suggests', {}))}
host = {'Lasabro.Core'}
problems = []
for pid, p in plugins.items():
    for r in p['requires']:
        if r not in plugins and r not in host:
            problems.append(f'{pid}: requires {r}, which nothing provides')

def closure(pid, seen=None):
    seen = seen if seen is not None else set()
    for r in plugins.get(pid, {}).get('requires', []):
        if r not in seen:
            seen.add(r); closure(r, seen)
    return seen

state = {}
def visit(n, path):
    if n not in plugins: return
    if state.get(n) == 1: problems.append('dependency cycle: ' + ' > '.join(path + [n])); return
    if state.get(n) == 2: return
    state[n] = 1
    for r in plugins[n]['requires']: visit(r, path + [n])
    state[n] = 2
for n in plugins: visit(n, [])

owner = {p['ns']: pid for pid, p in plugins.items()}
for pid, p in plugins.items():
    allowed = closure(pid) | {pid} | set(p['suggests'])
    seen = {}
    for f in p['dir'].rglob('*.php'):
        if any(x in f.parts for x in ('tests', 'vendor')):
            continue
        for m in re.finditer(r'^use (Lasabro\\\w+)\\', f.read_text(encoding='utf-8'), re.M):
            other = owner.get(m.group(1))
            if other and other not in allowed:
                seen.setdefault(other, f.relative_to(root))
    for other, where in seen.items():
        problems.append(f'{pid}: uses {other} (for example {where}) but does not list it under requires or suggests')
if problems:
    print(f'{len(problems)} finding(s):'); [print(' -', x) for x in problems]
    sys.exit(1 if '--strict' in sys.argv else 0)
print(f'OK: {len(plugins)} plugins, no cycle, every plugin uses only what it declares.')
