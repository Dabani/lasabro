import { useEffect, useMemo, useState } from 'react';
import { Button, Group, MultiSelect, Select, Stack, Table, Text } from '@mantine/core';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { toastError, toastOk } from '@lasabro/ui/lib/ui';
import { invalidateNavigation } from '@lasabro/ui/navigation';
import type { RoleRow } from '@lasabro/ui/types';
import { saveDefault, saveRoles, studioKeys } from './api';
import { SYSTEM_PROFILE, type ProfileRow } from './types';

export interface RolesTabProps {
  /** The profile selected in the toolbar; `null` for the system navigation, which has no roles of its own. */
  profile: ProfileRow | null;
  profiles: ProfileRow[];
  roles: RoleRow[];
  canManage: boolean;
}

/** Which roles use the selected profile, which profile every role gets, and the organization's default (D-07). */
export function RolesTab({ profile, profiles, roles, canManage }: RolesTabProps) {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const serverDefault = profiles.find((p) => p.is_default)?.id ?? SYSTEM_PROFILE;
  const serverRoles = useMemo(() => [...(profile?.role_ids ?? [])].sort(), [profile]);
  const [roleIds, setRoleIds] = useState<string[]>(serverRoles);
  const [defaultId, setDefaultId] = useState<string>(serverDefault);
  useEffect(() => { setRoleIds(serverRoles); }, [serverRoles]);
  useEffect(() => { setDefaultId(serverDefault); }, [serverDefault]);

  const changed = (profile !== null && JSON.stringify([...roleIds].sort()) !== JSON.stringify(serverRoles)) || defaultId !== serverDefault;

  const save = useMutation({
    mutationFn: async () => {
      if (profile !== null && JSON.stringify([...roleIds].sort()) !== JSON.stringify(serverRoles)) await saveRoles(profile.id, roleIds);
      if (defaultId !== serverDefault) await saveDefault(defaultId === SYSTEM_PROFILE ? null : defaultId);
    },
    onSuccess: () => { toastOk(t('navstudio.saved')); void qc.invalidateQueries({ queryKey: studioKeys.profiles }); void invalidateNavigation(qc); },
    onError: toastError,
  });

  // The profile each role would get after saving: the one that lists it, else the default, else the system navigation.
  const usedBy = (role: RoleRow): string => {
    const own = profiles.find((p) => (p.id === profile?.id ? roleIds : p.role_ids).includes(role.id));
    return own ? own.name : t('navstudio.default_system');
  };

  return (
    <Stack gap="lg">
      <Text size="sm" c="dimmed">{t('navstudio.rule_note')}</Text>

      <MultiSelect
        label={t('navstudio.roles_for_profile')}
        disabled={!canManage || profile === null}
        searchable
        data={roles.map((r) => ({ value: r.id, label: r.name }))}
        value={roleIds}
        onChange={setRoleIds}
        description={profile === null ? t('navstudio.system_readonly') : undefined}
      />

      <Select
        label={t('navstudio.default_profile')}
        disabled={!canManage}
        allowDeselect={false}
        value={defaultId}
        onChange={(v) => setDefaultId(v ?? SYSTEM_PROFILE)}
        data={[{ value: SYSTEM_PROFILE, label: t('navstudio.system') }, ...profiles.map((p) => ({ value: p.id, label: p.name }))]}
      />

      <Table.ScrollContainer minWidth={320}>
        <Table striped withTableBorder>
          <Table.Thead><Table.Tr><Table.Th>{t('navstudio.role')}</Table.Th><Table.Th>{t('navstudio.uses_profile')}</Table.Th></Table.Tr></Table.Thead>
          <Table.Tbody>
            {roles.map((r) => <Table.Tr key={r.id}><Table.Td>{r.name}</Table.Td><Table.Td>{usedBy(r)}</Table.Td></Table.Tr>)}
          </Table.Tbody>
        </Table>
      </Table.ScrollContainer>

      {canManage && (
        <Group justify="flex-end">
          <Button disabled={!changed} loading={save.isPending} onClick={() => save.mutate()}>{t('common.save')}</Button>
        </Group>
      )}
    </Stack>
  );
}
