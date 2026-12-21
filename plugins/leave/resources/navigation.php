<?php

/**
 * Navigation of Lasabro.Leave: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['people.leave_me',    'people', 'IconBeach',                 '/leave/me',    'hr.leave.request', 13],
    ['people.leave_team',  'people', 'IconUsers',                 '/leave/team',  'hr.leave.view',    14],
    ['people.leave_setup', 'people', 'IconAdjustmentsHorizontal', '/leave/setup', 'hr.leave.manage',  15],
];
