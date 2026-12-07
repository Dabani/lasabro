import { describe, expect, it } from 'vitest';
import gaps from './known-gaps.json';

/**
 * Every translation file of the edition, of the shared UI and of the plugins (src/i18n/<name>.ts) defines its texts for the four languages:
 * no empty text, the same {{placeholders}} everywhere, no key in a language that English lacks, and no missing translation except the ones
 * listed in known-gaps.json (a debt to pay down: delete a line there once the text is translated).
 */
const files = import.meta.glob<{ default: Record<'en' | 'fr' | 'rw' | 'sw', Record<string, string>> }>(
  ['./features/*.ts', '../../../../../kit/ui/src/i18n/common.ts', '../../../../../plugins/*/web/react/src/i18n/*.ts', '!**/*.test.ts'], { eager: true });
const known = gaps as Record<string, Partial<Record<'fr' | 'rw' | 'sw', string[]>>>;
const ph = (s: string) => (s.match(/\{\{\s*\w+\s*\}\}/g) ?? []).map((x) => x.replace(/\s/g, '')).sort();
const rel = (p: string) => p.startsWith('./') ? 'editions/enterprise/web/src/i18n/' + p.slice(2) : p.replace(/^(\.\.\/)+/, '');

describe('translation files', () => {
  it('are found', () => expect(Object.keys(files).length).toBeGreaterThanOrEqual(20));

  for (const [path, mod] of Object.entries(files)) {
    describe(rel(path), () => {
      const { en, fr, rw, sw } = mod.default;
      const others = { fr, rw, sw };
      it('has no empty text and no key that English lacks', () => {
        for (const [l, d] of Object.entries({ en, ...others })) for (const [k, v] of Object.entries(d)) { expect(v.trim(), `${l}:${k}`).not.toBe(''); expect(en[k], `${l}:${k}`).toBeDefined(); }
      });
      it('translates every English text, except the known gaps', () => {
        for (const [l, d] of Object.entries(others)) {
          const allowed = new Set(known[rel(path)]?.[l as 'fr'] ?? []);
          expect(Object.keys(en).filter((k) => !(k in d) && !allowed.has(k)), l).toEqual([]);
        }
      });
      it('uses the same {{placeholders}} as English', () => {
        for (const [l, d] of Object.entries(others)) for (const [k, v] of Object.entries(d)) expect(ph(v), `${l}:${k}`).toEqual(ph(en[k]));
      });
    });
  }

  it('lists only gaps that still exist', () => {
    for (const [file, langs] of Object.entries(known)) {
      const hit = Object.entries(files).find(([p]) => rel(p) === file);
      expect(hit, file).toBeDefined();
      for (const [l, keys] of Object.entries(langs)) for (const k of keys ?? []) expect(hit![1].default[l as 'fr'][k], `${file} ${l} ${k}`).toBeUndefined();
    }
  });
});
