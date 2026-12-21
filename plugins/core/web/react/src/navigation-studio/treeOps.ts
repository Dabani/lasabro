import type { OverrideRow, StudioApiNode, StudioNode, Tree } from './types';

/** D-05: the tree has three levels. Not configurable. */
export const MAX_LEVEL = 3;

/** A node is a group when it has neither a route nor an address: it exists to hold others. */
export const isGroupNode = (n: StudioNode): boolean => n.route === null && n.external_url === null;

// ------------------------------------------------------------------ reading

export interface Found { node: StudioNode; parent: StudioNode | null; siblings: StudioNode[]; index: number; level: number }

export function find(tree: Tree, id: string): Found | null {
  const walk = (list: StudioNode[], parent: StudioNode | null, level: number): Found | null => {
    for (let index = 0; index < list.length; index++) {
      if (list[index].id === id) return { node: list[index], parent, siblings: list, index, level };
      const inner = walk(list[index].children, list[index], level + 1);
      if (inner) return inner;
    }
    return null;
  };
  return walk(tree, null, 1);
}

export function flatten(tree: Tree): Array<{ node: StudioNode; parentId: string | null; level: number }> {
  const out: Array<{ node: StudioNode; parentId: string | null; level: number }> = [];
  const walk = (list: StudioNode[], parentId: string | null, level: number) => list.forEach((node) => { out.push({ node, parentId, level }); walk(node.children, node.id, level + 1); });
  walk(tree, null, 1);
  return out;
}

/** Rows to draw: the whole tree, minus the children of every group that is not expanded. */
export function visibleRows(tree: Tree, expanded: ReadonlySet<string>): Array<{ node: StudioNode; parentId: string | null; level: number }> {
  const out: Array<{ node: StudioNode; parentId: string | null; level: number }> = [];
  const walk = (list: StudioNode[], parentId: string | null, level: number) => list.forEach((node) => {
    out.push({ node, parentId, level });
    if (expanded.has(node.id)) walk(node.children, node.id, level + 1);
  });
  walk(tree, null, 1);
  return out;
}

const height = (n: StudioNode): number => 1 + n.children.reduce((m, c) => Math.max(m, height(c)), 0);
const contains = (n: StudioNode, id: string): boolean => n.id === id || n.children.some((c) => contains(c, id));

// ------------------------------------------------------------------ rules

/**
 * Whether `nodeId` may become a child of `newParentId` (`null` = the first level), keeping everything below it (D-05):
 * the parent is a group, it is not the node itself or inside it, the node and what it holds still fit in three levels,
 * and a group never ends up on the third level. Moving within the same parent is allowed.
 */
export function canPlace(tree: Tree, nodeId: string, newParentId: string | null): boolean {
  const moving = find(tree, nodeId);
  if (!moving) return false;
  let level = 1;
  if (newParentId !== null) {
    const target = find(tree, newParentId);
    if (!target || !isGroupNode(target.node) || contains(moving.node, newParentId)) return false;
    level = target.level + 1;
  }
  if (level + height(moving.node) - 1 > MAX_LEVEL) return false;
  return !(isGroupNode(moving.node) && level > MAX_LEVEL - 1);
}

/** The groups under which `nodeId` can go (the choices of the Parent field), in tree order. */
export function parentCandidates(tree: Tree, nodeId: string): StudioNode[] {
  return flatten(tree).map((r) => r.node).filter((n) => isGroupNode(n) && canPlace(tree, nodeId, n.id));
}

// ------------------------------------------------------------------ moving

const cloneTree = (tree: Tree): Tree => tree.map((n) => ({ ...n, labels: { ...n.labels }, children: cloneTree(n.children) }));
const renumber = (siblings: StudioNode[]) => siblings.forEach((n, i) => { n.sort = (i + 1) * 10; });

/**
 * Puts the node under `newParentId` at `index` (counted among that parent's children once the node has been taken out),
 * then renumbers the siblings of every parent concerned to 10, 20, 30 … in their new order. An impossible move returns the tree unchanged.
 */
export function moveNode(tree: Tree, nodeId: string, newParentId: string | null, index: number): Tree {
  if (!canPlace(tree, nodeId, newParentId)) return tree;
  const next = cloneTree(tree);
  const from = find(next, nodeId)!;
  const [node] = from.siblings.splice(from.index, 1);
  const into = newParentId === null ? next : find(next, newParentId)!.node.children;
  into.splice(Math.max(0, Math.min(index, into.length)), 0, node);
  renumber(from.siblings);
  if (into !== from.siblings) renumber(into);
  return next;
}

