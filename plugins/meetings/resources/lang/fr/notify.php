<?php

return [
    'meeting_invited' => [
        'title' => 'Invitation : :title (:ref)',
        'body' => ':organizer vous invite à « :title » le :when. Lieu : :where.',
    ],
    'meeting_updated' => [
        'title' => 'Réunion modifiée : :title',
        'body' => ':title (:ref) a changé. Maintenant : :when, :where.',
    ],
    'meeting_cancelled' => [
        'title' => 'Réunion annulée : :title',
        'body' => ':title (:ref) prévue le :when est annulée. :reason',
    ],
    'meeting_reminder' => [
        'title' => 'Rappel : :title',
        'body' => ':title commence dans :in (:when). Lieu : :where.',
    ],
    'meeting_agenda_circulated' => [
        'title' => 'Ordre du jour diffusé : :title',
        'body' => 'L\'ordre du jour de « :title » (:ref) est disponible.',
    ],
    'meeting_rsvp_declined' => [
        'title' => 'Refus : :title',
        'body' => ':who a refusé « :title ». :note',
    ],
    'meeting_rsvp_proposed' => [
        'title' => 'Autre horaire proposé : :title',
        'body' => ':who propose un autre horaire pour « :title ». :note',
    ],
    'meeting_minutes_review' => [
        'title' => 'Procès-verbal à relire : :title',
        'body' => 'Veuillez relire le procès-verbal de « :title » (:ref). Demandé par :by.',
    ],
    'meeting_minutes_returned' => [
        'title' => 'Procès-verbal renvoyé : :title',
        'body' => 'Le procès-verbal de « :title » (:ref) a été renvoyé pour modification. :note',
    ],
    'meeting_minutes_published' => [
        'title' => 'Procès-verbal publié : :title',
        'body' => 'Le procès-verbal de « :title » (:ref), version :version, est disponible.',
    ],
    'meeting_followup_assigned' => [
        'title' => 'Qui vous est confié : :title',
        'body' => '« :title » (:ref) de la réunion « :meeting » vous a été confié par :by. Échéance : :due.',
    ],
    'meeting_followup_due' => [
        'title' => 'Échéance proche : :title',
        'body' => '« :title » (:ref) de la réunion « :meeting » arrive à échéance le :due.',
    ],
    'meeting_followup_overdue' => [
        'title' => 'En retard : :title',
        'body' => '« :title » (:ref) de la réunion « :meeting » était attendu le :due (:days jours de retard).',
    ],
    'meeting_followup_done' => [
        'title' => 'Action faite : :title',
        'body' => '« :title » (:ref) de la réunion « :meeting » a été marquée faite et attend votre vérification.',
    ],
    'event_registered' => [
        'title' => 'Inscription confirmée : :title',
        'body' => 'Vous êtes inscrit à « :title » (:ref) le :when. Lieu : :where.',
    ],
    'event_waitlisted' => [
        'title' => 'Sur liste d\'attente : :title',
        'body' => 'L\'événement « :title » (:ref) est complet. Vous êtes sur liste d\'attente et serez prévenu si une place se libère.',
    ],
    'event_waitlist_promoted' => [
        'title' => 'Une place est disponible : :title',
        'body' => 'Bonne nouvelle : une place s\'est libérée et vous êtes inscrit à « :title » (:ref) le :when. Lieu : :where.',
    ],
    'event_cancelled' => [
        'title' => 'Événement annulé : :title',
        'body' => 'L\'événement « :title » (:ref) prévu le :when a été annulé. :reason',
    ],
    'event_expense_returned' => [
        'title' => 'Dépense non approuvée : :title',
        'body' => 'La dépense « :what » pour « :title » a été :outcome. :note',
    ],
    'event_expense_approved' => [
        'title' => 'Dépense approuvée : :title',
        'body' => 'La dépense « :what » pour « :title » a été approuvée.',
    ],
];
