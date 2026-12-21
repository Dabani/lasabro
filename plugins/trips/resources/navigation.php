<?php

/**
 * Navigation of Lasabro.Trips: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['people.trips',         'people', 'IconPlane',                 '/trips',         'hr.trip.request',   16],
    ['people.trips_finance', 'people', 'IconReceipt2',              '/trips/finance', 'hr.trip.finance',   17],
    ['people.trip_rates',    'people', 'IconAdjustmentsHorizontal', '/trips/rates',   'hr.trip.configure', 18],
];
