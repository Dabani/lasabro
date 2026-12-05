<?php

/**
 * Lookup types and values of Lasabro.Core: [type code, type name, [[code, colour, icon, en, fr, rw, sw, sort?], ...]].
 * `sort` is only written where a type is shared by several plugins and the order must stay what it was. rw/sw labels are first-pass: have native speakers review them.
 */
return [
    ['organization_status', 'Organization status', [
        ['active', 'green', null, 'Active', 'Actif', 'Ikora', 'Inatumika'],
        ['suspended', 'red', null, 'Suspended', 'Suspendu', 'Yahagaritswe', 'Imesimamishwa'],
    ]],
    ['user_status', 'User status', [
        ['active', 'green', null, 'Active', 'Actif', 'Ikora', 'Inatumika'],
        ['invited', 'orange', null, 'Invited', 'Invité', 'Yatumiwe', 'Amealikwa'],
        ['suspended', 'red', null, 'Suspended', 'Suspendu', 'Yahagaritswe', 'Amesimamishwa'],
    ]],
    ['membership_status', 'Membership status', [
        ['active', 'green', null, 'Active', 'Actif', 'Ikora', 'Inatumika'],
        ['inactive', 'gray', null, 'Inactive', 'Inactif', 'Ntikora', 'Haitumiki'],
    ]],
    ['audit_outcome', 'Audit outcome', [
        ['success', 'green', null, 'Success', 'Succès', 'Byagenze neza', 'Mafanikio'],
        ['failure', 'red', null, 'Failure', 'Échec', 'Ntibyagenze neza', 'Imeshindwa'],
    ]],
    ['setting_value_type', 'Setting value type', [
        ['string', 'gray', null, 'Text', 'Texte', 'Inyandiko', 'Maandishi'],
        ['integer', 'gray', null, 'Integer', 'Entier', 'Umubare wuzuye', 'Nambari kamili'],
        ['decimal', 'gray', null, 'Decimal', 'Décimal', 'Umubare w\'icumi', 'Desimali'],
        ['boolean', 'gray', null, 'Yes / No', 'Oui / Non', 'Yego / Oya', 'Ndiyo / Hapana'],
        ['date', 'gray', null, 'Date', 'Date', 'Itariki', 'Tarehe'],
    ]],
    ['widget_type', 'Dashboard widget type', [
        ['welcome', 'blue', null, 'Welcome', 'Bienvenue', 'Murakaza neza', 'Karibu'],
        ['stat_card', 'blue', null, 'Statistic card', 'Carte statistique', 'Ikarita y\'imibare', 'Kadi ya takwimu'],
        ['bar_chart', 'green', null, 'Bar chart', 'Histogramme', 'Igishushanyo cy\'inkingi', 'Chati ya safu'],
        ['line_chart', 'green', null, 'Line chart', 'Courbe', 'Igishushanyo cy\'umurongo', 'Chati ya mstari'],
        ['donut_chart', 'green', null, 'Donut chart', 'Anneau', 'Igishushanyo cy\'uruziga', 'Chati ya duara'],
        ['list', 'gray', null, 'List', 'Liste', 'Urutonde', 'Orodha'],
    ]],
    ['location_type', 'Location type', [
        ['site', 'blue', 'IconMapPin', 'Site', 'Site', 'Ahantu', 'Eneo'],
        ['building', 'blue', 'IconBuilding', 'Building', 'Bâtiment', 'Inyubako', 'Jengo'],
        ['floor', 'teal', 'IconStairs', 'Floor', 'Étage', 'Etaje', 'Ghorofa'],
        ['room', 'teal', 'IconDoor', 'Room', 'Salle', 'Icyumba', 'Chumba'],
        ['cabinet', 'orange', 'IconArchive', 'Cabinet', 'Armoire', 'Akabati', 'Kabati'],
        ['shelf', 'orange', 'IconBooks', 'Shelf', 'Étagère', 'Ikibaho', 'Rafu'],
    ]],
    ['timezone', 'Time zone', [
        ['Africa/Kigali', 'gray', null, 'Africa/Kigali (CAT)', 'Africa/Kigali (CAT)', 'Africa/Kigali (CAT)', 'Africa/Kigali (CAT)'],
        ['Africa/Nairobi', 'gray', null, 'Africa/Nairobi (EAT)', 'Africa/Nairobi (EAT)', 'Africa/Nairobi (EAT)', 'Africa/Nairobi (EAT)'],
        ['Africa/Dar_es_Salaam', 'gray', null, 'Africa/Dar es Salaam (EAT)', 'Africa/Dar es Salaam (EAT)', 'Africa/Dar es Salaam (EAT)', 'Africa/Dar es Salaam (EAT)'],
        ['Africa/Kampala', 'gray', null, 'Africa/Kampala (EAT)', 'Africa/Kampala (EAT)', 'Africa/Kampala (EAT)', 'Africa/Kampala (EAT)'],
        ['Europe/Paris', 'gray', null, 'Europe/Paris (CET)', 'Europe/Paris (CET)', 'Europe/Paris (CET)', 'Europe/Paris (CET)'],
        ['UTC', 'gray', null, 'UTC', 'UTC', 'UTC', 'UTC'],
    ]],
    ['currency', 'Currency', [
        ['RWF', 'gray', null, 'RWF - Rwandan franc', 'RWF - Rwandan franc', 'RWF - Rwandan franc', 'RWF - Rwandan franc'],
        ['USD', 'gray', null, 'USD - US dollar', 'USD - US dollar', 'USD - US dollar', 'USD - US dollar'],
        ['EUR', 'gray', null, 'EUR - Euro', 'EUR - Euro', 'EUR - Euro', 'EUR - Euro'],
        ['KES', 'gray', null, 'KES - Kenyan shilling', 'KES - Kenyan shilling', 'KES - Kenyan shilling', 'KES - Kenyan shilling'],
        ['TZS', 'gray', null, 'TZS - Tanzanian shilling', 'TZS - Tanzanian shilling', 'TZS - Tanzanian shilling', 'TZS - Tanzanian shilling'],
        ['UGX', 'gray', null, 'UGX - Ugandan shilling', 'UGX - Ugandan shilling', 'UGX - Ugandan shilling', 'UGX - Ugandan shilling'],
    ]],
    ['date_format', 'Date format', [
        ['d/m/Y', 'gray', null, 'DD/MM/YYYY', 'DD/MM/YYYY', 'DD/MM/YYYY', 'DD/MM/YYYY'],
        ['Y-m-d', 'gray', null, 'YYYY-MM-DD', 'YYYY-MM-DD', 'YYYY-MM-DD', 'YYYY-MM-DD'],
        ['m/d/Y', 'gray', null, 'MM/DD/YYYY', 'MM/DD/YYYY', 'MM/DD/YYYY', 'MM/DD/YYYY'],
    ]],
    ['scope_level', 'Data scope level', [
        ['own', 'gray', null, 'Own records', 'Ses propres enregistrements', 'Ibye gusa', 'Rekodi zake'],
        ['team', 'blue', null, 'Team (own department)', 'Équipe (son département)', 'Itsinda (ishami rye)', 'Timu (idara yake)'],
        ['department', 'blue', null, 'Department and sub-departments', 'Département et sous-départements', 'Ishami n\'amashami arikorera', 'Idara na idara ndogo'],
        ['organization', 'red', null, 'Whole organization', 'Toute l\'organisation', 'Ikigo cyose', 'Shirika zima'],
    ]],
    ['permission_group', 'Permission group', [
        ['dashboard', 'blue', null, 'Dashboard', 'Tableau de bord', 'Ikibaho', 'Dashibodi', 0],
        ['organization', 'blue', null, 'Organization', 'Organisation', 'Ikigo', 'Shirika', 1],
        ['access', 'blue', null, 'Users & roles', 'Utilisateurs et rôles', 'Abakoresha n\'uruhare', 'Watumiaji na majukumu', 2],
        ['reference', 'blue', null, 'Reference data', 'Données de référence', 'Amakuru y\'ibanze', 'Data rejea', 3],
        ['audit', 'blue', null, 'Audit & data', 'Audit et données', 'Igenzura n\'amakuru', 'Ukaguzi na data', 4],
        ['reports', 'green', null, 'Reports', 'Rapports', 'Raporo', 'Ripoti', 10],
    ]],
];
