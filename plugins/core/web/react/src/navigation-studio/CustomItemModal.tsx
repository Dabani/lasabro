import { useEffect, useMemo, useState } from 'react';
import { Alert, Button, Checkbox, Group, Modal, Select, Stack, Text, TextInput } from '@mantine/core';
import { useMutation } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { parseError } from '@lasabro/ui/api/client';
import { ICON_NAMES } from '@lasabro/ui/lib/icons';
import { toastError, toastOk } from '@lasabro/ui/lib/ui';
import type { PermissionRow } from '@lasabro/ui/types';
import { createCustomItem, errorCode, type CustomItemInput } from './api';
import { IconPicker } from './IconPicker';
import { flatten } from './treeOps';
import { hostOf, isKnownRoute } from './validate';
import { LABEL_LANGUAGES, LABEL_MAX, type Tree } from './types';

export type CustomKind = 'group' | 'route' | 'external';

export interface CustomItemModalProps {
  opened: boolean;
  kind: CustomKind;
  tree: Tree;
  permissions: PermissionRow[];
  /** Paths of the application's registered screens, for the "unknown page" hint. */
  knownRoutes: string[];
  nodeName: (n: Tree[number]) => string;
  onClose: () => void;
  onCreated: () => void;
}

const defaultIcon = (kind: CustomKind) => { const want = kind === 'group' ? 'IconFolder' : 'IconLink'; return ICON_NAMES.includes(want) ? want : ICON_NAMES[0]; };
const TITLES: Record<CustomKind, string> = { group: 'navstudio.add_group', route: 'navstudio.add_page', external: 'navstudio.add_external' };

/**
 * Creates a custom group, page link or external link. It is a resource of its own: it is saved at once and the tree is reloaded,
 * it is not part of the profile's unsaved changes (R-73). The hints here help; the server rules decide.
 */
export function CustomItemModal(p: CustomItemModalProps) {
  const { t } = useTranslation();
  const [label, setLabel] = useState('');
  const [labels, setLabels] = useState<Record<string, string>>({});
  const [icon, setIcon] = useState(defaultIcon(p.kind));
  const [route, setRoute] = useState('');
  const [url, setUrl] = useState('');
  const [permission, setPermission] = useState<string | null>(null);
  const [parent, setParent] = useState<string>('');
  const [trusted, setTrusted] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});

  useEffect(() => {
    if (!p.opened) return;
    setLabel(''); setLabels({}); setIcon(defaultIcon(p.kind)); setRoute(''); setUrl(''); setPermission(null); setParent(''); setTrusted(false); setErrors({});
  }, [p.opened, p.kind]);

  // A new group may go on the first or second level, a link on any: so the parent is a group of level 1 (group) or of level 1 or 2 (link).
  const parents = useMemo(() => flatten(p.tree)
    .filter((r) => r.node.route === null && r.node.external_url === null && r.level <= (p.kind === 'group' ? 1 : 2))
    .map((r) => ({ value: r.node.id, label: p.nodeName(r.node) })), [p.tree, p.kind, p.nodeName]);

  const host = p.kind === 'external' ? hostOf(url.trim()) : null;
  const unknownRoute = p.kind === 'route' && route.trim() !== '' && !isKnownRoute(route.trim(), p.knownRoutes);
  const ready = label.trim() !== ''
    && (p.kind !== 'route' || route.trim() !== '')
    && (p.kind !== 'external' || (url.trim() !== '' && trusted));

  const create = useMutation({
    mutationFn: () => {
      const own = Object.fromEntries(Object.entries(labels).map(([k, v]) => [k, v.trim()]).filter(([, v]) => v !== ''));
      const body: CustomItemInput = {
        label: label.trim(), icon, kind: p.kind, permission_code: permission, parent_id: parent === '' ? null : parent,
        ...(Object.keys(own).length > 0 ? { labels: own } : {}),
        ...(p.kind === 'route' ? { route: route.trim() } : {}),
        ...(p.kind === 'external' ? { external_url: url.trim() } : {}),
      };
      return createCustomItem(body);
    },
    onSuccess: () => { toastOk(); p.onCreated(); p.onClose(); },
    onError: (e) => {
      setErrors(parseError(e).fields);
      if (errorCode(e) === 'navigation.custom_limit' || Object.keys(parseError(e).fields).length === 0) toastError(e);
    },
  });

  const permissionData = p.permissions.map((x) => ({ value: x.code, label: `${x.group_label}: ${x.name}` }));
  return (
    <Modal opened={p.opened} onClose={p.onClose} title={t(TITLES[p.kind])} size="lg">
      <Stack gap="sm">
        <TextInput label={t('navstudio.default_label')} required maxLength={LABEL_MAX} data-autofocus value={label} onChange={(e) => setLabel(e.currentTarget.value)} error={errors.label} />
        <Stack gap={4}>
          <Text size="sm" fw={500}>{t('navstudio.label')}</Text>
          <Group grow gap="xs" align="flex-start">
            {LABEL_LANGUAGES.map((lang) => (
              <TextInput key={lang} size="xs" label={lang.toUpperCase()} maxLength={LABEL_MAX} value={labels[lang] ?? ''} onChange={(e) => setLabels({ ...labels, [lang]: e.currentTarget.value })} error={errors[`labels.${lang}`]} />
            ))}
          </Group>
        </Stack>

        {p.kind === 'route' && (
          <TextInput label={t('navstudio.route')} required placeholder="/…" value={route} onChange={(e) => setRoute(e.currentTarget.value)} error={errors.route} />
        )}
        {unknownRoute && <Alert color="yellow" variant="light" role="status">{t('navstudio.route_unknown')}</Alert>}

        {p.kind === 'external' && (
          <>
            <TextInput label={t('navstudio.external_url')} required placeholder="https://…" value={url} onChange={(e) => { setUrl(e.currentTarget.value); setTrusted(false); }} error={errors.external_url} />
            {host && <Text size="sm" role="status">{host}</Text>}
            <Checkbox label={t('navstudio.trust_destination')} checked={trusted} disabled={url.trim() === ''} onChange={(e) => setTrusted(e.currentTarget.checked)} />
          </>
        )}

        <Stack gap={4}>
          <Text size="sm" fw={500}>{t('navstudio.icon')}</Text>
          <IconPicker value={icon} onChange={setIcon} />
          {errors.icon && <Text size="xs" c="red">{errors.icon}</Text>}
        </Stack>

        <Select label={t('navstudio.parent')} allowDeselect={false} value={parent} onChange={(v) => setParent(v ?? '')} error={errors.parent_id}
          data={[{ value: '', label: t('navstudio.first_level') }, ...parents]} />
        <Select label={t('navstudio.permission')} clearable searchable data={permissionData} value={permission} onChange={setPermission} error={errors.permission_code} />

        <Group justify="flex-end" mt="xs">
          <Button variant="default" onClick={p.onClose}>{t('common.cancel')}</Button>
          <Button loading={create.isPending} disabled={!ready} onClick={() => create.mutate()}>{t('common.save')}</Button>
        </Group>
      </Stack>
    </Modal>
  );
}
