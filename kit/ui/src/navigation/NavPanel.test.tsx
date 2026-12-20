// @vitest-environment jsdom
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
vi.mock('../api/client', () => ({ api }));
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ me: { id: 'user-1', organization: { id: 'org-1' } } }) }));
vi.mock('@mantine/notifications', () => ({ notifications: { show: vi.fn() } }));
vi.mock('react-i18next', async () => (await import('./test-i18n')).i18nMock);

import { NavPanel, QUICK_CODE } from './NavPanel';
import { cachedPayload, installDomMocks, link, makePayload, node, renderWithNavigation, sampleItems } from './test-helpers';
import type { NavigationPayload } from '@lasabro/kit';

beforeAll(installDomMocks);
beforeEach(() => Object.values(api).forEach((m) => m.mockReset()));
afterEach(cleanup);

const show = async (moduleCode: string, over: { payload?: NavigationPayload; path?: string; overlay?: boolean; onNavigate?: () => void } = {}) => {
  const view = renderWithNavigation(<NavPanel moduleCode={moduleCode} overlay={over.overlay} onNavigate={over.onNavigate} />, { api, payload: over.payload, path: over.path });
  await screen.findByRole('navigation');
  return view;
};
const hover = (row: HTMLElement) => fireEvent.mouseEnter(row);

describe('NavPanel: a module (T-35)', () => {
  it('is a navigation landmark named after the module, with a header carrying its label', async () => {
    await show('hr');
    const panel = await screen.findByRole('navigation', { name: 'Human resources' });
    expect(panel.id).toBe('nav-panel');
    expect(within(panel).getByText('Human resources')).toBeTruthy();
  });

  it('lists a level-2 link as a row and a level-2 group as a section heading over its links', async () => {
    await show('hr');
    const section = await screen.findByRole('group', { name: 'People' });
    expect(within(section).getAllByRole('link').map((a) => a.textContent)).toEqual(['Employees', 'Leave']);
    const reports = screen.getByRole('link', { name: 'HR reports' });
    expect(section.contains(reports)).toBe(false);
  });

  it('has no accordion: nothing in the panel can be expanded or collapsed', async () => {
    const { container } = await show('hr');
    await screen.findByRole('group', { name: 'People' });
    expect(container.querySelectorAll('[aria-expanded]').length).toBe(0);
  });

  it('marks the row of the page being shown as the current page', async () => {
    await show('hr', { path: '/hr/leave' });
    expect((await screen.findByRole('link', { name: 'Leave' })).getAttribute('aria-current')).toBe('page');
    expect(screen.getByRole('link', { name: 'Employees' }).getAttribute('aria-current')).toBeNull();
  });

  it('shows an external destination with a mark, a title, and a link that opens safely', async () => {
    const items = sampleItems();
    items[3].children.push(node('admin.docs', 'Help centre', { external_url: 'https://example.org/help', open_in_new_tab: true }));
    await show('admin', { payload: makePayload({ items }) });
    const a = await screen.findByRole('link', { name: 'Help centre' });
    expect(a.getAttribute('href')).toBe('https://example.org/help');
    expect(a.getAttribute('target')).toBe('_blank');
    expect(a.getAttribute('rel')).toBe('noopener noreferrer');
    expect(a.getAttribute('title')).toBe('Opens in a new tab');
    expect(screen.getByRole('link', { name: 'Users' }).getAttribute('title')).toBeNull();
  });

  it('hides the pin button until the row is hovered or holds focus, and offers it then', async () => {
    await show('hr');
    const row = (await screen.findByRole('link', { name: 'Employees' })).parentElement!;
    expect(screen.queryByRole('button', { name: 'Pin Employees' })).toBeNull();
    hover(row);
    expect(await screen.findByRole('button', { name: 'Pin Employees' })).toBeTruthy();
    cleanup();
    await show('hr');
    (await screen.findByRole('link', { name: 'Leave' })).focus();
    expect(await screen.findByRole('button', { name: 'Pin Leave' })).toBeTruthy();
  });

  it('pins a page: saves the list, flips to Unpin with aria-pressed, and keeps the button visible while pinned', async () => {
    const { client } = await show('hr');
    hover((await screen.findByRole('link', { name: 'Employees' })).parentElement!);
    const pin = await screen.findByRole('button', { name: 'Pin Employees' });
    expect(pin.getAttribute('aria-pressed')).toBe('false');
    fireEvent.click(pin);
    await waitFor(() => expect(api.put).toHaveBeenCalledWith('/me/navigation/favorites', { codes: ['hr.employees'] }));
    const pinned = await screen.findByRole('button', { name: 'Unpin Employees' });
    expect(pinned.getAttribute('aria-pressed')).toBe('true');
    expect(cachedPayload(client).favorites).toEqual(['hr.employees']);
    fireEvent.mouseLeave(pinned.parentElement!.parentElement!);
    expect(screen.getByRole('button', { name: 'Unpin Employees' })).toBeTruthy();   // pinned: always shown
  });

  it('disables the pin button of an unpinned row once 12 pages are pinned, and says why', async () => {
    const many = node('big', 'Big module', {}, Array.from({ length: 13 }, (_, i) => link(`big.p${i}`, `Page ${i}`, `/big/${i}`)));
    const favorites = Array.from({ length: 12 }, (_, i) => `big.p${i}`);
    await show('big', { payload: makePayload({ items: [many], favorites }) });
    (await screen.findByRole('link', { name: 'Page 12' })).focus();
    const pin = await screen.findByRole('button', { name: 'Pin Page 12' });
    expect((pin as HTMLButtonElement).disabled).toBe(true);
    fireEvent.mouseEnter(pin.parentElement!);   // a disabled button gets no mouse events: the tooltip sits on its wrapper
    expect(await screen.findByText('You can pin up to 12 pages.')).toBeTruthy();
    (screen.getByRole('link', { name: 'Page 0' })).focus();
    expect((await screen.findByRole('button', { name: 'Unpin Page 0' }) as HTMLButtonElement).disabled).toBe(false);
  });

  it('collapses itself through the header button, but has no such button as a floating overlay', async () => {
    await show('hr');
    fireEvent.click(await screen.findByRole('button', { name: 'Hide menu panel' }));
    await waitFor(() => expect(api.put).toHaveBeenCalledWith('/me/navigation/preferences', { panel_collapsed: true }));
    cleanup();
    await show('hr', { overlay: true });
    await screen.findByRole('group', { name: 'People' });
    expect(screen.queryByRole('button', { name: 'Hide menu panel' })).toBeNull();
  });

  it('tells the layout when a link was used', async () => {
    const onNavigate = vi.fn();
    await show('hr', { onNavigate });
    fireEvent.click(await screen.findByRole('link', { name: 'HR reports' }));
    expect(onNavigate).toHaveBeenCalledTimes(1);
  });
});

