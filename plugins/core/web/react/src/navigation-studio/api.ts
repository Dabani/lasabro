import { api } from '@lasabro/ui/api/client';
import type { PermissionRow, Paginated, RoleRow } from '@lasabro/ui/types';
import type { OverrideRow, PreviewNode, ProfileInfo, ProfileRow, TreeResponse } from './types';

/** Keys of the Studio's own queries. They are not the runtime keys `['navigation']` and `['menu']`, which a save must refresh. */
export const studioKeys = {
  profiles: ['navigation-admin', 'profiles'] as const,
  tree: (profile: string) => ['navigation-admin', 'tree', profile] as const,
  roles: ['navigation-admin', 'roles'] as const,
  permissions: ['permissions'] as const,   // the key RolesPage already uses for the same endpoint
};

export const fetchProfiles = async (): Promise<ProfileRow[]> => (await api.get<{ data: ProfileRow[] }>('/navigation/profiles')).data.data;
export const fetchTree = async (profile: string): Promise<TreeResponse> => (await api.get<TreeResponse>(`/navigation/profiles/${profile}/tree`)).data;
export const fetchRoles = async (): Promise<RoleRow[]> => (await api.get<Paginated<RoleRow>>('/roles', { params: { per_page: 100, sort: 'level', direction: 'asc' } })).data.data;
export const fetchPermissions = async (): Promise<PermissionRow[]> => (await api.get<{ data: PermissionRow[] }>('/permissions')).data.data;
export const fetchPreview = async (profile: string, roleId: string): Promise<PreviewNode[]> =>
  (await api.get<{ data: { items: PreviewNode[] } }>(`/navigation/profiles/${profile}/preview`, { params: { role_id: roleId } })).data.data.items;

export const saveItems = async (profile: string, version: number, items: OverrideRow[]): Promise<number> =>
  (await api.put<{ data: { version: number } }>(`/navigation/profiles/${profile}/items`, { version, items })).data.data.version;
export const saveRoles = async (profile: string, roleIds: string[]) => (await api.put(`/navigation/profiles/${profile}/roles`, { role_ids: roleIds })).data;
export const saveDefault = async (profileId: string | null) => { await api.put('/navigation/default-profile', { profile_id: profileId }); };

export interface ProfileInput { name: string; description?: string | null; base_profile_id?: string | null; copy_from?: string | null }
export const createProfile = async (body: ProfileInput): Promise<ProfileInfo> => (await api.post<{ data: ProfileInfo }>('/navigation/profiles', body)).data.data;
export const updateProfile = async (id: string, body: { version: number } & Partial<ProfileInput>): Promise<ProfileInfo> => (await api.patch<{ data: ProfileInfo }>(`/navigation/profiles/${id}`, body)).data.data;
export const deleteProfile = async (id: string) => { await api.delete(`/navigation/profiles/${id}`); };

export interface CustomItemInput {
  label: string; labels?: Record<string, string>; icon: string; kind?: 'group' | 'route' | 'external'; route?: string; external_url?: string;
  open_in_new_tab?: boolean; permission_code?: string | null; parent_id?: string | null; sort_order?: number;
}
export const createCustomItem = async (body: CustomItemInput) => (await api.post('/navigation/custom-items', body)).data;
export const updateCustomItem = async (id: string, body: Omit<CustomItemInput, 'kind'>) => (await api.patch(`/navigation/custom-items/${id}`, body)).data;
export const deleteCustomItem = async (id: string) => { await api.delete(`/navigation/custom-items/${id}`); };

/** The navigation errors come in the API's envelope: `{ error: { code: "navigation.<reason>", message, current_version?, details? } }`. */
interface Envelope { response?: { status?: number; data?: { error?: { code?: string; message?: string; current_version?: number } } } }
export const errorCode = (e: unknown): string | null => (e as Envelope).response?.data?.error?.code ?? null;
export const errorStatus = (e: unknown): number | null => (e as Envelope).response?.status ?? null;
