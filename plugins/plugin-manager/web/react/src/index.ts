import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Plugin Manager, each fetched on first visit. */
const pg = page;
const PluginsPage = pg(() => import('./pages/PluginsPage'), 'PluginsPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.PluginManager',
  title: "Plugin Manager",
  routes: [
    { path: '/admin/plugins', component: PluginsPage, permission: 'plugins.view' },
  ],
});
