// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';
import i18n, { loadLanguage } from './index';
import gaps from './known-gaps.json';

/** The whole path a language takes at run time: base file, shell texts, shared texts and the texts of every web plugin. */
const missing = (lang: 'fr' | 'rw' | 'sw') => Object.values(gaps as Record<string, Partial<Record<string, string[]>>>).reduce((n, g) => n + (g[lang]?.length ?? 0), 0);
const count = (lang: string) => Object.keys(i18n.getResourceBundle(lang, 'translation') ?? {}).length;

describe('language loading', () => {
  it('assembles English from the edition, the shared UI and every plugin', async () => {
    await loadLanguage('en');
    expect(count('en')).toBe(2909);
    expect(i18n.getResource('en', 'translation', 'common.save')).toBe('Save');          // base file
    expect(i18n.getResource('en', 'translation', 'shell.no_plugins.title')).toBeTruthy();   // shell
    expect(i18n.getResource('en', 'translation', 'plugins.title')).toBe('Plugins');     // plugin manager package
    expect(i18n.getResource('en', 'translation', 'leave.status.approved')).toBeTruthy();    // leave package
    expect(i18n.getResource('en', 'translation', 'meet.download')).toBeTruthy();         // shared texts
  });

  for (const lang of ['fr', 'rw', 'sw'] as const) {
    it(`assembles ${lang} completely, except the known gaps`, async () => {
      await loadLanguage(lang);
      expect(count(lang)).toBe(2909 - missing(lang));
      expect(i18n.getResource(lang, 'translation', 'leave.status.approved')).not.toBe(i18n.getResource('en', 'translation', 'leave.status.approved'));
    });
  }
});
