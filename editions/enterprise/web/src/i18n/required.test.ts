import { describe, expect, it } from 'vitest';
import app from './features/app';

/** Keys the navigation shell builds or uses that must exist in all four languages (T-44). Later bundles extend this list. */
const required = [
  'nav.skip', 'nav.primary', 'nav.quick', 'nav.favorites', 'nav.recent', 'nav.favorites_empty', 'nav.recent_empty', 'nav.clear_recent', 'nav.pin', 'nav.unpin',
  'nav.favorites_full', 'nav.move_up', 'nav.move_down', 'nav.collapse_panel', 'nav.expand_panel', 'nav.back', 'nav.external', 'nav.search', 'nav.search_hint', 'nav.error.save',
  'nav.breadcrumb', 'nav.search_placeholder', 'nav.palette_count', 'nav.palette_none', 'nav.palette_keys',
];

describe('shell navigation texts (T-44)', () => {
  for (const lang of ['en', 'fr', 'rw', 'sw'] as const) {
    it(`${lang} defines every key`, () => {
      for (const k of required) expect(app[lang][k], `${lang}:${k}`).toBeTruthy();
    });
  }
  it('palette texts keep their {{count}} and {{query}}', () => {
    for (const lang of ['en', 'fr', 'rw', 'sw'] as const) {
      expect(app[lang]['nav.palette_count']).toContain('{{count}}');
      expect(app[lang]['nav.palette_none']).toContain('{{query}}');
    }
  });
  it('pin texts keep their {{label}} and the limit keeps its {{max}}', () => {
    for (const lang of ['en', 'fr', 'rw', 'sw'] as const) {
      expect(app[lang]['nav.pin']).toContain('{{label}}');
      expect(app[lang]['nav.unpin']).toContain('{{label}}');
      expect(app[lang]['nav.favorites_full']).toContain('{{max}}');
    }
  });
});
