<?php

/**
 * Navigation of Lasabro.Portal: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['admin.client_portal', 'admin.system', 'IconWorld', '/admin/client-portal', 'client.manage', 7],
];
