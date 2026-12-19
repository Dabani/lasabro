import { describe, expect, it } from 'vitest';
import {
  activeTrail, findByCode, flattenLinks, isGroup, isLink, MAX_SEARCH_RESULTS, nodeLabel, normalizeText, quickAccess, searchLinks,
  type NavNode, type NavigationPayload, type SearchContext, type Translate,
} from '../src';
import sample from '../src/__fixtures__/navigation.sample.json';

let n = 0;
function node(code: string, extra: Partial<NavNode> = {}, children: NavNode[] = []): NavNode {
  return { id: `id-${++n}`, code, label_key: `menu.${code}`, label: null, labels: null, icon: null, route: null, external_url: null, open_in_new_tab: false, description_key: null, is_custom: false, children, ...extra };
}
const link = (code: string, route: string, extra: Partial<NavNode> = {}) => node(code, { route, ...extra });

const tree = (): NavNode[] => [
  node('hr', {}, [
    link('hr.employees', '/hr/employees'),
    link('hr.employees.new', '/hr/employees/new'),
    node('hr.sub', {}, [link('hr.sub.leave', '/hr/leave')]),
  ]),
  link('home', '/'),
  node('tools', {}, [
    node('tools.ext', { external_url: 'https://example.org/employees' }),
    link('tools.docs', '/docs'),
    link('tools.docs.pdf', '/docs/pdf'),
  ]),
];

const codes = (nodes: NavNode[]) => nodes.map((x) => x.code);

describe('isLink / isGroup', () => {
  it('a link has a route or an external address, a group has neither', () => {
    expect([isLink(link('a', '/a')), isLink(node('b', { external_url: 'https://x.y' })), isLink(node('c'))]).toEqual([true, true, false]);
    expect([isGroup(node('c')), isGroup(link('a', '/a'))]).toEqual([true, false]);
  });
});

describe('flattenLinks and findByCode', () => {
  it('lists links depth first in document order, each with its trail', () => {
    const leaves = flattenLinks(tree());
    expect(codes(leaves.map((l) => l.node))).toEqual(['hr.employees', 'hr.employees.new', 'hr.sub.leave', 'home', 'tools.ext', 'tools.docs', 'tools.docs.pdf']);
    expect(codes(leaves[2].trail)).toEqual(['hr', 'hr.sub', 'hr.sub.leave']);
    expect(codes(leaves[3].trail)).toEqual(['home']);
  });
  it('finds a group or a link at any depth, or nothing', () => {
    expect(codes(findByCode(tree(), 'hr.sub.leave')!.trail)).toEqual(['hr', 'hr.sub', 'hr.sub.leave']);
    expect(codes(findByCode(tree(), 'hr')!.trail)).toEqual(['hr']);
    expect(findByCode(tree(), 'missing')).toBeNull();
  });
  it('an empty tree has no links', () => {
    expect(flattenLinks([])).toEqual([]);
  });
});

describe('activeTrail', () => {
  const trail = (path: string) => codes(activeTrail(tree(), path));
  it('an exact route wins over any prefix', () => {
    expect(trail('/hr/employees')).toEqual(['hr', 'hr.employees']);
    expect(trail('/hr/employees/new')).toEqual(['hr', 'hr.employees.new']);
    expect(trail('/')).toEqual(['home']);
  });
  it('otherwise the longest route that is a whole-segment prefix wins', () => {
    expect(trail('/hr/employees/01J0')).toEqual(['hr', 'hr.employees']);
    expect(trail('/hr/employees/new/step')).toEqual(['hr', 'hr.employees.new']);
    expect(trail('/docs/pdf/1')).toEqual(['tools', 'tools.docs.pdf']);
    expect(trail('/hr/leave/2026')).toEqual(['hr', 'hr.sub', 'hr.sub.leave']);
  });
  it('a prefix must end at a segment boundary, and "/" is not a prefix of everything', () => {
    expect(trail('/hr/employeesX')).toEqual([]);
    expect(trail('/docsx')).toEqual([]);
    expect(trail('/elsewhere')).toEqual([]);
  });
  it('equal lengths go to the first in document order', () => {
    const twin = [node('a', {}, [link('a.one', '/same')]), link('b.one', '/same')];
    expect(codes(activeTrail(twin, '/same'))).toEqual(['a', 'a.one']);
    expect(codes(activeTrail(twin, '/same/deeper'))).toEqual(['a', 'a.one']);
  });
  it('an external link never matches, even when its address contains the path', () => {
    expect(trail('/employees')).toEqual([]);
    expect(activeTrail([node('x', { external_url: 'https://example.org/docs' })], '/docs')).toEqual([]);
  });
  it('nothing matches in an empty tree', () => {
    expect(activeTrail([], '/hr')).toEqual([]);
  });
});

