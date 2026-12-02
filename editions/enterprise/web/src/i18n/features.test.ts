import { describe, expect, it } from 'vitest';

/** Feature translation files (src/i18n/features/*.ts) must define the same keys in all four languages, with the same {{placeholders}}. */
const files = import.meta.glob<{ default: Record<'en' | 'fr' | 'rw' | 'sw', Record<string, string>> }>('./features/*.ts', { eager: true });

describe('feature translations', () => {
  it('finds at least one feature file', () => {
    expect(Object.keys(files).length).toBeGreaterThan(0);
  });

  for (const [path, mod] of Object.entries(files)) {
    describe(path, () => {
      const { en, fr, rw, sw } = mod.default;
      it('has the same keys in every language', () => {
        const keys = Object.keys(en).sort();
        for (const [name, lang] of Object.entries({ fr, rw, sw })) {
          expect(Object.keys(lang).sort(), name).toEqual(keys);
        }
      });
      it('keeps the same placeholders in every language and leaves no value empty', () => {
        const ph = (s: string) => (s.match(/\{\{\w+\}\}/g) ?? []).sort();
        for (const [key, value] of Object.entries(en)) {
          for (const [name, lang] of Object.entries({ fr, rw, sw })) {
            expect(lang[key]?.trim(), `${name}:${key}`).toBeTruthy();
            expect(ph(lang[key]), `${name}:${key}`).toEqual(ph(value));
          }
        }
      });
    });
  }
});
