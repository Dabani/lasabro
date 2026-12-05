<?php

/**
 * Permissions of Lasabro.Reports: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['report.view', 'reports', 'View reports'],
    ['report.receive', 'reports', 'Receive management reports (training, audit)'],
    ['report.export', 'reports', 'Export reports'],
];
