import type { QueryClient } from '@tanstack/react-query';
import type { NavigationPayload } from '@lasabro/kit';
import { api } from '../api/client';

export const NAVIGATION_KEY = 'navigation';
export const navigationQueryKey = (organizationId: string | undefined, userId: string | undefined) => [NAVIGATION_KEY, organizationId, userId] as const;

export const fetchNavigation = async (): Promise<NavigationPayload> => (await api.get<{ data: NavigationPayload }>('/navigation')).data.data;
export const putFavorites = async (codes: string[]): Promise<string[]> => (await api.put<{ data: { codes: string[] } }>('/me/navigation/favorites', { codes })).data.data.codes;
export const putPanelCollapsed = (panel_collapsed: boolean) => api.put('/me/navigation/preferences', { panel_collapsed });
export const postRecent = (code: string) => api.post('/me/navigation/recents', { code });
export const deleteRecents = () => api.delete('/me/navigation/recents');

/** Everything built from the navigation tree: the shell's own query and the legacy menu. Call after any change that can alter either. */
export function invalidateNavigation(qc: QueryClient): Promise<unknown> {
  return Promise.all([qc.invalidateQueries({ queryKey: [NAVIGATION_KEY] }), qc.invalidateQueries({ queryKey: ['menu'] })]);
}
