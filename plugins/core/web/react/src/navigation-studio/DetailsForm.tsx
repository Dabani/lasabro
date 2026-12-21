import { useEffect, useRef, useState } from 'react';
import { Badge, Box, Button, Code, Group, Select, Stack, Switch, Text, TextInput, Title } from '@mantine/core';
import { useMutation } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { parseError } from '@lasabro/ui/api/client';
import { toastError, toastOk } from '@lasabro/ui/lib/ui';
import type { PermissionRow } from '@lasabro/ui/types';
import { updateCustomItem } from './api';
import { IconPicker } from './IconPicker';
import { canPlace, isGroupNode, parentCandidates } from './treeOps';
import { hostOf, isKnownRoute } from './validate';
import { LABEL_LANGUAGES, LABEL_MAX, type StudioNode, type Tree } from './types';

export interface DetailsFormProps {
  node: StudioNode;
  tree: Tree;
  /** True when the person cannot change anything here: no permission, or the system navigation. */
  readOnly: boolean;
  /** True while the profile has unsaved changes: saving or deleting a custom item reloads the tree, which would drop them. */
  locked?: boolean;
  permissions: PermissionRow[];
  knownRoutes: string[];
  nodeName: (n: StudioNode) => string;
  /** Moves the cursor to the label or the icon, when the row menu asked for it (the number changes at each ask). */
  focusRequest?: { field: 'label' | 'icon'; n: number };
  onPatch: (patch: Partial<Pick<StudioNode, 'hidden' | 'icon' | 'labels'>>) => void;
  onParent: (parentId: string | null) => void;
  /** After the custom item itself was saved or deleted (separate resource: the tree is reloaded). */
  onItemSaved: () => void;
  onDeleteItem: () => void;
}

/** The right pane: facts about the item, then what can be changed for this profile, then (custom items) the item itself. */
export function DetailsForm(p: DetailsFormProps) {
  const { t } = useTranslation();
  const { node } = p;
  const labelRef = useRef<HTMLInputElement>(null);
  const iconRef = useRef<HTMLInputElement>(null);
  const at = p.tree.length > 0 ? findParent(p.tree, node.id) : null;
  const parents = parentCandidates(p.tree, node.id);
  const canGoFirst = canPlace(p.tree, node.id, null);

  useEffect(() => {
    if (!p.focusRequest) return;
    (p.focusRequest.field === 'label' ? labelRef : iconRef).current?.focus();
  }, [p.focusRequest]);

  const fixed = node.route ?? node.external_url;
  return (
    <Stack gap="md" aria-label={p.nodeName(node)} role="form">
      <Group justify="space-between" wrap="nowrap" align="flex-start">
        <Title order={4} size="h5">{p.nodeName(node)}</Title>
        {node.is_custom && <Badge variant="light">{t('navstudio.badge_custom')}</Badge>}
      </Group>

      <Box component="dl" m={0} style={{ display: 'grid', gridTemplateColumns: 'max-content 1fr', columnGap: 12, rowGap: 4 }}>
        <Text component="dt" size="sm" c="dimmed">{t('navstudio.code')}</Text><Text component="dd" size="sm" m={0}><Code>{node.code}</Code></Text>
        <Text component="dt" size="sm" c="dimmed">{t('navstudio.plugin')}</Text><Text component="dd" size="sm" m={0}>{node.plugin_id ?? t('navstudio.none')}</Text>
        <Text component="dt" size="sm" c="dimmed">{t('navstudio.permission')}</Text><Text component="dd" size="sm" m={0}>{node.permission ? <Code>{node.permission}</Code> : t('navstudio.none')}</Text>
        <Text component="dt" size="sm" c="dimmed">{node.external_url ? t('navstudio.external_url') : t('navstudio.route')}</Text>
        <Text component="dd" size="sm" m={0} style={{ overflowWrap: 'anywhere' }}>{fixed ? <Code>{fixed}</Code> : t('navstudio.none')}</Text>
      </Box>

      <Stack gap="xs">
        <Text fw={600} size="sm">{t('navstudio.label')}</Text>
        {LABEL_LANGUAGES.map((lang, i) => (
          <TextInput
            key={lang}
            ref={i === 0 ? labelRef : undefined}
            size="xs"
            label={lang.toUpperCase()}
            maxLength={LABEL_MAX}
            disabled={p.readOnly}
            placeholder={p.nodeName({ ...node, labels: {} })}
            value={node.labels[lang] ?? ''}
            onChange={(e) => p.onPatch({ labels: { ...node.labels, [lang]: e.currentTarget.value } })}
          />
        ))}
      </Stack>

      <Stack gap="xs">
        <Text fw={600} size="sm">{t('navstudio.icon')}</Text>
        <IconPicker ref={iconRef} value={node.icon} disabled={p.readOnly} onChange={(icon) => p.onPatch({ icon })} />
      </Stack>

      <Switch label={t('navstudio.visible')} checked={!node.hidden} disabled={p.readOnly} onChange={(e) => p.onPatch({ hidden: !e.currentTarget.checked })} />

      <Select
        label={t('navstudio.parent')}
        disabled={p.readOnly}
        allowDeselect={false}
        value={at ?? ''}
        onChange={(v) => { if (v !== null) p.onParent(v === '' ? null : v); }}
        data={[
          ...(canGoFirst || at === null ? [{ value: '', label: t('navstudio.first_level') }] : []),
          ...parents.map((g) => ({ value: g.id, label: p.nodeName(g) })),
          // the current parent is always listed, even if a rule would not let it be picked again
          ...(at && !parents.some((g) => g.id === at) ? [{ value: at, label: p.nodeName(findNode(p.tree, at)!) }] : []),
        ]}
      />

      {node.is_custom && !p.readOnly && <CustomSection {...p} fixedKind={isGroupNode(node) ? 'group' : node.external_url ? 'external' : 'route'} />}
    </Stack>
  );
}

