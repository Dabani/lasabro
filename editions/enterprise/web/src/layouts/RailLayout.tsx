import { useEffect, useState, type CSSProperties } from 'react';
import { AppShell, Box, Burger, Portal } from '@mantine/core';
import { useDisclosure } from '@mantine/hooks';
import { Outlet, useLocation } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useAuth } from '@lasabro/ui/auth/AuthContext';
import { CommandPalette, NavBreadcrumbs, NavDrawer, NavPanel, NavRail, NavigationProvider, QUICK_CODE, RAIL_WIDTH, focusPanel, focusRailItem, useNavigation } from '@lasabro/ui/navigation';
import { Slot, useKit } from '@lasabro/kit-react';
import { OfflineBanner } from '@/components/OfflineBanner';
import { RouteBoundary } from '@/components/RouteBoundary';
import { ShellHeader } from '@/components/ShellHeader';

const PANEL_MIN = 240;
const PANEL_MAX = 320;

/**
 * Layout `rail`: a strip of module icons at the left edge and, next to it, the destinations of the selected module. Below `md`
 * both give way to a drawer. Select it with the organization setting `appearance.layout` (D-04).
 */
export function RailLayout() {
  return <NavigationProvider><RailShell /></NavigationProvider>;
}

function RailShell() {
  const { t } = useTranslation();
  const { me, can } = useAuth();
  const { theme } = useKit();
  const { trail, panelCollapsed, recordVisit } = useNavigation();
  const { pathname } = useLocation();
  const [drawerOpened, drawer] = useDisclosure(false);
  const [paletteOpened, palette] = useDisclosure(false);
  const [previewCode, setPreviewCode] = useState<string | null>(null);
  const [overlayOpen, setOverlayOpen] = useState(false);

  const activeCode = trail[0]?.code ?? QUICK_CODE;
  const selectedCode = previewCode ?? activeCode;
  const panelDocked = !panelCollapsed;
  const panelOpen = panelDocked || overlayOpen;

  // A new page ends any preview and closes the floating panel.
  useEffect(() => { setPreviewCode(null); setOverlayOpen(false); }, [pathname]);

  // Every page that is a link of the tree goes to the recent list (the provider skips external links, repeats and unknown pages).
  const visitedCode = trail.length > 0 ? trail[trail.length - 1].code : null;
  useEffect(() => { if (visitedCode !== null) recordVisit(visitedCode); }, [visitedCode]);   // only a different page counts: recordVisit changes identity with every state update

  // The floating panel gives way to Escape and hands focus back to the rail item that opened it (R-56).
  useEffect(() => {
    if (!overlayOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key !== 'Escape') return;
      setOverlayOpen(false);
      focusRailItem(selectedCode);
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [overlayOpen, selectedCode]);

  if (!me) return null;

  const panelWidth = Math.min(PANEL_MAX, Math.max(PANEL_MIN, theme.tokens.navbarWidth));
  const vars = { '--lasabro-rail-width': `${RAIL_WIDTH}px`, '--lasabro-panel-width': `clamp(${PANEL_MIN}px, ${theme.tokens.navbarWidth}px, ${PANEL_MAX}px)` } as CSSProperties;

  const select = (code: string) => {
    if (panelDocked) { setPreviewCode(code); focusPanel(); return; }
    if (overlayOpen && selectedCode === code) { setOverlayOpen(false); return; }
    setPreviewCode(code);
    setOverlayOpen(true);
    focusPanel();
  };

  return (
    <>
      <a className="lasabro-skip" href="#main">{t('nav.skip')}</a>
      <AppShell
        style={vars}
        header={{ height: theme.tokens.headerHeight }}
        navbar={{ width: RAIL_WIDTH + (panelDocked ? panelWidth : 0), breakpoint: 'md', collapsed: { mobile: true } }}
        padding={{ base: 'sm', sm: 'md', lg: 'lg' }}
      >
        <ShellHeader onOpenSearch={palette.open} burger={<Burger opened={drawerOpened} onClick={drawer.toggle} hiddenFrom="md" size="sm" aria-label={t('nav.primary')} />} />

        <AppShell.Navbar>
          <Box visibleFrom="md" h="100%" style={{ display: 'flex', flexDirection: 'column', minHeight: 0 }}>
            <Slot name="sidebar.top" can={can} />
            <Box style={{ display: 'flex', flex: 1, minHeight: 0 }}>
              <NavRail activeCode={activeCode} selectedCode={selectedCode} panelOpen={panelOpen} onSelect={select} />
              {panelDocked && (
                <Box style={{ display: 'flex', flexDirection: 'column', flex: 1, minWidth: 0, borderRight: '1px solid var(--mantine-color-default-border)' }}>
                  <Box style={{ flex: 1, minHeight: 0 }}><NavPanel moduleCode={selectedCode} /></Box>
                  <Slot name="sidebar.bottom" can={can} />
                </Box>
              )}
            </Box>
          </Box>
        </AppShell.Navbar>

        <AppShell.Main id="main" tabIndex={-1}>
          <OfflineBanner />
          <NavBreadcrumbs />
          <Slot name="page.header" can={can} />
          <RouteBoundary><Outlet /></RouteBoundary>
          <Slot name="page.footer" can={can} />
          <Slot name="shell.floating" can={can} />   {/* the support chat of Lasabro.ServiceDesk (needs chat.use) */}
        </AppShell.Main>
      </AppShell>

      {overlayOpen && !panelDocked && (
        <Portal>
          <Box visibleFrom="md" onClick={() => setOverlayOpen(false)} style={{ position: 'fixed', inset: 0, zIndex: 'calc(var(--mantine-z-index-app) + 1)' as unknown as number }} />
          <Box
            visibleFrom="md"
            bg="var(--mantine-color-body)"
            style={{ ...vars, position: 'fixed', top: theme.tokens.headerHeight, left: RAIL_WIDTH, bottom: 0, width: 'var(--lasabro-panel-width)', zIndex: 'calc(var(--mantine-z-index-app) + 2)' as unknown as number, borderRight: '1px solid var(--mantine-color-default-border)', boxShadow: 'var(--mantine-shadow-md)' }}
          >
            <NavPanel moduleCode={selectedCode} overlay onNavigate={() => setOverlayOpen(false)} />
          </Box>
        </Portal>
      )}

      <NavDrawer opened={drawerOpened} onClose={drawer.close} />
      <CommandPalette opened={paletteOpened} onOpen={palette.open} onClose={palette.close} />
    </>
  );
}
