import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Recruitment, each fetched on first visit. */
const pg = page;
const RequisitionsPage = pg(() => import('./pages/RequisitionsPage'), 'RequisitionsPage');
const RecruitmentPage = pg(() => import('./pages/RecruitmentPage'), 'RecruitmentPage');
const InterviewsPage = pg(() => import('./pages/InterviewsPage'), 'InterviewsPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Recruitment',
  title: "Recruitment",
  routes: [
    { path: '/hr/requisitions', component: RequisitionsPage, permission: ['hr.requisition.create', 'hr.requisition.approve', 'hr.recruitment.manage'] },
    { path: '/hr/recruitment', component: RecruitmentPage, permission: 'hr.recruitment.manage' },
    { path: '/hr/interviews', component: InterviewsPage, permission: ['hr.interview.score', 'hr.recruitment.manage'] },
  ],
});
