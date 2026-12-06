import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Service desk and IT operations, each fetched on first visit. */
const pg = page;
const AssetsPage = pg(() => import('./pages/AssetsPage'), 'AssetsPage');
const MovementsPage = pg(() => import('./pages/MovementsPage'), 'MovementsPage');
const AccessRegisterPage = pg(() => import('./pages/AccessRegisterPage'), 'AccessRegisterPage');
const IncidentsPage = pg(() => import('./pages/IncidentsPage'), 'IncidentsPage');
const CasesPage = pg(() => import('./pages/CasesPage'), 'CasesPage');
const CaseDetailPage = pg(() => import('./pages/CaseDetailPage'), 'CaseDetailPage');
const SupportChatsPage = pg(() => import('./pages/SupportChatsPage'), 'SupportChatsPage');
const ChatWidget = pg(() => import('./components/ChatWidget'), 'ChatWidget');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.ServiceDesk',
  title: "Service desk and IT operations",
  slots: { 'shell.floating': [{ id: 'service-desk.chat', component: ChatWidget, permission: 'chat.use' }] },
  routes: [
    { path: '/assets', component: AssetsPage, permission: 'asset.view' },
    { path: '/assets/movements', component: MovementsPage, permission: 'asset.request_movement' },
    { path: '/access-register', component: AccessRegisterPage, permission: 'access.view' },
    { path: '/incidents', component: IncidentsPage, permission: 'case.view_own' },
    { path: '/cases', component: CasesPage, permission: 'case.view_own' },
    { path: '/cases/:id', component: CaseDetailPage, permission: 'case.view_own' },
    { path: '/support/chats', component: SupportChatsPage, permission: 'chat.moderate' },
  ],
});
