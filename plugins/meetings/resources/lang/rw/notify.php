<?php

return [
    'meeting_invited' => [
        'title' => 'Ubutumire: :title (:ref)',
        'body' => ':organizer arakwatiye ku ":title" ku wa :when. Ahabera: :where.',
    ],
    'meeting_updated' => [
        'title' => 'Inama yahinduwe: :title',
        'body' => ':title (:ref) yarahindutse. Ubu: :when, :where.',
    ],
    'meeting_cancelled' => [
        'title' => 'Inama yahagaritswe: :title',
        'body' => ':title (:ref) yari iteganyijwe ku wa :when yahagaritswe. :reason',
    ],
    'meeting_reminder' => [
        'title' => 'Wibutswe: :title',
        'body' => ':title itangira mu :in (:when). Ahabera: :where.',
    ],
    'meeting_agenda_circulated' => [
        'title' => 'Ingingo zoherejwe: :title',
        'body' => 'Ingingo z\'inama ":title" (:ref) zirahari.',
    ],
    'meeting_rsvp_declined' => [
        'title' => 'Yanze: :title',
        'body' => ':who yanze ":title". :note',
    ],
    'meeting_rsvp_proposed' => [
        'title' => 'Hatanzwe undi mwanya: :title',
        'body' => ':who atanga undi mwanya ku ":title". :note',
    ],
    'meeting_minutes_review' => [
        'title' => 'Raporo yo gusuzuma: :title',
        'body' => 'Nyamuneka suzuma raporo ya ":title" (:ref). Byasabwe na :by.',
    ],
    'meeting_minutes_returned' => [
        'title' => 'Raporo yasubijwe: :title',
        'body' => 'Raporo ya ":title" (:ref) yasubijwe ngo ihindurwe. :note',
    ],
    'meeting_minutes_published' => [
        'title' => 'Raporo yatangajwe: :title',
        'body' => 'Raporo ya ":title" (:ref), verisiyo :version, irahari.',
    ],
    'meeting_followup_assigned' => [
        'title' => 'Wahawe: :title',
        'body' => '":title" (:ref) wo mu nama ":meeting" wawuhawe na :by. Itariki ntarengwa: :due.',
    ],
    'meeting_followup_due' => [
        'title' => 'Igihe cyegereje: :title',
        'body' => '":title" (:ref) wo mu nama ":meeting" ugomba kurangira kuwa :due.',
    ],
    'meeting_followup_overdue' => [
        'title' => 'Byatinze: :title',
        'body' => '":title" (:ref) wo mu nama ":meeting" wagombaga kurangira kuwa :due (hashize iminsi :days).',
    ],
    'meeting_followup_done' => [
        'title' => 'Igikorwa cyarangiye: :title',
        'body' => '":title" (:ref) cyo mu nama ":meeting" cyashyizweho ko cyakozwe, gitegereje ko ugisuzuma.',
    ],
    'event_registered' => [
        'title' => 'Wiyandikishije: :title',
        'body' => 'Wiyandikishije kuri ":title" (:ref) kuwa :when. Ahantu: :where.',
    ],
    'event_waitlisted' => [
        'title' => 'Uri ku rutonde rw\'abategereje: :title',
        'body' => '":title" (:ref) imyanya yose yafashwe. Uri ku rutonde rw\'abategereje kandi uzamenyeshwa nihaboneka umwanya.',
    ],
    'event_waitlist_promoted' => [
        'title' => 'Umwanya wabonetse: :title',
        'body' => 'Inkuru nziza: umwanya wabonetse none wiyandikishije kuri ":title" (:ref) kuwa :when. Ahantu: :where.',
    ],
    'event_cancelled' => [
        'title' => 'Igikorwa cyahagaritswe: :title',
        'body' => '":title" (:ref) cyari giteganyijwe kuwa :when cyahagaritswe. :reason',
    ],
    'event_expense_returned' => [
        'title' => 'Amafaranga ntiyemejwe: :title',
        'body' => 'Amafaranga ":what" ya ":title" yagaragajwe nka :outcome. :note',
    ],
    'event_expense_approved' => [
        'title' => 'Amafaranga yemejwe: :title',
        'body' => 'Amafaranga ":what" ya ":title" yemejwe.',
    ],
];
