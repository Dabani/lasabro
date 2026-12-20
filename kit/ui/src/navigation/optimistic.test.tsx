// @vitest-environment jsdom
import { cleanup, fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
const toast = vi.hoisted(() => ({ show: vi.fn() }));
vi.mock('../api/client', () => ({ api }));
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ me: { id: 'user-1', organization: { id: 'org-1' } } }) }));
vi.mock('@mantine/notifications', () => ({ notifications: toast }));
vi.mock('react-i18next', async () => (await import('./test-i18n')).i18nMock);

import { NavPanel } from './NavPanel';
import { NavRail } from './NavRail';
import { cachedPayload, installDomMocks, makePayload, renderWithNavigation } from './test-helpers';

beforeAll(installDomMocks);
beforeEach(() => { Object.values(api).forEach((m) => m.mockReset()); toast.show.mockReset(); window.localStorage.clear(); });
afterEach(cleanup);

const KEY = 'lasabro.nav.panel_collapsed.org-1.user-1';

describe('optimistic updates and rollback in the interface (T-38)', () => {
  it('shows a pin at once, then takes it back with a message when the server refuses', async () => {
    const { client } = renderWithNavigation(<NavPanel moduleCode="hr" />, { api });
    const link = await screen.findByRole('link', { name: 'Employees' });
    let refuse!: (e: Error) => void;
    api.put.mockImplementation(() => new Promise((_, reject) => { refuse = reject; }));
    link.focus();
    fireEvent.click(await screen.findByRole('button', { name: 'Pin Employees' }));
    expect(await screen.findByRole('button', { name: 'Unpin Employees' })).toBeTruthy();     // before any answer
    expect(cachedPayload(client).favorites).toEqual(['hr.employees']);
    refuse(new Error('422'));
    await waitFor(() => expect(cachedPayload(client).favorites).toEqual([]));
    expect(toast.show).toHaveBeenCalledWith(expect.objectContaining({ message: 'Could not save your navigation settings.' }));
    expect(screen.queryByRole('button', { name: 'Unpin Employees' })).toBeNull();
  });

  it('puts the old order back when moving a favorite fails', async () => {
    const { client } = renderWithNavigation(<NavPanel moduleCode="__quick" />, { api, payload: makePayload({ favorites: ['docs', 'admin.users'] }) });
    const downs = await screen.findAllByRole('button', { name: 'Move down' });   // the favorites have loaded
    api.put.mockRejectedValue(new Error('500'));
    fireEvent.click(downs[0]);
    await waitFor(() => expect(toast.show).toHaveBeenCalled());
    expect(cachedPayload(client).favorites).toEqual(['docs', 'admin.users']);
  });

  it('puts the panel back when collapsing it fails, and the stored copy keeps what the server said', async () => {
    const { client } = renderWithNavigation(<NavPanel moduleCode="hr" />, { api });
    fireEvent.click(await screen.findByRole('button', { name: 'Hide menu panel' }));
    api.put.mockRejectedValue(new Error('500'));
    await waitFor(() => expect(toast.show).toHaveBeenCalled());
    expect(cachedPayload(client).preferences.panel_collapsed).toBe(false);
    await waitFor(() => expect(window.localStorage.getItem(KEY)).toBe('0'));
  });
});

describe('panel state across visits (R-54)', () => {
  it('draws the first frame from the browser copy, then follows the server', async () => {
    window.localStorage.setItem(KEY, '1');
    let answer!: (v: unknown) => void;
    renderWithNavigation(<NavRail activeCode="hr" selectedCode="hr" panelOpen onSelect={vi.fn()} />, { api, get: () => new Promise((resolve) => { answer = resolve; }) });
    expect(await screen.findByRole('button', { name: 'Show menu panel' })).toBeTruthy();   // collapsed before the payload arrived
    answer({ data: { data: makePayload({ preferences: { panel_collapsed: false } }) } });
    await waitFor(() => expect(screen.queryByRole('button', { name: 'Show menu panel' })).toBeNull());
    expect(window.localStorage.getItem(KEY)).toBe('0');   // the server value wins and is mirrored
  });

  it('mirrors a change made here under a key of this user and organization', async () => {
    renderWithNavigation(<NavRail activeCode="hr" selectedCode="hr" panelOpen onSelect={vi.fn()} />, { api, payload: makePayload({ preferences: { panel_collapsed: true } }) });
    fireEvent.click(await screen.findByRole('button', { name: 'Show menu panel' }));
    await waitFor(() => expect(api.put).toHaveBeenCalledWith('/me/navigation/preferences', { panel_collapsed: false }));
    expect(window.localStorage.getItem(KEY)).toBe('0');
  });

  it('works when the browser refuses storage', async () => {
    const spy = vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('blocked'); });
    const set = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('blocked'); });
    try {
      renderWithNavigation(<NavRail activeCode="hr" selectedCode="hr" panelOpen onSelect={vi.fn()} />, { api });
      expect(await screen.findByRole('button', { name: 'Human resources' })).toBeTruthy();
    } finally { spy.mockRestore(); set.mockRestore(); }
  });
});
