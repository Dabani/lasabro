// @vitest-environment jsdom
import { cleanup, screen, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
vi.mock('../api/client', () => ({ api }));
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ me: { id: 'user-1', organization: { id: 'org-1' } } }) }));
vi.mock('@mantine/notifications', () => ({ notifications: { show: vi.fn() } }));
vi.mock('react-i18next', async () => (await import('./test-i18n')).i18nMock);

import { NavBreadcrumbs } from './NavBreadcrumbs';
import { installDomMocks, renderWithNavigation } from './test-helpers';

beforeAll(installDomMocks);
beforeEach(() => Object.values(api).forEach((m) => m.mockReset()));
afterEach(cleanup);

const show = async (path: string) => {
  renderWithNavigation(<NavBreadcrumbs />, { api, path });
  await vi.waitFor(() => expect(api.get).toHaveBeenCalled());
  await new Promise((r) => setTimeout(r, 50));
};

describe('NavBreadcrumbs (T-39)', () => {
  it('shows module, section and page for a page of level 3, the last one as the current page', async () => {
    await show('/hr/employees');
    const nav = await screen.findByRole('navigation', { name: 'Breadcrumb' });
    const items = within(nav).getAllByRole('listitem').filter((li) => li.getAttribute('aria-hidden') !== 'true');
    expect(items.map((li) => li.textContent)).toEqual(['Human resources', 'People', 'Employees']);
    expect(items.map((li) => li.getAttribute('aria-current'))).toEqual([null, null, 'page']);
  });

  it('shows two entries for a page of level 2', async () => {
    await show('/admin/users');
    const nav = await screen.findByRole('navigation', { name: 'Breadcrumb' });
    expect(within(nav).getByText('Administration')).toBeTruthy();
    expect(within(nav).getByText('Users').getAttribute('aria-current')).toBe('page');
  });

  it('keeps ancestors as plain text, not links', async () => {
    await show('/hr/employees');
    const nav = await screen.findByRole('navigation', { name: 'Breadcrumb' });
    expect(within(nav).queryAllByRole('link')).toHaveLength(0);
  });

  it('separates the entries with a mark that screen readers skip', async () => {
    await show('/admin/users');
    const nav = await screen.findByRole('navigation', { name: 'Breadcrumb' });
    const marks = Array.from(nav.querySelectorAll('[aria-hidden="true"]')).map((el) => el.textContent);
    expect(marks).toEqual(['›']);
  });

  it('shows nothing for a page at the first level', async () => {
    await show('/docs');
    expect(screen.queryByRole('navigation', { name: 'Breadcrumb' })).toBeNull();
  });

  it('shows nothing for a page that is not in the tree', async () => {
    await show('/unknown');
    expect(screen.queryByRole('navigation', { name: 'Breadcrumb' })).toBeNull();
  });
});
