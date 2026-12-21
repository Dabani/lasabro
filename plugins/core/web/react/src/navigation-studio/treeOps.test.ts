import { describe, expect, it } from 'vitest';
import { apiTree, external, group, link, sampleSpec } from './fixtures';
import { NEST_DISTANCE, canPlace, changes, find, flatten, fromApi, indent, inheritedTree, isDirty, moveDown, moveNode, moveUp, outdent, parentCandidates, placeByDrop, resetNode, toOverrides, visibleRows } from './treeOps';
import type { Tree } from './types';

const load = (spec = sampleSpec()): Tree => fromApi(apiTree(spec));
const ids = (list: Tree) => list.map((n) => n.id);
const shape = (tree: Tree): unknown => tree.map((n) => (n.children.length ? [n.id, shape(n.children)] : n.id));
const sorts = (list: Tree) => list.map((n) => n.sort);

describe('canPlace (T-40, D-05)', () => {
  const t = load();
  it('puts a group or a link on the first level', () => {
    expect(canPlace(t, 'admin', null)).toBe(true);
    expect(canPlace(t, 'emp', null)).toBe(true);
  });
  it('puts a link into any group, whatever its level', () => {
    expect(canPlace(t, 'docs', 'admin')).toBe(true);
    expect(canPlace(t, 'docs', 'people')).toBe(true);    // level 3
  });
  it('never gives a link children', () => {
    expect(canPlace(t, 'emp', 'docs')).toBe(false);
    expect(canPlace(t, 'emp', 'reports')).toBe(false);
  });
  it('puts a group at the second level, but never at the third', () => {
    expect(canPlace(t, 'empty', 'admin')).toBe(true);
    expect(canPlace(t, 'empty', 'people')).toBe(false);
  });
  it('keeps what is inside a node within three levels: a node with children cannot go to the third level', () => {
    expect(canPlace(t, 'admin', 'people')).toBe(false);
    expect(canPlace(t, 'people', 'admin')).toBe(true);   // people (level 2) holds links (level 3): admin is level 1, people becomes level 2
    expect(canPlace(t, 'hr', 'admin')).toBe(false);      // hr > people > emp would be four levels
  });
  it('refuses a cycle: not into itself, not into what it holds', () => {
    expect(canPlace(t, 'hr', 'hr')).toBe(false);
    expect(canPlace(t, 'hr', 'people')).toBe(false);
  });
  it('allows staying where it is (a reorder)', () => {
    expect(canPlace(t, 'users', 'admin')).toBe(true);
    expect(canPlace(t, 'docs', null)).toBe(true);
  });
  it('refuses unknown ids', () => {
    expect(canPlace(t, 'nope', null)).toBe(false);
    expect(canPlace(t, 'docs', 'nope')).toBe(false);
  });
  it('lists as parent candidates only the groups that accept the node', () => {
    expect(parentCandidates(t, 'emp').map((n) => n.id)).toEqual(['hr', 'people', 'admin', 'empty']);
    expect(parentCandidates(t, 'empty').map((n) => n.id)).toEqual(['hr', 'admin', 'empty'].filter((x) => x !== 'empty'));
    expect(parentCandidates(t, 'hr').map((n) => n.id)).toEqual(['admin', 'empty'].filter(() => false));
  });
});

describe('moveNode (T-40)', () => {
  it('moves within a parent and renumbers every sibling to 10, 20, 30', () => {
    const t = moveNode(load(), 'docs', null, 0);
    expect(ids(t)).toEqual(['docs', 'hr', 'admin', 'empty']);
    expect(sorts(t)).toEqual([10, 20, 30, 40]);
  });
  it('moves to another parent and renumbers both parents', () => {
    const t = moveNode(load(), 'docs', 'admin', 1);
    expect(ids(t)).toEqual(['hr', 'admin', 'empty']);
    const admin = find(t, 'admin')!.node;
    expect(ids(admin.children)).toEqual(['users', 'docs', 'roles']);
    expect(sorts(admin.children)).toEqual([10, 20, 30]);
    expect(sorts(t)).toEqual([10, 20, 30]);
  });
  it('counts the index once the node is out of its list, and clamps it', () => {
    expect(ids(moveNode(load(), 'hr', null, 99))).toEqual(['docs', 'admin', 'empty', 'hr']);
    expect(ids(moveNode(load(), 'empty', null, -5))).toEqual(['empty', 'hr', 'docs', 'admin']);
    expect(ids(moveNode(load(), 'hr', null, 1))).toEqual(['docs', 'hr', 'admin', 'empty']);
  });
  it('rewrites the numbers of every sibling, also when only one moved', () => {
    const spec = [link('a', {}), link('b', {}), link('c', {})];
    const nodes = apiTree(spec); nodes[0].inherited.sort_order = 5; nodes[1].inherited.sort_order = 6; nodes[2].inherited.sort_order = 7;
    const t = moveNode(fromApi(nodes), 'c', null, 0);
    expect(t.map((n) => [n.id, n.sort])).toEqual([['c', 10], ['a', 20], ['b', 30]]);
  });
  it('returns the very same tree for an impossible move, and never changes the one it is given', () => {
    const t = load();
    const before = JSON.stringify(t);
    expect(moveNode(t, 'admin', 'people', 0)).toBe(t);
    expect(moveNode(t, 'docs', 'reports', 0)).toBe(t);
    moveNode(t, 'docs', 'admin', 0);
    expect(JSON.stringify(t)).toBe(before);
  });
});

