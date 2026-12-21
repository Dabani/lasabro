// @vitest-environment jsdom
import { MantineProvider } from '@mantine/core';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({ api: { get: vi.fn(), put: vi.fn(), post: vi.fn(), patch: vi.fn(), delete: vi.fn() }, toastOk: vi.fn(), toastError: vi.fn(), invalidateNavigation: vi.fn() }));
vi.mock('@lasabro/ui/api/client', async () => ({ ...(await vi.importActual<object>('@lasabro/ui/api/client')), api: mocks.api }));
vi.mock('@lasabro/ui/lib/ui', () => ({ toastOk: mocks.toastOk, toastError: mocks.toastError }));
vi.mock('@lasabro/ui/navigation', () => ({ invalidateNavigation: mocks.invalidateNavigation }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (k: string, o?: { defaultValue?: string }) => o?.defaultValue ?? k, i18n: { language: 'en' } }) }));

import { ProfileModal } from './ProfileModal';
import { RolesTab } from './RolesTab';
import type { ProfileRow } from './types';

const p = (over: Partial<ProfileRow>): ProfileRow => ({ id: 'p1', code: 'sales', name: 'Sales', description: 'For sales', base_profile_id: null, version: 3, is_default: false, role_ids: [], override_count: 0, ...over });
const roles = [
  { id: 'r1', code: 'admin', name: 'Admin', level: 100, description: null, color: null, is_system: true, is_active: true },
  { id: 'r2', code: 'staff', name: 'Staff', level: 10, description: null, color: null, is_system: false, is_active: true },
];

beforeAll(() => {
  window.matchMedia ??= ((q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {}, addListener() {}, removeListener() {}, onchange: null, dispatchEvent: () => false })) as never;
  (globalThis as Record<string, unknown>).ResizeObserver ??= class { observe() {} unobserve() {} disconnect() {} };
  Element.prototype.scrollIntoView ??= () => {};
  (document as unknown as Record<string, unknown>).fonts ??= { addEventListener() {}, removeEventListener() {}, ready: Promise.resolve() };   // the auto-sizing textarea listens to it
});
beforeEach(() => { Object.values(mocks.api).forEach((m) => m.mockReset()); [mocks.toastOk, mocks.toastError, mocks.invalidateNavigation].forEach((m) => m.mockReset()); mocks.api.put.mockResolvedValue({ data: { data: {} } }); mocks.api.post.mockResolvedValue({ data: { data: { id: 'new' } } }); mocks.api.patch.mockResolvedValue({ data: { data: { id: 'p1' } } }); });
afterEach(cleanup);

const wrap = (ui: React.ReactNode) => render(<QueryClientProvider client={new QueryClient()}><MantineProvider env="test">{ui}</MantineProvider></QueryClientProvider>);

describe('RolesTab (R-75)', () => {
  const profiles = [p({ id: 'p1', name: 'Sales', role_ids: ['r2'] }), p({ id: 'p2', name: 'Office', is_default: true })];

  it('lists every role with the profile it uses, falling back to Default / System', () => {
    wrap(<RolesTab profile={profiles[0]} profiles={profiles} roles={roles} canManage />);
    const rows = screen.getAllByRole('row').slice(1).map((r) => within(r).getAllByRole('cell').map((c) => c.textContent));
    expect(rows).toEqual([['Admin', 'navstudio.default_system'], ['Staff', 'Sales']]);
    expect(screen.getByText('navstudio.rule_note')).toBeTruthy();
  });

  it('saves nothing until something changed, then sends only what changed', async () => {
    wrap(<RolesTab profile={profiles[0]} profiles={profiles} roles={roles} canManage />);
    const save = screen.getByRole('button', { name: 'common.save' }) as HTMLButtonElement;
    expect(save.disabled).toBe(true);
    fireEvent.click(screen.getAllByLabelText('navstudio.default_profile')[0]);
    fireEvent.click(await screen.findByRole('option', { name: 'Sales' }));
    expect(save.disabled).toBe(false);
    fireEvent.click(save);
    await waitFor(() => expect(mocks.api.put).toHaveBeenCalledTimes(1));
    expect(mocks.api.put).toHaveBeenCalledWith('/navigation/default-profile', { profile_id: 'p1' });   // the roles did not change: no call for them
    await waitFor(() => expect(mocks.toastOk).toHaveBeenCalled());
    expect(mocks.invalidateNavigation).toHaveBeenCalled();
  });

  it('clears the default when System navigation is chosen', async () => {
    wrap(<RolesTab profile={profiles[0]} profiles={profiles} roles={roles} canManage />);
    fireEvent.click(screen.getAllByLabelText('navstudio.default_profile')[0]);
    fireEvent.click(await screen.findByRole('option', { name: 'navstudio.system' }));
    fireEvent.click(screen.getByRole('button', { name: 'common.save' }));
    await waitFor(() => expect(mocks.api.put).toHaveBeenCalledWith('/navigation/default-profile', { profile_id: null }));
  });

  it('assigns roles to the selected profile with the full list', async () => {
    wrap(<RolesTab profile={profiles[0]} profiles={profiles} roles={roles} canManage />);
    fireEvent.click(screen.getAllByLabelText('navstudio.roles_for_profile')[0]);
    fireEvent.click(await screen.findByRole('option', { name: 'Admin' }));
    expect(screen.getAllByRole('row').slice(1).map((r) => within(r).getAllByRole('cell')[1].textContent)).toEqual(['Sales', 'Sales']);   // the table follows the choice at once
    fireEvent.click(screen.getByRole('button', { name: 'common.save' }));
    await waitFor(() => expect(mocks.api.put).toHaveBeenCalledWith('/navigation/profiles/p1/roles', { role_ids: expect.arrayContaining(['r1', 'r2']) }));
    expect((mocks.api.put.mock.calls[0][1] as { role_ids: string[] }).role_ids).toHaveLength(2);
  });

  it('cannot change anything without navigation.manage, and the system navigation has no roles of its own', () => {
    wrap(<RolesTab profile={profiles[0]} profiles={profiles} roles={roles} canManage={false} />);
    expect(screen.queryByRole('button', { name: 'common.save' })).toBeNull();
    cleanup();
    wrap(<RolesTab profile={null} profiles={profiles} roles={roles} canManage />);
    expect(screen.getByText('navstudio.system_readonly')).toBeTruthy();
  });
});

