import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Attendance, each fetched on first visit. */
const pg = page;
const ClockPage = pg(() => import('./pages/ClockPage'), 'ClockPage');
const TeamAttendancePage = pg(() => import('./pages/TeamAttendancePage'), 'TeamAttendancePage');
const AttendanceSetupPage = pg(() => import('./pages/AttendanceSetupPage'), 'AttendanceSetupPage');
const AttendanceImportPage = pg(() => import('./pages/AttendanceImportPage'), 'AttendanceImportPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Attendance',
  title: "Attendance",
  routes: [
    { path: '/attendance/clock', component: ClockPage, permission: 'hr.attendance.clock' },
    { path: '/attendance/team', component: TeamAttendancePage, permission: ['hr.attendance.view', 'hr.attendance.manage'] },
    { path: '/attendance/setup', component: AttendanceSetupPage, permission: 'hr.attendance.manage' },
    { path: '/attendance/import', component: AttendanceImportPage, permission: 'hr.attendance.manage' },
  ],
});
