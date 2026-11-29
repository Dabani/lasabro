<?php

// Notification texts. Placeholders: :ref :title :user :priority :status :app
return [
    'open' => 'Ouvrir dans la plateforme',
    'footer' => 'Ce message a été envoyé automatiquement. Merci de ne pas y répondre.',
    'chat_escalated' => 'Je vous mets en relation avec un agent. Veuillez patienter un instant.',
    'file_delete_requested' => [
        'title' => 'Suppression de fichier demandée',
        'body' => ':user demande la suppression du fichier « :file ». Ouvrez-le pour approuver ou rejeter.',
    ],
    'file_delete_decided' => [
        'title' => 'Demande de suppression :decision',
        'body' => 'La demande de suppression de « :file » a été :decision par :user.',
    ],
    // COPS Phase 0 approvals
    'approval_requested' => [
        'title' => 'Approbation requise : :title',
        'body' => '« :requester » a soumis « :title » et votre décision est attendue.',
    ],
    'approval_approved' => [
        'title' => 'Approuvé : :title',
        'body' => '« :title » a été approuvé par :actor.',
    ],
    'approval_rejected' => [
        'title' => 'Rejeté : :title',
        'body' => '« :title » a été rejeté par :actor. Motif : :comment',
    ],
    'approval_returned' => [
        'title' => 'Renvoyé pour modification : :title',
        'body' => '« :title » a été renvoyé par :actor. Commentaire : :comment',
    ],
    'approval_escalated' => [
        'title' => 'Rappel : :title est en attente',
        'body' => '« :title » de :requester attend une décision depuis plus de :hours heures.',
    ],
    // COPS Phase 1
    // COPS Phase 2a
    // COPS Phase 2b
    // COPS Phase 3
    // COPS Phase 5b trips
];
