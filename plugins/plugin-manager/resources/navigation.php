<?php

/**
 * Navigation of Lasabro.PluginManager: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['admin.plugins', 'admin.system', 'IconPuzzle', '/admin/plugins', 'plugins.view', 90],
];
