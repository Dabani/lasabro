<?php

return [
    'meeting_invited' => [
        'title' => 'Mwaliko: :title (:ref)',
        'body' => ':organizer anakualika kwenye ":title" tarehe :when. Mahali: :where.',
    ],
    'meeting_updated' => [
        'title' => 'Mkutano umebadilishwa: :title',
        'body' => ':title (:ref) imebadilika. Sasa: :when, :where.',
    ],
    'meeting_cancelled' => [
        'title' => 'Mkutano umeghairiwa: :title',
        'body' => ':title (:ref) uliopangwa :when umeghairiwa. :reason',
    ],
    'meeting_reminder' => [
        'title' => 'Ukumbusho: :title',
        'body' => ':title huanza baada ya :in (:when). Mahali: :where.',
    ],
    'meeting_agenda_circulated' => [
        'title' => 'Ajenda imesambazwa: :title',
        'body' => 'Ajenda ya ":title" (:ref) inapatikana.',
    ],
    'meeting_rsvp_declined' => [
        'title' => 'Amekataa: :title',
        'body' => ':who amekataa ":title". :note',
    ],
    'meeting_rsvp_proposed' => [
        'title' => 'Wakati mwingine umependekezwa: :title',
        'body' => ':who anapendekeza wakati mwingine kwa ":title". :note',
    ],
    'meeting_minutes_review' => [
        'title' => 'Muhtasari wa kukagua: :title',
        'body' => 'Tafadhali kagua muhtasari wa ":title" (:ref). Ombi kutoka :by.',
    ],
    'meeting_minutes_returned' => [
        'title' => 'Muhtasari umerudishwa: :title',
        'body' => 'Muhtasari wa ":title" (:ref) umerudishwa kwa marekebisho. :note',
    ],
    'meeting_minutes_published' => [
        'title' => 'Muhtasari umechapishwa: :title',
        'body' => 'Muhtasari wa ":title" (:ref), toleo :version, upatikane.',
    ],
    'meeting_followup_assigned' => [
        'title' => 'Umepewa: :title',
        'body' => '":title" (:ref) wa mkutano ":meeting" umepewa na :by. Tarehe ya mwisho: :due.',
    ],
    'meeting_followup_due' => [
        'title' => 'Tarehe ya mwisho inakaribia: :title',
        'body' => '":title" (:ref) wa mkutano ":meeting" unatakiwa kukamilika tarehe :due.',
    ],
    'meeting_followup_overdue' => [
        'title' => 'Imechelewa: :title',
        'body' => '":title" (:ref) wa mkutano ":meeting" ulitakiwa kukamilika tarehe :due (siku :days za kuchelewa).',
    ],
    'meeting_followup_done' => [
        'title' => 'Hatua imefanyika: :title',
        'body' => '":title" (:ref) wa mkutano ":meeting" umewekwa kuwa umefanyika na unasubiri ukaguzi wako.',
    ],
    'event_registered' => [
        'title' => 'Umesajiliwa: :title',
        'body' => 'Umesajiliwa kwa ":title" (:ref) tarehe :when. Mahali: :where.',
    ],
    'event_waitlisted' => [
        'title' => 'Uko kwenye orodha ya kusubiri: :title',
        'body' => 'Tukio ":title" (:ref) limejaa. Uko kwenye orodha ya kusubiri na utajulishwa nafasi ikipatikana.',
    ],
    'event_waitlist_promoted' => [
        'title' => 'Nafasi imepatikana: :title',
        'body' => 'Habari njema: nafasi imepatikana na sasa umesajiliwa kwa ":title" (:ref) tarehe :when. Mahali: :where.',
    ],
    'event_cancelled' => [
        'title' => 'Tukio limeghairiwa: :title',
        'body' => 'Tukio ":title" (:ref) lililopangwa tarehe :when limeghairiwa. :reason',
    ],
    'event_expense_returned' => [
        'title' => 'Gharama haijaidhinishwa: :title',
        'body' => 'Gharama ":what" ya ":title" ilikuwa :outcome. :note',
    ],
    'event_expense_approved' => [
        'title' => 'Gharama imeidhinishwa: :title',
        'body' => 'Gharama ":what" ya ":title" imeidhinishwa.',
    ],
];
