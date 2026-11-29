<?php

// Notification texts. Placeholders: :ref :title :user :priority :status :app
return [
    'open' => 'Fungua kwenye jukwaa',
    'footer' => 'Ujumbe huu umetumwa kiotomatiki. Tafadhali usijibu.',
    'chat_escalated' => 'Ninakuunganisha na wakala wa msaada. Tafadhali subiri kidogo.',
    'file_delete_requested' => [
        'title' => 'Ombi la kufuta faili',
        'body' => ':user ameomba kufuta faili ":file". Ifungue ili ukubali au ukatae.',
    ],
    'file_delete_decided' => [
        'title' => 'Ombi la kufuta :decision',
        'body' => 'Ombi la kufuta ":file" limeshughulikiwa na :user: :decision.',
    ],
    // COPS Phase 0 approvals
    'approval_requested' => [
        'title' => 'Idhini inahitajika: :title',
        'body' => '\':requester\' amewasilisha ":title" na uamuzi wako unahitajika.',
    ],
    'approval_approved' => [
        'title' => 'Imeidhinishwa: :title',
        'body' => '":title" imeidhinishwa na :actor.',
    ],
    'approval_rejected' => [
        'title' => 'Imekataliwa: :title',
        'body' => '":title" imekataliwa na :actor. Sababu: :comment',
    ],
    'approval_returned' => [
        'title' => 'Imerudishwa kwa marekebisho: :title',
        'body' => '":title" imerudishwa na :actor. Maoni: :comment',
    ],
    'approval_escalated' => [
        'title' => 'Ukumbusho: :title inasubiri',
        'body' => '":title" ya :requester imesubiri zaidi ya saa :hours kwa uamuzi.',
    ],
    // COPS Phase 1
    // COPS Phase 2a
    // COPS Phase 2b
    // COPS Phase 3
    // COPS Phase 5b trips
];
