import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Reports, each fetched on first visit. */
const pg = page;
const ReportsPage = pg(() => import('./pages/ReportsPage'), 'ReportsPage');
const ReportViewPage = pg(() => import('./pages/ReportViewPage'), 'ReportViewPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Reports',
  title: "Reports",
  routes: [
    { path: '/reports', component: ReportsPage, permission: ['report.view', 'report.receive'] },
    { path: '/reports/:code', component: ReportViewPage, permission: ['report.view', 'report.receive'] },
  ],
});
