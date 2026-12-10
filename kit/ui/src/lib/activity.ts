import type { TFunction } from 'i18next';

/**
 * Human label of an audit action code such as `profile.updated`, for the dashboard and any list that shows activity.
 * An action is `entity.verb`; the words come from the `activity.*` texts of Lasabro.Core, so the label follows the language.
 * Resolution, first hit wins:
 *   1. `activity.a.<action>`          a sentence written for that exact action (add one when the generic label reads badly)
 *   2. entity + the whole verb        `activity.e.<entity>` + `activity.v.<verb>`            ("Profile: password changed")
 *   3. entity + the last word of verb `activity.v.<last word>`                              ("Meeting: added" for `agenda_item_added`)
 *   4. entity + the verb as text      the underscores replaced by spaces                    (a code no plugin has described yet)
 *   5. the code with its underscores replaced by spaces, when even the entity is unknown
 * The raw code is never lost: callers keep it as a tooltip (`title`) and the audit log screen still shows it.
 */
export function activityLabel(t: TFunction, action: string | null | undefined): string {
  const code = (action ?? '').trim();
  if (code === '') return t('activity.system');

  const exact = `activity.a.${code}`;
  if (t(exact, { defaultValue: '' }) !== '') return t(exact);

  const dot = code.indexOf('.');
  const entity = dot < 0 ? code : code.slice(0, dot);
  const verb = dot < 0 ? '' : code.slice(dot + 1);
  const words = (s: string) => s.replace(/_+/g, ' ').trim();
  const known = (key: string) => t(key, { defaultValue: '' }) !== '';

  const entityKey = `activity.e.${entity}`;
  const entityText = known(entityKey) ? t(entityKey) : capitalise(words(entity));
  if (verb === '') return entityText;

  const last = verb.split('_').filter(Boolean).pop() ?? verb;
  const verbKey = [`activity.v.${verb}`, `activity.v.${last}`].find(known);
  const verbText = verbKey ? t(verbKey) : words(verb);

  return t('activity.pattern', { entity: entityText, verb: verbText });
}

function capitalise(s: string): string {
  return s === '' ? s : s.charAt(0).toUpperCase() + s.slice(1);
}
