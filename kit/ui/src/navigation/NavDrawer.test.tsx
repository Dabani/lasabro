// @vitest-environment jsdom
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { useNavigate } from 'react-router-dom';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
vi.mock('../api/client', () => ({ api }));
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ me: { id: 'user-1', organization: { id: 'org-1' } } }) }));
vi.mock('@mantine/notifications', () => ({ notifications: { show: vi.fn() } }));
vi.mock('react-i18next', async () => (await import('./test-i18n')).i18nMock);

import { NavDrawer } from './NavDrawer';
import { installDomMocks, renderWithNavigation } from './test-helpers';

beforeAll(installDomMocks);
beforeEach(() => Object.values(api).forEach((m) => m.mockReset()));
afterEach(cleanup);

const GoTo = ({ to }: { to: string }) => { const go = useNavigate(); return <button type="button" onClick={() => go(to)}>go</button>; };

const open = async (over: { onClose?: () => void; path?: string } = {}) => {
  const onClose = over.onClose ?? vi.fn();
  renderWithNavigation(<><NavDrawer opened onClose={onClose} /><GoTo to="/somewhere" /></>, { api, path: over.path });
  await screen.findByRole('button', { name: 'Human resources' });
  return onClose;
};

describe('NavDrawer (T-36)', () => {
  it('is a named dialog whose first view lists Quick access and every module', async () => {
    await open();
    const dialog = screen.getByRole('dialog', { name: 'Main navigation' });
    const nav = within(dialog).getByRole('navigation', { name: 'Main navigation' });
    expect(within(nav).getAllByRole('button').concat(within(nav).getAllByRole('link')).map((el) => el.textContent).sort())
      .toEqual(['Administration', 'Documents', 'Human resources', 'Quick access', 'Wiki']);
  });

  it('opens a group in a second view with a back button and the sections of the panel, pin buttons always visible', async () => {
    await open();
    fireEvent.click(screen.getByRole('button', { name: 'Human resources' }));
    const nav = await screen.findByRole('navigation', { name: 'Human resources' });
    const section = within(nav).getByRole('group', { name: 'People' });
    expect(within(section).getAllByRole('link').map((a) => a.textContent)).toEqual(['Employees', 'Leave']);
    expect(within(nav).getByRole('link', { name: 'HR reports' })).toBeTruthy();
    expect(within(nav).getByRole('button', { name: 'Pin Employees' })).toBeTruthy();   // no hover needed
    expect(screen.queryByRole('button', { name: 'Administration' })).toBeNull();
  });

  it('goes back to the list of modules', async () => {
    await open();
    fireEvent.click(screen.getByRole('button', { name: 'Human resources' }));
    fireEvent.click(await screen.findByRole('button', { name: 'Back to all modules' }));
    expect(await screen.findByRole('button', { name: 'Administration' })).toBeTruthy();
    expect(screen.queryByRole('button', { name: 'Back to all modules' })).toBeNull();
  });

  it('opens Quick access as a view of its own', async () => {
    await open();
    fireEvent.click(screen.getByRole('button', { name: 'Quick access' }));
    const nav = await screen.findByRole('navigation', { name: 'Quick access' });
    expect(within(nav).getByRole('group', { name: 'Favorites' })).toBeTruthy();
    expect(within(nav).getByText('Press Ctrl K to search every page.')).toBeTruthy();
  });

  it('follows a link and closes', async () => {
    const onClose = await open();
    fireEvent.click(screen.getByRole('link', { name: 'Documents' }));
    await waitFor(() => expect(screen.getByTestId('where').textContent).toBe('/docs'));
    expect(onClose).toHaveBeenCalled();
  });

  it('follows a link of a module view and closes', async () => {
    const onClose = await open();
    fireEvent.click(screen.getByRole('button', { name: 'Administration' }));
    fireEvent.click(await screen.findByRole('link', { name: 'Roles' }));
    expect(onClose).toHaveBeenCalled();
    await waitFor(() => expect(screen.getByTestId('where').textContent).toBe('/admin/roles'));
  });

  it('closes when the route changes for any other reason', async () => {
    const onClose = await open();
    expect(onClose).not.toHaveBeenCalled();
    fireEvent.click(screen.getByRole('button', { name: 'go' }));
    await waitFor(() => expect(onClose).toHaveBeenCalled());
  });

  it('opens an external module in a new tab without leaking the opener', async () => {
    await open();
    const wiki = screen.getByRole('link', { name: 'Wiki' });
    expect(wiki.getAttribute('target')).toBe('_blank');
    expect(wiki.getAttribute('rel')).toBe('noopener noreferrer');
  });
});
