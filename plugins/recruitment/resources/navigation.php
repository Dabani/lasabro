<?php

/**
 * Navigation of Lasabro.Recruitment: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['people.requisitions', 'people', 'IconClipboardList', '/hr/requisitions', 'hr.requisition.create', 6],
    ['people.recruitment',  'people', 'IconUserSearch',    '/hr/recruitment',  'hr.recruitment.manage', 7],
    ['people.interviews',   'people', 'IconCalendarEvent', '/hr/interviews',   'hr.interview.score',    8],
];
