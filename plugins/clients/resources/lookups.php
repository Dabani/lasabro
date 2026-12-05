<?php

/**
 * Lookup types and values of Lasabro.Clients: [type code, type name, [[code, colour, icon, en, fr, rw, sw, sort?], ...]].
 * `sort` is only written where a type is shared by several plugins and the order must stay what it was. rw/sw labels are first-pass: have native speakers review them.
 */
return [
    ['client_status', 'Client status', [
        ['prospect', 'gray', null, 'Prospect', 'Prospect', 'Ushobora kuba umukiriya', 'Mtarajiwa'],
        ['active', 'green', null, 'Active', 'Actif', 'Ikora', 'Anatumika'],
        ['suspended', 'orange', null, 'Suspended', 'Suspendu', 'Yahagaritswe', 'Amesimamishwa'],
        ['archived', 'gray', null, 'Archived', 'Archivé', 'Yabitswe', 'Amehifadhiwa'],
    ]],
    ['permission_group', 'Permission group', [
        ['clients', 'blue', null, 'Clients', 'Clients', 'Abakiriya', 'Wateja', 3],
    ]],
];
