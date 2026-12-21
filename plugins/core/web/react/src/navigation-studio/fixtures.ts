import type { StudioApiNode } from './types';

/** Builders for tests: inherited parent and position follow the structure unless a node says otherwise. */
export type Spec = { id: string; kind: 'group' | 'link' | 'external'; children?: Spec[]; over?: Partial<StudioApiNode> };
export const group = (id: string, children: Spec[] = [], over: Partial<StudioApiNode> = {}): Spec => ({ id, kind: 'group', children, over });
export const link = (id: string, over: Partial<StudioApiNode> = {}): Spec => ({ id, kind: 'link', over });
export const external = (id: string, over: Partial<StudioApiNode> = {}): Spec => ({ id, kind: 'external', over });

export function apiTree(specs: Spec[], parentId: string | null = null): StudioApiNode[] {
  return specs.map((s, i) => ({
    id: s.id, code: s.id, label_key: `menu.${s.id}`, label: s.id, labels: null, icon: 'IconUsers',
    route: s.kind === 'link' ? `/${s.id}` : null, external_url: s.kind === 'external' ? `https://example.org/${s.id}` : null,
    open_in_new_tab: s.kind === 'external', description_key: null, is_custom: false, plugin_id: 'Lasabro.Core', permission: null,
    hidden: false, empty: s.kind === 'group' && (s.children ?? []).length === 0,
    inherited: { parent_id: parentId, sort_order: (i + 1) * 10, icon: 'IconUsers', hidden: false },
    overridden: { hidden: false, parent: false, sort: false, icon: false, labels: false },
    children: apiTree(s.children ?? [], s.id), ...(s.over ?? {}),
  }));
}

/** hr > (people > (emp, leave), reports) · docs · admin > (users, roles) · empty */
export const sampleSpec = (): Spec[] => [
  group('hr', [group('people', [link('emp'), link('leave')]), link('reports')]),
  link('docs'),
  group('admin', [link('users'), link('roles')]),
  group('empty'),
];
