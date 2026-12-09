// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';
import i18n, { loadLanguage } from './index';
import en from './en';
import fr from './fr';
import rw from './rw';
import sw from './sw';

/** The whole path a language takes at run time: base file, shell texts, shared texts and the texts of every web plugin. */
type Lang = 'en' | 'fr' | 'rw' | 'sw';
const base: Record<Lang, Record<string, string>> = { en, fr, rw, sw };
const files = import.meta.glob<{ default: Record<Lang, Record<string, string>> }>(
  ['./features/*.ts', '../../../../../kit/ui/src/i18n/common.ts', '../../../../../plugins/*/web/react/src/i18n/*.ts', '!**/*.test.ts'], { eager: true });
const expected = (lang: Lang) => new Set([...Object.keys(base[lang]), ...Object.values(files).flatMap((m) => Object.keys(m.default[lang]))]).size;
const loaded = (lang: Lang) => Object.keys(i18n.getResourceBundle(lang, 'translation') ?? {}).length;

describe('language loading', () => {
  it('assembles English from the edition, the shared UI and every plugin', async () => {
    await loadLanguage('en');
    expect(loaded('en')).toBe(expected('en'));
    expect(loaded('en')).toBeGreaterThan(2900);
    expect(i18n.getResource('en', 'translation', 'common.save')).toBe('Save');            // base file
    expect(i18n.getResource('en', 'translation', 'shell.no_plugins.title')).toBeTruthy();    // shell
    expect(i18n.getResource('en', 'translation', 'plugins.title')).toBe('Plugins');       // plugin manager package
    expect(i18n.getResource('en', 'translation', 'leave.status.approved')).toBeTruthy();     // leave package
    expect(i18n.getResource('en', 'translation', 'meet.download')).toBeTruthy();           // shared texts
  });

  for (const lang of ['fr', 'rw', 'sw'] as const) {
    it(`assembles ${lang} from every file that has it`, async () => {
      await loadLanguage(lang);
      expect(loaded(lang)).toBe(expected(lang));
      expect(i18n.getResource(lang, 'translation', 'leave.status.approved')).not.toBe(i18n.getResource('en', 'translation', 'leave.status.approved'));
    });
  }
});
