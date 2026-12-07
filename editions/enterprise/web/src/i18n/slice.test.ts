import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import { sliceLanguage, type LangCode } from './slice';

const langs: LangCode[] = ['en', 'fr', 'rw', 'sw'];
const mods = import.meta.glob<Record<LangCode, Record<string, string>>>(['./features/*.ts', '../../../../../kit/ui/src/i18n/common.ts', '../../../../../plugins/*/web/react/src/i18n/*.ts', '!**/*.test.ts'], { eager: true, import: 'default' });
const files = Object.keys(mods);

describe('translation slicing (one chunk per language)', () => {
  it('finds the translation files of the shell, the shared UI and the plugins', () => expect(files.length).toBeGreaterThanOrEqual(20));

  it.each(files)('%s: every language slice equals the file\'s own object', (file) => {
    const src = readFileSync(path.join(__dirname, file), 'utf8');
    for (const l of langs) {
      const slice = sliceLanguage(src, l);
      expect(slice, `${file}:${l}`).not.toBeNull();
      expect(new Function(`return (${slice});`)(), `${file}:${l}`).toEqual(mods[file][l]);
    }
  });

});
