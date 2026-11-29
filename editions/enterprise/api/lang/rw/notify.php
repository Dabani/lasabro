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
