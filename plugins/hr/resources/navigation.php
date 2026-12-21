<?php

/**
 * Navigation of Lasabro.Hr: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 *
 * The people group and people.employees are declared once, here; Attendance, Leave, Payroll, Recruitment and Trips add their screens under people.
 */
return [
    ['people',                    null,     'IconUsersGroup', null,                     null,                40],
    ['people.employees',          'people', 'IconId',         '/hr/employees',          'employee.view',     1],
    ['people.positions',          'people', 'IconSitemap',    '/hr/positions',          'employee.view',     2],
    ['people.employment_changes', 'people', 'IconTimeline',   '/hr/employment-changes', 'hr.history.manage', 3],
    ['people.reviews',            'people', 'IconStars',      '/hr/reviews',            'hr.self.view',      4],
    ['people.my_employment',      'people', 'IconUser',       '/me/employment',         'hr.self.view',      5],
];
