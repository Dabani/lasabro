import { useCallback, useEffect, useRef, useState, type KeyboardEvent } from 'react';
import { ActionIcon, Box, Text, Tooltip, UnstyledButton } from '@mantine/core';
import { useHover, useMergedRef } from '@mantine/hooks';
import { IconExternalLink, IconLayoutSidebarLeftExpand, IconStar } from '@tabler/icons-react';
import { Link, useLocation } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { type NavNode } from '@lasabro/kit';
import { iconFor } from '../lib/icons';
import { PANEL_ID, QUICK_CODE } from './NavPanel';
import { useNavigation } from './NavigationProvider';

export const RAIL_WIDTH = 72;

/** Puts keyboard focus back on a rail item (used when an overlay panel is dismissed with Escape). */
export function focusRailItem(code: string): void {
  Array.from(document.querySelectorAll<HTMLElement>('[data-rail-code]')).find((el) => el.dataset.railCode === code)?.focus();
}

export interface NavRailProps {
  /** Module of the page being shown, or QUICK_CODE when the page is in no module. */
  activeCode: string;
  /** Module the panel is showing: the previewed one, or the active one. */
  selectedCode: string;
  /** Whether the panel (docked, or as an overlay) is showing right now. */
  panelOpen: boolean;
  /** A group button or Quick access was activated. */
  onSelect: (code: string) => void;
}

interface Entry { code: string; node: NavNode | null }

interface ItemProps {
  entry: Entry;
  label: string;
  active: boolean;
  expanded: boolean;
  tabIndex: number;
  index: number;
  register: (index: number, el: HTMLElement | null) => void;
  onFocusItem: (index: number) => void;
  onSelect: (code: string) => void;
}

function RailItem({ entry, label, active, expanded, tabIndex, index, register, onFocusItem, onSelect }: ItemProps) {
  const { t } = useTranslation();
  const { hovered, ref: hoverRef } = useHover<HTMLElement>();
  // The ref callbacks must keep their identity between renders: useHover forgets the hover each time its ref callback is replaced.
  const track = useCallback((el: HTMLElement | null) => register(index, el), [register, index]);
  const merged = useMergedRef(hoverRef, track);
  const { node } = entry;
  const Icon = node ? iconFor(node.icon) : IconStar;
  const external = !!node && node.route === null && node.external_url !== null;
  const isLinkItem = !!node && (node.route !== null || node.external_url !== null);

  const box = {
    ref: merged,
    className: 'mantine-focus-auto',
    tabIndex,
    'data-rail-code': entry.code,
    'aria-current': active ? ('true' as const) : undefined,
    onFocus: () => onFocusItem(index),
    w: RAIL_WIDTH,
    h: 64,
    c: active ? 'var(--mantine-primary-color-light-color)' : undefined,
    bg: active ? 'var(--mantine-primary-color-light)' : hovered ? 'var(--mantine-color-default-hover)' : undefined,
    style: { display: 'flex', flexDirection: 'column' as const, alignItems: 'center', justifyContent: 'center', gap: 3, padding: '0 4px', borderRadius: 8 },
  };

  const content = (
    <>
      <Box pos="relative" lh={0}>
        <Icon size={22} stroke={1.7} aria-hidden />
        {external && <Box pos="absolute" top={-4} right={-10} lh={0}><IconExternalLink size={12} stroke={1.7} aria-hidden /></Box>}
      </Box>
      <Text fz={11} lh={1.2} ta="center" lineClamp={2} w="100%">{label}</Text>
    </>
  );

  return (
    <li style={{ listStyle: 'none' }}>
      <Tooltip label={label} position="right" openDelay={500}>
        {isLinkItem && node!.route !== null
          ? <UnstyledButton {...box} component={Link} to={node!.route}>{content}</UnstyledButton>
          : isLinkItem
            ? <UnstyledButton {...box} component="a" href={node!.external_url!} target={node!.open_in_new_tab ? '_blank' : undefined} rel="noopener noreferrer" title={t('nav.external')}>{content}</UnstyledButton>
            : <UnstyledButton {...box} component="button" type="button" aria-expanded={expanded} aria-controls={PANEL_ID} onClick={() => onSelect(entry.code)}>{content}</UnstyledButton>}
      </Tooltip>
    </li>
  );
}

/**
 * The narrow strip of module icons (R-56): Quick access first, then every level-1 node. Roving tabindex (one tab stop); arrows,
 * Home and End move between items without wrapping; Enter and Space activate.
 */
export function NavRail({ activeCode, selectedCode, panelOpen, onSelect }: NavRailProps) {
  const { t } = useTranslation();
  const { tree, label, panelCollapsed, setPanelCollapsed } = useNavigation();
  const { pathname } = useLocation();
  const refs = useRef<Array<HTMLElement | null>>([]);
  const [focused, setFocused] = useState<number | null>(null);

  const register = useCallback((index: number, el: HTMLElement | null) => { refs.current[index] = el; }, []);

  const entries: Entry[] = [{ code: QUICK_CODE, node: null }, ...tree.map((node) => ({ code: node.code, node }))];
  const activeIndex = Math.max(0, entries.findIndex((e) => e.code === activeCode));
  const stop = focused !== null && focused < entries.length ? focused : activeIndex;

  // A new page puts the tab stop back on its module.
  useEffect(() => setFocused(null), [pathname]);

  const move = (to: number) => {
    const el = refs.current[to];
    if (el) { setFocused(to); el.focus(); }
  };

  const onKeyDown = (e: KeyboardEvent<HTMLUListElement>) => {
    const current = refs.current.findIndex((el) => el === document.activeElement);
    if (current < 0) return;
    const last = entries.length - 1;
    if (e.key === 'ArrowDown') { e.preventDefault(); if (current < last) move(current + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (current > 0) move(current - 1); }
    else if (e.key === 'Home') { e.preventDefault(); move(0); }
    else if (e.key === 'End') { e.preventDefault(); move(last); }
    else if (e.key === ' ' && refs.current[current]?.tagName === 'A') { e.preventDefault(); refs.current[current]!.click(); }   // a link answers Enter by itself, not Space
  };

  return (
    <Box component="nav" aria-label={t('nav.primary')} style={{ width: RAIL_WIDTH, flexShrink: 0, display: 'flex', flexDirection: 'column', height: '100%', borderRight: '1px solid var(--mantine-color-default-border)' }}>
      <Box style={{ flex: 1, minHeight: 0, overflowY: 'auto', scrollbarWidth: 'thin' }}>
        <ul onKeyDown={onKeyDown} style={{ margin: 0, padding: 0 }}>
          {entries.map((entry, i) => (
            <RailItem
              key={entry.code}
              entry={entry}
              index={i}
              label={entry.node ? label(entry.node) : t('nav.quick')}
              active={entry.code === activeCode}
              expanded={panelOpen && entry.code === selectedCode}
              tabIndex={i === stop ? 0 : -1}
              register={register}
              onFocusItem={setFocused}
              onSelect={onSelect}
            />
          ))}
        </ul>
      </Box>
      {panelCollapsed && (
        <Box py="xs" style={{ display: 'flex', justifyContent: 'center', flexShrink: 0 }}>
          <ActionIcon variant="subtle" color="gray" size="lg" aria-label={t('nav.expand_panel')} onClick={() => void setPanelCollapsed(false)}>
            <IconLayoutSidebarLeftExpand size={20} aria-hidden />
          </ActionIcon>
        </Box>
      )}
    </Box>
  );
}
