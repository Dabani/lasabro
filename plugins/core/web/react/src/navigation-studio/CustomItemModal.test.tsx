// @vitest-environment jsdom
import { MantineProvider } from '@mantine/core';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { ICON_NAMES } from '@lasabro/ui/lib/icons';
import { apiTree, sampleSpec } from './fixtures';
import { fromApi } from './treeOps';

const mocks = vi.hoisted(() => ({ api: { post: vi.fn() }, toastOk: vi.fn(), toastError: vi.fn() }));
vi.mock('@lasabro/ui/api/client', async () => ({ ...(await vi.importActual<object>('@lasabro/ui/api/client')), api: mocks.api }));
vi.mock('@lasabro/ui/lib/ui', () => ({ toastOk: mocks.toastOk, toastError: mocks.toastError }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (k: string, o?: { defaultValue?: string }) => o?.defaultValue ?? k, i18n: { language: 'en' } }) }));

import { CustomItemModal, type CustomKind } from './CustomItemModal';

beforeAll(() => {
  window.matchMedia ??= ((q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {}, onchange: null, dispatchEvent: () => false })) as never;
  (globalThis as Record<string, unknown>).ResizeObserver ??= class { observe() {} unobserve() {} disconnect() {} };
  Element.prototype.scrollIntoView ??= () => {};
});
beforeEach(() => { mocks.api.post.mockReset(); mocks.api.post.mockResolvedValue({ data: {} }); mocks.toastOk.mockReset(); mocks.toastError.mockReset(); });
afterEach(cleanup);

const icon = (kind: CustomKind) => { const want = kind === 'group' ? 'IconFolder' : 'IconLink'; return ICON_NAMES.includes(want) ? want : ICON_NAMES[0]; };
const tree = fromApi(apiTree(sampleSpec()));
const open = (kind: CustomKind) => {
  const onClose = vi.fn(); const onCreated = vi.fn();
  render(
    <QueryClientProvider client={new QueryClient()}><MantineProvider env="test">
      <CustomItemModal opened kind={kind} tree={tree} permissions={[]} knownRoutes={['/hr/employees', '/cases/:id']} nodeName={(n) => n.id} onClose={onClose} onCreated={onCreated} />
    </MantineProvider></QueryClientProvider>,
  );
  return { onClose, onCreated };
};
const field = (name: string) => screen.getByLabelText(new RegExp(`^${name}`)) as HTMLInputElement;
const type = (name: string, value: string) => fireEvent.change(field(name), { target: { value } });
const submit = () => screen.getByRole('button', { name: 'common.save' }) as HTMLButtonElement;

