import type { ComponentType } from 'react';
import { AppLayout } from './AppLayout';
import { RailLayout } from './RailLayout';

/**
 * Layouts the shell can use, by id. The active one is chosen by the theme token `layout`; an unknown id falls back to `sidebar`.
 * `sidebar` (the accordion sidebar) and `rail` (module rail + panel) ship with the shell. Register another layout here (or from a web plugin) and select it with the `appearance.layout` setting.
 */
export const layouts: Record<string, ComponentType> = {
  sidebar: AppLayout,
  rail: RailLayout,
};
