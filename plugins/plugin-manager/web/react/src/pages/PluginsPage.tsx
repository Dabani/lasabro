import { useMemo, useState } from 'react';
import { Alert, Badge, Button, Checkbox, Code, Drawer, Group, List, Loader, Modal, Paper, ScrollArea, Select, Stack, Switch, Table, Text, TextInput, Tooltip } from '@mantine/core';
import { notifications } from '@mantine/notifications';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api } from '@lasabro/ui/api/client';
import { invalidateNavigation } from '@lasabro/ui/navigation';
import { useAuth } from '@lasabro/ui/auth/AuthContext';
import { PageHeader } from '@lasabro/ui/components/PageHeader';
import { toastError, toastOk } from '@lasabro/ui/lib/ui';
import { OperationDrawer } from '../components/OperationDrawer';

type State = 'active' | 'inactive' | 'not_installed' | 'provided';
type ReqStatus = 'ok' | 'inactive' | 'missing' | 'version';

interface Requirement { id: string; constraint: string; status: ReqStatus; found: string | null }
interface PluginRow {
  id: string; title: string; tier: 'platform' | 'domain' | 'edition'; version: string; package: string | null; state: State;
  requires: Requirement[]; required_by: string[]; suggests: Record<string, string>; frontends: Record<string, string>; declares: string[];
  notice: string; protected: boolean;
  can: { install: boolean; activate: boolean; deactivate: boolean; uninstall: boolean; remove: boolean };
  blocked: Partial<Record<'activate' | 'deactivate' | 'uninstall', string>>;
  can_activate_with_dependencies?: boolean; can_deactivate_with_dependents?: boolean;
  history?: { action: string; detail: string | null; at: string }[]; resources?: Record<string, string[]>;
  installed_at?: string | null; activated_at?: string | null;
}
interface Listing { data: PluginRow[]; meta: { packages: { mode: 'disabled' | 'cli' | 'web'; managers: string[] }; provided: Record<string, string> } }

const STATE_COLOR: Record<State, string> = { active: 'green', inactive: 'gray', not_installed: 'orange', provided: 'blue' };
const REQ_COLOR: Record<ReqStatus, string> = { ok: 'green', inactive: 'orange', missing: 'red', version: 'red' };

type Pending =
  | { kind: 'activate'; row: PluginRow; withDeps: boolean }
  | { kind: 'deactivate'; row: PluginRow; cascade: boolean }
  | { kind: 'uninstall'; row: PluginRow }
  | { kind: 'remove'; row: PluginRow };

