// @vitest-environment jsdom
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { act, cleanup, renderHook, waitFor } from '@testing-library/react';
import type { ReactNode } from 'react';
import { MemoryRouter } from 'react-router-dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { NavNode, NavigationPayload } from '@lasabro/kit';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
const auth = vi.hoisted(() => ({ me: { id: 'user-1', organization: { id: 'org-1' } } as unknown }));
const toast = vi.hoisted(() => ({ show: vi.fn() }));
const lang = vi.hoisted(() => ({ current: 'en' }));

vi.mock('../api/client', () => ({ api }));
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ me: auth.me }) }));
vi.mock('@mantine/notifications', () => ({ notifications: toast }));
vi.mock('react-i18next', () => ({
  useTranslation: () => ({ t: (key: string, o?: { defaultValue?: string }) => (key === 'menu.hr.known' ? 'Known' : key.startsWith('menu.') ? (o?.defaultValue ?? key) : key), i18n: { language: lang.current } }),
}));

import { NavigationProvider, useNavigation } from './NavigationProvider';
import { invalidateNavigation, navigationQueryKey } from './api';

let id = 0;
const node = (code: string, extra: Partial<NavNode> = {}, children: NavNode[] = []): NavNode => ({
  id: `id-${++id}`, code, label_key: `menu.${code}`, label: null, labels: null, icon: null, route: null, external_url: null, open_in_new_tab: false,
  description_key: null, is_custom: false, children, ...extra,
});

const payload = (over: Partial<NavigationPayload> = {}): NavigationPayload => ({
  version: 'v1', profile: { id: 'system', code: 'system', name: null, source: 'system' },
  items: [
    node('hr', {}, [node('hr.employees', { route: '/hr/employees' }), node('hr.leave', { route: '/hr/leave' }), node('hr.known', { route: '/hr/known', labels: { fr: 'Connu' } })]),
    node('docs', { route: '/docs' }),
    node('wiki', { external_url: 'https://example.org/wiki' }),
    ...Array.from({ length: 14 }, (_, i) => node(`extra${i}`, { route: `/extra${i}` })),
  ],
  favorites: ['docs'], recents: ['hr.leave', 'docs'], preferences: { panel_collapsed: false }, ...over,
});

let client: QueryClient;
const wrapper = (path = '/hr/employees/01J0') => ({ children }: { children: ReactNode }) => (
  <QueryClientProvider client={client}><MemoryRouter initialEntries={[path]}><NavigationProvider>{children}</NavigationProvider></MemoryRouter></QueryClientProvider>
);
const mount = async (over: Partial<NavigationPayload> = {}, path?: string) => {
  api.get.mockResolvedValue({ data: { data: payload(over) } });
  const view = renderHook(() => useNavigation(), { wrapper: wrapper(path) });
  await waitFor(() => expect(view.result.current.status).toBe('ready'));
  return view;
};
const cached = () => client.getQueryData<NavigationPayload>(navigationQueryKey('org-1', 'user-1'))!;
const deferred = <T,>() => { let resolve!: (v: T) => void; let reject!: (e: unknown) => void; const promise = new Promise<T>((a, b) => { resolve = a; reject = b; }); return { promise, resolve, reject }; };

beforeEach(() => {
  client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  Object.values(api).forEach((m) => m.mockReset());
  toast.show.mockReset();
  auth.me = { id: 'user-1', organization: { id: 'org-1' } };
  lang.current = 'en';
  window.localStorage.clear();
});
afterEach(() => { cleanup(); vi.useRealTimers(); });

describe('query', () => {
  it('reads GET /navigation under the key [navigation, organization, user]', async () => {
    const { result } = await mount();
    expect(api.get).toHaveBeenCalledTimes(1);
    expect(api.get).toHaveBeenCalledWith('/navigation');
    expect(client.getQueryCache().getAll().map((q) => q.queryKey)).toEqual([['navigation', 'org-1', 'user-1']]);
    expect(result.current.payload?.version).toBe('v1');
  });

  it('does nothing until someone is signed in', async () => {
    auth.me = null;
    const view = renderHook(() => useNavigation(), { wrapper: wrapper() });
    await new Promise((r) => setTimeout(r, 20));
    expect(api.get).not.toHaveBeenCalled();
    expect(view.result.current.status).toBe('loading');
    expect(view.result.current.tree).toEqual([]);
  });

  it('reports an error when the first load fails', async () => {
    api.get.mockRejectedValue(new Error('down'));
    const view = renderHook(() => useNavigation(), { wrapper: wrapper() });
    await waitFor(() => expect(view.result.current.status).toBe('error'));
  });

  it('exposes tree, links, trail and labels', async () => {
    const { result } = await mount();
    expect(result.current.leaves.map((l) => l.node.code)).toContain('hr.employees');
    expect(result.current.trail.map((n) => n.code)).toEqual(['hr', 'hr.employees']);
    const known = result.current.leaves.find((l) => l.node.code === 'hr.known')!.node;
    expect(result.current.label(known)).toBe('Known');
    expect(result.current.favorites.has('docs')).toBe(true);
    expect(result.current.recents).toEqual(['hr.leave', 'docs']);
  });

  it('the label follows the language of the person', async () => {
    lang.current = 'fr';
    const { result } = await mount();
    expect(result.current.label(result.current.leaves.find((l) => l.node.code === 'hr.known')!.node)).toBe('Connu');
  });

  it('the trail is empty for a page that is not in the tree', async () => {
    const { result } = await mount({}, '/somewhere/else');
    expect(result.current.trail).toEqual([]);
  });

  it('invalidates both the navigation and the legacy menu', async () => {
    const spy = vi.spyOn(client, 'invalidateQueries');
    await invalidateNavigation(client);
    expect(spy.mock.calls.map((c) => (c[0] as { queryKey: string[] }).queryKey)).toEqual([['navigation'], ['menu']]);
  });
});

