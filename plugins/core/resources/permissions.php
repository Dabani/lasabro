<?php

/**
 * Permissions of Lasabro.Core: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['dashboard.view', 'dashboard', 'View dashboard'],
    ['organization.view', 'organization', 'View organization profile'],
    ['organization.update', 'organization', 'Update organization profile'],
    ['user.view', 'access', 'View users'],
    ['user.create', 'access', 'Create / invite users'],
    ['user.update', 'access', 'Update users'],
    ['user.suspend', 'access', 'Suspend / reactivate users'],
    ['role.view', 'access', 'View roles and permissions'],
    ['role.manage', 'access', 'Create and configure roles'],
    ['lookup.view', 'reference', 'View lookup tables'],
    ['lookup.manage', 'reference', 'Manage lookup values'],
    ['department.view', 'reference', 'View departments'],
    ['department.manage', 'reference', 'Manage departments'],
    ['location.view', 'reference', 'View locations'],
    ['location.manage', 'reference', 'Manage locations'],
    ['audit_log.view', 'audit', 'View audit log'],
    ['data.export', 'audit', 'Export list data'],
    ['data.import', 'audit', 'Import list data'],
    ['scope.manage', 'access', 'Assign department scope and department heads'],
    ['scope.organization', 'access', 'Organization-wide data scope'],
    ['navigation.view', 'organization', 'View navigation profiles and preview them'],
    ['navigation.manage', 'organization', 'Create and edit navigation profiles, custom links and role assignments'],
];
