import { AppShell, Burger, ScrollArea } from '@mantine/core';
import { useDisclosure } from '@mantine/hooks';
import { Outlet } from 'react-router-dom';
import { useAuth } from '@lasabro/ui/auth/AuthContext';
import { SidebarMenu } from '@/components/SidebarMenu';
import { OfflineBanner } from '@/components/OfflineBanner';
import { RouteBoundary } from '@/components/RouteBoundary';
import { ShellHeader } from '@/components/ShellHeader';
import { Slot, useKit } from '@lasabro/kit-react';

export function AppLayout() {
  const { me, can } = useAuth();
  const [opened, { toggle, close }] = useDisclosure(false);
  const { theme } = useKit();

  if (!me) return null;

  return (
    <AppShell header={{ height: theme.tokens.headerHeight }} navbar={{ width: theme.tokens.navbarWidth, breakpoint: 'md', collapsed: { mobile: !opened } }} padding={{ base: 'sm', sm: 'md', lg: 'lg' }}>
      <ShellHeader burger={<Burger opened={opened} onClick={toggle} hiddenFrom="md" size="sm" aria-label="Menu" />} />

      <AppShell.Navbar p="sm">
        <AppShell.Section grow component={ScrollArea}><SidebarMenu onNavigate={close} /></AppShell.Section>
        <Slot name="sidebar.bottom" can={can} />
      </AppShell.Navbar>

      <AppShell.Main>
        <OfflineBanner />
        <Slot name="page.header" can={can} />
        <RouteBoundary><Outlet /></RouteBoundary>
        <Slot name="page.footer" can={can} />
        <Slot name="shell.floating" can={can} />   {/* the support chat of Lasabro.ServiceDesk (needs chat.use) */}
      </AppShell.Main>
    </AppShell>
  );
}
