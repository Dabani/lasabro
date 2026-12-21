import { forwardRef, useMemo, useState } from 'react';
import { ActionIcon, Box, SimpleGrid, Text, TextInput, Tooltip } from '@mantine/core';
import { IconSearch } from '@tabler/icons-react';
import { useTranslation } from 'react-i18next';
import { ICON_NAMES, iconFor } from '@lasabro/ui/lib/icons';

const SHOWN = 120;

/** A searchable grid of the icons the navigation can use. The current one is highlighted. */
export const IconPicker = forwardRef<HTMLInputElement, { value: string | null; onChange: (name: string) => void; disabled?: boolean }>(function IconPicker({ value, onChange, disabled }, ref) {
  const { t } = useTranslation();
  const [query, setQuery] = useState('');
  const names = useMemo(() => {
    const q = query.trim().toLowerCase().replace(/^icon/, '');
    return ICON_NAMES.filter((n) => q === '' || n.toLowerCase().includes(q));
  }, [query]);

  return (
    <Box>
      <TextInput ref={ref} size="xs" mb="xs" value={query} onChange={(e) => setQuery(e.currentTarget.value)} aria-label={t('navstudio.search_icons')} placeholder={t('navstudio.search_icons')} leftSection={<IconSearch size={14} aria-hidden />} />
      {names.length === 0
        ? <Text size="sm" c="dimmed">{t('navstudio.no_icons')}</Text>
        : (
          <SimpleGrid cols={{ base: 6, sm: 8 }} spacing={4} role="group" aria-label={t('navstudio.icon')} mah={180} style={{ overflowY: 'auto' }}>
            {names.slice(0, SHOWN).map((name) => {
              const Icon = iconFor(name);
              const current = name === value;
              return (
                <Tooltip key={name} label={name} openDelay={400}>
                  <ActionIcon variant={current ? 'filled' : 'subtle'} color={current ? undefined : 'gray'} aria-label={name} aria-pressed={current} disabled={disabled} onClick={() => onChange(name)}>
                    <Icon size={18} aria-hidden />
                  </ActionIcon>
                </Tooltip>
              );
            })}
          </SimpleGrid>
        )}
    </Box>
  );
});
