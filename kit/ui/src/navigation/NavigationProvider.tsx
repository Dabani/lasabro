import { createContext, useCallback, useContext, useEffect, useMemo, type ReactNode } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useLocation } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { notifications } from '@mantine/notifications';
import { useDebouncedCallback } from '@mantine/hooks';
import {
  MAX_FAVORITES, MAX_RECENTS_SHOWN, activeTrail, flattenLinks, nodeLabel,
  type NavLeaf, type NavNode, type NavigationPayload,
} from '@lasabro/kit';
import { useAuth } from '../auth/AuthContext';
import { deleteRecents, fetchNavigation, navigationQueryKey, postRecent, putFavorites, putPanelCollapsed } from './api';

export type NavigationStatus = 'loading' | 'ready' | 'error';

export interface NavigationState {
  status: NavigationStatus;
  payload: NavigationPayload | undefined;
  tree: NavNode[];
  leaves: NavLeaf[];
  /** Ancestors and then the link of the page being shown, or empty. */
  trail: NavNode[];
  label: (node: NavNode) => string;
  favorites: Set<string>;
  /** Codes, newest first. */
  recents: string[];
  panelCollapsed: boolean;
  setPanelCollapsed: (collapsed: boolean) => Promise<void>;
  toggleFavorite: (code: string) => Promise<void>;
  moveFavorite: (code: string, delta: number) => Promise<void>;
  /** Fire and forget: at most one request a second, none for a page already first in the list or one that is not an internal link. */
  recordVisit: (code: string) => void;
  clearRecents: () => Promise<void>;
  refetch: () => Promise<unknown>;
}

const Ctx = createContext<NavigationState>(null as unknown as NavigationState);
export const useNavigation = () => useContext(Ctx);

const EMPTY_TREE: NavNode[] = [];
const VISIT_DELAY_MS = 1000;

/** The panel state of last time, kept only to draw the first frame before the server answers (R-54). */
const storageKey = (org?: string, user?: string) => `lasabro.nav.panel_collapsed.${org}.${user}`;
function readStored(key: string): boolean | undefined {
  try { const v = window.localStorage.getItem(key); return v === null ? undefined : v === '1'; } catch { return undefined; }
}
function writeStored(key: string, value: boolean) {
  try { window.localStorage.setItem(key, value ? '1' : '0'); } catch { /* storage may be blocked */ }
}

export function NavigationProvider({ children }: { children: ReactNode }) {
  const { me } = useAuth();
  const qc = useQueryClient();
  const { t, i18n } = useTranslation();
  const { pathname } = useLocation();
  const organizationId = me?.organization?.id;
  const userId = me?.id;
  const key = useMemo(() => navigationQueryKey(organizationId, userId), [organizationId, userId]);

  const query = useQuery({ queryKey: key, queryFn: fetchNavigation, staleTime: 60_000, enabled: !!me });
  const payload = query.data;

  const tree = payload?.items ?? EMPTY_TREE;
  const leaves = useMemo(() => flattenLinks(tree), [tree]);
  const trail = useMemo(() => activeTrail(tree, pathname), [tree, pathname]);
  const label = useCallback((node: NavNode) => nodeLabel(node, i18n.language, t), [i18n.language, t]);
  const favorites = useMemo(() => new Set(payload?.favorites ?? []), [payload?.favorites]);
  const recents = payload?.recents ?? EMPTY_LIST;

  const mirror = storageKey(organizationId, userId);
  const panelCollapsed = payload?.preferences.panel_collapsed ?? readStored(mirror) ?? false;
  useEffect(() => { if (payload) writeStored(mirror, payload.preferences.panel_collapsed); }, [payload, mirror]);

  /** Shows the change at once, sends it, and puts the old data back with a message if the server refuses. */
  const optimistic = useCallback(async (change: (p: NavigationPayload) => NavigationPayload, send: () => Promise<void | ((p: NavigationPayload) => NavigationPayload)>) => {
    await qc.cancelQueries({ queryKey: key });
    const before = qc.getQueryData<NavigationPayload>(key);
    if (!before) return;
    qc.setQueryData<NavigationPayload>(key, change(before));
    try {
      const confirm = await send();
      if (confirm) qc.setQueryData<NavigationPayload>(key, (p) => (p ? confirm(p) : p));
    } catch {
      qc.setQueryData<NavigationPayload>(key, before);
      notifications.show({ color: 'red', message: t('nav.error.save') });
    }
  }, [qc, key, t]);

  const setFavorites = useCallback((codes: string[]) => optimistic(
    (p) => ({ ...p, favorites: codes }),
    async () => { const saved = await putFavorites(codes); return (p) => ({ ...p, favorites: saved }); },
  ), [optimistic]);

  const toggleFavorite = useCallback(async (code: string) => {
    const current = qc.getQueryData<NavigationPayload>(key)?.favorites ?? [];
    if (current.includes(code)) return setFavorites(current.filter((c) => c !== code));
    // Only a link in the tree can be pinned, and only up to the limit (the server enforces both).
    if (current.length >= MAX_FAVORITES || !leaves.some((l) => l.node.code === code)) return;
    return setFavorites([...current, code]);
  }, [qc, key, leaves, setFavorites]);

  const moveFavorite = useCallback(async (code: string, delta: number) => {
    const current = qc.getQueryData<NavigationPayload>(key)?.favorites ?? [];
    const from = current.indexOf(code);
    const to = Math.max(0, Math.min(current.length - 1, from + delta));
    if (from < 0 || to === from) return;
    const next = [...current];
    next.splice(to, 0, next.splice(from, 1)[0]);
    return setFavorites(next);
  }, [qc, key, setFavorites]);

  const setPanelCollapsed = useCallback(async (collapsed: boolean) => {
    writeStored(mirror, collapsed);
    await optimistic(
      (p) => ({ ...p, preferences: { ...p.preferences, panel_collapsed: collapsed } }),
      async () => { await putPanelCollapsed(collapsed); },
    );
  }, [optimistic, mirror]);

  const clearRecents = useCallback(() => optimistic((p) => ({ ...p, recents: [] }), async () => { await deleteRecents(); }), [optimistic]);

  // The newest call inside the delay is the one that is sent. What is checked is what is true when it is sent.
  const send = useDebouncedCallback((code: string) => {
    const current = qc.getQueryData<NavigationPayload>(key);
    const leaf = current && flattenLinks(current.items).find((l) => l.node.code === code);
    if (!current || !leaf || leaf.node.route === null || current.recents[0] === code) return;
    qc.setQueryData<NavigationPayload>(key, { ...current, recents: [code, ...current.recents.filter((c) => c !== code)].slice(0, MAX_RECENTS_SHOWN) });
    postRecent(code).catch(() => { /* a missed entry in the recent list is not worth a message */ });
  }, VISIT_DELAY_MS);

  const value = useMemo<NavigationState>(() => ({
    status: !me ? 'loading' : query.isError && !payload ? 'error' : payload ? 'ready' : 'loading',
    payload, tree, leaves, trail, label, favorites, recents, panelCollapsed,
    setPanelCollapsed, toggleFavorite, moveFavorite, recordVisit: (code) => send(code), clearRecents, refetch: () => query.refetch(),
  }), [me, query, payload, tree, leaves, trail, label, favorites, recents, panelCollapsed, setPanelCollapsed, toggleFavorite, moveFavorite, send, clearRecents]);

  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

const EMPTY_LIST: string[] = [];
