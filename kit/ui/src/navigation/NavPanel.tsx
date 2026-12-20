import { ActionIcon, Box, Group, ScrollArea, Text } from '@mantine/core';
import { IconLayoutSidebarLeftCollapse, IconStar } from '@tabler/icons-react';
import { useTranslation } from 'react-i18next';
import { isLink } from '@lasabro/kit';
import { iconFor } from '../lib/icons';
import { ModuleSections } from './NavRow';
import { QuickAccess } from './QuickAccess';
import { useNavigation } from './NavigationProvider';

/** Code of the pseudo-module that opens the pinned and recent pages. It is never a real menu code (real codes cannot start with an underscore). */
export const QUICK_CODE = '__quick';
export const PANEL_ID = 'nav-panel';

export interface NavPanelProps {
  /** The module to show: a level-1 code, or QUICK_CODE. A module that is a link shows Quick access. */
  moduleCode: string;
  /** True when the panel floats over the page because it is not docked: there is nothing to collapse then. */
  overlay?: boolean;
  /** Called after a link of the panel is used (the overlay closes itself this way). */
  onNavigate?: () => void;
}

/** Moves keyboard focus to the first thing that can take it inside the panel. */
export function focusPanel(): void {
  window.setTimeout(() => {
    document.getElementById(PANEL_ID)?.querySelector<HTMLElement>('a[href], button:not([disabled])')?.focus();
  }, 0);
}

/** The column next to the rail: the destinations of the selected module, sections as headings, no accordions (R-57). */
export function NavPanel({ moduleCode, overlay = false, onNavigate }: NavPanelProps) {
  const { t } = useTranslation();
  const { tree, label, setPanelCollapsed } = useNavigation();
  const module = moduleCode === QUICK_CODE ? undefined : tree.find((n) => n.code === moduleCode);
  const quick = !module || isLink(module);
  const Icon = quick ? IconStar : iconFor(module.icon);
  const title = quick ? t('nav.quick') : label(module);

  return (
    <Box component="nav" id={PANEL_ID} aria-label={title} w="var(--lasabro-panel-width, 280px)" h="100%" style={{ display: 'flex', flexDirection: 'column', minHeight: 0 }}>
      <Group h={48} px="sm" justify="space-between" wrap="nowrap" style={{ flexShrink: 0 }}>
        <Group gap="xs" wrap="nowrap" style={{ minWidth: 0 }}>
          <Icon size={20} stroke={1.7} aria-hidden />
          <Text fw={600} truncate>{title}</Text>
        </Group>
        {!overlay && (
          <ActionIcon variant="subtle" color="gray" aria-label={t('nav.collapse_panel')} onClick={() => void setPanelCollapsed(true)}>
            <IconLayoutSidebarLeftCollapse size={18} aria-hidden />
          </ActionIcon>
        )}
      </Group>
      <ScrollArea style={{ flex: 1, minHeight: 0 }}>
        {quick ? <QuickAccess onNavigate={onNavigate} /> : <ModuleSections module={module} onNavigate={onNavigate} />}
      </ScrollArea>
    </Box>
  );
}
