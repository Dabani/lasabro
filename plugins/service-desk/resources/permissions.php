<?php

/**
 * Permissions of Lasabro.ServiceDesk: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['case.create', 'cases', 'Submit cases'],
    ['case.view_own', 'cases', 'View own cases'],
    ['case.view_all', 'cases', 'View all cases'],
    ['case.comment', 'cases', 'Comment on cases'],
    ['case.assign', 'cases', 'Assign cases'],
    ['case.update_status', 'cases', 'Change case status'],
    ['case.close', 'cases', 'Close cases'],
    ['case.notify_new', 'cases', 'Receive alerts (email/SMS) for new cases'],
    ['chat.use', 'chat', 'Use live chat'],
    ['chat.moderate', 'chat', 'Moderate / answer chats'],
    ['asset.view', 'assets', 'View IT assets'],
    ['asset.manage', 'assets', 'Manage IT assets'],
    ['asset.approve_movement', 'assets', 'Approve equipment movement'],
    ['asset.request_movement', 'assets', 'Request equipment movement'],
    ['access.view', 'access', 'View the access control register'],
    ['access.manage', 'access', 'Grant, review and revoke system access'],
    ['incident.manage', 'cases', 'Manage incidents (containment, root cause, breach notices)'],
];
