<?php

// Notification texts. Placeholders: :ref :title :user :priority :status :app
return [
    'open' => 'Open in the platform',
    'footer' => 'This message was sent automatically. Please do not reply.',
    'chat_escalated' => 'I am connecting you to a support agent. Please wait a moment.',
    'file_delete_requested' => [
        'title' => 'File deletion requested',
        'body' => ':user asked to delete the file ":file". Open it to approve or reject.',
    ],
    'file_delete_decided' => [
        'title' => 'Deletion request :decision',
        'body' => 'Your deletion request for ":file" was :decision by :user.',
    ],
    // COPS Phase 0 approvals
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
    // COPS Phase 2a
    // COPS Phase 2b
    // COPS Phase 3
    // COPS Phase 5b trips
];