describe('favorites', () => {
  it('shows a pin at once, sends the whole list, and keeps what the server returns', async () => {
    const { result } = await mount();
    const call = deferred<unknown>();
    api.put.mockReturnValue(call.promise);

    let done!: Promise<void>;
    act(() => { done = result.current.toggleFavorite('hr.leave'); });
    await waitFor(() => expect(cached().favorites).toEqual(['docs', 'hr.leave']));   // before the server answered
    expect(api.put).toHaveBeenCalledWith('/me/navigation/favorites', { codes: ['docs', 'hr.leave'] });

    await act(async () => { call.resolve({ data: { data: { codes: ['docs', 'hr.leave'] } } }); await done; });
    await waitFor(() => expect(result.current.favorites).toEqual(new Set(['docs', 'hr.leave'])));
    expect(toast.show).not.toHaveBeenCalled();
  });

  it('puts the old list back and says so when the server refuses', async () => {
    const { result } = await mount();
    api.put.mockRejectedValue(new Error('422'));
    await act(async () => { await result.current.toggleFavorite('hr.leave'); });
    expect(cached().favorites).toEqual(['docs']);
    expect(toast.show).toHaveBeenCalledWith(expect.objectContaining({ color: 'red', message: 'nav.error.save' }));
  });

  it('unpins', async () => {
    const { result } = await mount();
    api.put.mockResolvedValue({ data: { data: { codes: [] } } });
    await act(async () => { await result.current.toggleFavorite('docs'); });
    expect(api.put).toHaveBeenCalledWith('/me/navigation/favorites', { codes: [] });
    await waitFor(() => expect(result.current.favorites.size).toBe(0));
  });

  it('does not ask for a thirteenth pin, a group, an external-only unknown page or a page out of sight', async () => {
    const twelve = Array.from({ length: 12 }, (_, i) => `extra${i}`);
    const { result } = await mount({ favorites: twelve });
    await act(async () => { await result.current.toggleFavorite('extra12'); });
    expect(api.put).not.toHaveBeenCalled();

    api.put.mockResolvedValue({ data: { data: { codes: [] } } });
    cleanup();
    client.clear();
    const { result: second } = await mount({ favorites: [] });
    await act(async () => { await second.current.toggleFavorite('hr'); await second.current.toggleFavorite('missing'); });
    expect(api.put).not.toHaveBeenCalled();
  });

  it('moves a pin and stops at the ends', async () => {
    const { result } = await mount({ favorites: ['hr.employees', 'hr.leave', 'docs'] });
    api.put.mockImplementation(async (_u: string, body: { codes: string[] }) => ({ data: { data: body } }));

    await act(async () => { await result.current.moveFavorite('docs', -1); });
    expect(cached().favorites).toEqual(['hr.employees', 'docs', 'hr.leave']);
    await act(async () => { await result.current.moveFavorite('docs', -5); });
    expect(cached().favorites).toEqual(['docs', 'hr.employees', 'hr.leave']);
    api.put.mockClear();
    await act(async () => { await result.current.moveFavorite('docs', -1); await result.current.moveFavorite('hr.leave', 1); await result.current.moveFavorite('missing', 1); });
    expect(api.put).not.toHaveBeenCalled();
  });
});

