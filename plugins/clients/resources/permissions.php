<?php

/**
 * Permissions of Lasabro.Clients: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['client.view', 'clients', 'View clients'],
    ['client.manage', 'clients', 'Manage clients and contacts'],
];
