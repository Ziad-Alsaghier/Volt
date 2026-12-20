<?php

declare(strict_types=1);

return [
    'singular' => 'Call',
    'plural' => 'Call Log',
    'log_call' => 'Log Call',
    'directions' => [
        'incoming' => 'Incoming',
        'outgoing' => 'Outgoing',
    ],
    'outcomes' => [
        'answered' => 'Answered',
        'no_answer' => 'No Answer',
        'busy' => 'Busy',
        'callback_requested' => 'Callback Requested',
        'wrong_number' => 'Wrong Number',
    ],
    'fields' => [
        'member' => 'Member',
        'staff' => 'Staff Who Made the Call',
        'logged_by' => 'Logged By',
        'direction' => 'Direction',
        'outcome' => 'Outcome',
        'duration' => 'Duration',
        'duration_seconds' => 'Duration (seconds)',
        'subject' => 'Subject',
        'notes' => 'Call Notes',
        'called_at' => 'Date & Time',
    ],
    'actions' => [
        'log' => 'Log Call',
        'create' => 'New Call',
        'view' => 'View',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'follow_up' => 'Create Follow-up',
    ],
    'filters' => [
        'member' => 'Member',
        'staff' => 'Staff',
        'direction' => 'Direction',
        'outcome' => 'Outcome',
        'period' => 'Date Range',
        'from' => 'From',
        'until' => 'Until',
        'logged_only_with_followup' => 'With a follow-up',
    ],
    'messages' => [
        'logged' => 'Call logged.',
        'updated' => 'Call updated.',
        'with_followup' => 'Call logged and a follow-up was scheduled.',
    ],
    'profile' => [
        'last_call' => 'Last Call',
        'no_calls' => 'No calls logged yet.',
        'history' => 'Call History',
    ],
];