export function moveUp(tree: Tree, nodeId: string): Tree {
  const at = find(tree, nodeId);
  return !at || at.index === 0 ? tree : moveNode(tree, nodeId, at.parent?.id ?? null, at.index - 1);
}

export function moveDown(tree: Tree, nodeId: string): Tree {
  const at = find(tree, nodeId);
  return !at || at.index >= at.siblings.length - 1 ? tree : moveNode(tree, nodeId, at.parent?.id ?? null, at.index + 1);
}

/** Becomes the last child of the sibling just above, if that one is a group the node fits into. */
export function indent(tree: Tree, nodeId: string): Tree {
  const at = find(tree, nodeId);
  if (!at || at.index === 0) return tree;
  const previous = at.siblings[at.index - 1];
  return canPlace(tree, nodeId, previous.id) ? moveNode(tree, nodeId, previous.id, previous.children.length) : tree;
}

/** Becomes the sibling right after its parent. */
export function outdent(tree: Tree, nodeId: string): Tree {
  const at = find(tree, nodeId);
  if (!at || !at.parent) return tree;
  const parent = find(tree, at.parent.id)!;
  const grandparentId = parent.parent?.id ?? null;
  return canPlace(tree, nodeId, grandparentId) ? moveNode(tree, nodeId, grandparentId, parent.index + 1) : tree;
}

// ------------------------------------------------------------------ loading

/**
 * Builds the editable tree from the API. The server sends each node's inherited sort number but not its own, so: in a list where
 * nothing is overridden the inherited number is the number; in a list with an overridden position or a moved-in node, the numbers
 * become the current positions (10, 20, 30 …), which keeps the order the person sees.
 */
export function fromApi(nodes: StudioApiNode[]): Tree {
  const build = (list: StudioApiNode[]): StudioNode[] => {
    const touched = list.some((n) => n.overridden.sort || n.overridden.parent);
    return list.map((n, i) => ({ ...n, labels: { ...(n.labels ?? {}) }, sort: touched ? (i + 1) * 10 : n.inherited.sort_order, children: build(n.children) }));
  };
  return build(nodes);
}

/** The same nodes as the layer below sees them: inherited parent, position, icon and visibility. */
export function inheritedTree(loaded: Tree): Tree {
  const rows = flatten(loaded);
  const copies = new Map<string, StudioNode>();
  rows.forEach(({ node }) => copies.set(node.id, {
    ...node,
    // Own label rows are not shown separately by the server, so below them nothing is known: they count as "none".
    labels: node.overridden.labels ? {} : { ...node.labels },
    hidden: node.inherited.hidden, icon: node.inherited.icon, sort: node.inherited.sort_order, children: [],
  }));
  const roots: StudioNode[] = [];
  rows.forEach(({ node }) => {
    const copy = copies.get(node.id)!;
    const parent = node.inherited.parent_id === null ? undefined : copies.get(node.inherited.parent_id);
    (parent ? parent.children : roots).push(copy);
  });
  const order = (list: StudioNode[]) => { list.sort((a, b) => a.sort - b.sort); list.forEach((n) => order(n.children)); };
  order(roots);
  return roots;
}

/** Changes visibility, icon or labels of one node (the things the details form edits). */
export function patchNode(tree: Tree, nodeId: string, patch: Partial<Pick<StudioNode, 'hidden' | 'icon' | 'labels'>>): Tree {
  if (!find(tree, nodeId)) return tree;
  const next = cloneTree(tree);
  Object.assign(find(next, nodeId)!.node, patch);
  return next;
}

// ------------------------------------------------------------------ saving

const cleanLabels = (labels: Record<string, string>): Record<string, string> => {
  const out: Record<string, string> = {};
  Object.keys(labels).sort().forEach((k) => { const v = labels[k].trim(); if (v !== '') out[k] = v; });
  return out;
};
const sameLabels = (a: Record<string, string>, b: Record<string, string>) => JSON.stringify(cleanLabels(a)) === JSON.stringify(cleanLabels(b));

/**
 * The body of `PUT …/items`: one row for every item whose visibility, parent, position, icon or labels differ from the inherited tree.
 * Fields equal to the inherited value are left out (so they keep following it); `hidden` is always present, because a row without it
 * would mean "visible".
 */
