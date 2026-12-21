<?php

/**
 * Navigation of Lasabro.Attendance: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['people.attendance_clock',  'people', 'IconClockHour4',            '/attendance/clock',  'hr.attendance.clock',  9],
    ['people.attendance_team',   'people', 'IconCalendarStats',         '/attendance/team',   'hr.attendance.view',   10],
    ['people.attendance_setup',  'people', 'IconAdjustmentsHorizontal', '/attendance/setup',  'hr.attendance.manage', 11],
    ['people.attendance_import', 'people', 'IconFileImport',            '/attendance/import', 'hr.attendance.manage', 12],
];
