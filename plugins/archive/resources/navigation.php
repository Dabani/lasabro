<?php

/**
 * Navigation of Lasabro.Archive: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 *
 * compliance.legal sits under the Compliance group (declared by Lasabro.Compliance, which this plugin requires) because it opens an archive screen and needs archive.view.
 */
return [
    ['archive',           null,         'IconArchive',        null,                 null,             12],
    ['archive.records',   'archive',    'IconFolders',        '/archive/records',   'archive.view',   1],
    ['archive.access',    'archive',    'IconDoorEnter',      '/archive/access',    'archive.view',   2],
    ['archive.inventory', 'archive',    'IconClipboardCheck', '/archive/inventory', 'archive.manage', 3],
    ['archive.disposal',  'archive',    'IconTrashX',         '/archive/disposal',  'archive.view',   4],
    ['archive.retention', 'archive',    'IconCalendarTime',   '/archive/retention', 'archive.view',   5],
    ['compliance.legal',  'compliance', 'IconScale',          '/compliance/legal',  'archive.view',   1],
];
