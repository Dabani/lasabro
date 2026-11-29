<?php

// Notification texts. Placeholders: :ref :title :user :priority :status :app
return [
    'open' => 'Fungura ku rubuga',
    'footer' => 'Iyi mesaje yoherejwe mu buryo bwikora. Ntukayisubize.',
    'chat_escalated' => 'Ngiye kukugeza ku mukozi w\'ubufasha. Tegereza gato.',
    'file_delete_requested' => [
        'title' => 'Hasabwe gusiba dosiye',
        'body' => ':user yasabye gusiba dosiye « :file ». Yifungure wemeze cyangwa wange.',
    ],
    'file_delete_decided' => [
        'title' => 'Ubusabe bwo gusiba :decision',
        'body' => 'Ubusabe bwo gusiba « :file » bwarasuzumwe na :user.',
    ],
    'record_transfer_due' => [
        'title' => 'Inyandiko zatinze kwimurirwa mu bubiko',
        'body' => ':count inyandiko zidakora zarengeje igihe cyo kwimurirwa mu bubiko.',
    ],
    'record_retention_due' => [
        'title' => 'Inyandiko zigomba gusuzumwa ngo zisibwe',
        'body' => ':count inyandiko zabitswe zageze ku iherezo ry\'igihe cyo kubikwa.',
    ],
    'archive_access_requested' => [
        'title' => 'Ubusabe bwo kwinjira mu bubiko :ref',
        'body' => ':user arasaba kubona inyandiko :ref.',
    ],
    'archive_access_decided' => [
        'title' => 'Kwinjira mu bubiko :decision',
        'body' => ':user: ubusabe bwawe ku nyandiko :ref bwasuzumwe: :decision.',
    ],
    'inventory_discrepancy' => [
        'title' => 'Itandukaniro mu ibarura: :title',
        'body' => ':missing inyandiko ntizabonetse mu ibarura « :title » (ryagenzuwe na :user).',
    ],
    'disposal_proposed' => [
        'title' => 'Itsinda ry\'isibwa :ref',
        'body' => ':user yatanze inyandiko :count ngo zisibwe. Hakenewe uburenganzira bwawe.',
    ],
    'disposal_decided' => [
        'title' => 'Itsinda ry\'isibwa :ref :decision',
        'body' => 'Icyifuzo cyawe cy\'isibwa :ref cyasuzumwe na :user: :decision.',
    ],
    'backup_issue' => [
        'title' => 'Kugenzura kopi: :result',
        'body' => ':user yagenzuye kopi yo ku wa :date kuri :loc: :result. Hakenewe igikorwa.',
    ],
    'management_report' => [
        'title' => 'Raporo ku buyobozi: :title',
        'body' => ':user yatanze raporo :title (:period).',
    ],
    'training_invited' => [
        'title' => 'Amahugurwa: :title',
        'body' => 'Watumiwe mu mahugurwa « :title » ku wa :date.',
    ],
    'audit_finding_assigned' => [
        'title' => 'Ikibazo cy\'igenzura wahawe (:ref)',
        'body' => ':user yaguhaye ikibazo « :title ».',
    ],
    'obligation_due' => [
        'title' => 'Inshingano igeze igihe: :title',
        'body' => '« :title » yagombaga gukorwa ku wa :date.',
    ],
    // COPS Phase 0 approvals
    'approval_requested' => [
        'title' => 'Kwemeza birakenewe: :title',
        'body' => '\':requester\' yatanze ":title" kandi icyemezo cyawe kirakenewe.',
    ],
    'approval_approved' => [
        'title' => 'Byemejwe: :title',
        'body' => '":title" cyemejwe na :actor.',
    ],
    'approval_rejected' => [
        'title' => 'Byanzwe: :title',
        'body' => '":title" cyanzwe na :actor. Impamvu: :comment',
    ],
    'approval_returned' => [
        'title' => 'Byasubijwe ngo bikosorwe: :title',
        'body' => '":title" cyasubijwe inyuma na :actor. Igitekerezo: :comment',
    ],
    'approval_escalated' => [
        'title' => 'Wibutswe: :title kiratetegereje',
        'body' => '":title" cya :requester kimaze amasaha arenga :hours gitegereje icyemezo.',
    ],
    // COPS Phase 1
    // COPS Phase 2a
    // COPS Phase 2b
    // COPS Phase 3
    // COPS Phase 5b trips
];
