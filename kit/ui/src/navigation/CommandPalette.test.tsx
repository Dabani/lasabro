// @vitest-environment jsdom
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const api = vi.hoisted(() => ({ get: vi.fn(), put: vi.fn(), post: vi.fn(), delete: vi.fn() }));
vi.mock('../api/client', () => ({ api }));
vi.mock('../auth/AuthContext', () => ({ useAuth: () => ({ me: { id: 'user-1', organization: { id: 'org-1' } } }) }));
vi.mock('@mantine/notifications', () => ({ notifications: { show: vi.fn() } }));
vi.mock('react-i18next', async () => (await import('./test-i18n')).i18nMock);

import { CommandPalette } from './CommandPalette';
import { installDomMocks, makePayload, renderWithNavigation } from './test-helpers';
import type { NavigationPayload } from '@lasabro/kit';

beforeAll(installDomMocks);
let open: { mockRestore: () => void } & ReturnType<typeof vi.fn>;
beforeEach(() => { Object.values(api).forEach((m) => m.mockReset()); open = vi.spyOn(window, 'open').mockImplementation(() => null) as unknown as typeof open; });
afterEach(() => { cleanup(); open.mockRestore(); });

const mount = async (over: { opened?: boolean; payload?: NavigationPayload } = {}) => {
  const onOpen = vi.fn();
  const onClose = vi.fn();
  renderWithNavigation(<CommandPalette opened={over.opened ?? true} onOpen={onOpen} onClose={onClose} />, { api, payload: over.payload });
  if (over.opened !== false) await screen.findByRole('combobox');
  return { onOpen, onClose };
};
const input = () => screen.getByRole('combobox') as HTMLInputElement;
const type = (text: string) => fireEvent.change(input(), { target: { value: text } });
const names = () => screen.queryAllByRole('option').map((o) => within(o).getAllByText(/./)[0].textContent);
const selected = () => screen.getAllByRole('option').findIndex((o) => o.getAttribute('aria-selected') === 'true');

describe('CommandPalette: opening (T-37)', () => {
  it('opens with Ctrl+K from anywhere, including inside a text field', async () => {
    const { onOpen } = await mount({ opened: false });
    fireEvent.keyDown(document.body, { key: 'k', ctrlKey: true });
    expect(onOpen).toHaveBeenCalledTimes(1);
    const field = document.createElement('input');
    document.body.appendChild(field);
    fireEvent.keyDown(field, { key: 'k', ctrlKey: true });
    expect(onOpen).toHaveBeenCalledTimes(2);
    field.remove();
  });

  it('opens with Cmd+K as well', async () => {
    const { onOpen } = await mount({ opened: false });
    fireEvent.keyDown(document.body, { key: 'k', metaKey: true });
    expect(onOpen).toHaveBeenCalledTimes(1);   // "mod" is Ctrl or Cmd, whichever the platform uses
  });

  it('leaves the shortcut to a rich-text editor (contenteditable)', async () => {
    const { onOpen } = await mount({ opened: false });
    const editor = document.createElement('div');
    editor.setAttribute('contenteditable', 'true');
    Object.defineProperty(editor, 'isContentEditable', { value: true });   // jsdom does not compute it
    document.body.appendChild(editor);
    fireEvent.keyDown(editor, { key: 'k', ctrlKey: true });
    expect(onOpen).not.toHaveBeenCalled();
    editor.remove();
  });

  it('renders nothing while closed', async () => {
    await mount({ opened: false });
    expect(screen.queryByRole('combobox')).toBeNull();
  });
});

describe('CommandPalette: roles and states (T-37)', () => {
  it('is a named dialog with a combobox that controls a listbox of options', async () => {
    await mount();
    expect(screen.getByRole('dialog', { name: 'Search pages' })).toBeTruthy();
    const box = input();
    expect(box.getAttribute('placeholder')).toBe('Search pages and settings…');
    type('emp');
    const list = await screen.findByRole('listbox');
    expect(box.getAttribute('aria-controls')).toBe(list.id);
    expect(box.getAttribute('aria-expanded')).toBe('true');
    const options = screen.getAllByRole('option');
    expect(options[0].getAttribute('aria-selected')).toBe('true');
    expect(box.getAttribute('aria-activedescendant')).toBe(options[0].id);
    expect(new Set(options.map((o) => o.id)).size).toBe(options.length);   // stable, distinct ids
  });

  it('announces the number of results politely', async () => {
    await mount();
    type('emp');
    await screen.findAllByRole('option');
    const live = document.querySelector('[aria-live="polite"]')!;
    expect(live.textContent).toBe('1 results');
  });

  it('shows favorites then recent pages for an empty query', async () => {
    await mount({ payload: makePayload({ favorites: ['docs'], recents: ['hr.leave', 'docs'] }) });
    const groups = await screen.findAllByRole('group');
    expect(groups.map((g) => g.getAttribute('aria-label'))).toEqual(['Favorites', 'Recent pages']);
    expect(names()).toEqual(['Documents', 'Leave']);   // a pinned page is not repeated under Recent
  });

  it('shows the hint when there is nothing pinned or recent', async () => {
    await mount();
    expect(await screen.findByText('Press Ctrl K to search every page.')).toBeTruthy();
    expect(screen.queryAllByRole('option')).toHaveLength(0);
    expect(input().getAttribute('aria-expanded')).toBe('false');
  });

  it('says when nothing matches', async () => {
    await mount();
    type('zzz');
    expect(await screen.findByText('No page matches “zzz”.')).toBeTruthy();
  });

  it('shows the trail, a star for pinned pages and a mark for external ones', async () => {
    await mount({ payload: makePayload({ favorites: ['hr.employees'] }) });
    type('e');
    const options = await screen.findAllByRole('option');
    const employees = options.find((o) => o.textContent?.startsWith('Employees'))!;
    expect(employees.textContent).toContain('Human resources › People');
    expect(employees.querySelector('svg.tabler-icon-star-filled')).not.toBeNull();
    type('wiki');
    const wiki = (await screen.findAllByRole('option'))[0];
    expect(wiki.querySelector('svg.tabler-icon-external-link')).not.toBeNull();
  });

  it('can only find what the user\'s own tree holds', async () => {
    await mount();
    type('secret');
    expect(await screen.findByText('No page matches “secret”.')).toBeTruthy();
  });

  it('finds by words without accents or capitals', async () => {
    const payload = makePayload();
    payload.items[1].label = 'Résumés des Équipes';
    payload.items[1].labels = null;
    await mount({ payload });
    type('equipes resumes');
    await waitFor(() => expect(names()).toEqual(['Résumés des Équipes']));   // the tree may still be loading
  });
});

