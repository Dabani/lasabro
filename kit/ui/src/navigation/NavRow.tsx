import { useState, useId, type ReactNode } from 'react';
import { ActionIcon, Box, Group, NavLink, Stack, Text, Tooltip } from '@mantine/core';
import { useHover, useMediaQuery } from '@mantine/hooks';
import { IconExternalLink, IconStar, IconStarFilled } from '@tabler/icons-react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { MAX_FAVORITES, isLink, type NavNode } from '@lasabro/kit';
import { iconFor } from '../lib/icons';
import { useNavigation } from './NavigationProvider';

export interface NavRowProps {
  node: NavNode;
  /** Close whatever holds the row (overlay, drawer) once a link is used. */
  onNavigate?: () => void;
  /** Show the pin button all the time, not only on hover or focus (touch screens, the drawer). */
  alwaysShowPin?: boolean;
  /** Controls placed before the pin button (the favorites' move up / move down). */
  extra?: ReactNode;
}

/**
 * One destination of the panel or the drawer: 36 px high, icon, one-line label, optional trailing external-link mark, and the pin toggle.
 * The pin button is rendered only while the row is hovered or has focus inside it, and always while pinned (R-57).
 */
export function NavRow({ node, onNavigate, alwaysShowPin = false, extra }: NavRowProps) {
  const { t } = useTranslation();
  const { label: labelOf, trail, favorites, toggleFavorite } = useNavigation();
  const { hovered, ref } = useHover<HTMLDivElement>();
  const [focusWithin, setFocusWithin] = useState(false);
  const noHover = useMediaQuery('(hover: none)') ?? false;

  const Icon = iconFor(node.icon);
  const label = labelOf(node);
  const external = node.route === null && node.external_url !== null;
  const active = trail.length > 0 && trail[trail.length - 1].id === node.id;
  const pinned = favorites.has(node.code);
  const full = !pinned && favorites.size >= MAX_FAVORITES;
  const showPin = alwaysShowPin || noHover || pinned || hovered || focusWithin;

  const common = {
    label,
    variant: 'light' as const,
    active,
    leftSection: <Icon size={17} stroke={1.7} aria-hidden />,
    rightSection: external ? <IconExternalLink size={14} stroke={1.7} aria-hidden /> : undefined,
    'aria-current': active ? ('page' as const) : undefined,
    style: { height: 36, borderRadius: 8 },
    styles: { label: { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } },
    onClick: () => onNavigate?.(),
  };

  return (
    <Group
      ref={ref}
      gap={2}
      wrap="nowrap"
      onFocus={() => setFocusWithin(true)}
      onBlur={(e) => { if (!e.currentTarget.contains(e.relatedTarget as Node | null)) setFocusWithin(false); }}
    >
      <Tooltip label={label} position="right" openDelay={500} withinPortal>
        {external
          ? <NavLink {...common} component="a" href={node.external_url!} target={node.open_in_new_tab ? '_blank' : undefined} rel="noopener noreferrer" title={t('nav.external')} style={{ ...common.style, flex: 1 }} />
          : <NavLink {...common} component={Link} to={node.route!} style={{ ...common.style, flex: 1 }} />}
      </Tooltip>
      {extra}
      {showPin && (
        <Tooltip label={t('nav.favorites_full', { max: MAX_FAVORITES })} disabled={!full} withinPortal>
          <Box component="span" style={{ display: 'inline-flex' }}>
            <ActionIcon
              variant="subtle"
              color={pinned ? 'yellow' : 'gray'}
              size="md"
              aria-pressed={pinned}
              aria-label={pinned ? t('nav.unpin', { label }) : t('nav.pin', { label })}
              disabled={full}
              onClick={() => void toggleFavorite(node.code)}
            >
              {pinned ? <IconStarFilled size={16} aria-hidden /> : <IconStar size={16} aria-hidden />}
            </ActionIcon>
          </Box>
        </Tooltip>
      )}
    </Group>
  );
}

/** Section heading: 12 px, upper case, weight 600, dimmed. Its text is the name of the group it titles. */
export function SectionHeading({ id, children }: { id: string; children: ReactNode }) {
  return <Text id={id} role="presentation" fz={12} fw={600} tt="uppercase" c="dimmed" px="xs" pt="sm" pb={4}>{children}</Text>;
}

/**
 * The destinations of a module as the panel and the drawer show them: a link of level 2 is one row; a group of level 2 is a
 * section (heading, then its links). No accordions, nothing collapses (R-57).
 */
export function ModuleSections({ module, onNavigate, alwaysShowPin }: { module: NavNode; onNavigate?: () => void; alwaysShowPin?: boolean }) {
  const { label } = useNavigation();
  const uid = useId();
  return (
    <Stack gap={2} p="xs">
      {module.children.map((child) => isLink(child)
        ? <NavRow key={child.id} node={child} onNavigate={onNavigate} alwaysShowPin={alwaysShowPin} />
        : (
          <div key={child.id} role="group" aria-labelledby={`${uid}-${child.id}`}>
            <SectionHeading id={`${uid}-${child.id}`}>{label(child)}</SectionHeading>
            <Stack gap={2}>
              {child.children.map((leaf) => <NavRow key={leaf.id} node={leaf} onNavigate={onNavigate} alwaysShowPin={alwaysShowPin} />)}
            </Stack>
          </div>
        ))}
    </Stack>
  );
}
