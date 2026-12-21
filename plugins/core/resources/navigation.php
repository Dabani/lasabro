<?php

/**
 * Navigation of Lasabro.Core: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['dashboard',          null,                 'IconLayoutDashboard', '/dashboard',               'dashboard.view',    1],
    ['admin',              null,                 'IconSettings',        null,                       null,                90],
    ['admin.access',       'admin',              'IconShieldLock',      null,                       null,                1],
    ['admin.users',        'admin.access',       'IconUsers',           '/admin/users',             'user.view',         1],
    ['admin.roles',        'admin.access',       'IconKey',             '/admin/roles',             'role.view',         2],
    ['admin.dept_access',  'admin.access',       'IconSitemap',         '/admin/department-access', 'scope.manage',      3],
    ['admin.organization', 'admin',              'IconBuilding',        null,                       null,                2],
    ['admin.org_profile',  'admin.organization', 'IconId',              '/admin/organization',      'organization.view', 1],
    ['admin.departments',  'admin.organization', 'IconSitemap',         '/admin/departments',       'department.view',   2],
    ['admin.locations',    'admin.organization', 'IconMapPin',          '/admin/locations',         'location.view',     3],
    ['admin.system',       'admin',              'IconAdjustments',     null,                       null,                3],
    ['admin.lookups',      'admin.system',       'IconListDetails',     '/admin/lookups',           'lookup.view',       1],
    ['admin.audit',        'admin.system',       'IconHistory',         '/admin/audit-log',         'audit_log.view',    2],
    ['admin.navigation',   'admin.system',       'IconLayoutSidebar',   '/admin/navigation',        'navigation.view',   8],
];