export function PluginsPage() {
  const { t } = useTranslation();
  const { can } = useAuth();
  const qc = useQueryClient();
  const canManage = can('plugins.manage');
  const canInstall = can('plugins.install');

  const [search, setSearch] = useState('');
  const [stateFilter, setStateFilter] = useState<string>('all');
  const [pending, setPending] = useState<Pending | null>(null);
  const [adopt, setAdopt] = useState(false);
  const [purge, setPurge] = useState(false);
  const [typed, setTyped] = useState('');
  const [detailId, setDetailId] = useState<string | null>(null);
  const [operationId, setOperationId] = useState<string | null>(null);   // the package operation whose log is shown

  const list = useQuery({ queryKey: ['plugins'], queryFn: async () => (await api.get<Listing>('/plugins')).data });
  const detail = useQuery({ queryKey: ['plugins', detailId], enabled: detailId !== null, queryFn: async () => (await api.get<{ data: PluginRow }>(`/plugins/${detailId}`)).data.data });

  const rows = list.data?.data ?? [];
  const packages = list.data?.meta.packages;
  const filtered = useMemo(() => rows.filter((r) =>
    (stateFilter === 'all' || r.state === stateFilter) && (search === '' || `${r.id} ${r.title}`.toLowerCase().includes(search.toLowerCase()))), [rows, search, stateFilter]);

  const done = (key: string, row: PluginRow, warnings?: string[]) => {
    void qc.invalidateQueries({ queryKey: ['plugins'] });
    void invalidateNavigation(qc);   // a plugin switched on or off adds or removes menu items
    toastOk(t(key, { name: row.title }));
    (warnings ?? []).forEach((w) => notifications.show({ color: 'yellow', title: t('plugins.warnings'), message: w }));
  };
  const close = () => { setPending(null); setAdopt(false); setPurge(false); setTyped(''); };

  const run = useMutation({
    mutationFn: async (p: Pending) => {
      const base = `/plugins/${p.row.id}`;
      switch (p.kind) {
        case 'activate': return (await api.post<{ warnings?: string[] }>(`${base}/activate`, { with_dependencies: p.withDeps, adopt })).data;
        case 'deactivate': return (await api.post(`${base}/deactivate`, { cascade: p.cascade })).data;
        case 'uninstall': return (await api.post(`${base}/uninstall`, { purge, confirm: typed })).data;
        case 'remove': return (await api.post(`${base}/remove`, { purge, confirm: typed })).data;
      }
    },
    onSuccess: (data, p) => {
      if (p.kind === 'remove') {   // removing the package runs in the background: follow its log
        setOperationId((data as { data: { id: string } }).data.id);
        close();
        return;
      }
      const key = { activate: 'plugins.done.activated', deactivate: 'plugins.done.deactivated', uninstall: 'plugins.done.uninstalled', remove: 'plugins.done.uninstalled' }[p.kind];
      done(key, p.row, (data as { warnings?: string[] } | undefined)?.warnings);
      close();
    },
    onError: toastError,
  });

  const install = useMutation({
    mutationFn: async (row: PluginRow) => (await api.post(`/plugins/${row.id}/install`)).data,
    onSuccess: (_d, row) => done('plugins.done.installed', row),
    onError: toastError,
  });

  const dependentsOf = (row: PluginRow) => rows.filter((r) => r.state === 'active' && r.requires.some((q) => q.id === row.id)).map((r) => r.id);
  const confirmText = (p: Pending): { title: string; text: string; label: string; color: string } => {
    const name = p.row.title;
    switch (p.kind) {
      case 'activate': {
        const deps = p.row.requires.filter((q) => q.status === 'inactive').map((q) => q.id);
        return { title: t('plugins.confirm.activate_title', { name }), text: p.withDeps && deps.length ? t('plugins.confirm.activate_deps', { list: deps.join(', ') }) : '', label: t('plugins.action.activate'), color: 'green' };
      }
      case 'deactivate': {
        const users = dependentsOf(p.row);
        return { title: t('plugins.confirm.deactivate_title', { name }), text: `${t('plugins.confirm.deactivate_text')}${p.cascade && users.length ? ` ${t('plugins.confirm.deactivate_cascade', { list: users.join(', ') })}` : ''}`, label: t('plugins.action.deactivate'), color: 'orange' };
      }
      case 'uninstall': return { title: t('plugins.confirm.uninstall_title', { name }), text: t('plugins.confirm.uninstall_text'), label: t('plugins.action.uninstall'), color: 'red' };
      case 'remove': return { title: t('plugins.confirm.uninstall_title', { name }), text: t('plugins.confirm.uninstall_text'), label: t('plugins.action.remove_package'), color: 'red' };
    }
  };

  const actions = (r: PluginRow) => {
    if (r.state === 'provided') return null;
    const gated = (label: string, reason: string | undefined, onClick: () => void, color?: string) => (
      <Tooltip key={label} label={reason} disabled={!reason} multiline w={280}>
        <span><Button size="compact-xs" variant="light" color={color} disabled={!!reason} onClick={onClick}>{label}</Button></span>
      </Tooltip>
    );
    const buttons = [];
    if (canManage) {
      if (r.can.install) buttons.push(<Button key="install" size="compact-xs" variant="light" loading={install.isPending} onClick={() => install.mutate(r)}>{t('plugins.action.install')}</Button>);
      if (r.state === 'inactive' || r.state === 'not_installed') {
        if (r.can_activate_with_dependencies) buttons.push(<Button key="act-deps" size="compact-xs" variant="light" color="green" onClick={() => setPending({ kind: 'activate', row: r, withDeps: true })}>{t('plugins.action.activate_deps')}</Button>);
        else buttons.push(gated(t('plugins.action.activate'), r.blocked.activate, () => setPending({ kind: 'activate', row: r, withDeps: false }), 'green'));
      }
      if (r.state === 'active') {
        if (r.can_deactivate_with_dependents) buttons.push(<Button key="deact-cascade" size="compact-xs" variant="light" color="orange" onClick={() => setPending({ kind: 'deactivate', row: r, cascade: true })}>{t('plugins.action.deactivate_cascade')}</Button>);
        else if (r.protected) buttons.push(<Badge key="protected" variant="outline" color="gray" title={t('plugins.protected')}>{t('plugins.protected').split(':')[0]}</Badge>);
        else buttons.push(gated(t('plugins.action.deactivate'), r.blocked.deactivate, () => setPending({ kind: 'deactivate', row: r, cascade: false }), 'orange'));
      }
      if (r.state === 'inactive' && !r.protected) buttons.push(gated(t('plugins.action.uninstall'), r.blocked.uninstall, () => setPending({ kind: 'uninstall', row: r }), 'red'));
    }
    buttons.push(<Button key="details" size="compact-xs" variant="subtle" onClick={() => setDetailId(r.id)}>{t('plugins.action.details')}</Button>);
    return <Group gap={4} wrap="wrap">{buttons}</Group>;
  };

  return (
    <>
      <PageHeader title={t('plugins.title')} description={t('plugins.subtitle')} />
      <Group mb="md" gap="sm" wrap="wrap">
        <TextInput placeholder={t('plugins.search')} value={search} onChange={(e) => setSearch(e.currentTarget.value)} w={260} aria-label={t('plugins.search')} />
        <Select aria-label={t('plugins.filter.state')} value={stateFilter} onChange={(v) => setStateFilter(v ?? 'all')} allowDeselect={false} w={200}
          data={[{ value: 'all', label: t('plugins.filter.all') }, ...(['active', 'inactive', 'not_installed', 'provided'] as State[]).map((s) => ({ value: s, label: t(`plugins.state.${s}`) }))]} />
      </Group>

      {list.isLoading ? <Loader /> : (
        <Paper withBorder>
          <ScrollArea>
            <Table verticalSpacing="xs" miw={900}>
              <Table.Thead>
                <Table.Tr>
                  <Table.Th>{t('plugins.col.plugin')}</Table.Th><Table.Th>{t('plugins.col.tier')}</Table.Th><Table.Th>{t('plugins.col.version')}</Table.Th>
                  <Table.Th>{t('plugins.col.state')}</Table.Th><Table.Th>{t('plugins.col.requires')}</Table.Th><Table.Th>{t('plugins.col.actions')}</Table.Th>
                </Table.Tr>
              </Table.Thead>
              <Table.Tbody>
                {filtered.map((r) => (
                  <Table.Tr key={r.id}>
                    <Table.Td><Text size="sm" fw={600}>{r.title}</Text><Text size="xs" c="dimmed">{r.id}</Text></Table.Td>
                    <Table.Td><Badge variant="outline" color="gray">{t(`plugins.tier.${r.tier}`)}</Badge></Table.Td>
                    <Table.Td><Text size="sm">{r.version}</Text></Table.Td>
                    <Table.Td><Badge color={STATE_COLOR[r.state]}>{t(`plugins.state.${r.state}`)}</Badge></Table.Td>
                    <Table.Td>
                      {r.requires.length === 0 ? <Text size="xs" c="dimmed">{t('plugins.none')}</Text> : (
                        <Group gap={4} wrap="wrap">
                          {r.requires.map((q) => (
                            <Tooltip key={q.id} label={`${q.id} ${q.constraint} - ${t(`plugins.req.${q.status}`)}${q.found ? ` (${q.found})` : ''}`}>
                              <Badge size="sm" variant="light" color={REQ_COLOR[q.status]}>{q.id.replace('Lasabro.', '')}</Badge>
                            </Tooltip>
                          ))}
                        </Group>
                      )}
                    </Table.Td>
                    <Table.Td>{actions(r)}</Table.Td>
                  </Table.Tr>
                ))}
                {filtered.length === 0 && <Table.Tr><Table.Td colSpan={6}><Text c="dimmed" ta="center" size="sm">{t('plugins.empty')}</Text></Table.Td></Table.Tr>}
              </Table.Tbody>
            </Table>
          </ScrollArea>
        </Paper>
      )}

      {packages && <PackagePanel mode={packages.mode} managers={packages.managers} canInstall={canInstall} onStarted={setOperationId} />}

      <Drawer opened={detailId !== null} onClose={() => setDetailId(null)} position="right" size="lg" title={detail.data?.title ?? ''}>
        {detail.isLoading || !detail.data ? <Loader /> : (
          <Stack gap="md">
            <Alert color="blue" title={t('plugins.notice')}>{detail.data.notice}</Alert>
            <div>
              <Text size="sm" fw={600}>{t('plugins.requires')}</Text>
              {detail.data.requires.length === 0 ? <Text size="sm" c="dimmed">{t('plugins.none')}</Text> : (
                <List size="sm" spacing={2}>{detail.data.requires.map((q) => <List.Item key={q.id}>{q.id} <Code>{q.constraint}</Code> <Badge size="xs" color={REQ_COLOR[q.status]}>{t(`plugins.req.${q.status}`)}</Badge></List.Item>)}</List>
              )}
            </div>
            <div><Text size="sm" fw={600}>{t('plugins.required_by')}</Text><Text size="sm" c={detail.data.required_by.length ? undefined : 'dimmed'}>{detail.data.required_by.join(', ') || t('plugins.none')}</Text></div>
            {Object.keys(detail.data.suggests).length > 0 && (
              <div><Text size="sm" fw={600}>{t('plugins.suggests')}</Text><List size="sm">{Object.entries(detail.data.suggests).map(([id, why]) => <List.Item key={id}>{id}{why ? ` - ${why}` : ''}</List.Item>)}</List></div>
            )}
            {Object.keys(detail.data.frontends).length > 0 && (
              <div><Text size="sm" fw={600}>{t('plugins.frontends')}</Text><Text size="sm"><Code>{Object.values(detail.data.frontends).join(', ')}</Code></Text></div>
            )}
            <Group gap="lg">
              <div><Text size="xs" c="dimmed">{t('plugins.installed_at')}</Text><Text size="sm">{detail.data.installed_at ?? '-'}</Text></div>
              <div><Text size="xs" c="dimmed">{t('plugins.activated_at')}</Text><Text size="sm">{detail.data.activated_at ?? '-'}</Text></div>
            </Group>
            <div>
              <Text size="sm" fw={600}>{t('plugins.history')}</Text>
              <List size="sm" spacing={2}>{(detail.data.history ?? []).map((h, i) => <List.Item key={i}>{h.at} - {h.action}{h.detail ? ` (${h.detail})` : ''}</List.Item>)}</List>
            </div>
            {canInstall && detail.data.can.remove && detail.data.package && (
              packages?.mode === 'web'
                ? <Button color="red" variant="light" onClick={() => { setPending({ kind: 'remove', row: detail.data }); }}>{t('plugins.action.remove_package')}</Button>
                : <Text size="xs" c="dimmed">{t('plugins.packages.cli_only')} <Code>php artisan lasabro:plugin:remove {detail.data.id}</Code></Text>
            )}
          </Stack>
        )}
      </Drawer>

      {operationId && <OperationDrawer id={operationId} onClose={() => setOperationId(null)} onFinished={() => { void qc.invalidateQueries({ queryKey: ['plugins'] }); void invalidateNavigation(qc); }} />}

      {pending && (() => {
        const c = confirmText(pending);
        const needsPurge = pending.kind === 'uninstall' || pending.kind === 'remove';
        const blocked = needsPurge && purge && typed !== pending.row.id;
        return (
          <Modal opened onClose={close} title={c.title} centered size="md">
            {c.text && <Text size="sm" c="dimmed">{c.text}</Text>}
            <Stack gap="xs" mt="sm">
              {pending.kind === 'activate' && <Checkbox checked={adopt} onChange={(e) => setAdopt(e.currentTarget.checked)} label={t('plugins.adopt')} />}
              {needsPurge && <Checkbox checked={purge} onChange={(e) => setPurge(e.currentTarget.checked)} label={t('plugins.purge')} color="red" />}
              {needsPurge && purge && <TextInput value={typed} onChange={(e) => setTyped(e.currentTarget.value)} placeholder={t('plugins.purge_type', { id: pending.row.id })} aria-label={t('plugins.purge_type', { id: pending.row.id })} />}
            </Stack>
            <Group justify="flex-end" mt="lg">
              <Button variant="default" onClick={close}>{t('common.cancel')}</Button>
              <Button color={c.color} loading={run.isPending} disabled={blocked} onClick={() => run.mutate(pending)}>{c.label}</Button>
            </Group>
          </Modal>
        );
      })()}
    </>
  );
}