const findNode = (tree: Tree, id: string): StudioNode | null => {
  for (const n of tree) { if (n.id === id) return n; const inner = findNode(n.children, id); if (inner) return inner; }
  return null;
};
const findParent = (tree: Tree, id: string, parent: string | null = null): string | null | undefined => {
  for (const n of tree) {
    if (n.id === id) return parent;
    const inner = findParent(n.children, id, n.id);
    if (inner !== undefined) return inner;
  }
  return undefined;
};

/** What belongs to the custom item itself (not to the profile): saved at once, like its creation (R-73). */
function CustomSection(p: DetailsFormProps & { fixedKind: 'group' | 'route' | 'external' }) {
  const { t } = useTranslation();
  const { node } = p;
  const [defaultLabel, setDefaultLabel] = useState(node.label ?? '');
  const [route, setRoute] = useState(node.route ?? '');
  const [url, setUrl] = useState(node.external_url ?? '');
  const [newTab, setNewTab] = useState(node.open_in_new_tab);
  const [permission, setPermission] = useState<string | null>(node.permission);
  const [errors, setErrors] = useState<Record<string, string>>({});
  useEffect(() => { setDefaultLabel(node.label ?? ''); setRoute(node.route ?? ''); setUrl(node.external_url ?? ''); setNewTab(node.open_in_new_tab); setPermission(node.permission); setErrors({}); }, [node.id]);

  const save = useMutation({
    mutationFn: () => updateCustomItem(node.id, {
      label: defaultLabel.trim(), icon: node.icon ?? 'IconLink', permission_code: permission,
      ...(p.fixedKind === 'route' ? { route: route.trim() } : {}),
      ...(p.fixedKind === 'external' ? { external_url: url.trim(), open_in_new_tab: newTab } : {}),
    }),
    onSuccess: () => { toastOk(); p.onItemSaved(); },
    onError: (e) => { setErrors(parseError(e).fields); toastError(e); },
  });

  const unknown = p.fixedKind === 'route' && route.trim() !== '' && !isKnownRoute(route.trim(), p.knownRoutes);
  const permissionData = p.permissions.map((x) => ({ value: x.code, label: `${x.group_label}: ${x.name}` }));
  return (
    <Stack gap="xs" pt="sm" style={{ borderTop: '1px solid var(--mantine-color-default-border)' }}>
      <TextInput label={t('navstudio.default_label')} required maxLength={LABEL_MAX} value={defaultLabel} onChange={(e) => setDefaultLabel(e.currentTarget.value)} error={errors.label} />
      {p.fixedKind === 'route' && <TextInput label={t('navstudio.route')} value={route} onChange={(e) => setRoute(e.currentTarget.value)} error={errors.route} description={unknown ? t('navstudio.route_unknown') : undefined} />}
      {p.fixedKind === 'external' && (
        <>
          <TextInput label={t('navstudio.external_url')} value={url} onChange={(e) => setUrl(e.currentTarget.value)} error={errors.external_url} description={hostOf(url) ?? undefined} />
          <Switch label={t('navstudio.new_tab')} checked={newTab} onChange={(e) => setNewTab(e.currentTarget.checked)} />
        </>
      )}
      <Select label={t('navstudio.permission')} clearable searchable data={permissionData} value={permission} onChange={setPermission} />
      <Group justify="space-between">
        <Button size="xs" variant="light" color="red" disabled={p.locked} onClick={p.onDeleteItem}>{t('navstudio.delete_item')}</Button>
        <Button size="xs" loading={save.isPending} disabled={p.locked || defaultLabel.trim() === ''} onClick={() => save.mutate()}>{t('common.save')}</Button>
      </Group>
      {p.locked && <Text size="xs" c="dimmed">{t('navstudio.save_first')}</Text>}
    </Stack>
  );
}