describe('ProfileModal', () => {
  const profiles = [p({ id: 'p1', name: 'Sales' }), p({ id: 'p2', name: 'Office', base_profile_id: 'p1' }), p({ id: 'p3', name: 'Field' })];
  const open = (mode: 'create' | 'duplicate' | 'edit', source: ProfileRow | null) => { const onDone = vi.fn(); const onClose = vi.fn(); wrap(<ProfileModal opened mode={mode} source={source} profiles={profiles} onClose={onClose} onDone={onDone} />); return { onDone, onClose }; };
  const name = () => screen.getByLabelText(/common.name/) as HTMLInputElement;

  it('creates a profile with a name and description', async () => {
    const { onDone, onClose } = open('create', null);
    expect((screen.getByRole('button', { name: 'common.save' }) as HTMLButtonElement).disabled).toBe(true);
    fireEvent.change(name(), { target: { value: ' Partners ' } });
    fireEvent.change(screen.getByLabelText('common.description'), { target: { value: 'For partners' } });
    fireEvent.click(screen.getByRole('button', { name: 'common.save' }));
    await waitFor(() => expect(mocks.api.post).toHaveBeenCalledWith('/navigation/profiles', { name: 'Partners', description: 'For partners', base_profile_id: null }));
    await waitFor(() => expect(onDone).toHaveBeenCalled());
    expect(onClose).toHaveBeenCalled();
  });

  it('duplicates a profile from its id, keeping its base, and the system navigation from "system"', async () => {
    open('duplicate', profiles[1]);
    expect(name().value).toBe('Office (2)');
    fireEvent.click(screen.getByRole('button', { name: 'common.save' }));
    await waitFor(() => expect(mocks.api.post).toHaveBeenCalledWith('/navigation/profiles', { name: 'Office (2)', description: 'For sales', base_profile_id: 'p1', copy_from: 'p2' }));
    cleanup(); mocks.api.post.mockClear();
    open('duplicate', null);
    fireEvent.change(name(), { target: { value: 'My menu' } });
    fireEvent.click(screen.getByRole('button', { name: 'common.save' }));
    await waitFor(() => expect(mocks.api.post).toHaveBeenCalledWith('/navigation/profiles', { name: 'My menu', description: null, base_profile_id: null, copy_from: 'system' }));
  });

  it('edits the details with the loaded version', async () => {
    open('edit', profiles[0]);
    fireEvent.change(name(), { target: { value: 'Sales team' } });
    fireEvent.click(screen.getByRole('button', { name: 'common.save' }));
    await waitFor(() => expect(mocks.api.patch).toHaveBeenCalledWith('/navigation/profiles/p1', { version: 3, name: 'Sales team', description: 'For sales', base_profile_id: null }));
  });

  it('does not let a profile that is somebody\'s base get a base of its own', () => {
    open('edit', profiles[0]);   // p2 is based on p1
    expect(screen.getAllByLabelText('navstudio.base')[0]).toHaveProperty('disabled', true);
  });

  it('shows the server\'s complaint next to the field and stays open', async () => {
    mocks.api.post.mockRejectedValue(Object.assign(new Error('422'), { response: { status: 422, data: { error: { code: 'validation_failed', message: 'bad', details: { name: ['Name is not allowed.'] } } } } }));
    const { onClose } = open('create', null);
    fireEvent.change(name(), { target: { value: 'x' } });
    fireEvent.click(screen.getByRole('button', { name: 'common.save' }));
    expect(await screen.findByText('Name is not allowed.')).toBeTruthy();
    expect(onClose).not.toHaveBeenCalled();
  });
});
