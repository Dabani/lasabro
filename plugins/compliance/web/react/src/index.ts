import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Compliance, each fetched on first visit. */
const pg = page;
const ComplianceCalendarPage = pg(() => import('./pages/ComplianceCalendarPage'), 'ComplianceCalendarPage');
const BackupsPage = pg(() => import('./pages/BackupsPage'), 'BackupsPage');
const TrainingPage = pg(() => import('./pages/TrainingPage'), 'TrainingPage');
const AuditsPage = pg(() => import('./pages/AuditsPage'), 'AuditsPage');
const ManagementReportsPage = pg(() => import('./pages/ManagementReportsPage'), 'ManagementReportsPage');
const LegalReferencesPage = pg(() => import('./pages/LegalReferencesPage'), 'LegalReferencesPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Compliance',
  title: "Compliance",
  routes: [
    { path: '/compliance/calendar', component: ComplianceCalendarPage, permission: 'compliance.view' },
    { path: '/compliance/backups', component: BackupsPage, permission: ['backup.manage', 'compliance.view'] },
    { path: '/compliance/training', component: TrainingPage, permission: ['training.view', 'training.manage'] },
    { path: '/compliance/audits', component: AuditsPage, permission: 'compliance.view' },
    { path: '/compliance/reports', component: ManagementReportsPage, permission: ['report.receive', 'compliance.view'] },
    { path: '/compliance/legal', component: LegalReferencesPage, permission: 'archive.view' },
  ],
});
