/** English texts and a `t` for the navigation tests. Kept apart from test-helpers so that mocking react-i18next never has to load the provider. */
/** The English texts of the shell keys; tests find things by what a person would read. */
export const EN: Record<string, string> = {
  'nav.skip': 'Skip to main content', 'nav.primary': 'Main navigation', 'nav.quick': 'Quick access', 'nav.favorites': 'Favorites',
  'nav.recent': 'Recent pages', 'nav.favorites_empty': 'Pin pages with the star to find them quickly.', 'nav.recent_empty': 'Pages you open will appear here.',
  'nav.clear_recent': 'Clear', 'nav.pin': 'Pin {{label}}', 'nav.unpin': 'Unpin {{label}}', 'nav.favorites_full': 'You can pin up to {{max}} pages.',
  'nav.move_up': 'Move up', 'nav.move_down': 'Move down', 'nav.collapse_panel': 'Hide menu panel', 'nav.expand_panel': 'Show menu panel',
  'nav.back': 'Back to all modules', 'nav.breadcrumb': 'Breadcrumb', 'nav.external': 'Opens in a new tab', 'nav.search': 'Search pages',
  'nav.search_placeholder': 'Search pages and settings…', 'nav.search_hint': 'Press Ctrl K to search every page.', 'nav.palette_count': '{{count}} results',
  'nav.palette_none': 'No page matches “{{query}}”.', 'nav.palette_keys': 'Enter to open · Ctrl Enter for a new tab · Esc to close', 'nav.error.save': 'Could not save your navigation settings.',
};
export const translate = (key: string, opts?: Record<string, unknown>): string => {
  const text = EN[key] ?? (opts?.defaultValue as string | undefined) ?? key;
  return text.replace(/\{\{(\w+)\}\}/g, (_, k: string) => String(opts?.[k] ?? ''));
};
export const lang = { current: 'en' };
export const i18nMock = { useTranslation: () => ({ t: translate, i18n: { language: lang.current } }) };


