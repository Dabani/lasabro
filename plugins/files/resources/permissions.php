<?php

/**
 * Permissions of Lasabro.Files: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['file.upload', 'files', 'Upload files'],
    ['file.view', 'files', 'View files'],
    ['file.download', 'files', 'Download files'],
    ['file.replace', 'files', 'Replace files'],
    ['file.archive', 'files', 'Archive files'],
    ['file.restore', 'files', 'Restore archived files'],
    ['file.delete_request', 'files', 'Request file deletion'],
    ['file.delete_approve', 'files', 'Approve / execute file deletion'],
    ['file.legal_hold', 'files', 'Place / release legal hold on files'],
];
