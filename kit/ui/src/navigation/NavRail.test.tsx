// @vitest-environment jsdom
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
vi.mock('../api/client', () => ({ api }));
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ me: { id: 'user-1', organization: { id: 'org-1' } } }) }));
vi.mock('@mantine/notifications', () => ({ notifications: { show: vi.fn() } }));
vi.mock('react-i18next', async () => (await import('./test-i18n')).i18nMock);

import { NavRail } from './NavRail';
import { QUICK_CODE } from './NavPanel';
import { installDomMocks, makePayload, renderWithNavigation } from './test-helpers';

beforeAll(installDomMocks);
beforeEach(() => Object.values(api).forEach((m) => m.mockReset()));
afterEach(cleanup);

const rail = async (over: { path?: string; activeCode?: string; selectedCode?: string; panelOpen?: boolean; onSelect?: (c: string) => void; collapsed?: boolean } = {}) => {
  const onSelect = over.onSelect ?? vi.fn();
  renderWithNavigation(
    <NavRail activeCode={over.activeCode ?? 'hr'} selectedCode={over.selectedCode ?? 'hr'} panelOpen={over.panelOpen ?? true} onSelect={onSelect} />,
    { api, path: over.path, payload: makePayload({ preferences: { panel_collapsed: over.collapsed ?? false } }) },
  );
  await screen.findByRole('button', { name: 'Human resources' });
  return onSelect;
};
const items = () => within(screen.getByRole('navigation', { name: 'Main navigation' })).getAllByRole('listitem').map((li) => li.firstElementChild as HTMLElement);

describe('NavRail (T-34)', () => {
  it('is one named navigation landmark holding a list: Quick access first, then each module in the order received', async () => {
    await rail();
    const nav = screen.getByRole('navigation', { name: 'Main navigation' });
    expect(within(nav).getByRole('list')).toBeTruthy();
    expect(items().map((el) => el.textContent)).toEqual(['Quick access', 'Human resources', 'Documents', 'Wiki', 'Administration']);
  });

  it('draws groups and Quick access as buttons that control the panel, links as anchors', async () => {
    await rail();
    const hr = screen.getByRole('button', { name: 'Human resources' });
    expect(hr.getAttribute('type')).toBe('button');
    expect(hr.getAttribute('aria-controls')).toBe('nav-panel');
    expect(hr.getAttribute('aria-expanded')).toBe('true');
    expect(screen.getByRole('button', { name: 'Administration' }).getAttribute('aria-expanded')).toBe('false');
    expect(screen.getByRole('button', { name: 'Quick access' }).getAttribute('aria-expanded')).toBe('false');
    expect(screen.getByRole('link', { name: 'Documents' }).getAttribute('href')).toBe('/docs');
  });

  it('reports the panel as closed on every button when no panel is showing', async () => {
    await rail({ panelOpen: false });
    for (const name of ['Quick access', 'Human resources', 'Administration']) expect(screen.getByRole('button', { name }).getAttribute('aria-expanded')).toBe('false');
  });

  it('draws an external module as a link that opens safely and says so', async () => {
    await rail();
    const wiki = screen.getByRole('link', { name: 'Wiki' });
    expect(wiki.getAttribute('href')).toBe('https://example.org/wiki');
    expect(wiki.getAttribute('target')).toBe('_blank');
    expect(wiki.getAttribute('rel')).toBe('noopener noreferrer');
    expect(wiki.getAttribute('title')).toBe('Opens in a new tab');
  });

  it('marks only the module of the page as current, or Quick access when the page is in no module', async () => {
    await rail({ activeCode: 'hr' });
    expect(items().filter((el) => el.getAttribute('aria-current') === 'true').map((el) => el.textContent)).toEqual(['Human resources']);
    cleanup();
    await rail({ activeCode: QUICK_CODE, selectedCode: QUICK_CODE });
    expect(items().filter((el) => el.getAttribute('aria-current') === 'true').map((el) => el.textContent)).toEqual(['Quick access']);
  });

  it('has a single tab stop: the module of the page', async () => {
    await rail({ activeCode: 'admin', selectedCode: 'admin' });
    expect(items().map((el) => el.getAttribute('tabindex'))).toEqual(['-1', '-1', '-1', '-1', '0']);
  });

  it('moves focus with the arrow keys, Home and End, and does not wrap', async () => {
    await rail();
    const list = screen.getByRole('list');
    const at = (i: number) => items()[i];
    at(1).focus();
    fireEvent.keyDown(at(1), { key: 'ArrowDown' });
    expect(document.activeElement).toBe(at(2));
    fireEvent.keyDown(at(2), { key: 'ArrowUp' });
    fireEvent.keyDown(at(1), { key: 'ArrowUp' });
    expect(document.activeElement).toBe(at(0));
    fireEvent.keyDown(at(0), { key: 'ArrowUp' });                  // first item: stays
    expect(document.activeElement).toBe(at(0));
    fireEvent.keyDown(list, { key: 'End' });
    expect(document.activeElement).toBe(at(4));
    fireEvent.keyDown(at(4), { key: 'ArrowDown' });                // last item: stays
    expect(document.activeElement).toBe(at(4));
    fireEvent.keyDown(list, { key: 'Home' });
    expect(document.activeElement).toBe(at(0));
    expect(items().filter((el) => el.getAttribute('tabindex') === '0')).toEqual([at(0)]);   // the tab stop follows focus
  });

  it('selects a module when its button is activated', async () => {
    const onSelect = await rail();
    fireEvent.click(screen.getByRole('button', { name: 'Administration' }));
    expect(onSelect).toHaveBeenCalledWith('admin');
    fireEvent.click(screen.getByRole('button', { name: 'Quick access' }));
    expect(onSelect).toHaveBeenLastCalledWith(QUICK_CODE);
  });

  it('lets Space follow a link as Enter does', async () => {
    await rail();
    const docs = screen.getByRole('link', { name: 'Documents' });
    docs.focus();
    fireEvent.keyDown(docs, { key: ' ' });
    await waitFor(() => expect(screen.getByTestId('where').textContent).toBe('/docs'));
  });

  it('offers to show the panel again only while it is collapsed', async () => {
    await rail();
    expect(screen.queryByRole('button', { name: 'Show menu panel' })).toBeNull();
    cleanup();
    await rail({ collapsed: true });
    fireEvent.click(await screen.findByRole('button', { name: 'Show menu panel' }));
    await waitFor(() => expect(api.put).toHaveBeenCalledWith('/me/navigation/preferences', { panel_collapsed: false }));
  });
});
