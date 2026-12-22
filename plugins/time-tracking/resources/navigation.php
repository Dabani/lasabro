<?php

/**
 * Navigation of Lasabro.TimeTracking: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['time',             null,           'IconClock', '/time',             'time.track', 13],
    ['admin.rate_cards', 'admin.system', 'IconCoin',  '/admin/rate-cards', 'rates.view', 5],
];
