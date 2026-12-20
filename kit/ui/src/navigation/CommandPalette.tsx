import { useEffect, useId, useMemo, useRef, useState, type KeyboardEvent } from 'react';
import { Box, Group, Input, Modal, Text, VisuallyHidden } from '@mantine/core';
import { useHotkeys } from '@mantine/hooks';
import { IconExternalLink, IconSearch, IconStarFilled } from '@tabler/icons-react';
import { useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { quickAccess, searchLinks, type NavLeaf } from '@lasabro/kit';
import { iconFor } from '../lib/icons';
import { useNavigation } from './NavigationProvider';

export interface CommandPaletteProps {
  opened: boolean;
  onOpen: () => void;
  onClose: () => void;
}

interface Section { key: string; heading: string | null; leaves: NavLeaf[] }

/**
 * Ctrl/Cmd+K: find any page of the user's own navigation by typing. It searches only the resolved tree, so it can never show
 * a page the user may not see (R-58). Mounted once, by the layout.
 */
export function CommandPalette({ opened, onOpen, onClose }: CommandPaletteProps) {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const { leaves, payload, recents, label, favorites, recordVisit } = useNavigation();
  const uid = useId();
  const listId = `${uid}-list`;
  const [query, setQuery] = useState('');
  const [active, setActive] = useState(0);
  const listRef = useRef<HTMLDivElement>(null);

  // mod+K opens it from anywhere, also from inside a text field; Mantine leaves rich-text editors (contenteditable) alone.
  useHotkeys([['mod+K', () => onOpen(), { preventDefault: true }]], []);

  useEffect(() => { if (opened) { setQuery(''); setActive(0); } }, [opened]);

  const pinned = payload?.favorites ?? [];
  const sections = useMemo<Section[]>(() => {
    if (query.trim() === '') {
      const quick = quickAccess(leaves, pinned, recents);
      return [
        { key: 'fav', heading: t('nav.favorites'), leaves: quick.favorites },
        { key: 'rec', heading: t('nav.recent'), leaves: quick.recents },
      ].filter((s) => s.leaves.length > 0);
    }
    const hits = searchLinks(leaves, query, { label, favorites: pinned, recents, lang: i18n.language });
    return [{ key: 'hits', heading: null, leaves: hits.map((h) => h.leaf) }];
  }, [query, leaves, pinned, recents, label, i18n.language, t]);

  const flat = useMemo(() => sections.flatMap((s) => s.leaves), [sections]);
  const optionId = (i: number) => `${uid}-opt-${i}`;
  const current = flat.length === 0 ? -1 : Math.min(active, flat.length - 1);

  useEffect(() => { setActive(0); }, [query]);
  useEffect(() => { if (current >= 0) document.getElementById(optionId(current))?.scrollIntoView?.({ block: 'nearest' }); }, [current]);

  const open = (leaf: NavLeaf, newTab: boolean) => {
    const { node } = leaf;
    onClose();
    if (node.route === null) { window.open(node.external_url!, '_blank', 'noopener,noreferrer'); return; }
    if (newTab) { window.open(window.location.origin + node.route, '_blank', 'noopener'); return; }
    navigate(node.route);
    recordVisit(node.code);
  };

  const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
    const last = flat.length - 1;
    if (e.key === 'ArrowDown') { e.preventDefault(); if (last >= 0) setActive(current >= last ? 0 : current + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (last >= 0) setActive(current <= 0 ? last : current - 1); }
    else if (e.key === 'Home') { e.preventDefault(); setActive(0); }
    else if (e.key === 'End') { e.preventDefault(); if (last >= 0) setActive(last); }
    else if (e.key === 'Enter') { e.preventDefault(); if (current >= 0) open(flat[current], e.ctrlKey || e.metaKey); }
  };

  const count = flat.length;
  const typed = query.trim() !== '';
  let index = -1;

  return (
    <Modal.Root opened={opened} onClose={onClose} size={560} yOffset="12vh" trapFocus returnFocus>
      <Modal.Overlay />
      <Modal.Content aria-label={t('nav.search')}>
        <Modal.Body p={0}>
          <Box p="sm" style={{ borderBottom: '1px solid var(--mantine-color-default-border)' }}>
            <Input
              data-autofocus
              role="combobox"
              aria-expanded={count > 0}
              aria-controls={listId}
              aria-activedescendant={current >= 0 ? optionId(current) : undefined}
              aria-autocomplete="list"
              aria-label={t('nav.search')}
              placeholder={t('nav.search_placeholder')}
              leftSection={<IconSearch size={16} aria-hidden />}
              value={query}
              onChange={(e) => setQuery(e.currentTarget.value)}
              onKeyDown={onKeyDown}
            />
          </Box>

          <VisuallyHidden><div aria-live="polite">{t('nav.palette_count', { count })}</div></VisuallyHidden>

          <Box ref={listRef} id={listId} role="listbox" aria-label={t('nav.search')} mah={360} style={{ overflowY: 'auto' }} p="xs">
            {sections.map((section) => (
              <div key={section.key} role={section.heading ? 'group' : undefined} aria-label={section.heading ?? undefined}>
                {section.heading && <Text fz={12} fw={600} tt="uppercase" c="dimmed" px="xs" pt="xs" pb={4} aria-hidden>{section.heading}</Text>}
                {section.leaves.map((leaf) => {
                  index += 1;
                  const i = index;
                  const { node } = leaf;
                  const Icon = iconFor(node.icon);
                  const selected = i === current;
                  const where = leaf.trail.slice(0, -1).map(label).join(' › ');
                  return (
                    <Group
                      key={node.id}
                      id={optionId(i)}
                      role="option"
                      aria-selected={selected}
                      wrap="nowrap"
                      gap="sm"
                      px="sm"
                      h={40}
                      bg={selected ? 'var(--mantine-primary-color-light)' : undefined}
                      style={{ borderRadius: 8, cursor: 'pointer' }}
                      onMouseMove={() => { if (!selected) setActive(i); }}
                      onClick={(e) => open(leaf, e.ctrlKey || e.metaKey)}
                    >
                      <Icon size={17} stroke={1.7} aria-hidden />
                      <Text size="sm" truncate style={{ flexShrink: 0, maxWidth: '60%' }}>{label(node)}</Text>
                      <Text size="xs" c="dimmed" truncate style={{ flex: 1, minWidth: 0 }}>{where}</Text>
                      {favorites.has(node.code) && <IconStarFilled size={14} aria-hidden />}
                      {node.route === null && <IconExternalLink size={14} aria-hidden />}
                    </Group>
                  );
                })}
              </div>
            ))}
            {count === 0 && (
              <Text size="sm" c="dimmed" p="md" ta="center">{typed ? t('nav.palette_none', { query: query.trim() }) : t('nav.search_hint')}</Text>
            )}
          </Box>

          <Box px="md" py={8} style={{ borderTop: '1px solid var(--mantine-color-default-border)' }}>
            <Text size="xs" c="dimmed">{t('nav.palette_keys')}</Text>
          </Box>
        </Modal.Body>
      </Modal.Content>
    </Modal.Root>
  );
}

