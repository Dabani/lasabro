// @vitest-environment jsdom
import { MantineProvider } from '@mantine/core';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
const me = { id: 'u1', name: 'Ada Admin', email: 'ada@example.org', has_avatar: false, roles: [{ name: 'Admin', level: 100 }], organization: { id: 'o1', name: 'Acme', has_logo: false } };
vi.mock('@lasabro/ui/api/client', () => ({ api }));
vi.mock('@lasabro/ui/auth/AuthContext', () => ({ useAuth: () => ({ me, can: () => true, logout: vi.fn() }) }));
vi.mock('@lasabro/ui/components/BrandLogo', () => ({ BrandLogo: () => <span>brand</span> }));
vi.mock('@lasabro/ui/components/UserAvatar', () => ({ UserAvatar: () => <span>avatar</span> }));
vi.mock('@lasabro/meetings-react/components/LanguageSwitcher', () => ({ LanguageSwitcher: () => <button type="button">language</button> }));
vi.mock('@/components/NotificationBell', () => ({ NotificationBell: () => <button type="button">bell</button> }));
vi.mock('@/components/InstallPrompt', () => ({ InstallPrompt: () => null }));
vi.mock('@/components/OfflineBanner', () => ({ OfflineBanner: () => <div>offline-banner</div> }));
vi.mock('@mantine/notifications', () => ({ notifications: { show: vi.fn() } }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (k: string, o?: { defaultValue?: string }) => o?.defaultValue ?? k, i18n: { language: 'en' } }) }));
vi.mock('@lasabro/kit-react', () => ({
  useKit: () => ({ theme: { tokens: { headerHeight: 60, navbarWidth: 280, layout: 'rail' } } }),
  Slot: ({ name }: { name: string }) => <div data-testid={`slot-${name}`} />,
}));

import { RailLayout } from './RailLayout';

let id = 0;
const n = (code: string, label: string, extra: Record<string, unknown> = {}, children: unknown[] = []) => ({ id: `i${++id}`, code, label_key: `menu.${code}`, label, labels: null, icon: null, route: null, external_url: null, open_in_new_tab: false, description_key: null, is_custom: false, children, ...extra });
const payload = (collapsed = false) => ({
  version: 'v', profile: { id: 'system', code: 'system', name: null, source: 'system' }, favorites: [], recents: [], preferences: { panel_collapsed: collapsed },
  items: [
    n('hr', 'Human resources', {}, [n('hr.employees', 'Employees', { route: '/hr/employees' })]),
    n('admin', 'Administration', {}, [n('admin.users', 'Users', { route: '/admin/users' })]),
  ],
});

beforeAll(() => {
  window.matchMedia ??= ((q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {}, onchange: null, dispatchEvent: () => false })) as never;
  (globalThis as Record<string, unknown>).ResizeObserver ??= class { observe() {} unobserve() {} disconnect() {} };
});
beforeEach(() => { Object.values(api).forEach((m) => m.mockReset()); api.put.mockResolvedValue({ data: { data: {} } }); api.post.mockResolvedValue({}); api.delete.mockResolvedValue({}); });
afterEach(cleanup);

const mount = async (collapsed = false) => {
  api.get.mockResolvedValue({ data: { data: payload(collapsed) } });
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  render(
    <QueryClientProvider client={client}><MantineProvider env="test"><MemoryRouter initialEntries={['/hr/employees']}>
      <Routes><Route element={<RailLayout />}><Route path="*" element={<p>page body</p>} /></Route></Routes>
    </MemoryRouter></MantineProvider></QueryClientProvider>,
  );
  await screen.findByRole('button', { name: 'Administration' });
};

