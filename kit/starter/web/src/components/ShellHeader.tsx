import { ActionIcon, AppShell, Button, Divider, Group, Kbd, Menu, Text, useComputedColorScheme, useMantineColorScheme } from '@mantine/core';
import { IconLogout, IconMoon, IconSearch, IconSun, IconUserCircle } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useAuth } from '@lasabro/ui/auth/AuthContext';
import { BrandLogo } from '@lasabro/ui/components/BrandLogo';
import { LanguageSwitcher } from '@lasabro/meetings-react/components/LanguageSwitcher';
import { NotificationBell } from '@/components/NotificationBell';
import { InstallPrompt } from '@/components/InstallPrompt';
import { UserAvatar } from '@lasabro/ui/components/UserAvatar';
import { Slot } from '@lasabro/kit-react';

const isApple = () => typeof navigator !== 'undefined' && /Mac|iPhone|iPad|iPod/.test(navigator.platform || navigator.userAgent);

export interface ShellHeaderProps {
  /** The burger of the layout (it opens that layout's mobile navigation). */
  burger?: ReactNode;
  /** When given, a search button is shown that calls it; the layouts that have a command palette pass its `open`. */
  onOpenSearch?: () => void;
}

/** The header every layout shares: brand, plugin slots, language, theme, notifications and the user menu. */
export function ShellHeader({ burger, onOpenSearch }: ShellHeaderProps) {
  const { t } = useTranslation();
  const { me, logout, can } = useAuth();
  const nav = useNavigate();
  const { setColorScheme } = useMantineColorScheme();
  const scheme = useComputedColorScheme('light');

  if (!me) return null;
  const topRole = [...me.roles].sort((a, b) => b.level - a.level)[0];

  return (
    <AppShell.Header>
      <Group h="100%" px="md" justify="space-between" wrap="nowrap">
        <Group wrap="nowrap">
          {burger}
          <BrandLogo name={me.organization.name} hasLogo={me.organization.has_logo} />
          <Slot name="header.left" can={can} />
        </Group>
        <Group gap="xs" wrap="nowrap">
          {onOpenSearch && (
            <Button variant="default" size="xs" aria-label={t('nav.search')} leftSection={<IconSearch size={16} aria-hidden />} rightSection={<Kbd visibleFrom="sm" size="xs">{isApple() ? '⌘K' : 'Ctrl K'}</Kbd>} onClick={onOpenSearch}>
              <Text span visibleFrom="sm" size="xs">{t('nav.search')}</Text>
            </Button>
          )}
          <Slot name="header.right" can={can} />
          <InstallPrompt />
          <LanguageSwitcher />
          <ActionIcon variant="subtle" size="lg" aria-label={t('common.theme')} onClick={() => setColorScheme(scheme === 'dark' ? 'light' : 'dark')}>
            {scheme === 'dark' ? <IconSun size={20} /> : <IconMoon size={20} />}
          </ActionIcon>
          <Slot name="header.tools" can={can} />   {/* the time tracker of Lasabro.TimeTracking, and anything another plugin adds */}
          <NotificationBell />
          <Menu position="bottom-end" width={230} shadow="md">
            <Menu.Target>
              <ActionIcon variant="transparent" size="lg" aria-label={me.name}>
                <UserAvatar userId={me.id} hasAvatar={me.has_avatar} name={me.name} size={34} />
              </ActionIcon>
            </Menu.Target>
            <Menu.Dropdown>
              <Menu.Label>
                <Text size="sm" fw={600} c="inherit" truncate>{me.name}</Text>
                <Text size="xs" c="dimmed" truncate>{topRole?.name} · {me.email}</Text>
              </Menu.Label>
              <Divider />
              <Menu.Item leftSection={<IconUserCircle size={16} />} onClick={() => nav('/profile')}>{t('profile.title')}</Menu.Item>
              <Menu.Item color="red" leftSection={<IconLogout size={16} />} onClick={() => void logout()}>{t('auth.sign_out')}</Menu.Item>
            </Menu.Dropdown>
          </Menu>
        </Group>
      </Group>
    </AppShell.Header>
  );
}
