<?php

/**
 * Lookup types and values of Lasabro.Rules: [type code, type name, [[code, colour, icon, en, fr, rw, sw, sort?], ...]].
 * `sort` is only written where a type is shared by several plugins and the order must stay what it was. rw/sw labels are first-pass: have native speakers review them.
 */
return [
    ['rule_domain', 'Rule domain', [
        ['approval', 'blue', null, 'Approval chains', 'Chaînes d\'approbation', 'Uburyo bwo kwemeza', 'Minyororo ya idhini'],
        ['procurement', 'blue', null, 'Procurement policy', 'Politique d\'achats', 'Politiki y\'amasoko', 'Sera ya manunuzi'],
        ['leave', 'blue', null, 'Leave and attendance', 'Congés et présence', 'Ikiruhuko n\'ubwitabire', 'Likizo na mahudhurio'],
        ['payroll', 'blue', null, 'Payroll', 'Paie', 'Umushahara', 'Mishahara'],
        ['billing', 'blue', null, 'Billing', 'Facturation', 'Kwishyuza', 'Utozaji'],
        ['portal', 'blue', null, 'Client portal', 'Portail client', 'Urubuga rw\'abakiriya', 'Lango la wateja'],
        ['records', 'blue', null, 'Records and retention', 'Archives et conservation', 'Ububiko n\'ikurikiranwa', 'Rekodi na uhifadhi'],
        ['notification', 'blue', null, 'Notifications', 'Notifications', 'Ubutumwa', 'Arifa'],
    ]],
    ['rule_status', 'Rule status', [
        ['draft', 'gray', null, 'Draft', 'Brouillon', 'Igenamigambi', 'Rasimu'],
        ['impact_check', 'yellow', null, 'Impact check', 'Contrôle d\'impact', 'Isuzuma ry\'ingaruka', 'Ukaguzi wa athari'],
        ['pending_approval', 'orange', null, 'Pending approval', 'En attente d\'approbation', 'Rirategereje kwemezwa', 'Inasubiri idhini'],
        ['active', 'green', null, 'Active', 'Actif', 'Rikora', 'Inatumika'],
        ['superseded', 'gray', null, 'Superseded', 'Remplacé', 'Ryasimbuwe', 'Imebadilishwa'],
        ['expired', 'gray', null, 'Expired', 'Expiré', 'Ryarangiye', 'Imeisha muda'],
    ]],
    ['rule_attribute', 'Rule attribute', [
        ['amount', 'blue', null, 'Amount', 'Montant', 'Amafaranga', 'Kiasi'],
        ['subject_type', 'blue', null, 'Subject type', 'Type de sujet', 'Ubwoko bw\'icyemezwa', 'Aina ya mada'],
        ['department', 'blue', null, 'Department', 'Département', 'Ishami', 'Idara'],
        ['method', 'blue', null, 'Method', 'Méthode', 'Uburyo', 'Njia'],
        ['budget_status', 'blue', null, 'Budget status', 'Statut budgétaire', 'Imiterere y\'ingengo y\'imari', 'Hali ya bajeti'],
        ['employee_category', 'blue', null, 'Employee category', 'Catégorie d\'employé', 'Icyiciro cy\'umukozi', 'Kundi la mfanyakazi'],
    ]],
    ['rule_operator', 'Rule operator', [
        ['eq', 'gray', null, 'equals', 'égal à', 'angana na', 'sawa na'],
        ['ne', 'gray', null, 'not equal to', 'différent de', 'ntiyangana na', 'si sawa na'],
        ['gte', 'gray', null, 'at least', 'au moins', 'nibura', 'angalau'],
        ['gt', 'gray', null, 'more than', 'plus de', 'birenze', 'zaidi ya'],
        ['lte', 'gray', null, 'at most', 'au plus', 'ntibirenza', 'si zaidi ya'],
        ['lt', 'gray', null, 'less than', 'moins de', 'bitageze kuri', 'chini ya'],
        ['between', 'gray', null, 'between', 'entre', 'hagati ya', 'kati ya'],
        ['in', 'gray', null, 'is one of', 'fait partie de', 'ari muri', 'ni miongoni mwa'],
    ]],
    ['rule_verification_status', 'Rule verification status', [
        ['unverified', 'red', null, 'Unverified', 'Non vérifié', 'Ntibyemejwe n\'amategeko', 'Haijathibitishwa'],
        ['verified', 'green', null, 'Verified and signed off', 'Vérifié et validé', 'Byemejwe kandi byashyizweho umukono', 'Imethibitishwa na kusainiwa'],
        ['not_required', 'gray', null, 'Not required', 'Non requis', 'Ntibisabwa', 'Haihitajiki'],
    ]],
    ['legal_bound', 'Statutory bound', [
        ['floor', 'blue', null, 'Minimum (floor)', 'Minimum (plancher)', 'Ntarengwa ntoya', 'Kiwango cha chini'],
        ['ceiling', 'blue', null, 'Maximum (ceiling)', 'Maximum (plafond)', 'Ntarengwa nini', 'Kiwango cha juu'],
    ]],
    ['permission_group', 'Permission group', [
        ['rules', 'orange', null, 'Rules & policies', 'Règles et politiques', 'Amategeko n\'amabwiriza', 'Kanuni na sera', 1],
    ]],
];
