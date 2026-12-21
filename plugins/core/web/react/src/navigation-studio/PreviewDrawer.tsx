import { useEffect, useState } from 'react';
import { Badge, Drawer, Group, Loader, Select, Stack, Text } from '@mantine/core';
import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { nodeLabel, type NavNode } from '@lasabro/kit';
import { iconFor } from '@lasabro/ui/lib/icons';
import type { RoleRow } from '@lasabro/ui/types';
import { fetchPreview } from './api';
import type { PreviewNode } from './types';

export interface PreviewDrawerProps { opened: boolean; onClose: () => void; profileId: string; roles: RoleRow[] }

/** What a role would see with the saved profile: an indented, read-only list. It never changes anything. */
export function PreviewDrawer({ opened, onClose, profileId, roles }: PreviewDrawerProps) {
  const { t, i18n } = useTranslation();
  const [roleId, setRoleId] = useState<string | null>(null);
  useEffect(() => { if (opened && roleId === null && roles.length > 0) setRoleId(roles[0].id); }, [opened, roles, roleId]);

  const preview = useQuery({ queryKey: ['navigation-admin', 'preview', profileId, roleId], enabled: opened && roleId !== null, queryFn: () => fetchPreview(profileId, roleId!) });
  const name = (n: PreviewNode) => nodeLabel(n as unknown as NavNode, i18n.language, t);

  const render = (nodes: PreviewNode[], level: number) => nodes.map((n) => {
    const Icon = iconFor(n.icon);
    return (
      <div key={n.id}>
        <Group gap="xs" wrap="nowrap" pl={(level - 1) * 20} h={32} role="listitem" aria-level={level}>
          <Icon size={16} stroke={1.7} aria-hidden />
          <Text size="sm" fw={level === 1 ? 600 : 400} truncate>{name(n)}</Text>
          {n.external_url !== null && <Badge size="xs" variant="light" color="gray">{t('navstudio.badge_external')}</Badge>}
          {n.is_custom && <Badge size="xs" variant="light">{t('navstudio.badge_custom')}</Badge>}
        </Group>
        {render(n.children, level + 1)}
      </div>
    );
  });

  return (
    <Drawer opened={opened} onClose={onClose} position="right" size="md" title={t('navstudio.preview')}>
      <Stack gap="sm">
        <Select label={t('navstudio.preview_as')} allowDeselect={false} value={roleId} onChange={setRoleId} data={roles.map((r) => ({ value: r.id, label: r.name }))} />
        <Text size="xs" c="dimmed">{t('navstudio.preview_note')}</Text>
        {preview.isLoading && <Loader size="sm" />}
        {preview.data && (preview.data.length === 0
          ? <Text size="sm" c="dimmed">{t('navstudio.preview_empty')}</Text>
          : <div role="list" aria-label={t('navstudio.preview')}>{render(preview.data, 1)}</div>)}
      </Stack>
    </Drawer>
  );
}
