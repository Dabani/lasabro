<?php

/**
 * Permissions of Lasabro.Hr: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['employee.view', 'hr', 'View employees'],
    ['employee.manage', 'hr', 'Create and update employees'],
    ['employee.manage_sensitive', 'hr', 'Edit national ID and bank account'],
    ['employee.view_sensitive', 'hr', 'View national ID and bank account (audited)'],
];
