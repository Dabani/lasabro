<?php

/**
 * Lookup types and values of Lasabro.ServiceDesk: [type code, type name, [[code, colour, icon, en, fr, rw, sw, sort?], ...]].
 * `sort` is only written where a type is shared by several plugins and the order must stay what it was. rw/sw labels are first-pass: have native speakers review them.
 */
return [
    ['permission_group', 'Permission group', [
        ['cases', 'green', null, 'Cases & activity', 'Dossiers et activités', 'Ibibazo n\'ibikorwa', 'Kesi na shughuli', 5],
        ['chat', 'green', null, 'Chat', 'Chat', 'Ikiganiro', 'Gumzo', 6],
        ['assets', 'green', null, 'IT assets', 'Actifs informatiques', 'Ibikoresho bya IT', 'Mali za TEHAMA', 9],
    ]],
];
