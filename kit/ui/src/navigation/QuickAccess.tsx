import { useId } from 'react';
import { ActionIcon, Box, Button, Group, Stack, Text } from '@mantine/core';
import { IconArrowDown, IconArrowUp } from '@tabler/icons-react';
import { useTranslation } from 'react-i18next';
import { quickAccess } from '@lasabro/kit';
import { NavRow, SectionHeading } from './NavRow';
import { useNavigation } from './NavigationProvider';

/** What the panel and the drawer show for "Quick access" (and for a module that is a link): pinned pages, recent pages, a hint. */
export function QuickAccess({ onNavigate, alwaysShowPin }: { onNavigate?: () => void; alwaysShowPin?: boolean }) {
  const { t } = useTranslation();
  const { leaves, payload, recents, moveFavorite, clearRecents } = useNavigation();
  const uid = useId();
  const quick = quickAccess(leaves, payload?.favorites ?? [], recents);

  return (
    <Stack gap="xs" p="xs">
      <div role="group" aria-labelledby={`${uid}-fav`}>
        <SectionHeading id={`${uid}-fav`}>{t('nav.favorites')}</SectionHeading>
        {quick.favorites.length === 0
          ? <Text size="sm" c="dimmed" px="xs" py={4}>{t('nav.favorites_empty')}</Text>
          : (
            <Stack gap={2}>
              {quick.favorites.map(({ node }, i) => {
                return (
                  <NavRow
                    key={node.id}
                    node={node}
                    onNavigate={onNavigate}
                    alwaysShowPin={alwaysShowPin}
                    extra={(
                      <Group gap={0} wrap="nowrap">
                        <ActionIcon variant="subtle" color="gray" size="md" disabled={i === 0} aria-label={t('nav.move_up')} onClick={() => void moveFavorite(node.code, -1)}>
                          <IconArrowUp size={15} aria-hidden />
                        </ActionIcon>
                        <ActionIcon variant="subtle" color="gray" size="md" disabled={i === quick.favorites.length - 1} aria-label={t('nav.move_down')} onClick={() => void moveFavorite(node.code, 1)}>
                          <IconArrowDown size={15} aria-hidden />
                        </ActionIcon>
                      </Group>
                    )}
                  />
                );
              })}
            </Stack>
          )}
      </div>

      <div role="group" aria-labelledby={`${uid}-rec`}>
        <Group justify="space-between" wrap="nowrap" pr="xs">
          <SectionHeading id={`${uid}-rec`}>{t('nav.recent')}</SectionHeading>
          {quick.recents.length > 0 && <Button variant="subtle" size="compact-xs" onClick={() => void clearRecents()}>{t('nav.clear_recent')}</Button>}
        </Group>
        {quick.recents.length === 0
          ? <Text size="sm" c="dimmed" px="xs" py={4}>{t('nav.recent_empty')}</Text>
          : <Stack gap={2}>{quick.recents.map(({ node }) => <NavRow key={node.id} node={node} onNavigate={onNavigate} alwaysShowPin={alwaysShowPin} />)}</Stack>}
      </div>

      <Box px="xs" pt="xs"><Text size="xs" c="dimmed">{t('nav.search_hint')}</Text></Box>
    </Stack>
  );
}
