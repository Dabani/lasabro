import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Client portal, each fetched on first visit. */
const pg = page;
const ClientPortalAdminPage = pg(() => import('./pages/ClientPortalAdminPage'), 'ClientPortalAdminPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Portal',
  title: "Client portal",
  routes: [
    { path: '/admin/client-portal', component: ClientPortalAdminPage, permission: 'client.manage' },
  ],
});
