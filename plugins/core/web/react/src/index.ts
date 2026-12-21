import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Core, each fetched on first visit. */
const pg = page;
const DashboardPage = pg(() => import('./pages/DashboardPage'), 'DashboardPage');
const UsersPage = pg(() => import('./pages/UsersPage'), 'UsersPage');
const RolesPage = pg(() => import('./pages/RolesPage'), 'RolesPage');
const NavigationStudioPage = pg(() => import('./pages/NavigationStudioPage'), 'NavigationStudioPage');
const OrganizationPage = pg(() => import('./pages/OrganizationPage'), 'OrganizationPage');
const DepartmentsPage = pg(() => import('./pages/DepartmentsPage'), 'DepartmentsPage');
const LocationsPage = pg(() => import('./pages/LocationsPage'), 'LocationsPage');
const LookupsPage = pg(() => import('./pages/LookupsPage'), 'LookupsPage');
const AuditLogPage = pg(() => import('./pages/AuditLogPage'), 'AuditLogPage');
const DepartmentAccessPage = pg(() => import('./pages/DepartmentAccessPage'), 'DepartmentAccessPage');
const ProfilePage = pg(() => import('./pages/ProfilePage'), 'ProfilePage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Core',
  title: "Core",
  routes: [
    { path: '/dashboard', component: DashboardPage, permission: 'dashboard.view' },
    { path: '/admin/users', component: UsersPage, permission: 'user.view' },
    { path: '/admin/roles', component: RolesPage, permission: 'role.view' },
    { path: '/admin/organization', component: OrganizationPage, permission: 'organization.view' },
    { path: '/admin/departments', component: DepartmentsPage, permission: 'department.view' },
    { path: '/admin/locations', component: LocationsPage, permission: 'location.view' },
    { path: '/admin/lookups', component: LookupsPage, permission: 'lookup.view' },
    { path: '/admin/navigation', component: NavigationStudioPage, permission: 'navigation.view' },
    { path: '/admin/audit-log', component: AuditLogPage, permission: 'audit_log.view' },
    { path: '/admin/department-access', component: DepartmentAccessPage, permission: 'scope.manage' },
    { path: '/profile', component: ProfilePage },
  ],
});