describe('CommandPalette: keys (T-37)', () => {
  it('moves with the arrows and wraps at both ends', async () => {
    await mount();
    type('s');   // several pages contain an s
    const count = (await screen.findAllByRole('option')).length;
    expect(count).toBeGreaterThan(2);
    expect(selected()).toBe(0);
    fireEvent.keyDown(input(), { key: 'ArrowUp' });
    expect(selected()).toBe(count - 1);
    fireEvent.keyDown(input(), { key: 'ArrowDown' });
    expect(selected()).toBe(0);
    fireEvent.keyDown(input(), { key: 'ArrowDown' });
    expect(selected()).toBe(1);
  });

  it('jumps with Home and End', async () => {
    await mount();
    type('s');
    const count = (await screen.findAllByRole('option')).length;
    fireEvent.keyDown(input(), { key: 'End' });
    expect(selected()).toBe(count - 1);
    fireEvent.keyDown(input(), { key: 'Home' });
    expect(selected()).toBe(0);
  });

  it('goes back to the first result when the text changes', async () => {
    await mount();
    type('s');
    await screen.findAllByRole('option');
    fireEvent.keyDown(input(), { key: 'ArrowDown' });
    type('se');
    expect(selected()).toBe(0);
  });

  it('opens the chosen page with Enter, closes, and does not open a window', async () => {
    const { onClose } = await mount();
    type('leave');
    await screen.findAllByRole('option');
    fireEvent.keyDown(input(), { key: 'Enter' });
    await waitFor(() => expect(screen.getByTestId('where').textContent).toBe('/hr/leave'));
    expect(onClose).toHaveBeenCalled();
    expect(open).not.toHaveBeenCalled();
  });

  it('opens an external page in a new tab that cannot reach back', async () => {
    const { onClose } = await mount();
    type('wiki');
    await screen.findAllByRole('option');
    fireEvent.keyDown(input(), { key: 'Enter' });
    expect(open).toHaveBeenCalledWith('https://example.org/wiki', '_blank', 'noopener,noreferrer');
    expect(onClose).toHaveBeenCalled();
    expect(screen.getByTestId('where').textContent).toBe('/hr/employees');
  });

  it('opens a page in a new tab with Ctrl+Enter or Cmd+Enter, without leaving this one', async () => {
    await mount();
    type('leave');
    await screen.findAllByRole('option');
    fireEvent.keyDown(input(), { key: 'Enter', ctrlKey: true });
    expect(open).toHaveBeenLastCalledWith(`${window.location.origin}/hr/leave`, '_blank', 'noopener');
    fireEvent.keyDown(input(), { key: 'Enter', metaKey: true });
    expect(open).toHaveBeenCalledTimes(2);
    expect(screen.getByTestId('where').textContent).toBe('/hr/employees');
  });

  it('does nothing on Enter when there is no result', async () => {
    const { onClose } = await mount();
    type('zzz');
    fireEvent.keyDown(input(), { key: 'Enter' });
    expect(onClose).not.toHaveBeenCalled();
  });

  it('opens a page that is clicked', async () => {
    const { onClose } = await mount();
    type('users');
    fireEvent.click((await screen.findAllByRole('option'))[0]);
    await waitFor(() => expect(screen.getByTestId('where').textContent).toBe('/admin/users'));
    expect(onClose).toHaveBeenCalled();
  });

  it('closes with Escape', async () => {
    const { onClose } = await mount();
    fireEvent.keyDown(input(), { key: 'Escape' });
    await waitFor(() => expect(onClose).toHaveBeenCalled());
  });

  it('records the visit of a page opened with Enter', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    try {
      await mount();
      type('leave');
      await screen.findAllByRole('option');
      fireEvent.keyDown(input(), { key: 'Enter' });
      await vi.advanceTimersByTimeAsync(1200);
      expect(api.post).toHaveBeenCalledWith('/me/navigation/recents', { code: 'hr.leave' });
    } finally { vi.useRealTimers(); }
  });

  it('shows the key hint in the footer', async () => {
    await mount();
    expect(screen.getByText('Enter to open · Ctrl Enter for a new tab · Esc to close')).toBeTruthy();
  });
});