describe('indent, outdent, moveUp, moveDown (T-40)', () => {
  it('moveUp and moveDown swap with the neighbour and stop at the ends', () => {
    const t = load();
    expect(ids(moveDown(t, 'hr'))).toEqual(['docs', 'hr', 'admin', 'empty']);
    expect(ids(moveUp(t, 'admin'))).toEqual(['hr', 'admin', 'docs', 'empty']);
    expect(moveUp(t, 'hr')).toBe(t);
    expect(moveDown(t, 'empty')).toBe(t);
    expect(ids(find(moveUp(t, 'leave'), 'people')!.node.children)).toEqual(['leave', 'emp']);
  });
  it('indent makes the node the last child of the group above', () => {
    const t = indent(load(), 'docs');
    expect(ids(t)).toEqual(['hr', 'admin', 'empty']);
    expect(ids(find(t, 'hr')!.node.children)).toEqual(['people', 'reports', 'docs']);
  });
  it('indent does nothing for the first sibling, below a link, or where the node would not fit', () => {
    const t = load();
    expect(indent(t, 'hr')).toBe(t);
    expect(indent(t, 'admin')).toBe(t);        // docs above is a link
  });
  it('indent puts a link into the group above it, even on the third level', () => {
    const t = indent(load(), 'reports');
    expect(shape(find(t, 'hr')!.node.children)).toEqual([['people', ['emp', 'leave', 'reports']]]);
  });
  it('indent refuses a group that would land on the third level', () => {
    const spec = [group('m', [group('s1', [link('x')]), group('s2')])];
    const t = load(spec);
    expect(indent(t, 's2')).toBe(t);
  });
  it('outdent makes the node the next sibling of its parent', () => {
    const t = outdent(load(), 'users');
    expect(ids(t)).toEqual(['hr', 'docs', 'admin', 'users', 'empty']);
    expect(sorts(t)).toEqual([10, 20, 30, 40, 50]);
    const t3 = outdent(load(), 'emp');
    expect(ids(find(t3, 'hr')!.node.children)).toEqual(['people', 'emp', 'reports']);
  });
  it('outdent does nothing on the first level', () => {
    const t = load();
    expect(outdent(t, 'docs')).toBe(t);
  });
  it('outdent of a group from the third level is not possible, from the second it is', () => {
    const t = load();
    expect(canPlace(t, 'people', null)).toBe(true);
    expect(ids(outdent(t, 'people'))).toEqual(['hr', 'people', 'docs', 'admin', 'empty']);
  });
});

describe('fromApi and inheritedTree (T-40)', () => {
  it('keeps the inherited numbers where nothing is overridden', () => {
    const nodes = apiTree([link('a'), link('b')]);
    nodes[1].inherited.sort_order = 40;
    expect(sorts(fromApi(nodes))).toEqual([10, 40]);
  });
  it('uses the current positions where a position or a parent is overridden, so the order survives', () => {
    const nodes = apiTree([link('a'), link('b'), link('c')]);
    [nodes[0], nodes[1], nodes[2]] = [nodes[2], nodes[0], nodes[1]];
    nodes[0].overridden.sort = true;
    expect(fromApi(nodes).map((n) => [n.id, n.sort])).toEqual([['c', 10], ['a', 20], ['b', 30]]);
  });
  it('turns null labels into an empty object', () => {
    expect(load()[0].labels).toEqual({});
  });
  it('rebuilds the tree as the layer below sees it: inherited parent, order, icon and visibility', () => {
    const nodes = apiTree(sampleSpec());
    const docs = nodes[1];
    docs.overridden.parent = true; docs.overridden.hidden = true; docs.hidden = true; docs.overridden.icon = true; docs.icon = 'IconStar';
    const loaded = fromApi(nodes);
    const base = inheritedTree(loaded);
    const inheritedDocs = find(base, 'docs')!;
    expect(inheritedDocs.parent).toBeNull();
    expect(inheritedDocs.node.hidden).toBe(false);
    expect(inheritedDocs.node.icon).toBe('IconUsers');
    expect(ids(base)).toEqual(['hr', 'docs', 'admin', 'empty']);
  });
});

