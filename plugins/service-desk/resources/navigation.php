<?php

/**
 * Navigation of Lasabro.ServiceDesk: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['desk',                null,        'IconHeadset',       null,                null,                     10],
    ['desk.cases',          'desk',      'IconTicket',        '/cases',            'case.view_own',          1],
    ['desk.chats',          'desk',      'IconMessages',      '/support/chats',    'chat.moderate',          2],
    ['it',                  null,        'IconServer2',       null,                null,                     15],
    ['it.assets',           'it',        'IconDeviceLaptop',  null,                null,                     1],
    ['it.assets.register',  'it.assets', 'IconListDetails',   '/assets',           'asset.view',             1],
    ['it.assets.movements', 'it.assets', 'IconTruckDelivery', '/assets/movements', 'asset.request_movement', 2],
    ['it.access',           'it',        'IconUserShield',    '/access-register',  'access.view',            2],
    ['it.incidents',        'it',        'IconAlertTriangle', '/incidents',        'case.view_own',          3],
];
