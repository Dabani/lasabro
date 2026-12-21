// @vitest-environment jsdom
import { MantineProvider } from '@mantine/core';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { apiTree, sampleSpec } from '../navigation-studio/fixtures';

const mocks = vi.hoisted(() => ({
  api: { get: vi.fn(), put: vi.fn(), post: vi.fn(), patch: vi.fn(), delete: vi.fn() },
  can: vi.fn(() => true),
  toastOk: vi.fn(), toastError: vi.fn(), invalidateNavigation: vi.fn(),
}));
vi.mock('@lasabro/ui/api/client', async () => ({ ...(await vi.importActual<object>('@lasabro/ui/api/client')), api: mocks.api }));
vi.mock('@lasabro/ui/auth/AuthContext', () => ({ useAuth: () => ({ can: mocks.can }) }));
vi.mock('@lasabro/ui/lib/ui', () => ({ toastOk: mocks.toastOk, toastError: mocks.toastError }));
vi.mock('@lasabro/ui/navigation', () => ({ invalidateNavigation: mocks.invalidateNavigation }));
vi.mock('@lasabro/kit-react', () => ({ useKit: () => ({ resolved: { routes: [{ path: '/hr/employees' }, { path: '/docs' }] } }) }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (k: string, o?: { defaultValue?: string }) => o?.defaultValue ?? k, i18n: { language: 'en' } }) }));

import { NavigationStudioPage } from './NavigationStudioPage';

const profile = (over: Record<string, unknown> = {}) => ({ id: 'p1', code: 'sales', name: 'Sales', description: null, base_profile_id: null, version: 3, is_default: false, role_ids: [], override_count: 0, ...over });
const roles = [{ id: 'r1', code: 'admin', name: 'Admin', level: 100 }, { id: 'r2', code: 'staff', name: 'Staff', level: 10 }];
let treeVersion = 3;

const serve = (over: { profiles?: unknown[]; tree?: () => unknown } = {}) => {
  mocks.api.get.mockImplementation(async (url: string) => {
    if (url === '/navigation/profiles') return { data: { data: over.profiles ?? [profile({ is_default: true })] } };
    if (/\/navigation\/profiles\/[^/]+\/tree$/.test(url)) return { data: over.tree ? over.tree() : { data: apiTree(sampleSpec()), profile: { id: 'p1', code: 'sales', name: 'Sales', description: null, base_profile_id: null, version: treeVersion } } };
    if (url === '/roles') return { data: { data: roles } };
    if (url === '/permissions') return { data: { data: [] } };
    if (/\/preview$/.test(url)) return { data: { data: { items: [{ id: 'docs', code: 'docs', label: 'Documents', label_key: null, labels: null, icon: null, route: '/docs', external_url: null, is_custom: false, children: [] }] } } };
    throw new Error(`unexpected GET ${url}`);
  });
};

beforeAll(() => {
  window.matchMedia ??= ((q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {}, onchange: null, dispatchEvent: () => false })) as never;
  (globalThis as Record<string, unknown>).ResizeObserver ??= class { observe() {} unobserve() {} disconnect() {} };
  Element.prototype.scrollIntoView ??= () => {};
});
beforeEach(() => { Object.values(mocks.api).forEach((m) => m.mockReset()); [mocks.toastOk, mocks.toastError, mocks.invalidateNavigation].forEach((m) => m.mockReset()); mocks.can.mockImplementation(() => true); treeVersion = 3; serve(); });
afterEach(cleanup);

const mount = async () => {
  const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  const view = render(<QueryClientProvider client={qc}><MantineProvider env="test"><NavigationStudioPage /></MantineProvider></QueryClientProvider>);
  await screen.findByRole('tree');
  return { ...view, qc };
};
const row = (name: string) => screen.getByRole('treeitem', { name });
const key = (name: string, k: string, alt = false) => { row(name).focus(); fireEvent.keyDown(row(name), { key: k, altKey: alt }); };
const names = () => screen.getAllByRole('treeitem').map((r) => r.getAttribute('aria-label'));
const profileSelect = () => screen.getAllByLabelText('navstudio.profile')[0];
const saveButton = () => screen.getByRole('button', { name: 'navstudio.save' }) as HTMLButtonElement;

