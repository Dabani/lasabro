<?php

// Notification texts. Placeholders: :ref :title :user :priority :status :app
return [
    'open' => 'Open in the platform',
    'footer' => 'This message was sent automatically. Please do not reply.',
    'chat_escalated' => 'I am connecting you to a support agent. Please wait a moment.',
    // Approvals
    'approval_requested' => [
        'title' => 'Approval needed: :title',
        'body' => '\':requester\' submitted ":title" and your decision is needed.',
    ],
    'approval_approved' => [
        'title' => 'Approved: :title',
        'body' => '":title" was approved by :actor.',
    ],
    'approval_rejected' => [
        'title' => 'Rejected: :title',
        'body' => '":title" was rejected by :actor. Reason: :comment',
    ],
    'approval_returned' => [
        'title' => 'Returned for changes: :title',
        'body' => '":title" was returned by :actor. Comment: :comment',
    ],
    'approval_escalated' => [
        'title' => 'Reminder: :title is waiting',
        'body' => '":title" from :requester has waited more than :hours hours for a decision.',
    ],
    // COPS Phase 1
    // A
    // B
    // COPS Phase 3
    // Trips
];