describe('CustomItemModal (T-42)', () => {
  it('has a title and fields of its own for each kind', () => {
    open('group');
    expect(screen.getByRole('dialog', { name: 'navstudio.add_group' })).toBeTruthy();
    expect(screen.queryByLabelText(/navstudio.route/)).toBeNull();
    expect(screen.queryByLabelText(/navstudio.external_url/)).toBeNull();
    cleanup();
    open('route');
    expect(screen.getByRole('dialog', { name: 'navstudio.add_page' })).toBeTruthy();
    expect(field('navstudio.route')).toBeTruthy();
    cleanup();
    open('external');
    expect(screen.getByRole('dialog', { name: 'navstudio.add_external' })).toBeTruthy();
    expect(field('navstudio.external_url')).toBeTruthy();
    expect(screen.getByLabelText('navstudio.trust_destination')).toBeTruthy();
  });

  it('creates a group with the exact body and then reloads and closes', async () => {
    const { onClose, onCreated } = open('group');
    expect(submit().disabled).toBe(true);                        // a label is required
    type('navstudio.default_label', '  Partners ');
    expect(submit().disabled).toBe(false);
    fireEvent.click(submit());
    await waitFor(() => expect(mocks.api.post).toHaveBeenCalledTimes(1));
    expect(mocks.api.post).toHaveBeenCalledWith('/navigation/custom-items', { label: 'Partners', icon: icon('group'), kind: 'group', permission_code: null, parent_id: null });
    await waitFor(() => expect(onCreated).toHaveBeenCalled());
    expect(onClose).toHaveBeenCalled();
    expect(mocks.toastOk).toHaveBeenCalled();
  });

  it('sends the labels of the languages that were filled in, trimmed', async () => {
    open('group');
    type('navstudio.default_label', 'Partners');
    type('FR', ' Partenaires ');
    type('SW', 'Washirika');
    fireEvent.click(submit());
    await waitFor(() => expect(mocks.api.post).toHaveBeenCalled());
    expect((mocks.api.post.mock.calls[0][1] as { labels: unknown }).labels).toEqual({ fr: 'Partenaires', sw: 'Washirika' });
  });

  it('needs a page address for a page link, and warns (without blocking) when it is not a known screen', async () => {
    open('route');
    type('navstudio.default_label', 'Cases');
    expect(submit().disabled).toBe(true);
    type('navstudio.route', '/nowhere');
    expect(screen.getByText('navstudio.route_unknown')).toBeTruthy();
    expect(submit().disabled).toBe(false);                       // a warning, not a block
    type('navstudio.route', '/hr/employees');
    expect(screen.queryByText('navstudio.route_unknown')).toBeNull();
    type('navstudio.route', '/cases/42?tab=2');                  // matches a screen with a parameter; the query string is ignored
    expect(screen.queryByText('navstudio.route_unknown')).toBeNull();
    fireEvent.click(submit());
    await waitFor(() => expect(mocks.api.post).toHaveBeenCalled());
    expect(mocks.api.post.mock.calls[0][1]).toEqual({ label: 'Cases', icon: icon('route'), kind: 'route', route: '/cases/42?tab=2', permission_code: null, parent_id: null });
  });

  it('shows the host of an external address and wants the person to trust it before creating', async () => {
    open('external');
    type('navstudio.default_label', 'Wiki');
    const trust = screen.getByLabelText('navstudio.trust_destination') as HTMLInputElement;
    expect(trust.disabled).toBe(true);                           // nothing to trust yet
    type('navstudio.external_url', 'https://wiki.example.org/start');
    expect(screen.getByText('wiki.example.org')).toBeTruthy();
    expect(submit().disabled).toBe(true);
    fireEvent.click(trust);
    expect(submit().disabled).toBe(false);
    type('navstudio.external_url', 'https://other.example.net/');   // another destination: trust again
    expect((screen.getByLabelText('navstudio.trust_destination') as HTMLInputElement).checked).toBe(false);
    expect(submit().disabled).toBe(true);
    fireEvent.click(screen.getByLabelText('navstudio.trust_destination'));
    fireEvent.click(submit());
    await waitFor(() => expect(mocks.api.post).toHaveBeenCalled());
    expect(mocks.api.post.mock.calls[0][1]).toEqual({ label: 'Wiki', icon: icon('external'), kind: 'external', external_url: 'https://other.example.net/', permission_code: null, parent_id: null });
  });

  it('offers as parents only the groups the new item may go under: first-level groups for a group, first or second level for a link', () => {
    const optionsOf = () => { fireEvent.click(screen.getAllByLabelText(/navstudio.parent/)[0]); return screen.getAllByRole('option').map((o) => o.textContent); };
    open('group');
    expect(optionsOf()).toEqual(['navstudio.first_level', 'hr', 'admin', 'empty']);
    cleanup();
    open('route');
    expect(optionsOf()).toEqual(['navstudio.first_level', 'hr', 'people', 'admin', 'empty']);
  });

  it('puts the server\'s complaints next to the fields and keeps the dialog open', async () => {
    mocks.api.post.mockRejectedValue(Object.assign(new Error('422'), { response: { status: 422, data: { error: { code: 'validation_failed', message: 'bad', details: { route: ['That page address is not allowed.'] } } } } }));
    const { onClose, onCreated } = open('route');
    type('navstudio.default_label', 'Cases');
    type('navstudio.route', '/x');
    fireEvent.click(submit());
    expect(await screen.findByText('That page address is not allowed.')).toBeTruthy();
    expect(onClose).not.toHaveBeenCalled();
    expect(onCreated).not.toHaveBeenCalled();
    expect(mocks.toastError).not.toHaveBeenCalled();
  });

  it('reports the limit of custom items as a message', async () => {
    mocks.api.post.mockRejectedValue(Object.assign(new Error('422'), { response: { status: 422, data: { error: { code: 'navigation.custom_limit', message: 'Too many custom items.' } } } }));
    open('group');
    type('navstudio.default_label', 'One more');
    fireEvent.click(submit());
    await waitFor(() => expect(mocks.toastError).toHaveBeenCalled());
  });

  it('starts empty each time it is opened', () => {
    const view = render(
      <QueryClientProvider client={new QueryClient()}><MantineProvider env="test">
        <CustomItemModal opened kind="group" tree={tree} permissions={[]} knownRoutes={[]} nodeName={(n) => n.id} onClose={vi.fn()} onCreated={vi.fn()} />
      </MantineProvider></QueryClientProvider>,
    );
    type('navstudio.default_label', 'Draft');
    view.rerender(
      <QueryClientProvider client={new QueryClient()}><MantineProvider env="test">
        <CustomItemModal opened={false} kind="group" tree={tree} permissions={[]} knownRoutes={[]} nodeName={(n) => n.id} onClose={vi.fn()} onCreated={vi.fn()} />
      </MantineProvider></QueryClientProvider>,
    );
    view.rerender(
      <QueryClientProvider client={new QueryClient()}><MantineProvider env="test">
        <CustomItemModal opened kind="group" tree={tree} permissions={[]} knownRoutes={[]} nodeName={(n) => n.id} onClose={vi.fn()} onCreated={vi.fn()} />
      </MantineProvider></QueryClientProvider>,
    );
    expect(within(screen.getByRole('dialog')).getByLabelText(/navstudio.default_label/)).toHaveProperty('value', '');
  });
});
