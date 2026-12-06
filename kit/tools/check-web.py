#!/usr/bin/env python3
"""check-web: the web packages of the plugins keep their boundaries.

  python kit/tools/check-web.py [monorepo]

For every web package (kit/ui and plugins/*/web/react), each import must be: a relative path inside the package, @lasabro/ui, @lasabro/kit,
@lasabro/kit-react, or an installed library. Never the edition (`@/...`) and never another plugin's web package. Also checks that each package
declares its plugin and that the plugin's composer.json points to it.
"""
import json, re, sys
from pathlib import Path
root = Path(sys.argv[1] if len(sys.argv) > 1 else Path(__file__).resolve().parents[2]).resolve()
problems = []
SPEC = re.compile(r"""(?:from|import)\s*\(?\s*['"]([^'"\n]+)['"]""")
pkgs = [root / 'kit/ui'] + sorted((root / 'plugins').glob('*/web/react'))
for pkg in pkgs:
    meta = json.loads((pkg / 'package.json').read_text(encoding='utf-8')); name = meta['name']
    for f in (pkg / 'src').rglob('*'):
        if f.suffix not in ('.ts', '.tsx'): continue
        for m in SPEC.finditer(f.read_text(encoding='utf-8')):
            s = m.group(1)
            if s.startswith('@/'): problems.append(f'{f.relative_to(root).as_posix()}: imports the edition ({s})')
            elif s.startswith('@lasabro/') and not s.startswith(('@lasabro/ui', '@lasabro/kit')) and not s.startswith(name):
                problems.append(f'{f.relative_to(root).as_posix()}: imports another plugin package ({s})')
            elif s.startswith('.'):
                if not (f.parent / s).resolve().is_relative_to(pkg.resolve()): problems.append(f'{f.relative_to(root).as_posix()}: leaves its package ({s})')
    if pkg.parts[-3:-1] != ('kit',) and pkg != root / 'kit/ui':
        slug = pkg.parts[-3]; man = json.loads((root / f'plugins/{slug}/composer.json').read_text(encoding='utf-8'))['extra']['lasabro']
        if meta.get('lasabro', {}).get('plugin') != man['id']: problems.append(f'{name}: declares {meta.get("lasabro")} but the plugin is {man["id"]}')
        if man.get('frontends', {}).get('react') != name: problems.append(f'plugins/{slug}/composer.json does not point to {name}')
if problems:
    print('FAILED'); [print(' -', p) for p in problems]; sys.exit(1)
print(f'OK: {len(pkgs)} web packages respect their boundaries.')
