<?php

/**
 * Permissions of Lasabro.Approvals: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['approval.view', 'approvals', 'View own approval requests'],
    ['approval.act', 'approvals', 'Decide approvals assigned to me'],
    ['approval.view_all', 'approvals', 'Oversight of all approval requests'],
    ['approval.configure', 'approvals', 'Configure approval flows'],
];