describe('NavPanel: Quick access (T-35)', () => {
  it('shows favorites, recent pages and the hint, with empty states, for the Quick access module', async () => {
    await show(QUICK_CODE);
    const panel = await screen.findByRole('navigation', { name: 'Quick access' });
    expect(within(panel).getByRole('group', { name: 'Favorites' })).toBeTruthy();
    expect(within(panel).getByRole('group', { name: 'Recent pages' })).toBeTruthy();
    expect(within(panel).getByText('Pin pages with the star to find them quickly.')).toBeTruthy();
    expect(within(panel).getByText('Pages you open will appear here.')).toBeTruthy();
    expect(within(panel).getByText('Press Ctrl K to search every page.')).toBeTruthy();
    expect(within(panel).queryByRole('button', { name: 'Clear' })).toBeNull();
  });

  it('shows the same content for a module that is itself a link', async () => {
    await show('docs');
    expect(await screen.findByRole('navigation', { name: 'Quick access' })).toBeTruthy();
    expect(screen.getByRole('group', { name: 'Favorites' })).toBeTruthy();
  });

  it('lists favorites in the order pinned, each with move up / move down, and the first cannot go up, the last cannot go down', async () => {
    await show(QUICK_CODE, { payload: makePayload({ favorites: ['admin.users', 'hr.leave', 'docs'] }) });
    const favs = await screen.findByRole('group', { name: 'Favorites' });
    expect(within(favs).getAllByRole('link').map((a) => a.textContent)).toEqual(['Users', 'Leave', 'Documents']);
    const ups = within(favs).getAllByRole('button', { name: 'Move up' }) as HTMLButtonElement[];
    const downs = within(favs).getAllByRole('button', { name: 'Move down' }) as HTMLButtonElement[];
    expect(ups.map((b) => b.disabled)).toEqual([true, false, false]);
    expect(downs.map((b) => b.disabled)).toEqual([false, false, true]);
  });

  it('moves a favorite and saves the new order', async () => {
    const { client } = await show(QUICK_CODE, { payload: makePayload({ favorites: ['admin.users', 'hr.leave', 'docs'] }) });
    const favs = await screen.findByRole('group', { name: 'Favorites' });
    fireEvent.click(within(favs).getAllByRole('button', { name: 'Move down' })[0]);
    await waitFor(() => expect(api.put).toHaveBeenCalledWith('/me/navigation/favorites', { codes: ['hr.leave', 'admin.users', 'docs'] }));
    expect(cachedPayload(client).favorites).toEqual(['hr.leave', 'admin.users', 'docs']);
  });

  it('lists recent pages (newest first, none already pinned, at most 8) and clears them', async () => {
    const items = [node('m', 'Many', {}, Array.from({ length: 12 }, (_, i) => link(`m.p${i}`, `Item ${i}`, `/m/${i}`)))];
    const recents = Array.from({ length: 12 }, (_, i) => `m.p${i}`);
    const { client } = await show(QUICK_CODE, { payload: makePayload({ items, recents, favorites: ['m.p1'] }) });
    const recent = await screen.findByRole('group', { name: 'Recent pages' });
    expect(within(recent).getAllByRole('link').map((a) => a.textContent)).toEqual(['Item 0', 'Item 2', 'Item 3', 'Item 4', 'Item 5', 'Item 6', 'Item 7', 'Item 8']);
    fireEvent.click(within(recent).getByRole('button', { name: 'Clear' }));
    await waitFor(() => expect(api.delete).toHaveBeenCalledWith('/me/navigation/recents'));
    expect(cachedPayload(client).recents).toEqual([]);
  });

  it('skips pinned or recent codes that are no longer in the tree without removing them', async () => {
    const { client } = await show(QUICK_CODE, { payload: makePayload({ favorites: ['gone', 'docs'], recents: ['gone.too', 'hr.leave'] }) });
    const favs = await screen.findByRole('group', { name: 'Favorites' });
    expect(within(favs).getAllByRole('link').map((a) => a.textContent)).toEqual(['Documents']);
    expect(within(screen.getByRole('group', { name: 'Recent pages' })).getAllByRole('link').map((a) => a.textContent)).toEqual(['Leave']);
    expect(cachedPayload(client).favorites).toEqual(['gone', 'docs']);
  });
});
