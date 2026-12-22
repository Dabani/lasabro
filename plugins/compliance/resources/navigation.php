<?php

/**
 * Navigation of Lasabro.Compliance: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 *
 * The compliance group is declared here, by the plugin that Lasabro.Archive depends on; before 1.1.0 the Archive seeder created it.
 */
return [
    ['compliance',          null,         'IconShieldCheck',     null,                   null,              18],
    ['compliance.calendar', 'compliance', 'IconCalendarEvent',   '/compliance/calendar', 'compliance.view', 0],
    ['compliance.backups',  'compliance', 'IconDatabase',        '/compliance/backups',  'compliance.view', 2],
    ['compliance.training', 'compliance', 'IconSchool',          '/compliance/training', 'training.view',   3],
    ['compliance.audits',   'compliance', 'IconChecklist',       '/compliance/audits',   'compliance.view', 4],
    ['compliance.reports',  'compliance', 'IconReportAnalytics', '/compliance/reports',  'compliance.view', 5],
];