describe('panel state', () => {
  it('shows the change at once, mirrors it in the browser and sends it', async () => {
    const { result } = await mount();
    api.put.mockResolvedValue({});
    await act(async () => { await result.current.setPanelCollapsed(true); });
    await waitFor(() => expect(result.current.panelCollapsed).toBe(true));
    expect(api.put).toHaveBeenCalledWith('/me/navigation/preferences', { panel_collapsed: true });
    expect(window.localStorage.getItem('lasabro.nav.panel_collapsed.org-1.user-1')).toBe('1');
  });

  it('restores the old state when the server refuses', async () => {
    const { result } = await mount();
    api.put.mockRejectedValue(new Error('500'));
    await act(async () => { await result.current.setPanelCollapsed(true); });
    expect(cached().preferences.panel_collapsed).toBe(false);
    expect(toast.show).toHaveBeenCalled();
  });

  it('draws the first frame from the browser copy, then the server value wins', async () => {
    window.localStorage.setItem('lasabro.nav.panel_collapsed.org-1.user-1', '1');
    const first = deferred<unknown>();
    api.get.mockReturnValue(first.promise);
    const view = renderHook(() => useNavigation(), { wrapper: wrapper() });
    expect(view.result.current.panelCollapsed).toBe(true);
    await act(async () => { first.resolve({ data: { data: payload({ preferences: { panel_collapsed: false } }) } }); });
    await waitFor(() => expect(view.result.current.panelCollapsed).toBe(false));
    expect(window.localStorage.getItem('lasabro.nav.panel_collapsed.org-1.user-1')).toBe('0');
  });

  it('works when the browser blocks storage', async () => {
    const spy = vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('blocked'); });
    const set = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('blocked'); });
    try {
      const { result } = await mount();
      api.put.mockResolvedValue({});
      await act(async () => { await result.current.setPanelCollapsed(true); });
      await waitFor(() => expect(result.current.panelCollapsed).toBe(true));
    } finally { spy.mockRestore(); set.mockRestore(); }
  });
});

describe('recent pages', () => {
  const visit = async (view: Awaited<ReturnType<typeof mount>>, code: string) => { act(() => view.result.current.recordVisit(code)); };

  it('sends one request a second: the last page named inside the delay', async () => {
    const view = await mount();
    vi.useFakeTimers({ shouldAdvanceTime: false });
    api.post.mockResolvedValue({});
    await visit(view, 'hr.employees');
    await visit(view, 'hr.known');
    await act(async () => { await vi.advanceTimersByTimeAsync(999); });
    expect(api.post).not.toHaveBeenCalled();
    await act(async () => { await vi.advanceTimersByTimeAsync(2); });
    expect(api.post).toHaveBeenCalledTimes(1);
    expect(api.post).toHaveBeenCalledWith('/me/navigation/recents', { code: 'hr.known' });
    expect(cached().recents).toEqual(['hr.known', 'hr.leave', 'docs']);
  });

  it('moves a page already in the list to the front', async () => {
    const view = await mount();
    vi.useFakeTimers();
    api.post.mockResolvedValue({});
    await visit(view, 'docs');
    await act(async () => { await vi.advanceTimersByTimeAsync(1100); });
    expect(cached().recents).toEqual(['docs', 'hr.leave']);
  });

  it('sends nothing for the page that is already first', async () => {
    const view = await mount();
    vi.useFakeTimers();
    await visit(view, 'hr.leave');
    await act(async () => { await vi.advanceTimersByTimeAsync(1500); });
    expect(api.post).not.toHaveBeenCalled();
  });

  it('sends nothing for an external link, a group, or a page that is not in the tree', async () => {
    const view = await mount();
    vi.useFakeTimers();
    for (const code of ['wiki', 'hr', 'nowhere']) {
      await visit(view, code);
      await act(async () => { await vi.advanceTimersByTimeAsync(1500); });
    }
    expect(api.post).not.toHaveBeenCalled();
    expect(cached().recents).toEqual(['hr.leave', 'docs']);
  });

  it('keeps at most eight', async () => {
    const view = await mount({ recents: ['extra0', 'extra1', 'extra2', 'extra3', 'extra4', 'extra5', 'extra6', 'extra7'] });
    vi.useFakeTimers();
    api.post.mockResolvedValue({});
    await visit(view, 'docs');
    await act(async () => { await vi.advanceTimersByTimeAsync(1100); });
    expect(cached().recents).toEqual(['docs', 'extra0', 'extra1', 'extra2', 'extra3', 'extra4', 'extra5', 'extra6']);
  });

  it('a failed request is not shown to the person', async () => {
    const view = await mount();
    vi.useFakeTimers();
    api.post.mockRejectedValue(new Error('500'));
    await visit(view, 'hr.employees');
    await act(async () => { await vi.advanceTimersByTimeAsync(1100); });
    expect(toast.show).not.toHaveBeenCalled();
  });

  it('clears the list at once and restores it when the server refuses', async () => {
    const { result } = await mount();
    api.delete.mockResolvedValue({});
    await act(async () => { await result.current.clearRecents(); });
    expect(cached().recents).toEqual([]);
    expect(api.delete).toHaveBeenCalledWith('/me/navigation/recents');

    cleanup();
    client.clear();
    const second = await mount();
    api.delete.mockRejectedValue(new Error('500'));
    await act(async () => { await second.result.current.clearRecents(); });
    expect(cached().recents).toEqual(['hr.leave', 'docs']);
    expect(toast.show).toHaveBeenCalledWith(expect.objectContaining({ message: 'nav.error.save' }));
  });
});
