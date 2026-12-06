import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Human resources, each fetched on first visit. */
const pg = page;
const EmployeesPage = pg(() => import('./pages/EmployeesPage'), 'EmployeesPage');
const PositionsPage = pg(() => import('./pages/PositionsPage'), 'PositionsPage');
const EmploymentChangesPage = pg(() => import('./pages/EmploymentChangesPage'), 'EmploymentChangesPage');
const ReviewsPage = pg(() => import('./pages/ReviewsPage'), 'ReviewsPage');
const MyEmploymentPage = pg(() => import('./pages/MyEmploymentPage'), 'MyEmploymentPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Hr',
  title: "Human resources",
  routes: [
    { path: '/hr/employees', component: EmployeesPage, permission: 'employee.view' },
    { path: '/hr/positions', component: PositionsPage, permission: ['employee.view', 'hr.structure.manage'] },
    { path: '/hr/employment-changes', component: EmploymentChangesPage, permission: 'hr.history.manage' },
    { path: '/hr/reviews', component: ReviewsPage, permission: ['hr.reviews.manage', 'hr.reviews.write', 'hr.self.view'] },
    { path: '/me/employment', component: MyEmploymentPage, permission: 'hr.self.view' },
  ],
});
