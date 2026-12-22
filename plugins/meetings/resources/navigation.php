<?php

/**
 * Navigation of Lasabro.Meetings: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['meetings',           null,       'IconCalendarEvent', null,              null,                  45],
    ['meetings.list',      'meetings', 'IconCalendarEvent', '/meetings',       'meeting.view',        1],
    ['meetings.rooms',     'meetings', 'IconDoor',          '/meetings/rooms', 'meeting.room.manage', 2],
    ['meetings.minutes',   'meetings', 'IconFileText',      '/minutes',        'meeting.view',        3],
    ['meetings.followups', 'meetings', 'IconChecklist',     '/follow-ups',     'meeting.view',        4],
    ['meetings.events',    'meetings', 'IconConfetti',      '/events',         'event.view',          5],
];
