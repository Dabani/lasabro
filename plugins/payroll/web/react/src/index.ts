import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Payroll, each fetched on first visit. */
const pg = page;
const PayrollSetupPage = pg(() => import('./pages/PayrollSetupPage'), 'PayrollSetupPage');
const PayrollRunsPage = pg(() => import('./pages/PayrollRunsPage'), 'PayrollRunsPage');
const PayrollRunDetailPage = pg(() => import('./pages/PayrollRunDetailPage'), 'PayrollRunDetailPage');
const PayslipPage = pg(() => import('./pages/PayslipPage'), 'PayslipPage');
const PayrollExportsPage = pg(() => import('./pages/PayrollExportsPage'), 'PayrollExportsPage');
const MyPayslipsPage = pg(() => import('./pages/MyPayslipsPage'), 'MyPayslipsPage');
const MyPayslipPage = pg(() => import('./pages/MyPayslipsPage'), 'MyPayslipPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Payroll',
  title: "Payroll",
  routes: [
    { path: '/payroll/setup', component: PayrollSetupPage, permission: ['hr.payroll.view', 'hr.payroll.configure', 'hr.payroll.verify', 'hr.payroll.prepare'] },
    { path: '/payroll/runs', component: PayrollRunsPage, permission: ['hr.payroll.view', 'hr.payroll.configure', 'hr.payroll.verify', 'hr.payroll.prepare', 'hr.payroll.review', 'hr.payroll.approve', 'hr.payroll.approve_md', 'hr.payroll.lock', 'hr.payroll.pay', 'hr.payroll.declare'] },
    { path: '/payroll/runs/:id', component: PayrollRunDetailPage, permission: ['hr.payroll.view', 'hr.payroll.configure', 'hr.payroll.verify', 'hr.payroll.prepare', 'hr.payroll.review', 'hr.payroll.approve', 'hr.payroll.approve_md', 'hr.payroll.lock', 'hr.payroll.pay', 'hr.payroll.declare'] },
    { path: '/payroll/payslips/:id', component: PayslipPage, permission: ['hr.payroll.view', 'hr.payroll.configure', 'hr.payroll.verify', 'hr.payroll.prepare', 'hr.payroll.review', 'hr.payroll.approve', 'hr.payroll.approve_md', 'hr.payroll.lock', 'hr.payroll.pay', 'hr.payroll.declare'] },
    { path: '/payroll/exports', component: PayrollExportsPage, permission: ['hr.payroll.export', 'hr.payroll.export.configure'] },
    { path: '/payroll/me', component: MyPayslipsPage, permission: 'hr.payslip.own' },
    { path: '/payroll/me/:id', component: MyPayslipPage, permission: 'hr.payslip.own' },
  ],
});