describe('nodeLabel', () => {
  const t: Translate = (key, opts) => (key === 'menu.known' ? 'Known' : opts?.defaultValue ?? key);
  it('1: a label of the server for the language wins', () => {
    expect(nodeLabel(node('known', { labels: { fr: 'Connu' }, label: 'Stored' }), 'fr', t)).toBe('Connu');
  });
  it('2: otherwise the translation of the key, with the stored text or the code as the fallback', () => {
    expect(nodeLabel(node('known', { labels: { fr: 'Connu' } }), 'en', t)).toBe('Known');
    expect(nodeLabel(node('unknown', { label: 'Stored' }), 'en', t)).toBe('Stored');
    expect(nodeLabel(node('unknown'), 'en', t)).toBe('unknown');
  });
  it('3: without a key the stored text, or the code', () => {
    expect(nodeLabel(node('x', { label_key: null, label: 'Stored' }), 'en', t)).toBe('Stored');
  });
  it('4: without a key or a text the code', () => {
    expect(nodeLabel(node('x', { label_key: null }), 'en', t)).toBe('x');
  });
  it('an empty label of the server does not hide the translation', () => {
    expect(nodeLabel(node('known', { labels: { en: '' } }), 'en', t)).toBe('Known');
  });
});

describe('normalizeText', () => {
  it('lower-cases, drops accents, collapses spaces and trims', () => {
    expect(normalizeText('  Élèves   À  l’École ')).toBe('eleves a l’ecole');
    expect(normalizeText('ÇA va?\t\nOui')).toBe('ca va? oui');
    expect(normalizeText('')).toBe('');
    expect(normalizeText('Ngwino mwese')).toBe('ngwino mwese');
  });
});

describe('quickAccess', () => {
  const leaves = flattenLinks(tree());
  const out = (favorites: string[], recents: string[]) => {
    const r = quickAccess(leaves, favorites, recents);
    return [codes(r.favorites.map((l) => l.node)), codes(r.recents.map((l) => l.node))];
  };
  it('keeps the given orders and skips what is out of sight', () => {
    expect(out(['home', 'gone', 'hr.employees'], ['tools.docs', 'gone', 'hr.sub.leave'])).toEqual([['home', 'hr.employees'], ['tools.docs', 'hr.sub.leave']]);
  });
  it('leaves pinned pages out of the recent ones', () => {
    expect(out(['home'], ['home', 'tools.docs'])).toEqual([['home'], ['tools.docs']]);
  });
  it('shows at most eight recent pages, counted after the filtering', () => {
    const many = Array.from({ length: 10 }, (_, i) => link(`m${i}`, `/m${i}`));
    const r = quickAccess(flattenLinks(many), ['m0'], many.map((x) => x.code));
    expect(codes(r.recents.map((l) => l.node))).toEqual(['m1', 'm2', 'm3', 'm4', 'm5', 'm6', 'm7', 'm8']);
  });
  it('handles empty lists', () => {
    expect(out([], [])).toEqual([[], []]);
  });
});

describe('the sample payload', () => {
  const payload = sample as unknown as NavigationPayload;
  it('has the documented shape and works with every function', () => {
    expect(Object.keys(payload)).toEqual(['version', 'profile', 'items', 'favorites', 'recents', 'preferences']);
    const leaves = flattenLinks(payload.items);
    expect(leaves.length).toBeGreaterThan(50);
    expect(leaves.every((l) => isLink(l.node) && l.trail.length >= 1 && l.trail.length <= 3)).toBe(true);
    for (const code of [...payload.favorites, ...payload.recents]) expect(findByCode(payload.items, code)).not.toBeNull();
    const first = leaves.find((l) => l.node.route && l.trail.length === 2)!;
    expect(activeTrail(payload.items, first.node.route!).map((x) => x.id)).toEqual(first.trail.map((x) => x.id));
  });
});

// ---------------------------------------------------------------- T-33 searchLinks

