<?php

return [
    'meeting_invited' => [
        'title' => 'Invitation: :title (:ref)',
        'body' => ':organizer invites you to ":title" on :when. Where: :where.',
    ],
    'meeting_updated' => [
        'title' => 'Meeting updated: :title',
        'body' => ':title (:ref) changed. Now: :when, :where.',
    ],
    'meeting_cancelled' => [
        'title' => 'Meeting cancelled: :title',
        'body' => ':title (:ref) planned for :when was cancelled. :reason',
    ],
    'meeting_reminder' => [
        'title' => 'Reminder: :title',
        'body' => ':title starts in :in (:when). Where: :where.',
    ],
    'meeting_agenda_circulated' => [
        'title' => 'Agenda circulated: :title',
        'body' => 'The agenda of ":title" (:ref) is available.',
    ],
    'meeting_rsvp_declined' => [
        'title' => 'Declined: :title',
        'body' => ':who declined ":title". :note',
    ],
    'meeting_rsvp_proposed' => [
        'title' => 'New time proposed: :title',
        'body' => ':who proposes another time for ":title". :note',
    ],
    'meeting_minutes_review' => [
        'title' => 'Minutes to review: :title',
        'body' => 'Please review the minutes of ":title" (:ref). Requested by :by.',
    ],
    'meeting_minutes_returned' => [
        'title' => 'Minutes returned: :title',
        'body' => 'The minutes of ":title" (:ref) were returned for changes. :note',
    ],
    'meeting_minutes_published' => [
        'title' => 'Minutes published: :title',
        'body' => 'The minutes of ":title" (:ref), version :version, are available.',
    ],
    'meeting_followup_assigned' => [
        'title' => 'Assigned to you: :title',
        'body' => '":title" (:ref) from the meeting ":meeting" was assigned to you by :by. Due: :due.',
    ],
    'meeting_followup_due' => [
        'title' => 'Due soon: :title',
        'body' => '":title" (:ref) from the meeting ":meeting" is due on :due.',
    ],
    'meeting_followup_overdue' => [
        'title' => 'Overdue: :title',
        'body' => '":title" (:ref) from the meeting ":meeting" was due on :due (:days days late).',
    ],
    'meeting_followup_done' => [
        'title' => 'Action done: :title',
        'body' => '":title" (:ref) from the meeting ":meeting" was marked done and is waiting for your check.',
    ],
    'event_registered' => [
        'title' => 'Registered: :title',
        'body' => 'You are registered for ":title" (:ref) on :when. Place: :where.',
    ],
    'event_waitlisted' => [
        'title' => 'On the waitlist: :title',
        'body' => 'The event ":title" (:ref) is full. You are on the waitlist and will be told if a seat frees up.',
    ],
    'event_waitlist_promoted' => [
        'title' => 'A seat is available: :title',
        'body' => 'Good news: a seat freed up and you are now registered for ":title" (:ref) on :when. Place: :where.',
    ],
    'event_cancelled' => [
        'title' => 'Event cancelled: :title',
        'body' => 'The event ":title" (:ref) planned for :when was cancelled. :reason',
    ],
    'event_expense_returned' => [
        'title' => 'Expense not approved: :title',
        'body' => 'The expense ":what" for ":title" was :outcome. :note',
    ],
    'event_expense_approved' => [
        'title' => 'Expense approved: :title',
        'body' => 'The expense ":what" for ":title" was approved.',
    ],
];