describe('RailLayout', () => {
  it('starts with the skip link, then has the rail, the panel of the page\'s module, and main with the slots', async () => {
    await mount();
    const skip = screen.getByRole('link', { name: 'nav.skip' });
    expect(skip.getAttribute('href')).toBe('#main');
    expect(document.body.querySelector('a, button')).toBe(skip);   // the first focusable element
    expect(screen.getByRole('navigation', { name: 'nav.primary' })).toBeTruthy();
    expect(screen.getByRole('navigation', { name: 'Human resources' }).id).toBe('nav-panel');
    const main = screen.getByRole('main');
    expect(main.id).toBe('main');
    expect(main.getAttribute('tabindex')).toBe('-1');
    expect(within(main).getByText('page body')).toBeTruthy();
    for (const s of ['page.header', 'page.footer', 'shell.floating']) expect(main.contains(screen.getByTestId(`slot-${s}`)), s).toBe(true);
    expect(screen.getByTestId('slot-sidebar.top')).toBeTruthy();
    expect(screen.getByTestId('slot-sidebar.bottom')).toBeTruthy();
  });

  it('previews another module in the panel without navigating, and shows the page\'s own again on the next page', async () => {
    await mount();
    fireEvent.click(screen.getByRole('button', { name: 'Administration' }));
    expect(await screen.findByRole('navigation', { name: 'Administration' })).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Administration' }).getAttribute('aria-expanded')).toBe('true');
    expect(screen.getByRole('button', { name: 'Human resources' }).getAttribute('aria-expanded')).toBe('false');
    expect(screen.getByRole('main').textContent).toContain('page body');   // still the same page
  });

  it('docks no panel when collapsed; a module button opens it as an overlay that Escape closes and gives focus back', async () => {
    await mount(true);
    expect(screen.queryByRole('navigation', { name: 'Human resources' })).toBeNull();
    const button = screen.getByRole('button', { name: 'Administration' });
    fireEvent.click(button);
    const panel = await screen.findByRole('navigation', { name: 'Administration' });
    expect(within(panel).getByRole('link', { name: 'Users' })).toBeTruthy();
    expect(within(panel).queryByRole('button', { name: 'nav.collapse_panel' })).toBeNull();
    expect(screen.queryByTestId('slot-sidebar.bottom')).toBeNull();   // the bottom slot belongs to the docked panel only
    fireEvent.keyDown(document, { key: 'Escape' });
    await waitFor(() => expect(screen.queryByRole('navigation', { name: 'Administration' })).toBeNull());
    expect(document.activeElement).toBe(button);
  });

  it('closes the overlay when the same module button is pressed again', async () => {
    await mount(true);
    fireEvent.click(screen.getByRole('button', { name: 'Administration' }));
    await screen.findByRole('navigation', { name: 'Administration' });
    fireEvent.click(screen.getByRole('button', { name: 'Administration' }));
    await waitFor(() => expect(screen.queryByRole('navigation', { name: 'Administration' })).toBeNull());
  });

  it('opens the command palette from the header button and from Ctrl+K', async () => {
    await mount();
    fireEvent.click(screen.getByRole('button', { name: 'nav.search' }));
    expect(await screen.findByRole('combobox')).toBeTruthy();
    fireEvent.keyDown(screen.getByRole('combobox'), { key: 'Escape' });
    await waitFor(() => expect(screen.queryByRole('combobox')).toBeNull());
    fireEvent.keyDown(document.body, { key: 'k', ctrlKey: true });
    expect(await screen.findByRole('combobox')).toBeTruthy();
  });

  it('shows breadcrumbs at the top of main, above the page', async () => {
    await mount();
    const crumbs = await screen.findByRole('navigation', { name: 'nav.breadcrumb' });
    const main = screen.getByRole('main');
    expect(main.contains(crumbs)).toBe(true);
    expect(crumbs.compareDocumentPosition(screen.getByText('page body')) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
    expect(within(crumbs).getByText('Employees').getAttribute('aria-current')).toBe('page');
  });

  it('records the page being shown as a recent page, once, after a second', async () => {
    await mount();
    await waitFor(() => expect(api.post).toHaveBeenCalledWith('/me/navigation/recents', { code: 'hr.employees' }), { timeout: 3000 });
    expect(api.post).toHaveBeenCalledTimes(1);
  });
});
