import { useEffect, useRef, useState } from 'react';
import { ActionIcon, Drawer, Group, Text, UnstyledButton, Stack } from '@mantine/core';
import { IconChevronLeft, IconChevronRight, IconStar } from '@tabler/icons-react';
import { Link, useLocation } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { isGroup, type NavNode } from '@lasabro/kit';
import { iconFor } from '../lib/icons';
import { QUICK_CODE } from './NavPanel';
import { ModuleSections } from './NavRow';
import { QuickAccess } from './QuickAccess';
import { useNavigation } from './NavigationProvider';

export interface NavDrawerProps { opened: boolean; onClose: () => void }

const ROW_STYLE = { display: 'flex', alignItems: 'center', gap: 12, width: '100%', height: 52, padding: '0 12px', borderRadius: 8 } as const;

/**
 * Navigation below the `md` breakpoint. View 1 lists Quick access and every module as 52 px rows; a group opens view 2 (back button,
 * then the module's sections exactly as the panel shows them, with the pin button always visible). Using a link, or any route change,
 * closes the drawer (R-60).
 */
export function NavDrawer({ opened, onClose }: NavDrawerProps) {
  const { t } = useTranslation();
  const { tree, label } = useNavigation();
  const { pathname } = useLocation();
  const [view, setView] = useState<string | null>(null);

  useEffect(() => { if (opened) setView(null); }, [opened]);
  // Only a change of route closes it (not the first render): `opened` and `onClose` are deliberately not dependencies.
  const lastPath = useRef(pathname);
  useEffect(() => {
    if (lastPath.current === pathname) return;
    lastPath.current = pathname;
    if (opened) onClose();
  }, [pathname]);

  const module = view !== null && view !== QUICK_CODE ? tree.find((n) => n.code === view) : undefined;
  const showingQuick = view === QUICK_CODE || (view !== null && !module);

  const moduleRow = (node: NavNode) => {
    const Icon = iconFor(node.icon);
    const inner = (
      <>
        <Icon size={22} stroke={1.7} aria-hidden />
        <Text style={{ flex: 1 }} truncate>{label(node)}</Text>
        {isGroup(node) && <IconChevronRight size={18} aria-hidden />}
      </>
    );
    if (isGroup(node)) return <UnstyledButton key={node.id} component="button" type="button" style={ROW_STYLE} onClick={() => setView(node.code)}>{inner}</UnstyledButton>;
    return node.route !== null
      ? <UnstyledButton key={node.id} component={Link} to={node.route} style={ROW_STYLE} onClick={onClose}>{inner}</UnstyledButton>
      : <UnstyledButton key={node.id} component="a" href={node.external_url!} target={node.open_in_new_tab ? '_blank' : undefined} rel="noopener noreferrer" title={t('nav.external')} style={ROW_STYLE} onClick={onClose}>{inner}</UnstyledButton>;
  };

  return (
    <Drawer opened={opened} onClose={onClose} position="left" size="min(86vw, 320px)" trapFocus returnFocus withCloseButton={false} title={t('nav.primary')}>
      {view === null ? (
        <Stack gap={2} component="nav" aria-label={t('nav.primary')}>
          <UnstyledButton component="button" type="button" style={ROW_STYLE} onClick={() => setView(QUICK_CODE)}>
            <IconStar size={22} stroke={1.7} aria-hidden />
            <Text style={{ flex: 1 }} truncate>{t('nav.quick')}</Text>
            <IconChevronRight size={18} aria-hidden />
          </UnstyledButton>
          {tree.map(moduleRow)}
        </Stack>
      ) : (
        <Stack gap="xs">
          <Group gap="xs" wrap="nowrap">
            <ActionIcon variant="subtle" color="gray" size="lg" aria-label={t('nav.back')} onClick={() => setView(null)}><IconChevronLeft size={20} aria-hidden /></ActionIcon>
            <Text fw={600} truncate>{showingQuick ? t('nav.quick') : label(module!)}</Text>
          </Group>
          <nav aria-label={showingQuick ? t('nav.quick') : label(module!)}>
            {showingQuick ? <QuickAccess onNavigate={onClose} alwaysShowPin /> : <ModuleSections module={module!} onNavigate={onClose} alwaysShowPin />}
          </nav>
        </Stack>
      )}
    </Drawer>
  );
}