function PackagePanel({ mode, managers, canInstall, onStarted }: { mode: 'disabled' | 'cli' | 'web'; managers: string[]; canInstall: boolean; onStarted: (operationId: string) => void }) {
  const { t } = useTranslation();
  const [name, setName] = useState('');
  const [activate, setActivate] = useState(true);
  const [web, setWeb] = useState(false);
  const install = useMutation({
    mutationFn: async () => (await api.post<{ data: { id: string } }>('/plugins/packages/install', { package: name.trim(), activate, web })).data,
    onSuccess: (d) => onStarted(d.data.id),
    onError: toastError,
  });
  const runAudit = useMutation({
    mutationFn: async (manager: string) => (await api.post<{ data: { id: string } }>('/plugins/packages/audit', { manager })).data,
    onSuccess: (d) => onStarted(d.data.id),
    onError: toastError,
  });

  if (!canInstall) return null;
  return (
    <Paper withBorder p="md" mt="lg">
      <Text fw={600} mb="xs">{t('plugins.packages.title')}</Text>
      {mode === 'disabled' && <Alert color="gray">{t('plugins.packages.disabled')}</Alert>}
      {mode === 'cli' && <Alert color="gray">{t('plugins.packages.cli_only')} <Code>php artisan lasabro:plugin:require vendor/name --activate</Code></Alert>}
      {mode === 'web' && (
        <Stack gap="sm">
          <TextInput label={t('plugins.packages.name')} value={name} onChange={(e) => setName(e.currentTarget.value)} placeholder="lasabro/procurement" />
          <Group gap="lg">
            <Switch checked={activate} onChange={(e) => setActivate(e.currentTarget.checked)} label={t('plugins.packages.activate')} />
            {managers.includes('npm') && <Switch checked={web} onChange={(e) => setWeb(e.currentTarget.checked)} label={t('plugins.packages.web')} />}
          </Group>
          <Group gap="xs">
            <Button loading={install.isPending} disabled={name.trim() === ''} onClick={() => install.mutate()}>{t('plugins.packages.install')}</Button>
            {managers.map((m) => <Button key={m} variant="default" loading={runAudit.isPending && runAudit.variables === m} onClick={() => runAudit.mutate(m)}>{t('plugins.packages.audit', { manager: m })}</Button>)}
          </Group>
        </Stack>
      )}
    </Paper>
  );
}
