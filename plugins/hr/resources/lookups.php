<?php

/**
 * Lookup types and values of Lasabro.Hr: [type code, type name, [[code, colour, icon, en, fr, rw, sw, sort?], ...]].
 * `sort` is only written where a type is shared by several plugins and the order must stay what it was. rw/sw labels are first-pass: have native speakers review them.
 */
return [
    ['employee_status', 'Employee status', [
        ['active', 'green', null, 'Active', 'Actif', 'Ikora', 'Anatumika'],
        ['on_leave', 'blue', null, 'On leave', 'En congé', 'Ari mu kiruhuko', 'Likizoni'],
        ['suspended', 'orange', null, 'Suspended', 'Suspendu', 'Yahagaritswe', 'Amesimamishwa'],
        ['terminated', 'gray', null, 'Left the organization', 'A quitté l\'organisation', 'Yavuye mu kigo', 'Ameondoka shirikani'],
    ]],
    ['employee_category', 'Employee category', [
        ['intern', 'gray', null, 'Intern', 'Stagiaire', 'Umwimenyereza', 'Mwanafunzi wa vitendo'],
        ['probation', 'yellow', null, 'Probation', 'Période d\'essai', 'Igihe cy\'igeragezwa', 'Majaribio'],
        ['contracted', 'green', null, 'Contracted', 'Sous contrat', 'Ufite amasezerano', 'Mkataba'],
        ['casual', 'blue', null, 'Casual worker', 'Travailleur occasionnel', 'Umukozi w\'igihe gito', 'Mfanyakazi wa muda'],
        ['volunteer', 'teal', null, 'Volunteer', 'Bénévole', 'Umukorerabushake', 'Mtu wa kujitolea'],
    ]],
    ['permission_group', 'Permission group', [
        ['hr', 'blue', null, 'People (HR)', 'Personnel (RH)', 'Abakozi (HR)', 'Watu (HR)', 2],
    ]],
];
