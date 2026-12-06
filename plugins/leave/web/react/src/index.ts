import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Leave, each fetched on first visit. */
const pg = page;
const MyLeavePage = pg(() => import('./pages/MyLeavePage'), 'MyLeavePage');
const TeamLeavePage = pg(() => import('./pages/TeamLeavePage'), 'TeamLeavePage');
const LeaveSetupPage = pg(() => import('./pages/LeaveSetupPage'), 'LeaveSetupPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Leave',
  title: "Leave",
  routes: [
    { path: '/leave/me', component: MyLeavePage, permission: 'hr.leave.request' },
    { path: '/leave/team', component: TeamLeavePage, permission: ['hr.leave.view', 'hr.leave.manage'] },
    { path: '/leave/setup', component: LeaveSetupPage, permission: ['hr.leave.manage', 'hr.leave.legal.manage', 'hr.leave.profile', 'rules.view'] },
  ],
});
