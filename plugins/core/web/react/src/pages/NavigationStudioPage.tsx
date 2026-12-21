import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Alert, Badge, Box, Button, Drawer, Group, Loader, Menu, Modal, Select, SimpleGrid, Stack, Tabs, Text, Tooltip, VisuallyHidden } from '@mantine/core';
import { useMediaQuery } from '@mantine/hooks';
import { IconInfoCircle } from '@tabler/icons-react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { nodeLabel, type NavNode } from '@lasabro/kit';
import { useKit } from '@lasabro/kit-react';
import { useAuth } from '@lasabro/ui/auth/AuthContext';
import { ConfirmModal } from '@lasabro/ui/components/ConfirmModal';
import { PageHeader } from '@lasabro/ui/components/PageHeader';
import { toastError, toastOk } from '@lasabro/ui/lib/ui';
import { invalidateNavigation } from '@lasabro/ui/navigation';
import { deleteCustomItem, deleteProfile, errorCode, fetchPermissions, fetchProfiles, fetchRoles, fetchTree, saveItems, studioKeys } from '../navigation-studio/api';
import { CustomItemModal, type CustomKind } from '../navigation-studio/CustomItemModal';
import { DetailsForm } from '../navigation-studio/DetailsForm';
import { PreviewDrawer } from '../navigation-studio/PreviewDrawer';
import { ProfileModal, type ProfileModalMode } from '../navigation-studio/ProfileModal';
import { RolesTab } from '../navigation-studio/RolesTab';
import { TreeEditor } from '../navigation-studio/TreeEditor';
import { canPlace, changes, find, flatten, fromApi, inheritedTree, isDirty, moveNode, patchNode, resetNode, toOverrides } from '../navigation-studio/treeOps';
import { MAX_CUSTOM_ITEMS, MAX_PROFILES, SYSTEM_PROFILE, type StudioNode, type Tree } from '../navigation-studio/types';

