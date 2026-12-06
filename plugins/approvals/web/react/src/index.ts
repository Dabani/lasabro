import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Approvals, each fetched on first visit. */
const pg = page;
const ApprovalsPage = pg(() => import('./pages/ApprovalsPage'), 'ApprovalsPage');
const ApprovalFlowsPage = pg(() => import('./pages/ApprovalFlowsPage'), 'ApprovalFlowsPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Approvals',
  title: "Approvals",
  routes: [
    { path: '/approvals', component: ApprovalsPage, permission: ['approval.view', 'approval.act'] },
    { path: '/admin/approval-flows', component: ApprovalFlowsPage, permission: 'approval.configure' },
  ],
});
