import { Box, Text } from '@mantine/core';
import { Fragment } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigation } from './NavigationProvider';

/**
 * Where the current page sits: module, section, page. Nothing for a page at the first level. Every entry is plain text (a group
 * has no page of its own); the last one is the current page (R-59).
 */
export function NavBreadcrumbs() {
  const { t } = useTranslation();
  const { trail, label } = useNavigation();
  if (trail.length < 2) return null;

  return (
    <Box component="nav" aria-label={t('nav.breadcrumb')} mb="sm">
      <Box component="ol" style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 6, listStyle: 'none', margin: 0, padding: 0 }}>
        {trail.map((node, i) => {
          const last = i === trail.length - 1;
          return (
            <Fragment key={node.id}>
              {i > 0 && <Text component="li" aria-hidden c="dimmed" size="sm" style={{ listStyle: 'none' }}>›</Text>}
              <Text component="li" size="sm" fw={last ? 600 : 400} c={last ? undefined : 'dimmed'} aria-current={last ? 'page' : undefined} style={{ listStyle: 'none' }}>{label(node)}</Text>
            </Fragment>
          );
        })}
      </Box>
    </Box>
  );
}