/** Navigation Studio (R-70): decide what each role sees in the menu. Everything shown here is as saved on the server until Save is pressed. */
export function NavigationStudioPage() {
  const { t, i18n } = useTranslation();
  const { can } = useAuth();
  const { resolved } = useKit();
  const qc = useQueryClient();
  const canManage = can('navigation.manage');
  const stacked = useMediaQuery('(max-width: 62em)') ?? false;   // below `md` the panes stack and the details open in a drawer

  const profilesQ = useQuery({ queryKey: studioKeys.profiles, queryFn: fetchProfiles });
  const rolesQ = useQuery({ queryKey: studioKeys.roles, queryFn: fetchRoles });
  const permsQ = useQuery({ queryKey: studioKeys.permissions, queryFn: fetchPermissions });
  const profiles = profilesQ.data ?? [];

  const [profileId, setProfileId] = useState<string | null>(null);
  useEffect(() => { if (profileId === null && profilesQ.data) setProfileId(profilesQ.data.find((p) => p.is_default)?.id ?? SYSTEM_PROFILE); }, [profileId, profilesQ.data]);
  const profile = profiles.find((p) => p.id === profileId) ?? null;
  const system = profileId === SYSTEM_PROFILE;

  // The tree is only fetched again on purpose (Save, Reload): a refetch in the background would drop the person's edits.
  const treeQ = useQuery({ queryKey: studioKeys.tree(profileId ?? ''), enabled: profileId !== null, queryFn: () => fetchTree(profileId!), staleTime: Infinity, refetchOnWindowFocus: false, gcTime: 0 });
  const [loaded, setLoaded] = useState<Tree | null>(null);
  const [edited, setEdited] = useState<Tree | null>(null);
  const [expanded, setExpanded] = useState<Set<string>>(new Set());
  const [selectedId, setSelectedId] = useState<string | null>(null);
  useEffect(() => {
    if (!treeQ.data) { setLoaded(null); setEdited(null); return; }
    const tree = fromApi(treeQ.data.data);
    setLoaded(tree);
    setEdited(tree);
    setExpanded(new Set(tree.filter((n) => n.children.length > 0).map((n) => n.id)));
  }, [treeQ.data]);
  const version = treeQ.data?.profile.version ?? 0;

  const dirty = loaded !== null && edited !== null && isDirty(loaded, edited);
  const readOnly = !canManage || system;
  const inherited = useMemo(() => (loaded ? inheritedTree(loaded) : []), [loaded]);
  const badges = useMemo(() => (edited ? changes(inherited, edited) : new Map<string, { moved: boolean; renamed: boolean }>()), [inherited, edited]);
  const customCount = edited ? flatten(edited).filter((r) => r.node.is_custom).length : 0;
  const knownRoutes = useMemo(() => resolved.routes.map((r) => r.path), [resolved.routes]);
  const nodeName = useCallback((n: StudioNode) => nodeLabel(n as unknown as NavNode, i18n.language, t), [i18n.language, t]);

  // ------------------------------------------------------------ unsaved changes
  useEffect(() => {
    if (!dirty) return;
    const warn = (e: BeforeUnloadEvent) => { e.preventDefault(); e.returnValue = ''; };
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, [dirty]);
  const [asking, setAsking] = useState<(() => void) | null>(null);
  /** Runs `action` at once when nothing is unsaved, otherwise after the person agrees to lose the changes. */
  const guard = (action: () => void) => { if (dirty) setAsking(() => action); else action(); };

  // ------------------------------------------------------------ editing
  const [message, setMessage] = useState('');
  const [focusRequest, setFocusRequest] = useState<{ field: 'label' | 'icon'; n: number } | undefined>();
  const detailsRef = useRef<HTMLDivElement>(null);
  const [detailsOpen, setDetailsOpen] = useState(false);
  const selected = edited && selectedId ? find(edited, selectedId)?.node ?? null : null;

  const change = (next: Tree, c: { focusId: string; expand?: string | null }) => {
    if (next === edited) { setMessage(t('navstudio.invalid_move')); return; }
    setEdited(next);
    if (c.expand) setExpanded((s) => new Set(s).add(c.expand!));
  };
  const invalid = () => { setMessage(''); window.setTimeout(() => setMessage(t('navstudio.invalid_move')), 10); };   // re-announced even when it repeats
  const select = (id: string) => { setSelectedId(id); };
  const openDetails = (field?: 'label' | 'icon', id?: string) => {
    if (id) setSelectedId(id);
    if (field) setFocusRequest({ field, n: Date.now() });
    if (stacked) setDetailsOpen(true);
    else window.setTimeout(() => detailsRef.current?.querySelector<HTMLElement>('input, button, [tabindex="0"]')?.focus(), 0);
  };

  // ------------------------------------------------------------ server calls
  const reload = () => { void qc.invalidateQueries({ queryKey: studioKeys.tree(profileId ?? '') }); void qc.invalidateQueries({ queryKey: studioKeys.profiles }); };
  const [conflict, setConflict] = useState(false);
  const save = useMutation({
    mutationFn: () => saveItems(profileId!, version, toOverrides(inherited, edited!)),
    onSuccess: () => { toastOk(t('navstudio.saved')); reload(); void invalidateNavigation(qc); },
    onError: (e) => { if (errorCode(e) === 'navigation.version_conflict') setConflict(true); else toastError(e); },
  });

  const [profileModal, setProfileModal] = useState<ProfileModalMode | null>(null);
  const [confirmDeleteProfile, setConfirmDeleteProfile] = useState(false);
  const removeProfile = useMutation({
    mutationFn: () => deleteProfile(profileId!),
    onSuccess: () => { toastOk(t('navstudio.saved')); setConfirmDeleteProfile(false); setProfileId(null); void qc.invalidateQueries({ queryKey: studioKeys.profiles }); void invalidateNavigation(qc); },
    onError: (e) => { setConfirmDeleteProfile(false); toastError(e); },
  });

  const [customKind, setCustomKind] = useState<CustomKind | null>(null);
  const [lastKind, setLastKind] = useState<CustomKind>('group');
  const [deleteItemId, setDeleteItemId] = useState<string | null>(null);
  const afterItemChange = () => { reload(); void invalidateNavigation(qc); };
  const removeItem = useMutation({
    mutationFn: () => deleteCustomItem(deleteItemId!),
    onSuccess: () => { setDeleteItemId(null); setSelectedId(null); toastOk(); afterItemChange(); },
    onError: (e) => { setDeleteItemId(null); toastError(e); },
  });

  const [previewOpen, setPreviewOpen] = useState(false);
  const roles = rolesQ.data ?? [];
  const profileOptions = [{ value: SYSTEM_PROFILE, label: t('navstudio.system') }, ...profiles.map((p) => ({ value: p.id, label: p.is_default ? `${p.name} · ${t('navstudio.default_badge')}` : p.name }))];

  const details = selected && edited ? (
    <DetailsForm
      node={selected}
      tree={edited}
      readOnly={readOnly}
      locked={dirty}
      permissions={permsQ.data ?? []}
      knownRoutes={knownRoutes}
      nodeName={nodeName}
      focusRequest={focusRequest}
      onPatch={(patch) => setEdited(patchNode(edited, selected.id, patch))}
      onParent={(parentId) => {
        const target = parentId === null ? edited.length : find(edited, parentId)?.node.children.length ?? 0;
        if (!canPlace(edited, selected.id, parentId)) { invalid(); return; }
        setEdited(moveNode(edited, selected.id, parentId, target));
        if (parentId) setExpanded((s) => new Set(s).add(parentId));
      }}
      onItemSaved={afterItemChange}
      onDeleteItem={() => setDeleteItemId(selected.id)}
    />
  ) : <Text size="sm" c="dimmed">{t('navstudio.select_node')}</Text>;

  return (
    <Stack gap="md">
      <PageHeader title={t('navstudio.title')} description={t('navstudio.subtitle')} />

      {!canManage && <Alert icon={<IconInfoCircle size={18} />} color="blue" variant="light">{t('navstudio.readonly')}</Alert>}
      {canManage && system && <Alert icon={<IconInfoCircle size={18} />} color="blue" variant="light">{t('navstudio.system_readonly')}</Alert>}

      {/* toolbar */}
      <Group gap="xs" align="flex-end" wrap="wrap">
        <Select
          label={t('navstudio.profile')}
          allowDeselect={false}
          data={profileOptions}
          value={profileId}
          onChange={(v) => { if (v && v !== profileId) guard(() => { setProfileId(v); setSelectedId(null); }); }}
          style={{ minWidth: 220 }}
        />
        {canManage && (
          <>
            <Tooltip label={t('navstudio.limit_profiles')} disabled={profiles.length < MAX_PROFILES}>
              <span><Button variant="default" disabled={profiles.length >= MAX_PROFILES} onClick={() => guard(() => setProfileModal('create'))}>{t('navstudio.new_profile')}</Button></span>
            </Tooltip>
            <Tooltip label={t('navstudio.limit_profiles')} disabled={profiles.length < MAX_PROFILES}>
              <span><Button variant="default" disabled={profiles.length >= MAX_PROFILES} onClick={() => guard(() => setProfileModal('duplicate'))}>{t('navstudio.duplicate')}</Button></span>
            </Tooltip>
            <Button variant="default" disabled={system} onClick={() => guard(() => setProfileModal('edit'))}>{t('navstudio.edit_details')}</Button>
            <Button variant="default" color="red" disabled={system} onClick={() => setConfirmDeleteProfile(true)}>{t('navstudio.delete_profile')}</Button>
            <Menu position="bottom-start">
              <Menu.Target>
                <Tooltip label={dirty ? t('navstudio.save_first') : t('navstudio.limit_custom')} disabled={!dirty && customCount < MAX_CUSTOM_ITEMS}>
                  <span><Button variant="default" disabled={dirty || customCount >= MAX_CUSTOM_ITEMS}>{t('navstudio.add')}</Button></span>
                </Tooltip>
              </Menu.Target>
              <Menu.Dropdown>
                {(['group', 'route', 'external'] as const).map((k) => (
                  <Menu.Item key={k} onClick={() => { setLastKind(k); setCustomKind(k); }}>{t({ group: 'navstudio.add_group', route: 'navstudio.add_page', external: 'navstudio.add_external' }[k])}</Menu.Item>
                ))}
              </Menu.Dropdown>
            </Menu>
          </>
        )}
        <Box style={{ flex: 1 }} />
        {dirty && <Badge color="yellow" variant="light" size="lg">{t('navstudio.unsaved')}</Badge>}
        {profileId !== null && !system && <Text size="sm" c="dimmed">{t('navstudio.version', { version })}</Text>}
        {canManage && !system && (
          <>
            <Button variant="default" disabled={!dirty} onClick={() => guard(() => setEdited(loaded))}>{t('navstudio.discard')}</Button>
            <Button disabled={!dirty} loading={save.isPending} onClick={() => save.mutate()}>{t('navstudio.save')}</Button>
          </>
        )}
        <Tooltip label={t('navstudio.preview_requires_save')} disabled={!dirty}>
          <span><Button variant="light" disabled={dirty || profileId === null} onClick={() => setPreviewOpen(true)}>{t('navstudio.preview')}</Button></span>
        </Tooltip>
      </Group>

      <Tabs defaultValue="structure" keepMounted={false}>
        <Tabs.List>
          <Tabs.Tab value="structure">{t('navstudio.tab_structure')}</Tabs.Tab>
          <Tabs.Tab value="roles">{t('navstudio.tab_roles')}</Tabs.Tab>
        </Tabs.List>

        <Tabs.Panel value="structure" pt="md">
          {treeQ.isLoading || edited === null
            ? <Group justify="center" p="xl"><Loader size="sm" aria-label={t('common.loading')} /></Group>
            : (
              <SimpleGrid cols={{ base: 1, md: 2 }} spacing="lg" style={{ gridTemplateColumns: stacked ? undefined : 'minmax(0, 1.2fr) minmax(0, 1fr)' }}>
                <Box>
                  <TreeEditor
                    tree={edited}
                    selectedId={selectedId}
                    expanded={expanded}
                    readOnly={readOnly}
                    badges={badges}
                    nodeName={nodeName}
                    onSelect={(id) => { select(id); }}
                    onToggle={(id) => setExpanded((s) => { const n = new Set(s); if (n.has(id)) n.delete(id); else n.add(id); return n; })}
                    onTree={change}
                    onInvalid={invalid}
                    onPatch={(id, patch) => setEdited(patchNode(edited, id, patch))}
                    onRename={(id) => openDetails('label', id)}
                    onChangeIcon={(id) => openDetails('icon', id)}
                    onReset={(id) => setEdited(resetNode(edited, id))}
                    onDelete={(id) => setDeleteItemId(id)}
                    onEnterDetails={() => openDetails()}
                  />
                </Box>
                {!stacked && <Box ref={detailsRef} style={{ minWidth: 0 }}>{details}</Box>}
              </SimpleGrid>
            )}
          {stacked && <Drawer opened={detailsOpen && selected !== null} onClose={() => setDetailsOpen(false)} position="right" size="md" title={selected ? nodeName(selected) : ''}>{details}</Drawer>}
        </Tabs.Panel>

        <Tabs.Panel value="roles" pt="md">
          <RolesTab profile={system ? null : profile} profiles={profiles} roles={roles} canManage={canManage} />
        </Tabs.Panel>
      </Tabs>

      <VisuallyHidden><div role="status" aria-live="polite">{message}</div></VisuallyHidden>

      <ProfileModal
        opened={profileModal !== null}
        mode={profileModal ?? 'create'}
        source={profileModal === 'create' ? null : system ? null : profile}
        profiles={profiles}
        onClose={() => setProfileModal(null)}
        onDone={(p) => { void qc.invalidateQueries({ queryKey: studioKeys.profiles }); if (profileModal !== 'edit') { setProfileId(p.id); setSelectedId(null); } else reload(); void invalidateNavigation(qc); }}
      />
      <CustomItemModal
        opened={customKind !== null}
        kind={customKind ?? lastKind}
        tree={edited ?? []}
        permissions={permsQ.data ?? []}
        knownRoutes={knownRoutes}
        nodeName={nodeName}
        onClose={() => setCustomKind(null)}
        onCreated={afterItemChange}
      />
      {profileId !== null && <PreviewDrawer opened={previewOpen} onClose={() => setPreviewOpen(false)} profileId={profileId} roles={roles} />}

      <ConfirmModal opened={asking !== null} onClose={() => setAsking(null)} title={t('navstudio.unsaved')} text={t('navstudio.discard_confirm')} confirmLabel={t('navstudio.discard')}
        onConfirm={() => { const run = asking; setAsking(null); run?.(); }} />
      <ConfirmModal opened={confirmDeleteProfile} onClose={() => setConfirmDeleteProfile(false)} title={t('navstudio.delete_profile')} text={t('navstudio.delete_confirm')} loading={removeProfile.isPending} onConfirm={() => removeProfile.mutate()} />
      <ConfirmModal opened={deleteItemId !== null} onClose={() => setDeleteItemId(null)} loading={removeItem.isPending} onConfirm={() => removeItem.mutate()} />

      <ConflictModal opened={conflict} onKeep={() => setConflict(false)} onReload={() => { setConflict(false); reload(); }} />
    </Stack>
  );
}

function ConflictModal({ opened, onKeep, onReload }: { opened: boolean; onKeep: () => void; onReload: () => void }) {
  const { t } = useTranslation();
  return (
    <Modal opened={opened} onClose={onKeep} title={t('navstudio.conflict_title')} centered size="sm">
      <Text size="sm" c="dimmed">{t('navstudio.conflict_text')}</Text>
      <Group justify="flex-end" mt="lg">
        <Button variant="default" onClick={onKeep}>{t('navstudio.conflict_keep')}</Button>
        <Button color="red" onClick={onReload}>{t('navstudio.conflict_reload')}</Button>
      </Group>
    </Modal>
  );
}
