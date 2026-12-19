/**
 * Pure navigation logic: no React, no DOM, no network. The shell, the command palette, the breadcrumbs and the
 * Studio all read the same resolved tree through these functions.
 */

export interface NavNode {
  id: string; code: string; label_key: string | null; label: string | null;
  labels: Record<string, string> | null; icon: string | null;
  route: string | null; external_url: string | null; open_in_new_tab: boolean;
  description_key: string | null; is_custom: boolean; children: NavNode[];
}

export interface NavigationPayload {
  version: string;
  profile: { id: string; code: string; name: string | null; source: 'system' | 'default' | 'role' };
  items: NavNode[]; favorites: string[]; recents: string[];
  preferences: { panel_collapsed: boolean };
}

export type Translate = (key: string, opts?: { defaultValue?: string }) => string;

/** A link and the way to it: `trail` is the ancestors, then the node itself. */
export interface NavLeaf { node: NavNode; trail: NavNode[] }
export interface SearchHit { leaf: NavLeaf; score: number }

/** What the server allows is the limit; these only let the interface say so before it asks. */
export const MAX_FAVORITES = 12;
export const MAX_RECENTS_SHOWN = 8;
export const MAX_SEARCH_RESULTS = 20;

export const isLink = (n: NavNode): boolean => n.route !== null || n.external_url !== null;
export const isGroup = (n: NavNode): boolean => !isLink(n);

/** Links only, depth first, in document order. */
export function flattenLinks(items: NavNode[]): NavLeaf[] {
  const out: NavLeaf[] = [];
  const walk = (nodes: NavNode[], ancestors: NavNode[]) => {
    for (const node of nodes) {
      if (isLink(node)) out.push({ node, trail: [...ancestors, node] });
      walk(node.children, [...ancestors, node]);
    }
  };
  walk(items, []);
  return out;
}

export function findByCode(items: NavNode[], code: string): NavLeaf | null {
  const walk = (nodes: NavNode[], ancestors: NavNode[]): NavLeaf | null => {
    for (const node of nodes) {
      if (node.code === code) return { node, trail: [...ancestors, node] };
      const inside = walk(node.children, [...ancestors, node]);
      if (inside) return inside;
    }
    return null;
  };
  return walk(items, []);
}

/**
 * The trail (ancestors, then the link) of the page being shown. An exact route wins; otherwise the link whose
 * route is the longest whole-segment prefix of the path; equal length goes to the first in document order.
 * External links never match. Pass the path without query string or hash.
 */
export function activeTrail(items: NavNode[], pathname: string): NavNode[] {
  let best: NavLeaf | null = null;
  let bestLength = -1;
  for (const leaf of flattenLinks(items)) {
    const route = leaf.node.route;
    if (route === null) continue;
    if (route === pathname) return leaf.trail;
    if (pathname.startsWith(`${route}/`) && route.length > bestLength) {
      best = leaf;
      bestLength = route.length;
    }
  }
  return best ? best.trail : [];
}

/** A translation chosen by the server wins; then the key's translation; then the stored text; then the code. */
export function nodeLabel(n: NavNode, lang: string, t: Translate): string {
  const own = n.labels?.[lang];
  if (own) return own;
  if (n.label_key) return t(n.label_key, { defaultValue: n.label ?? n.code });
  return n.label ?? n.code;
}

/** Lower case, without accents, single spaces: what search compares. */
export function normalizeText(s: string): string {
  return s.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().replace(/\s+/g, ' ').trim();
}

export interface SearchContext {
  label: (n: NavNode) => string;
  /** Codes, in the order the person pinned them. */
  favorites: readonly string[];
  /** Codes, newest first. */
  recents: readonly string[];
  /** Language used to order labels that score the same. */
  lang: string;
}

/**
 * Links matching every word of the query, best first (9.6). A word scores once, by the first rule that fits:
 * label starts with it 100, a word of the label starts with it 80, label contains it 50, the labels above it contain it 30,
 * the code contains it 20. Ties: pinned pages, then recent ones, then label, then code. At most MAX_SEARCH_RESULTS.
 */
export function searchLinks(leaves: NavLeaf[], query: string, ctx: SearchContext): SearchHit[] {
  const tokens = normalizeText(query).split(' ').filter(Boolean);
  if (tokens.length === 0) return [];

  const favoriteRank = new Map(ctx.favorites.map((code, i) => [code, i]));
  const recentRank = new Map(ctx.recents.map((code, i) => [code, i]));
  const hits: Array<SearchHit & { label: string }> = [];

  for (const leaf of leaves) {
    const label = ctx.label(leaf.node);
    const L = normalizeText(label);
    const words = L.split(' ');
    const P = normalizeText(leaf.trail.slice(0, -1).map(ctx.label).join(' '));
    const C = normalizeText(leaf.node.code);

    let score = 0;
    let matchedAll = true;
    for (const token of tokens) {
      if (L.startsWith(token)) score += 100;
      else if (words.some((w) => w.startsWith(token))) score += 80;
      else if (L.includes(token)) score += 50;
      else if (P.includes(token)) score += 30;
      else if (C.includes(token)) score += 20;
      else { matchedAll = false; break; }
    }
    if (matchedAll) hits.push({ leaf, score, label });
  }

  const rank = (m: Map<string, number>, code: string) => m.get(code) ?? Number.POSITIVE_INFINITY;
  hits.sort((a, b) =>
    b.score - a.score
    || (Number(favoriteRank.has(b.leaf.node.code)) - Number(favoriteRank.has(a.leaf.node.code)))
    || rank(recentRank, a.leaf.node.code) - rank(recentRank, b.leaf.node.code)
    || a.label.localeCompare(b.label, ctx.lang)
    || (a.leaf.node.code < b.leaf.node.code ? -1 : a.leaf.node.code > b.leaf.node.code ? 1 : 0));

  return hits.slice(0, MAX_SEARCH_RESULTS).map(({ leaf, score }) => ({ leaf, score }));
}

/** Pinned pages in the order pinned, then recent ones (newest first, not already pinned). Codes out of sight are skipped. */
export function quickAccess(leaves: NavLeaf[], favorites: readonly string[], recents: readonly string[]): { favorites: NavLeaf[]; recents: NavLeaf[] } {
  const byCode = new Map(leaves.map((leaf) => [leaf.node.code, leaf]));
  const pinned = new Set(favorites);
  const pick = (codes: readonly string[]) => codes.flatMap((code) => { const leaf = byCode.get(code); return leaf ? [leaf] : []; });
  return {
    favorites: pick(favorites),
    recents: pick(recents.filter((code) => !pinned.has(code))).slice(0, MAX_RECENTS_SHOWN),
  };
}
