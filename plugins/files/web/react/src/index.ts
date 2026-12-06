import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Controlled files, each fetched on first visit. */
const pg = page;
const FilesPage = pg(() => import('./pages/FilesPage'), 'FilesPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Files',
  title: "Controlled files",
  routes: [
    { path: '/files', component: FilesPage, permission: 'file.view' },
  ],
});
