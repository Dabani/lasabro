import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Archive and records, each fetched on first visit. */
const pg = page;
const RecordsPage = pg(() => import('./pages/RecordsPage'), 'RecordsPage');
const ArchiveAccessPage = pg(() => import('./pages/ArchiveAccessPage'), 'ArchiveAccessPage');
const InventoryPage = pg(() => import('./pages/InventoryPage'), 'InventoryPage');
const DisposalPage = pg(() => import('./pages/DisposalPage'), 'DisposalPage');
const RetentionPage = pg(() => import('./pages/RetentionPage'), 'RetentionPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Archive',
  title: "Archive and records",
  routes: [
    { path: '/archive/records', component: RecordsPage, permission: 'archive.view' },
    { path: '/archive/access', component: ArchiveAccessPage, permission: 'archive.view' },
    { path: '/archive/inventory', component: InventoryPage, permission: 'archive.manage' },
    { path: '/archive/disposal', component: DisposalPage, permission: ['archive.manage', 'archive.approve_disposal'] },
    { path: '/archive/retention', component: RetentionPage, permission: 'archive.view' },
  ],
});
