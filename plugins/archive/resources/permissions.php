<?php

/**
 * Permissions of Lasabro.Archive: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['archive.view', 'archive', 'View archive records'],
    ['archive.manage', 'archive', 'Manage archive records'],
    ['archive.approve_disposal', 'archive', 'Approve disposal'],
];
