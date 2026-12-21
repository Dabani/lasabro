import { describe, expect, it } from 'vitest';
import texts from './core';

/** Texts of Navigation Studio (spec 10.8 and the few the screen adds). All must exist in four languages (T-44). */
const keys = Object.keys(texts.en).filter((k) => k.startsWith('navstudio.') || k === 'menu.admin.navigation');
const placeholders = (s: string) => [...s.matchAll(/\{\{(\w+)\}\}/g)].map((m) => m[1]).sort();

describe('Navigation Studio texts (T-44)', () => {
  it('include every key of the spec', () => {
    for (const k of ['navstudio.title', 'navstudio.subtitle', 'navstudio.system', 'navstudio.system_readonly', 'navstudio.readonly', 'navstudio.profile', 'navstudio.new_profile',
      'navstudio.duplicate', 'navstudio.edit_details', 'navstudio.delete_profile', 'navstudio.delete_confirm', 'navstudio.default_badge', 'navstudio.unsaved', 'navstudio.save',
      'navstudio.discard', 'navstudio.preview', 'navstudio.preview_requires_save', 'navstudio.preview_note', 'navstudio.tab_structure', 'navstudio.tab_roles', 'navstudio.add',
      'navstudio.add_group', 'navstudio.add_page', 'navstudio.add_external', 'navstudio.badge_custom', 'navstudio.badge_hidden', 'navstudio.badge_moved', 'navstudio.badge_renamed',
      'navstudio.move_up', 'navstudio.move_down', 'navstudio.indent', 'navstudio.outdent', 'navstudio.rename', 'navstudio.change_icon', 'navstudio.reset', 'navstudio.delete_item',
      'navstudio.invalid_move', 'navstudio.label', 'navstudio.default_label', 'navstudio.icon', 'navstudio.visible', 'navstudio.parent', 'navstudio.route', 'navstudio.external_url',
      'navstudio.new_tab', 'navstudio.permission', 'navstudio.trust_destination', 'navstudio.route_unknown', 'navstudio.conflict_title', 'navstudio.conflict_reload',
      'navstudio.conflict_keep', 'navstudio.saved', 'navstudio.roles_for_profile', 'navstudio.default_profile', 'navstudio.rule_note', 'navstudio.preview_as',
      'navstudio.limit_profiles', 'navstudio.limit_custom', 'menu.admin.navigation']) expect(texts.en[k], k).toBeTruthy();
  });
  for (const lang of ['fr', 'rw', 'sw'] as const) {
    it(`${lang} has every key, none empty, with the same placeholders`, () => {
      for (const k of keys) {
        expect(texts[lang][k], `${lang}:${k}`).toBeTruthy();
        expect(placeholders(texts[lang][k]), `${lang}:${k}`).toEqual(placeholders(texts.en[k]));
      }
    });
  }
  it('has no key in another language that English lacks', () => {
    for (const lang of ['fr', 'rw', 'sw'] as const) for (const k of Object.keys(texts[lang]).filter((x) => x.startsWith('navstudio.'))) expect(texts.en[k], `${lang}:${k}`).toBeTruthy();
  });
  it('keeps the limits the texts state in step with the code', async () => {
    const { MAX_PROFILES, MAX_CUSTOM_ITEMS } = await import('../navigation-studio/types');
    expect(texts.en['navstudio.limit_profiles']).toContain(String(MAX_PROFILES));
    expect(texts.en['navstudio.limit_custom']).toContain(String(MAX_CUSTOM_ITEMS));
  });
});