describe('NavigationStudioPage: reading (T-41)', () => {
  it('opens on the default profile and shows the tree with levels, sizes and expanded groups', async () => {
    await mount();
    expect(names()).toEqual(['hr', 'people', 'reports', 'docs', 'admin', 'users', 'roles', 'empty']);   // level 1 groups are open, people is not
    expect(row('hr').getAttribute('aria-level')).toBe('1');
    expect(row('people').getAttribute('aria-level')).toBe('2');
    expect(row('hr').getAttribute('aria-expanded')).toBe('true');
    expect(row('people').getAttribute('aria-expanded')).toBe('false');
    expect(row('docs').getAttribute('aria-expanded')).toBeNull();
    expect(row('reports').getAttribute('aria-posinset')).toBe('2');
    expect(row('reports').getAttribute('aria-setsize')).toBe('2');
    expect(screen.getByRole('tree')).toBeTruthy();
    expect(mocks.api.get).toHaveBeenCalledWith('/navigation/profiles/p1/tree');
  });

  it('has one tab stop in the tree, and shows the details of the focused row', async () => {
    await mount();
    expect(screen.getAllByRole('treeitem').filter((r) => r.getAttribute('tabindex') === '0')).toHaveLength(1);
    row('docs').focus();
    expect(await screen.findByRole('form', { name: 'docs' })).toBeTruthy();
    expect(screen.getByText('/docs')).toBeTruthy();
  });

  it('moves between rows with the arrow keys, Home and End, and opens and closes groups', async () => {
    await mount();
    key('hr', 'ArrowDown');
    expect(document.activeElement).toBe(row('people'));
    key('people', 'ArrowRight');                                   // closed group: opens
    expect(row('people').getAttribute('aria-expanded')).toBe('true');
    key('people', 'ArrowRight');                                   // open group: first child
    expect(document.activeElement).toBe(row('emp'));
    key('emp', 'ArrowLeft');                                       // a link: its parent
    expect(document.activeElement).toBe(row('people'));
    key('people', 'ArrowLeft');                                    // open group: closes
    expect(row('people').getAttribute('aria-expanded')).toBe('false');
    key('people', 'End');
    expect(document.activeElement).toBe(row('empty'));
    key('empty', 'Home');
    expect(document.activeElement).toBe(row('hr'));
    key('hr', 'ArrowUp');
    expect(document.activeElement).toBe(row('hr'));
  });

  it('sends Enter to the details form', async () => {
    await mount();
    key('docs', 'Enter');
    await waitFor(() => expect(document.activeElement?.closest('[role="form"]')).not.toBeNull());
  });
});

describe('NavigationStudioPage: editing and saving (T-41)', () => {
  it('moves with Alt+arrows, shows Unsaved changes, and saves exactly the changed rows with the loaded version', async () => {
    await mount();
    expect(saveButton().disabled).toBe(true);
    key('hr', 'ArrowDown', true);
    expect(names().slice(0, 4)).toEqual(['docs', 'hr', 'people', 'reports']);
    expect(document.activeElement).toBe(row('hr'));              // the focus follows the node
    expect(screen.getByText('navstudio.unsaved')).toBeTruthy();
    expect(saveButton().disabled).toBe(false);
    fireEvent.click(saveButton());
    await waitFor(() => expect(mocks.api.put).toHaveBeenCalledTimes(1));
    expect(mocks.api.put).toHaveBeenCalledWith('/navigation/profiles/p1/items', {
      version: 3,
      items: [{ item_id: 'docs', hidden: false, sort_order: 10 }, { item_id: 'hr', hidden: false, sort_order: 20 }],
    });
  });

  it('after a save: toast, tree loaded again, runtime caches refreshed', async () => {
    mocks.api.put.mockResolvedValue({ data: { data: { version: 4 } } });
    await mount();
    key('hr', 'ArrowDown', true);
    treeVersion = 4;
    fireEvent.click(saveButton());
    await waitFor(() => expect(mocks.toastOk).toHaveBeenCalledWith('navstudio.saved'));
    expect(mocks.invalidateNavigation).toHaveBeenCalled();
    await waitFor(() => expect(screen.queryByText('navstudio.unsaved')).toBeNull());
    expect(mocks.api.get.mock.calls.filter((c) => /tree$/.test(String(c[0]))).length).toBe(2);
  });

  it('hides an item with the eye button and sends hidden: true for that item only', async () => {
    await mount();
    fireEvent.click(within(row('docs')).getByRole('button', { name: 'navstudio.visible: docs' }));
    expect(within(row('docs')).getByText('navstudio.badge_hidden')).toBeTruthy();
    fireEvent.click(saveButton());
    await waitFor(() => expect(mocks.api.put).toHaveBeenCalled());
    expect(mocks.api.put.mock.calls[0][1]).toEqual({ version: 3, items: [{ item_id: 'docs', hidden: true }] });
  });

  it('renames in the details form and sends the labels of that item', async () => {
    await mount();
    row('docs').focus();
    const form = await screen.findByRole('form', { name: 'docs' });
    fireEvent.change(within(form).getByLabelText('FR'), { target: { value: ' Documents ' } });
    fireEvent.click(saveButton());
    await waitFor(() => expect(mocks.api.put).toHaveBeenCalled());
    expect(mocks.api.put.mock.calls[0][1]).toEqual({ version: 3, items: [{ item_id: 'docs', hidden: false, labels: { fr: 'Documents' } }] });
  });

  it('indents and outdents with Alt+Right and Alt+Left', async () => {
    await mount();
    key('reports', 'ArrowRight', true);                           // into people (a group above it)
    expect(row('people').getAttribute('aria-expanded')).toBe('true');
    expect(row('reports').getAttribute('aria-level')).toBe('3');
    key('reports', 'ArrowLeft', true);
    expect(row('reports').getAttribute('aria-level')).toBe('2');
  });

  it('refuses an impossible move silently on the tree and says so to screen readers', async () => {
    await mount();
    key('admin', 'ArrowRight', true);                             // docs above it is a link
    expect(names()).toEqual(['hr', 'people', 'reports', 'docs', 'admin', 'users', 'roles', 'empty']);
    expect(screen.queryByText('navstudio.unsaved')).toBeNull();
    await waitFor(() => expect(screen.getAllByRole('status').map((el) => el.textContent)).toContain('navstudio.invalid_move'));   // dnd-kit has a live region of its own too
  });

  it('puts an item back with Reset to default', async () => {
    await mount();
    key('hr', 'ArrowDown', true);
    fireEvent.click(within(row('docs')).getByRole('button', { name: 'navstudio.actions' }));
    fireEvent.click(await screen.findByRole('menuitem', { name: 'navstudio.reset' }));
    await waitFor(() => expect(screen.queryByText('navstudio.unsaved')).toBeNull());
  });
});

