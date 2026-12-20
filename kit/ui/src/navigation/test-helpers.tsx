/** Shared by the navigation component tests only: a DOM that Mantine can run in, English texts, a tree, and a mounted provider. */
import { MantineProvider } from '@mantine/core';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render, type RenderResult } from '@testing-library/react';
import { Fragment, type ReactNode } from 'react';
import { MemoryRouter, useLocation } from 'react-router-dom';
import { vi } from 'vitest';
import type { NavNode, NavigationPayload } from '@lasabro/kit';
import { NavigationProvider } from './NavigationProvider';
import { navigationQueryKey } from './api';

export function installDomMocks(): void {
  window.matchMedia ??= ((q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {}, onchange: null, dispatchEvent: () => false })) as never;
  (globalThis as Record<string, unknown>).ResizeObserver ??= class { observe() {} unobserve() {} disconnect() {} };
  Element.prototype.scrollIntoView ??= () => {};
}

let counter = 0;
export const node = (code: string, label: string, extra: Partial<NavNode> = {}, children: NavNode[] = []): NavNode => ({
  id: `id-${++counter}`, code, label_key: `menu.${code}`, label, labels: null, icon: 'IconUsers', route: null, external_url: null, open_in_new_tab: false,
  description_key: null, is_custom: false, children, ...extra,
});
export const link = (code: string, label: string, route: string, extra: Partial<NavNode> = {}) => node(code, label, { route, ...extra });

/** hr (group): section "People" with two links, then a link; docs (link module); wiki (external module); admin (group of links). */
export function sampleItems(): NavNode[] {
  return [
    node('hr', 'Human resources', {}, [
      node('hr.people', 'People', {}, [link('hr.employees', 'Employees', '/hr/employees'), link('hr.leave', 'Leave', '/hr/leave')]),
      link('hr.reports', 'HR reports', '/hr/reports'),
    ]),
    link('docs', 'Documents', '/docs'),
    node('wiki', 'Wiki', { external_url: 'https://example.org/wiki', open_in_new_tab: true }),
    node('admin', 'Administration', {}, [link('admin.users', 'Users', '/admin/users'), link('admin.roles', 'Roles', '/admin/roles')]),
  ];
}

export const makePayload = (over: Partial<NavigationPayload> = {}): NavigationPayload => ({
  version: 'v1', profile: { id: 'system', code: 'system', name: null, source: 'system' }, items: sampleItems(),
  favorites: [], recents: [], preferences: { panel_collapsed: false }, ...over,
});

export interface ApiMock { get: ReturnType<typeof vi.fn>; put: ReturnType<typeof vi.fn>; post: ReturnType<typeof vi.fn>; delete: ReturnType<typeof vi.fn> }

/** The current path, readable in tests. */
function Where() { return <output data-testid="where">{useLocation().pathname}</output>; }

export function renderWithNavigation(ui: ReactNode, opts: { api: ApiMock; payload?: NavigationPayload; path?: string; client?: QueryClient; get?: () => Promise<unknown> }): RenderResult & { client: QueryClient } {
  const client = opts.client ?? new QueryClient({ defaultOptions: { queries: { retry: false } } });
  opts.api.get.mockResolvedValue({ data: { data: opts.payload ?? makePayload() } });
  if (opts.get) opts.api.get.mockImplementation(opts.get);
  opts.api.put.mockImplementation(async (url: string, body: Record<string, unknown>) => ({ data: { data: url.endsWith('favorites') ? { codes: body.codes } : body } }));
  opts.api.post.mockResolvedValue({});
  opts.api.delete.mockResolvedValue({});
  const view = render(
    <QueryClientProvider client={client}>
      <MantineProvider env="test">
        <MemoryRouter initialEntries={[opts.path ?? '/hr/employees']}>
          <NavigationProvider><Fragment>{ui}</Fragment><Where /></NavigationProvider>
        </MemoryRouter>
      </MantineProvider>
    </QueryClientProvider>,
  );
  return Object.assign(view, { client });
}

export const cachedPayload = (client: QueryClient) => client.getQueryData<NavigationPayload>(navigationQueryKey('org-1', 'user-1'))!;