export function toOverrides(inherited: Tree, edited: Tree): OverrideRow[] {
  const below = new Map(flatten(inherited).map((r) => [r.node.id, r]));
  const rows: OverrideRow[] = [];
  for (const { node, parentId } of flatten(edited)) {
    const base = below.get(node.id);
    if (!base) continue;
    const parentChanged = parentId !== base.parentId;
    const sortChanged = node.sort !== base.node.sort;
    const iconChanged = node.icon !== null && node.icon !== base.node.icon;
    const labelsChanged = !sameLabels(node.labels, base.node.labels);
    if (node.hidden === base.node.hidden && !parentChanged && !sortChanged && !iconChanged && !labelsChanged) continue;
    const row: OverrideRow = { item_id: node.id, hidden: node.hidden };
    if (parentChanged) row.parent_id = parentId;
    if (sortChanged) row.sort_order = node.sort;
    if (iconChanged) row.icon = node.icon!;
    const labels = cleanLabels(node.labels);
    if (labelsChanged && Object.keys(labels).length > 0) row.labels = labels;
    rows.push(row);
  }
  return rows;
}

/** Everything a person can change, in one string: two trees with the same signature look and behave the same. */
export function signature(tree: Tree): string {
  return JSON.stringify(flatten(tree).map(({ node, parentId }, order) => [node.id, parentId, order, node.hidden, node.icon, cleanLabels(node.labels)]));
}

export const isDirty = (loaded: Tree, edited: Tree): boolean => signature(loaded) !== signature(edited);

/** What differs from the inherited tree, for the badges. */
export function changes(inherited: Tree, edited: Tree): Map<string, { moved: boolean; renamed: boolean }> {
  const below = new Map(flatten(inherited).map((r) => [r.node.id, r]));
  const out = new Map<string, { moved: boolean; renamed: boolean }>();
  for (const { node, parentId } of flatten(edited)) {
    const base = below.get(node.id);
    if (base) out.set(node.id, { moved: parentId !== base.parentId || node.sort !== base.node.sort, renamed: !sameLabels(node.labels, base.node.labels) && Object.keys(cleanLabels(node.labels)).length > 0 });
  }
  return out;
}

/**
 * Gives one node back its inherited visibility, icon, own labels and place: its inherited parent (where it still fits) and, there,
 * the spot before the first sibling that the layer below puts after it. The siblings are renumbered like after any move.
 */
export function resetNode(tree: Tree, nodeId: string): Tree {
  const at = find(tree, nodeId);
  if (!at) return tree;
  const { node } = at;
  const copy = cloneTree(tree);
  const mine = find(copy, nodeId)!.node;
  mine.hidden = node.inherited.hidden;
  mine.icon = node.inherited.icon;
  if (node.overridden.labels) mine.labels = {};

  const wanted = node.inherited.parent_id;
  const parentId = (at.parent?.id ?? null) !== wanted && canPlace(copy, nodeId, wanted) ? wanted : (at.parent?.id ?? null);
  const siblings = (parentId === null ? copy : find(copy, parentId)!.node.children).filter((n) => n.id !== nodeId);
  const before = siblings.findIndex((n) => n.inherited.sort_order > node.inherited.sort_order);
  return moveNode(copy, nodeId, parentId, before === -1 ? siblings.length : before);
}

// ------------------------------------------------------------------ dropping

/** How far to the right (in pixels) a row has to be dragged for the drop to mean "inside the group below the pointer". */
export const NEST_DISTANCE = 28;

/**
 * Turns a drop of `activeId` on the row `overId` into a new tree, using the same rules as the keyboard actions.
 * Dropped on a row: the node goes next to it (below it when it came from above, above it when it came from below);
 * dragged to the right by NEST_DISTANCE or more onto a group: it goes inside that group, last.
 * Returns the same tree when nothing changes, and `null` when the drop is not allowed.
 */
export function placeByDrop(tree: Tree, rows: ReadonlyArray<{ node: StudioNode }>, activeId: string, overId: string, deltaX: number): Tree | null {
  if (activeId === overId) return tree;
  const over = find(tree, overId);
  if (!over || !find(tree, activeId)) return null;

  if (deltaX >= NEST_DISTANCE && isGroupNode(over.node)) {
    return canPlace(tree, activeId, overId) ? moveNode(tree, activeId, overId, over.node.children.length) : null;
  }
  const parentId = over.parent?.id ?? null;
  if (!canPlace(tree, activeId, parentId)) return null;
  const others = over.siblings.filter((n) => n.id !== activeId);
  const at = others.findIndex((n) => n.id === overId);
  const from = rows.findIndex((r) => r.node.id === activeId);
  const to = rows.findIndex((r) => r.node.id === overId);
  return moveNode(tree, activeId, parentId, from !== -1 && from < to ? at + 1 : at);
}
