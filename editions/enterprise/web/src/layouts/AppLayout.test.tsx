// @vitest-environment jsdom
import { MantineProvider } from '@mantine/core';
import { cleanup, render, screen, within } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';

const me = { id: 'u1', name: 'Ada Admin', email: 'ada@example.org', has_avatar: false, roles: [{ name: 'Admin', level: 100 }], organization: { id: 'o1', name: 'Acme', has_logo: false } };
vi.mock('@lasabro/ui/auth/AuthContext', () => ({ useAuth: () => ({ me, can: () => true, logout: vi.fn() }) }));
vi.mock('@lasabro/ui/components/BrandLogo', () => ({ BrandLogo: () => <span>brand</span> }));
vi.mock('@lasabro/ui/components/UserAvatar', () => ({ UserAvatar: () => <span>avatar</span> }));
vi.mock('@lasabro/meetings-react/components/LanguageSwitcher', () => ({ LanguageSwitcher: () => <button type="button">language</button> }));
vi.mock('@/components/NotificationBell', () => ({ NotificationBell: () => <button type="button">bell</button> }));
vi.mock('@/components/InstallPrompt', () => ({ InstallPrompt: () => null }));
vi.mock('@/components/OfflineBanner', () => ({ OfflineBanner: () => <div>offline-banner</div> }));
vi.mock('@/components/SidebarMenu', () => ({ SidebarMenu: () => <ul aria-label="sidebar-menu" /> }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (k: string) => k }) }));
vi.mock('@lasabro/kit-react', () => ({
  useKit: () => ({ theme: { tokens: { headerHeight: 60, navbarWidth: 280, layout: 'sidebar' } } }),
  Slot: ({ name }: { name: string }) => <div data-testid={`slot-${name}`} />,
}));

import { AppLayout } from './AppLayout';

beforeAll(() => {
  window.matchMedia ??= ((q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {}, onchange: null, dispatchEvent: () => false })) as never;
  (globalThis as Record<string, unknown>).ResizeObserver ??= class { observe() {} unobserve() {} disconnect() {} };
});
afterEach(cleanup);

const mount = () => render(
  <MantineProvider env="test"><MemoryRouter initialEntries={['/x']}><Routes><Route element={<AppLayout />}><Route path="/x" element={<p>page body</p>} /></Route></Routes></MemoryRouter></MantineProvider>,
);

describe('AppLayout after the header was extracted (T-31)', () => {
  it('keeps its landmarks: a banner, the sidebar navigation and one main area holding the page', () => {
    mount();
    expect(screen.getByRole('banner')).toBeTruthy();
    expect(within(screen.getByRole('navigation')).getByLabelText('sidebar-menu')).toBeTruthy();
    expect(within(screen.getByRole('main')).getByText('page body')).toBeTruthy();
    expect(screen.getByText('offline-banner')).toBeTruthy();
  });

  it('keeps every header control: menu burger, brand, language, theme, notifications and the user menu', () => {
    mount();
    const header = within(screen.getByRole('banner'));
    for (const name of ['Menu', 'language', 'common.theme', 'bell', 'Ada Admin']) expect(header.getByRole('button', { name }), name).toBeTruthy();
    expect(header.getByText('brand')).toBeTruthy();
  });

  it('keeps every slot where it was: header in the header, sidebar.bottom in the navbar, page and floating ones in main', () => {
    mount();
    const header = screen.getByRole('banner');
    for (const s of ['header.left', 'header.right', 'header.tools']) expect(header.contains(screen.getByTestId(`slot-${s}`)), s).toBe(true);
    expect(screen.getByRole('navigation').contains(screen.getByTestId('slot-sidebar.bottom'))).toBe(true);
    const main = screen.getByRole('main');
    for (const s of ['page.header', 'page.footer', 'shell.floating']) expect(main.contains(screen.getByTestId(`slot-${s}`)), s).toBe(true);
    expect(screen.queryByTestId('slot-sidebar.top')).toBeNull();   // the accordion layout never rendered it
  });

  it('shows no search button: only a layout with a command palette asks for one', () => {
    mount();
    expect(screen.queryByRole('button', { name: 'nav.search' })).toBeNull();
  });
});