describe('NavigationStudioPage: unsaved changes (T-41)', () => {
  it('asks before switching profile and keeps everything when the person says no', async () => {
    await mount();
    key('hr', 'ArrowDown', true);
    fireEvent.click(profileSelect());
    fireEvent.click(await screen.findByRole('option', { name: 'navstudio.system' }));
    const dialog = await screen.findByRole('dialog', { name: 'navstudio.unsaved' });
    expect(within(dialog).getByText('navstudio.discard_confirm')).toBeTruthy();
    fireEvent.click(within(dialog).getByRole('button', { name: 'common.cancel' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
    expect(screen.getByText('navstudio.unsaved')).toBeTruthy();
    expect(names()[0]).toBe('docs');
  });

  it('switches profile, losing the changes, once the person agrees', async () => {
    await mount();
    key('hr', 'ArrowDown', true);
    fireEvent.click(profileSelect());
    fireEvent.click(await screen.findByRole('option', { name: 'navstudio.system' }));
    fireEvent.click(within(await screen.findByRole('dialog', { name: 'navstudio.unsaved' })).getByRole('button', { name: 'navstudio.discard' }));
    await waitFor(() => expect(mocks.api.get).toHaveBeenCalledWith('/navigation/profiles/system/tree'));
    await waitFor(() => expect(screen.queryByText('navstudio.unsaved')).toBeNull());
  });

  it('asks before Discard throws changes away, and restores the loaded tree when confirmed', async () => {
    await mount();
    key('hr', 'ArrowDown', true);
    fireEvent.click(screen.getByRole('button', { name: 'navstudio.discard' }));
    fireEvent.click(within(await screen.findByRole('dialog', { name: 'navstudio.unsaved' })).getByRole('button', { name: 'navstudio.discard' }));
    await waitFor(() => expect(names()[0]).toBe('hr'));
    expect(screen.queryByText('navstudio.unsaved')).toBeNull();
  });

  it('warns on leaving the page only while there are unsaved changes', async () => {
    const add = vi.spyOn(window, 'addEventListener');
    const remove = vi.spyOn(window, 'removeEventListener');
    await mount();
    const warns = () => add.mock.calls.filter((c) => c[0] === 'beforeunload').length;
    expect(warns()).toBe(0);
    key('hr', 'ArrowDown', true);
    await waitFor(() => expect(warns()).toBe(1));
    const event = new Event('beforeunload', { cancelable: true });
    window.dispatchEvent(event);
    expect(event.defaultPrevented).toBe(true);
    fireEvent.click(screen.getByRole('button', { name: 'navstudio.discard' }));
    fireEvent.click(within(await screen.findByRole('dialog')).getByRole('button', { name: 'navstudio.discard' }));
    await waitFor(() => expect(remove.mock.calls.some((c) => c[0] === 'beforeunload')).toBe(true));
    add.mockRestore(); remove.mockRestore();
  });
});

describe('NavigationStudioPage: conflicts (T-41)', () => {
  const conflict = () => Object.assign(new Error('409'), { response: { status: 409, data: { error: { code: 'navigation.version_conflict', message: 'x', current_version: 4 } } } });

  it('offers Reload or Keep editing, and keeps the edits on Keep editing', async () => {
    mocks.api.put.mockRejectedValue(conflict());
    await mount();
    key('hr', 'ArrowDown', true);
    fireEvent.click(saveButton());
    const dialog = await screen.findByRole('dialog', { name: 'navstudio.conflict_title' });
    fireEvent.click(within(dialog).getByRole('button', { name: 'navstudio.conflict_keep' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
    expect(screen.getByText('navstudio.unsaved')).toBeTruthy();
    expect(names()[0]).toBe('docs');
    expect(mocks.toastError).not.toHaveBeenCalled();
  });

  it('reloads the saved tree and drops the edits on Reload', async () => {
    mocks.api.put.mockRejectedValue(conflict());
    await mount();
    key('hr', 'ArrowDown', true);
    fireEvent.click(saveButton());
    treeVersion = 4;
    fireEvent.click(within(await screen.findByRole('dialog', { name: 'navstudio.conflict_title' })).getByRole('button', { name: 'navstudio.conflict_reload' }));
    await waitFor(() => expect(screen.queryByText('navstudio.unsaved')).toBeNull());
    expect(names()[0]).toBe('hr');
    expect(mocks.api.get.mock.calls.filter((c) => /tree$/.test(String(c[0]))).length).toBe(2);
  });

  it('shows other save errors as a message, not as the conflict dialog', async () => {
    mocks.api.put.mockRejectedValue(Object.assign(new Error('422'), { response: { status: 422, data: { error: { code: 'navigation.invalid_structure', message: 'bad' } } } }));
    await mount();
    key('hr', 'ArrowDown', true);
    fireEvent.click(saveButton());
    await waitFor(() => expect(mocks.toastError).toHaveBeenCalled());
    expect(screen.queryByRole('dialog')).toBeNull();
  });
});

describe('NavigationStudioPage: read-only modes (T-41)', () => {
  it('without navigation.manage: a banner, no way to change, no drag handles', async () => {
    mocks.can.mockImplementation(((code: string) => code !== 'navigation.manage') as never);
    await mount();
    expect(screen.getByText('navstudio.readonly')).toBeTruthy();
    for (const name of ['navstudio.save', 'navstudio.discard', 'navstudio.new_profile', 'navstudio.duplicate', 'navstudio.add']) expect(screen.queryByRole('button', { name }), name).toBeNull();
    expect(screen.queryByRole('button', { name: /navstudio.drag/ })).toBeNull();
    expect((within(row('docs')).getByRole('button', { name: 'navstudio.visible: docs' }) as HTMLButtonElement).disabled).toBe(true);
    key('hr', 'ArrowDown', true);
    expect(names()[0]).toBe('hr');                                // Alt+arrows do nothing
    row('docs').focus();
    expect((await screen.findByLabelText('FR') as HTMLInputElement).disabled).toBe(true);
  });

  it('the system navigation can be looked at but not changed, even by a manager', async () => {
    serve({ profiles: [profile()] });
    await mount();
    fireEvent.click(profileSelect());
    fireEvent.click(await screen.findByRole('option', { name: 'navstudio.system' }));
    expect(await screen.findByText('navstudio.system_readonly')).toBeTruthy();
    await waitFor(() => expect(mocks.api.get).toHaveBeenCalledWith('/navigation/profiles/system/tree'));
    expect(screen.queryByRole('button', { name: 'navstudio.save' })).toBeNull();
    expect((screen.getByRole('button', { name: 'navstudio.edit_details' }) as HTMLButtonElement).disabled).toBe(true);
    expect((screen.getByRole('button', { name: 'navstudio.delete_profile' }) as HTMLButtonElement).disabled).toBe(true);
  });
});

describe('NavigationStudioPage: preview (T-41)', () => {
  it('is disabled while there are unsaved changes, with the reason available', async () => {
    await mount();
    const preview = screen.getByRole('button', { name: 'navstudio.preview' }) as HTMLButtonElement;
    expect(preview.disabled).toBe(false);
    key('hr', 'ArrowDown', true);
    expect((screen.getByRole('button', { name: 'navstudio.preview' }) as HTMLButtonElement).disabled).toBe(true);
    fireEvent.mouseEnter(screen.getByRole('button', { name: 'navstudio.preview' }).parentElement!);
    expect(await screen.findByText('navstudio.preview_requires_save')).toBeTruthy();
  });

  it('shows what a role sees from the saved profile, asking the server with that role', async () => {
    await mount();
    fireEvent.click(screen.getByRole('button', { name: 'navstudio.preview' }));
    const drawer = await screen.findByRole('dialog', { name: 'navstudio.preview' });
    expect(await within(drawer).findByText('Documents')).toBeTruthy();
    expect(mocks.api.get).toHaveBeenCalledWith('/navigation/profiles/p1/preview', { params: { role_id: 'r1' } });
    expect(within(drawer).getByText('navstudio.preview_note')).toBeTruthy();
  });
});
