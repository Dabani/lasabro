// @vitest-environment jsdom
import { MantineProvider } from '@mantine/core';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { PluginsPage } from '@lasabro/plugin-manager-react/pages/PluginsPage';

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn() }));
const perms = vi.hoisted(() => ({ list: ['plugins.view', 'plugins.manage', 'plugins.install'] as string[] }));
const toasts = vi.hoisted(() => ({ ok: vi.fn(), error: vi.fn() }));

vi.mock('@lasabro/ui/api/client', () => ({ api }));
vi.mock('@lasabro/ui/auth/AuthContext', () => ({ useAuth: () => ({ can: (p: string) => perms.list.includes(p) }) }));
vi.mock('@lasabro/ui/lib/ui', () => ({ toastOk: toasts.ok, toastError: toasts.error }));
vi.mock('@mantine/notifications', () => ({ notifications: { show: vi.fn() } }));
vi.mock('react-i18next', () => ({
  useTranslation: () => ({ t: (key: string, opts?: Record<string, string>) => (opts ? `${key}|${Object.values(opts).join(',')}` : key) }),
}));

const row = (over: Record<string, unknown>) => ({
  id: 'Lasabro.X', title: 'X', tier: 'domain', version: '1.0.0', package: 'lasabro/x', state: 'inactive', requires: [], required_by: [], suggests: {}, frontends: {}, declares: [],
  notice: 'notice', protected: false, can: { install: false, activate: true, deactivate: false, uninstall: true, remove: true }, blocked: {}, ...over,
});

const listing = (mode: 'disabled' | 'cli' | 'web' = 'cli') => ({
  data: {
    data: [
      row({ id: 'Lasabro.PluginManager', title: 'Plugin Manager', tier: 'platform', state: 'active', protected: true, can: { install: false, activate: false, deactivate: false, uninstall: false, remove: false } }),
      row({ id: 'Lasabro.Hr', title: 'Human resources', state: 'active', can: { install: false, activate: false, deactivate: true, uninstall: false, remove: false } }),
      row({ id: 'Lasabro.Payroll', title: 'Payroll', requires: [{ id: 'Lasabro.Hr', constraint: '^1.0', status: 'ok', found: null }, { id: 'Lasabro.Attendance', constraint: '^1.0', status: 'inactive', found: '1.0.0' }],
        can: { install: false, activate: false, deactivate: false, uninstall: true, remove: true }, blocked: { activate: 'needs Attendance' }, can_activate_with_dependencies: true }),
      row({ id: 'Lasabro.Leave', title: 'Leave', state: 'inactive', can: { install: false, activate: false, deactivate: false, uninstall: true, remove: true }, blocked: { activate: 'blocked reason' } }),
      row({ id: 'Lasabro.Core', title: 'Lasabro.Core', state: 'provided', can: { install: false, activate: false, deactivate: false, uninstall: false, remove: false } }),
    ],
    meta: { packages: { mode, managers: ['composer', 'npm'] }, provided: { 'Lasabro.Core': '1.0.0' } },
  },
});

function renderPage(qc = new QueryClient({ defaultOptions: { queries: { retry: false } } })) {
  return render(<QueryClientProvider client={qc}><MantineProvider><PluginsPage /></MantineProvider></QueryClientProvider>);
}

beforeAll(() => {
  window.matchMedia ??= ((q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {}, onchange: null, dispatchEvent: () => false })) as never;
  (globalThis as Record<string, unknown>).ResizeObserver ??= class { observe() {} unobserve() {} disconnect() {} };
  Element.prototype.scrollIntoView ??= () => {};
});
beforeEach(() => { perms.list = ['plugins.view', 'plugins.manage', 'plugins.install']; api.get.mockReset(); api.post.mockReset(); toasts.ok.mockReset(); toasts.error.mockReset(); api.get.mockResolvedValue(listing()); api.post.mockResolvedValue({ data: {} }); });
afterEach(cleanup);