describe('searchLinks', () => {
  const t: Translate = (key, opts) => ({ 'menu.docs': 'Documents', 'menu.people': 'People', 'menu.people.staff': 'Staff directory', 'menu.eleves': 'Élèves', 'menu.rd': 'R&D plan' } as Record<string, string>)[key] ?? opts?.defaultValue ?? key;
  const ctx = (over: Partial<SearchContext> = {}): SearchContext => ({ label: (x) => nodeLabel(x, 'en', t), favorites: [], recents: [], lang: 'en', ...over });
  const find = (items: NavNode[], query: string, over: Partial<SearchContext> = {}) => searchLinks(flattenLinks(items), query, ctx(over));
  const found = (items: NavNode[], query: string, over: Partial<SearchContext> = {}) => find(items, query, over).map((h) => [h.leaf.node.code, h.score]);

  const items = [
    node('people', {}, [link('people.staff', '/staff'), link('people.reports', '/reports', { label_key: null, label: 'Annual report' })]),
    node('docs.group', { label_key: 'menu.docs' }, [link('docs.library', '/library', { label_key: null, label: 'Library' })]),
  ];

  it('scores each tier by the first rule that applies', () => {
    expect(found(items, 'staff')).toEqual([['people.staff', 100]]);          // the label starts with it
    expect(found(items, 'direc')).toEqual([['people.staff', 80]]);           // a word of the label starts with it
    expect(found(items, 'ecto')).toEqual([['people.staff', 50]]);            // the label contains it
    expect(found(items, 'peop')).toEqual([['people.reports', 30], ['people.staff', 30]]);   // only the labels above contain it; equal scores go by label
    expect(found(items, 'staf')).toEqual([['people.staff', 100]]);
    expect(found(items, 'reports')).toEqual([['people.reports', 20]]);       // only the code contains it
  });

  it('a word that fits several rules scores once, by the first', () => {
    expect(found([link('report', '/r', { label_key: null, label: 'Report' })], 'report')).toEqual([['report', 100]]);
  });

  it('every word must match somewhere and the scores add up', () => {
    expect(found(items, 'staff direc')).toEqual([['people.staff', 180]]);
    expect(found(items, 'staff nothing')).toEqual([]);
    expect(found(items, 'peop staff')).toEqual([['people.staff', 130]]);
    expect(found(items, 'annual rep')).toEqual([['people.reports', 180]]);
  });

  it('ignores accents, case and extra spaces on both sides', () => {
    const accented = [link('eleves', '/e'), link('plain', '/p', { label_key: null, label: 'Eleves' })];
    expect(found(accented, '  ÉLÈVES ').map((h) => h[1])).toEqual([100, 100]);
    expect(found(accented, 'eleve')).toHaveLength(2);
    expect(found([link('rd', '/rd')], 'r&d')).toEqual([['rd', 100]]);
  });

  it('an empty or blank query finds nothing', () => {
    expect(find(items, '')).toEqual([]);
    expect(find(items, '   ')).toEqual([]);
  });

  it('breaks ties: pinned first, then recent (newest first), then label, then code', () => {
    const flat = ['delta', 'alpha', 'charlie', 'bravo', 'echo'].map((name) => link(`x.${name}`, `/${name}`, { label_key: null, label: `Item ${name}` }));
    const order = (over: Partial<SearchContext>) => find(flat, 'item', over).map((h) => h.leaf.node.code);
    expect(order({})).toEqual(['x.alpha', 'x.bravo', 'x.charlie', 'x.delta', 'x.echo']);
    expect(order({ recents: ['x.echo', 'x.delta'] })).toEqual(['x.echo', 'x.delta', 'x.alpha', 'x.bravo', 'x.charlie']);
    expect(order({ favorites: ['x.charlie'], recents: ['x.echo', 'x.delta'] })).toEqual(['x.charlie', 'x.echo', 'x.delta', 'x.alpha', 'x.bravo']);
    expect(order({ favorites: ['x.bravo', 'x.delta'], recents: ['x.delta'] })).toEqual(['x.delta', 'x.bravo', 'x.alpha', 'x.charlie', 'x.echo']);
    const twins = [link('b.same', '/b', { label_key: null, label: 'Same' }), link('a.same', '/a', { label_key: null, label: 'Same' })];
    expect(find(twins, 'same').map((h) => h.leaf.node.code)).toEqual(['a.same', 'b.same']);
  });

  it('a better score beats being pinned', () => {
    const two = [link('a', '/a', { label_key: null, label: 'Budget' }), link('b', '/b', { label_key: null, label: 'Old budget' })];
    expect(find(two, 'budget', { favorites: ['b'] }).map((h) => h.leaf.node.code)).toEqual(['a', 'b']);
  });

  it('orders labels with the language of the person', () => {
    const swedish = [link('z', '/z', { label_key: null, label: 'Zebra x' }), link('a', '/a', { label_key: null, label: 'Ärlig x' })];
    const sv = find(swedish, 'x', { lang: 'sv' }).map((h) => h.leaf.node.code);
    expect(sv).toEqual(['z', 'a']);   // in Swedish "ä" sorts after "z"; the score ties because "x" is the last word of both
  });

  it('returns at most twenty results', () => {
    const many = Array.from({ length: 35 }, (_, i) => link(`m.${String(i).padStart(2, '0')}`, `/m${i}`, { label_key: null, label: `Match ${String(i).padStart(2, '0')}` }));
    const hits = find(many, 'match');
    expect(hits).toHaveLength(MAX_SEARCH_RESULTS);
    expect(hits[0].leaf.node.code).toBe('m.00');
    expect(hits[19].leaf.node.code).toBe('m.19');
  });

  it('only searches the links it is given, so a group is never a result', () => {
    expect(found(items, 'people').map((h) => h[0])).not.toContain('people');
  });

  it('searches 500 links quickly', () => {
    const big = Array.from({ length: 500 }, (_, i) => link(`big.item${i}`, `/big/${i}`, { label_key: null, label: `Big item number ${i}` }));
    const leaves = flattenLinks(big);
    const start = performance.now();
    for (let i = 0; i < 5; i++) searchLinks(leaves, 'item num 4', ctx());
    expect((performance.now() - start) / 5).toBeLessThan(50);
  });
});
