import { useEffect, useRef, useState, type KeyboardEvent } from 'react';
import { ActionIcon, Badge, Box, Group, Menu, Text } from '@mantine/core';
import { DndContext, PointerSensor, closestCenter, useSensor, useSensors, type DragEndEvent } from '@dnd-kit/core';
import { SortableContext, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { IconChevronDown, IconChevronRight, IconDotsVertical, IconEye, IconEyeOff, IconGripVertical } from '@tabler/icons-react';
import { useTranslation } from 'react-i18next';
import { iconFor } from '@lasabro/ui/lib/icons';
import { find, indent, isGroupNode, moveDown, moveUp, outdent, placeByDrop, visibleRows } from './treeOps';
import type { StudioNode, Tree } from './types';

type Row = ReturnType<typeof visibleRows>[number];

export interface TreeEditorProps {
  tree: Tree;
  selectedId: string | null;
  expanded: ReadonlySet<string>;
  readOnly: boolean;
  badges: ReadonlyMap<string, { moved: boolean; renamed: boolean }>;
  nodeName: (n: StudioNode) => string;
  onSelect: (id: string) => void;
  onToggle: (id: string) => void;
  /** A structural change; `expand` is a group that has to be open to show the node. */
  onTree: (next: Tree, change: { focusId: string; expand?: string | null }) => void;
  onInvalid: () => void;
  onPatch: (id: string, patch: Partial<Pick<StudioNode, 'hidden'>>) => void;
  onRename: (id: string) => void;
  onChangeIcon: (id: string) => void;
  onReset: (id: string) => void;
  onDelete: (id: string) => void;
  /** Enter: the cursor goes to the details form. */
  onEnterDetails: () => void;
}

/**
 * The tree of every item (hidden and protected ones included). A flat list of `treeitem` rows with levels; one tab stop (roving);
 * keyboard moves and drag-and-drop both go through the pure functions of treeOps, so they obey the same rules (R-71).
 */
export function TreeEditor(p: TreeEditorProps) {
  const { t } = useTranslation();
  const rows = visibleRows(p.tree, p.expanded);
  const rowEls = useRef(new Map<string, HTMLElement>());
  const pendingFocus = useRef<string | null>(null);
  const [tabStop, setTabStop] = useState<string | null>(null);
  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 6 } }));

  const stop = rows.some((r) => r.node.id === tabStop) ? tabStop : (rows.some((r) => r.node.id === p.selectedId) ? p.selectedId : rows[0]?.node.id ?? null);

  // After a keyboard change the row sits somewhere else in the list: give it the focus back.
  useEffect(() => {
    if (pendingFocus.current === null) return;
    rowEls.current.get(pendingFocus.current)?.focus();
    pendingFocus.current = null;
  });

  const focusRow = (id: string | undefined) => { if (id) { setTabStop(id); rowEls.current.get(id)?.focus(); } };

  const apply = (id: string, next: Tree) => {
    if (next === p.tree) { p.onInvalid(); return; }
    pendingFocus.current = id;
    setTabStop(id);
    p.onTree(next, { focusId: id, expand: find(next, id)?.parent?.id ?? null });
  };

  const onKeyDown = (e: KeyboardEvent<HTMLElement>, row: Row, index: number) => {
    if (e.target !== e.currentTarget) return;   // keys typed in the row's own controls are theirs
    const { node } = row;
    const group = isGroupNode(node);
    const open = p.expanded.has(node.id);
    if (e.altKey) {
      if (p.readOnly) return;
      const op = { ArrowUp: moveUp, ArrowDown: moveDown, ArrowRight: indent, ArrowLeft: outdent }[e.key];
      if (!op) return;
      e.preventDefault();
      apply(node.id, op(p.tree, node.id));
      return;
    }
    switch (e.key) {
      case 'ArrowDown': e.preventDefault(); focusRow(rows[index + 1]?.node.id); break;
      case 'ArrowUp': e.preventDefault(); focusRow(rows[index - 1]?.node.id); break;
      case 'Home': e.preventDefault(); focusRow(rows[0]?.node.id); break;
      case 'End': e.preventDefault(); focusRow(rows[rows.length - 1]?.node.id); break;
      case 'ArrowRight':
        e.preventDefault();
        if (group && !open) p.onToggle(node.id);
        else if (group && node.children.length > 0) focusRow(node.children[0].id);
        break;
      case 'ArrowLeft':
        e.preventDefault();
        if (group && open) p.onToggle(node.id);
        else focusRow(row.parentId ?? undefined);
        break;
      case 'Enter': e.preventDefault(); p.onEnterDetails(); break;
    }
  };

  const onDragEnd = (e: DragEndEvent) => {
    if (!e.over || p.readOnly) return;
    const activeId = String(e.active.id);
    const next = placeByDrop(p.tree, rows, activeId, String(e.over.id), e.delta.x);
    if (next === null) { p.onInvalid(); return; }
    if (next !== p.tree) { setTabStop(activeId); p.onTree(next, { focusId: activeId, expand: find(next, activeId)?.parent?.id ?? null }); }
  };

  return (
    <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
      <SortableContext items={rows.map((r) => r.node.id)} strategy={verticalListSortingStrategy}>
        <Box role="tree" aria-label={t('navstudio.tab_structure')}>
          {rows.map((row, index) => (
            <TreeRow
              key={row.node.id}
              row={row}
              index={index}
              tabbable={row.node.id === stop}
              selected={row.node.id === p.selectedId}
              open={p.expanded.has(row.node.id)}
              setSize={find(p.tree, row.node.id)?.siblings.length ?? 1}
              position={(find(p.tree, row.node.id)?.index ?? 0) + 1}
              register={(el) => { if (el) rowEls.current.set(row.node.id, el); else rowEls.current.delete(row.node.id); }}
              onKeyDown={(e) => onKeyDown(e, row, index)}
              {...p}
            />
          ))}
        </Box>
      </SortableContext>
    </DndContext>
  );
}

