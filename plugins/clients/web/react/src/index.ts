import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Clients, each fetched on first visit. */
const pg = page;
const ClientsPage = pg(() => import('./pages/ClientsPage'), 'ClientsPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Clients',
  title: "Clients",
  routes: [
    { path: '/clients', component: ClientsPage, permission: 'client.view' },
  ],
});
