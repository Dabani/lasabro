import { describe, expect, it } from 'vitest';
import type { TFunction } from 'i18next';
import { activityLabel } from './activity';

/** A tiny stand-in for i18next: texts are looked up by key, `defaultValue` answers a missing key, {{x}} placeholders are filled. */
function fake(texts: Record<string, string>): TFunction {
  return ((key: string, opts?: Record<string, string>) => {
    const raw = texts[key] ?? opts?.defaultValue ?? key;
    return raw.replace(/\{\{(\w+)\}\}/g, (_, n: string) => opts?.[n] ?? '');
  }) as unknown as TFunction;
}

const en = fake({
  'activity.system': 'System',
  'activity.pattern': '{{entity}}: {{verb}}',
  'activity.e.profile': 'Profile', 'activity.e.meeting': 'Meeting',
  'activity.v.updated': 'updated', 'activity.v.added': 'added', 'activity.v.password_changed': 'password changed',
  'activity.a.auth.login': 'Signed in',
});

describe('activityLabel', () => {
  it('turns entity.verb into words', () => expect(activityLabel(en, 'profile.updated')).toBe('Profile: updated'));
  it('prefers the whole verb over its last word', () => expect(activityLabel(en, 'profile.password_changed')).toBe('Profile: password changed'));
  it('falls back to the last word of a compound verb', () => expect(activityLabel(en, 'meeting.agenda_item_added')).toBe('Meeting: added'));
  it('uses a sentence written for the exact action first', () => expect(activityLabel(en, 'auth.login')).toBe('Signed in'));
  it('never shows a raw dotted code for an unknown entity or verb', () => {
    expect(activityLabel(en, 'widget.frobnicated')).toBe('Widget: frobnicated');
    expect(activityLabel(en, 'widget.deep_space_probe')).toBe('Widget: probe'.replace('probe', 'deep space probe'));
  });
  it('handles an empty action and a code without a verb', () => {
    expect(activityLabel(en, null)).toBe('System');
    expect(activityLabel(en, 'profile')).toBe('Profile');
  });
});