interface RowProps extends TreeEditorProps {
  row: Row; index: number; tabbable: boolean; selected: boolean; open: boolean; setSize: number; position: number;
  register: (el: HTMLElement | null) => void; onKeyDown: (e: KeyboardEvent<HTMLElement>) => void;
}

function TreeRow(p: RowProps) {
  const { t } = useTranslation();
  const { node } = p.row;
  const { attributes, listeners, setNodeRef, setActivatorNodeRef, transform, transition, isDragging } = useSortable({ id: node.id, disabled: p.readOnly });
  const group = isGroupNode(node);
  const Icon = iconFor(node.icon);
  const name = p.nodeName(node);
  const badge = p.badges.get(node.id);
  const canUp = moveUp(p.tree, node.id) !== p.tree;
  const canDown = moveDown(p.tree, node.id) !== p.tree;
  const canIndent = indent(p.tree, node.id) !== p.tree;
  const canOutdent = outdent(p.tree, node.id) !== p.tree;

  return (
    <Group
      ref={(el: HTMLDivElement | null) => { setNodeRef(el); p.register(el); }}
      role="treeitem"
      aria-level={p.row.level}
      aria-setsize={p.setSize}
      aria-posinset={p.position}
      aria-expanded={group ? p.open : undefined}
      aria-selected={p.selected}
      aria-label={name}
      tabIndex={p.tabbable ? 0 : -1}
      wrap="nowrap"
      gap={6}
      h={40}
      pr="xs"
      bg={p.selected ? 'var(--mantine-primary-color-light)' : undefined}
      className="mantine-focus-auto"
      style={{ paddingLeft: 8 + (p.row.level - 1) * 22, borderRadius: 6, opacity: isDragging ? 0.55 : node.hidden ? 0.7 : 1, transform: transform ? `translate3d(${transform.x}px, ${transform.y}px, 0)` : undefined, transition }}
      onFocus={(e) => { if (e.target === e.currentTarget) p.onSelect(node.id); }}
      onClick={() => p.onSelect(node.id)}
      onKeyDown={p.onKeyDown}
    >
      {!p.readOnly && (
        <ActionIcon {...attributes} {...listeners} ref={setActivatorNodeRef} variant="subtle" color="gray" size="sm" tabIndex={-1} aria-label={t('navstudio.drag', { label: name })} style={{ cursor: 'grab', touchAction: 'none' }}>
          <IconGripVertical size={16} aria-hidden />
        </ActionIcon>
      )}
      {group
        ? (
          <ActionIcon variant="subtle" color="gray" size="sm" tabIndex={-1} aria-hidden onClick={(e) => { e.stopPropagation(); p.onToggle(node.id); }}>
            {p.open ? <IconChevronDown size={16} /> : <IconChevronRight size={16} />}
          </ActionIcon>
        )
        : <Box w={22} />}
      <Icon size={18} stroke={1.7} aria-hidden />
      <Text size="sm" fw={p.row.level === 1 ? 600 : 400} truncate style={{ flex: 1, minWidth: 0 }}>{name}</Text>
      <Group gap={4} wrap="nowrap" visibleFrom="sm">
        {node.is_custom && <Badge size="xs" variant="light">{t('navstudio.badge_custom')}</Badge>}
        {node.hidden && <Badge size="xs" variant="light" color="gray">{t('navstudio.badge_hidden')}</Badge>}
        {badge?.moved && <Badge size="xs" variant="light" color="grape">{t('navstudio.badge_moved')}</Badge>}
        {badge?.renamed && <Badge size="xs" variant="light" color="teal">{t('navstudio.badge_renamed')}</Badge>}
        {node.plugin_id && <Badge size="xs" variant="outline" color="gray">{t('navstudio.badge_plugin', { id: node.plugin_id })}</Badge>}
      </Group>
      <ActionIcon variant="subtle" color="gray" size="sm" tabIndex={p.tabbable ? 0 : -1} disabled={p.readOnly} aria-pressed={!node.hidden} aria-label={`${t('navstudio.visible')}: ${name}`}
        onClick={(e) => { e.stopPropagation(); p.onPatch(node.id, { hidden: !node.hidden }); }}>
        {node.hidden ? <IconEyeOff size={16} aria-hidden /> : <IconEye size={16} aria-hidden />}
      </ActionIcon>
      <Menu position="bottom-end" withinPortal>
        <Menu.Target>
          <ActionIcon variant="subtle" color="gray" size="sm" tabIndex={p.tabbable ? 0 : -1} disabled={p.readOnly} aria-label={t('navstudio.actions', { label: name })} onClick={(e) => e.stopPropagation()}>
            <IconDotsVertical size={16} aria-hidden />
          </ActionIcon>
        </Menu.Target>
        <Menu.Dropdown>
          <Menu.Item disabled={!canUp} onClick={() => p.onTree(moveUp(p.tree, node.id), { focusId: node.id })}>{t('navstudio.move_up')}</Menu.Item>
          <Menu.Item disabled={!canDown} onClick={() => p.onTree(moveDown(p.tree, node.id), { focusId: node.id })}>{t('navstudio.move_down')}</Menu.Item>
          <Menu.Item disabled={!canIndent} onClick={() => { const next = indent(p.tree, node.id); p.onTree(next, { focusId: node.id, expand: find(next, node.id)?.parent?.id ?? null }); }}>{t('navstudio.indent')}</Menu.Item>
          <Menu.Item disabled={!canOutdent} onClick={() => p.onTree(outdent(p.tree, node.id), { focusId: node.id })}>{t('navstudio.outdent')}</Menu.Item>
          <Menu.Divider />
          <Menu.Item onClick={() => p.onRename(node.id)}>{t('navstudio.rename')}</Menu.Item>
          <Menu.Item onClick={() => p.onChangeIcon(node.id)}>{t('navstudio.change_icon')}</Menu.Item>
          <Menu.Item onClick={() => p.onReset(node.id)}>{t('navstudio.reset')}</Menu.Item>
          {node.is_custom && <><Menu.Divider /><Menu.Item color="red" onClick={() => p.onDelete(node.id)}>{t('navstudio.delete_item')}</Menu.Item></>}
        </Menu.Dropdown>
      </Menu>
    </Group>
  );
}