describe('toOverrides (T-40, R-36)', () => {
  const loaded = () => load();
  it('is empty for a tree nobody changed', () => {
    const t = loaded();
    expect(toOverrides(inheritedTree(t), t)).toEqual([]);
  });
  it('sends only the changed item for a visibility change, with hidden spelled out', () => {
    const t = loaded();
    const edited = JSON.parse(JSON.stringify(t)) as Tree;
    edited[1].hidden = true;
    expect(toOverrides(inheritedTree(t), edited)).toEqual([{ item_id: 'docs', hidden: true }]);
  });
  it('sends the new parent and every changed position for a move, and nothing for what stayed', () => {
    const t = loaded();
    const rows = toOverrides(inheritedTree(t), moveNode(t, 'docs', 'admin', 1));
    // docs lands on position 20 in admin, which is also its inherited number: only its parent is sent.
    expect(rows).toEqual([
      { item_id: 'admin', hidden: false, sort_order: 20 },
      { item_id: 'docs', hidden: false, parent_id: 'admin' },
      { item_id: 'roles', hidden: false, sort_order: 30 },
      { item_id: 'empty', hidden: false, sort_order: 30 },
    ]);
  });
  it('sends parent_id null when a node goes to the first level', () => {
    const t = loaded();
    const rows = toOverrides(inheritedTree(t), moveNode(t, 'emp', null, 0));
    expect(rows.find((r) => r.item_id === 'emp')).toEqual({ item_id: 'emp', hidden: false, parent_id: null });
  });
  it('sends an icon only when it differs from the inherited one', () => {
    const t = loaded();
    const edited = JSON.parse(JSON.stringify(t)) as Tree;
    edited[1].icon = 'IconStar';
    expect(toOverrides(inheritedTree(t), edited)).toEqual([{ item_id: 'docs', hidden: false, icon: 'IconStar' }]);
  });
  it('sends labels when they changed, trimmed, without empty languages', () => {
    const t = loaded();
    const edited = JSON.parse(JSON.stringify(t)) as Tree;
    edited[1].labels = { fr: ' Documents ', en: '', rw: 'Inyandiko' };
    expect(toOverrides(inheritedTree(t), edited)).toEqual([{ item_id: 'docs', hidden: false, labels: { fr: 'Documents', rw: 'Inyandiko' } }]);
  });
  it('re-sends own labels that were not touched, because the save replaces all rows', () => {
    const nodes = apiTree(sampleSpec());
    nodes[1].labels = { fr: 'Documents' }; nodes[1].overridden.labels = true;
    const t = fromApi(nodes);
    expect(toOverrides(inheritedTree(t), t)).toEqual([{ item_id: 'docs', hidden: false, labels: { fr: 'Documents' } }]);
  });
  it('sends no labels, hence removes them, once all own labels are cleared', () => {
    const nodes = apiTree(sampleSpec());
    nodes[1].labels = { fr: 'Documents' }; nodes[1].overridden.labels = true;
    const t = fromApi(nodes);
    const edited = JSON.parse(JSON.stringify(t)) as Tree;
    edited[1].labels = { fr: '' };
    expect(toOverrides(inheritedTree(t), edited)).toEqual([]);
  });
  it('keeps an item hidden by the layer below hidden when something else changes', () => {
    const nodes = apiTree(sampleSpec());
    nodes[1].inherited.hidden = true; nodes[1].hidden = true;
    const t = fromApi(nodes);
    const edited = JSON.parse(JSON.stringify(t)) as Tree;
    edited[1].icon = 'IconStar';
    expect(toOverrides(inheritedTree(t), edited)).toEqual([{ item_id: 'docs', hidden: true, icon: 'IconStar' }]);
  });
  it('sends a row to show an item the layer below hides', () => {
    const nodes = apiTree(sampleSpec());
    nodes[1].inherited.hidden = true; nodes[1].hidden = true;
    const t = fromApi(nodes);
    const edited = JSON.parse(JSON.stringify(t)) as Tree;
    edited[1].hidden = false;
    expect(toOverrides(inheritedTree(t), edited)).toEqual([{ item_id: 'docs', hidden: false }]);
  });
  it('re-sends overrides that were saved earlier and not touched now', () => {
    const nodes = apiTree(sampleSpec());
    nodes[1].hidden = true; nodes[1].overridden.hidden = true;
    const t = fromApi(nodes);
    expect(toOverrides(inheritedTree(t), t)).toEqual([{ item_id: 'docs', hidden: true }]);
  });
});