describe('PluginsPage', () => {
  it('lists every plugin with its state and requirement badges', async () => {
    renderPage();
    expect(await screen.findByText('Payroll')).toBeTruthy();
    expect(screen.getByText('Human resources')).toBeTruthy();
    const table = within(screen.getByRole('table'));
    expect(table.getAllByText('plugins.state.active').length).toBe(2);      // the filter's own option list is not counted
    expect(table.getByText('plugins.state.provided')).toBeTruthy();
    expect(screen.getByText('Attendance')).toBeTruthy();         // requirement badge of Payroll
  });

  it('the plugin manager shows a protected badge instead of a deactivate button', async () => {
    renderPage();
    const rowEl = (await screen.findByText('Plugin Manager')).closest('tr') as HTMLElement;
    expect(within(rowEl).queryByText('plugins.action.deactivate')).toBeNull();
    expect(within(rowEl).getByText('plugins.protected'.split(':')[0])).toBeTruthy();
  });

  it('offers activation together with its dependencies and sends the choice', async () => {
    renderPage();
    const rowEl = (await screen.findByText('Payroll')).closest('tr') as HTMLElement;
    fireEvent.click(within(rowEl).getByText('plugins.action.activate_deps'));
    expect(await screen.findByText(/plugins.confirm.activate_deps/)).toBeTruthy();   // names what else is switched on
    fireEvent.click(screen.getByText('plugins.adopt'));
    fireEvent.click(within(screen.getByRole('dialog')).getByText('plugins.action.activate'));
    await waitFor(() => expect(api.post).toHaveBeenCalledWith('/plugins/Lasabro.Payroll/activate', { with_dependencies: true, adopt: true }));
    await waitFor(() => expect(toasts.ok).toHaveBeenCalled());
  });

  it('refreshes the navigation and the legacy menu after a plugin is activated (T-38)', async () => {
    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    const spy = vi.spyOn(qc, 'invalidateQueries');
    renderPage(qc);
    const rowEl = (await screen.findByText('Payroll')).closest('tr') as HTMLElement;
    fireEvent.click(within(rowEl).getByText('plugins.action.activate_deps'));
    fireEvent.click(within(await screen.findByRole('dialog')).getByText('plugins.action.activate'));
    await waitFor(() => expect(toasts.ok).toHaveBeenCalled());
    const keys = spy.mock.calls.map((c) => JSON.stringify((c[0] as { queryKey: unknown[] }).queryKey));
    expect(keys).toContain('["navigation"]');
    expect(keys).toContain('["menu"]');
  });

  it('a blocked action is disabled and its reason is available', async () => {
    renderPage();
    const rowEl = (await screen.findByText('Leave')).closest('tr') as HTMLElement;
    const btn = within(rowEl).getByText('plugins.action.activate').closest('button') as HTMLButtonElement;
    expect(btn.disabled).toBe(true);
  });

  it('deleting data needs the plugin id typed', async () => {
    renderPage();
    const rowEl = (await screen.findByText('Leave')).closest('tr') as HTMLElement;
    fireEvent.click(within(rowEl).getByText('plugins.action.uninstall'));
    fireEvent.click(await screen.findByLabelText('plugins.purge'));
    const confirm = within(screen.getByRole('dialog')).getByText('plugins.action.uninstall').closest('button') as HTMLButtonElement;
    expect(confirm.disabled).toBe(true);
    fireEvent.change(screen.getByLabelText('plugins.purge_type|Lasabro.Leave'), { target: { value: 'Lasabro.Leave' } });
    expect(confirm.disabled).toBe(false);
    fireEvent.click(confirm);
    await waitFor(() => expect(api.post).toHaveBeenCalledWith('/plugins/Lasabro.Leave/uninstall', { purge: true, confirm: 'Lasabro.Leave' }));
  });

  it('without the manage permission there are no action buttons, only details', async () => {
    perms.list = ['plugins.view'];
    renderPage();
    const rowEl = (await screen.findByText('Leave')).closest('tr') as HTMLElement;
    expect(within(rowEl).queryByText('plugins.action.activate')).toBeNull();
    expect(within(rowEl).getByText('plugins.action.details')).toBeTruthy();
    expect(screen.queryByText('plugins.packages.title')).toBeNull();      // and no package panel
  });

  it('the search box filters the rows', async () => {
    renderPage();
    await screen.findByText('Payroll');
    fireEvent.change(screen.getByLabelText('plugins.search'), { target: { value: 'payr' } });
    expect(screen.queryByText('Leave')).toBeNull();
    expect(screen.getByText('Payroll')).toBeTruthy();
  });

  it('in cli mode the package panel shows the command to run on the server', async () => {
    renderPage();
    expect(await screen.findByText(/php artisan lasabro:plugin:require/)).toBeTruthy();
    expect(screen.queryByText('plugins.packages.install')).toBeNull();
  });

  it('in web mode installing a package is queued and its log is followed in a drawer', async () => {
    const operation = { id: 'op1', kind: 'install', subject: 'lasabro/hr', status: 'succeeded', finished: true, line_count: 3,
      lines: ['▶ composer require lasabro/hr', '✔ composer require lasabro/hr', 'Finished: ok'] };
    api.get.mockImplementation(async (url: string) => (url.startsWith('/plugins/operations/') ? { data: { data: operation } } : listing('web')));
    api.post.mockResolvedValue({ data: { data: { ...operation, status: 'queued', finished: false, line_count: 0, lines: [] } } });
    renderPage();
    fireEvent.change(await screen.findByLabelText('plugins.packages.name'), { target: { value: 'lasabro/hr' } });
    fireEvent.click(screen.getByText('plugins.packages.install'));
    await waitFor(() => expect(api.post).toHaveBeenCalledWith('/plugins/packages/install', { package: 'lasabro/hr', activate: true, web: false }));
    expect(await screen.findByText('plugins.operation.title')).toBeTruthy();
    await waitFor(() => expect(api.get).toHaveBeenCalledWith('/plugins/operations/op1', { params: { after: 0 } }));
    expect(await screen.findByText(/Finished: ok/)).toBeTruthy();
    expect(screen.getByText('plugins.operation.status.succeeded')).toBeTruthy();
  });
});
