#!/usr/bin/env python3
"""check-psr4: every PHP class of every plugin must declare the namespace its composer.json autoload maps to its folder.

  python kit/tools/check-psr4.py [monorepo]

A mismatch breaks Composer's autoloader (class not found) only at run time, so this runs in the plugin checklist and in CI.
"""
import importlib.util, sys
from pathlib import Path

root = Path(sys.argv[1]).resolve() if len(sys.argv) > 1 else Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('x', Path(__file__).with_name('lasabro_extract.py'))
m = importlib.util.module_from_spec(spec); spec.loader.exec_module(m)
bad = [f"{d.name}: {b}" for d in sorted((root / 'plugins').iterdir()) if (d / 'composer.json').exists() for b in m.psr4_problems(d)]
if bad:
    print('FAILED'); [print(' -', b) for b in bad]; sys.exit(1)
print('OK: every plugin class declares the namespace its composer autoload expects.')
