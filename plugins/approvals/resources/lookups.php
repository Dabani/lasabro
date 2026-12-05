<?php

/**
 * Lookup types and values of Lasabro.Approvals: [type code, type name, [[code, colour, icon, en, fr, rw, sw, sort?], ...]].
 * `sort` is only written where a type is shared by several plugins and the order must stay what it was. rw/sw labels are first-pass: have native speakers review them.
 */
return [
    ['approval_status', 'Approval status', [
        ['pending', 'orange', null, 'Pending', 'En attente', 'Birategereje', 'Inasubiri'],
        ['approved', 'green', null, 'Approved', 'Approuvé', 'Byemejwe', 'Imeidhinishwa'],
        ['rejected', 'red', null, 'Rejected', 'Rejeté', 'Byanzwe', 'Imekataliwa'],
        ['returned', 'yellow', null, 'Returned for changes', 'Renvoyé pour modification', 'Byasubijwe ngo bikosorwe', 'Imerudishwa kwa marekebisho'],
        ['cancelled', 'gray', null, 'Cancelled', 'Annulé', 'Byahagaritswe', 'Imeghairiwa'],
    ]],
    ['approval_decision', 'Approval decision', [
        ['approve', 'green', null, 'Approve', 'Approuver', 'Emeza', 'Idhinisha'],
        ['reject', 'red', null, 'Reject', 'Rejeter', 'Anga', 'Kataa'],
        ['return', 'yellow', null, 'Return for changes', 'Renvoyer pour modification', 'Subiza inyuma', 'Rudisha kwa marekebisho'],
    ]],
    ['approval_step_type', 'Approval step type', [
        ['role', 'blue', null, 'Role', 'Rôle', 'Uruhare', 'Jukumu'],
        ['department_head', 'blue', null, 'Department head', 'Chef de département', 'Umukuru w\'ishami', 'Mkuu wa idara'],
        ['line_manager', 'blue', null, 'Line manager', 'Responsable hiérarchique', 'Umuyobozi uhita', 'Msimamizi wa moja kwa moja'],
        ['user', 'blue', null, 'Named person', 'Personne nommée', 'Umuntu wihariye', 'Mtu maalum'],
    ]],
    ['approval_subject_type', 'Approval subject type', [
        ['task_review', 'gray', null, 'Task review', 'Revue de tâche', 'Isuzuma ry\'umurimo', 'Mapitio ya kazi'],
        ['timesheet', 'gray', null, 'Timesheet', 'Feuille de temps', 'Urupapuro rw\'amasaha', 'Karatasi ya saa'],
        ['leave', 'gray', null, 'Leave request', 'Demande de congé', 'Gusaba ikiruhuko', 'Ombi la likizo'],
        ['trip', 'gray', null, 'Business trip', 'Mission', 'Urugendo rw\'akazi', 'Safari ya kikazi'],
        ['recruitment', 'gray', null, 'Recruitment', 'Recrutement', 'Gutanga akazi', 'Uajiri'],
        ['promotion', 'gray', null, 'Promotion', 'Promotion', 'Kuzamurwa mu ntera', 'Kupandishwa cheo'],
        ['contract', 'gray', null, 'Contract', 'Contrat', 'Amasezerano', 'Mkataba'],
        ['invoice', 'gray', null, 'Invoice', 'Facture', 'Inyemezabwishyu', 'Ankara'],
        ['payroll', 'gray', null, 'Payroll', 'Paie', 'Umushahara', 'Mishahara'],
        ['deletion_request', 'gray', null, 'Deletion request', 'Demande de suppression', 'Gusaba gusiba', 'Ombi la kufuta'],
        ['report_publication', 'gray', null, 'Report publication', 'Publication de rapport', 'Gutangaza raporo', 'Kuchapisha ripoti'],
        ['minutes_publication', 'gray', null, 'Minutes publication', 'Publication de procès-verbal', 'Gutangaza inyandiko-mvugo', 'Kuchapisha muhtasari'],
        ['procurement', 'gray', null, 'Procurement', 'Achats', 'Amasoko', 'Manunuzi'],
        ['rule_activation', 'gray', null, 'Rule activation', 'Activation de règle', 'Gukoresha itegeko', 'Kuwasha kanuni'],
    ]],
    ['permission_group', 'Permission group', [
        ['approvals', 'orange', null, 'Approvals', 'Approbations', 'Kwemeza', 'Idhini', 0],
    ]],
];
