<?php

/**
 * Permissions of Lasabro.Compliance: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['backup.manage', 'assets', 'Record backup verifications'],
    ['training.view', 'reports', 'View own training and the training calendar'],
    ['training.manage', 'reports', 'Organise training and record attendance'],
    ['compliance.view', 'reports', 'View compliance information and legal references'],
    ['compliance.manage', 'reports', 'Manage compliance (retention rules, legal references, discrepancy reports)'],
];