describe('isDirty, changes, resetNode, visibleRows (T-40)', () => {
  it('is clean after a move and the move back, dirty after a real change', () => {
    const t = load();
    expect(isDirty(t, moveNode(moveNode(t, 'docs', 'admin', 0), 'docs', null, 1))).toBe(false);
    expect(isDirty(t, moveDown(t, 'hr'))).toBe(true);
    const edited = JSON.parse(JSON.stringify(t)) as Tree;
    edited[0].hidden = true;
    expect(isDirty(t, edited)).toBe(true);
  });
  it('flags moved and renamed nodes against the inherited tree', () => {
    const t = load();
    const edited = moveNode(t, 'docs', 'admin', 0);
    find(edited, 'users')!.node.labels = { fr: 'Utilisateurs' };
    const c = changes(inheritedTree(t), edited);
    expect(c.get('docs')).toEqual({ moved: true, renamed: false });
    expect(c.get('users')).toEqual({ moved: true, renamed: true });
    expect(c.get('empty')!.moved).toBe(true);
    expect(c.get('hr')).toEqual({ moved: false, renamed: false });
  });
  it('resets one node and leaves the others alone', () => {
    const t = load();
    let edited = moveNode(t, 'docs', 'admin', 0);
    edited = JSON.parse(JSON.stringify(edited)) as Tree;
    find(edited, 'docs')!.node.hidden = true;
    find(edited, 'users')!.node.hidden = true;
    const back = resetNode(edited, 'docs');
    expect(find(back, 'docs')!.parent).toBeNull();
    expect(find(back, 'docs')!.node.hidden).toBe(false);
    expect(find(back, 'users')!.node.hidden).toBe(true);
    expect(ids(back)).toEqual(['hr', 'docs', 'admin', 'empty']);
  });
  it('lists only the rows of expanded groups, with their levels', () => {
    const t = load();
    const rows = visibleRows(t, new Set(['hr']));
    expect(rows.map((r) => [r.node.id, r.level])).toEqual([['hr', 1], ['people', 2], ['reports', 2], ['docs', 1], ['admin', 1], ['empty', 1]]);
    expect(flatten(t).length).toBe(10);
  });
  it('treats an external link as a link', () => {
    const t = load([group('m', [external('wiki')]), group('n')]);
    expect(canPlace(t, 'n', 'wiki')).toBe(false);
    expect(canPlace(t, 'wiki', 'n')).toBe(true);
  });
});

describe('placeByDrop (T-40)', () => {
  const rowsOf = (t: Tree) => visibleRows(t, new Set(flatten(t).map((r) => r.node.id)));
  const drop = (t: Tree, a: string, o: string, dx = 0) => placeByDrop(t, rowsOf(t), a, o, dx);

  it('puts a node below the row it was dragged down onto, above the row it was dragged up onto', () => {
    const t = load();
    expect(ids(drop(t, 'hr', 'docs')!)).toEqual(['docs', 'hr', 'admin', 'empty']);
    expect(ids(drop(t, 'empty', 'docs')!)).toEqual(['hr', 'empty', 'docs', 'admin']);
  });
  it('takes the parent of the row it lands on', () => {
    const t = load();
    const next = drop(t, 'docs', 'users')!;   // docs comes from above: it lands below users, inside admin
    expect(ids(find(next, 'admin')!.node.children)).toEqual(['users', 'docs', 'roles']);
    expect(ids(next)).toEqual(['hr', 'admin', 'empty']);
  });
  it('goes inside a group when dragged far enough to the right', () => {
    const t = load();
    const next = drop(t, 'docs', 'admin', NEST_DISTANCE)!;
    expect(ids(find(next, 'admin')!.node.children)).toEqual(['users', 'roles', 'docs']);
    const short = drop(t, 'docs', 'admin', NEST_DISTANCE - 1)!;
    expect(ids(short)).toEqual(['hr', 'admin', 'docs', 'empty']);   // too short: it is only placed after the group
  });
  it('does not nest into a link: the drop is a plain placement next to it', () => {
    const t = load();
    expect(ids(drop(t, 'admin', 'docs', 100)!)).toEqual(['hr', 'admin', 'docs', 'empty']);   // admin comes from below: it lands above docs
  });
  it('rejects what D-05 forbids and leaves the choice of message to the caller', () => {
    const t = load();
    expect(drop(t, 'admin', 'emp')).toBeNull();                 // a group cannot be placed next to a level-3 link
    expect(drop(t, 'hr', 'emp', 100)).toBeNull();
    expect(drop(t, 'hr', 'people')).toBeNull();                 // onto its own descendant
    expect(drop(t, 'admin', 'people', NEST_DISTANCE)).toBeNull();
  });
  it('returns the same tree for a drop on itself and null for an unknown row', () => {
    const t = load();
    expect(drop(t, 'docs', 'docs')).toBe(t);
    expect(drop(t, 'docs', 'nope')).toBeNull();
  });
});
