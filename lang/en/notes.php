<?php

declare(strict_types=1);

return [
    'singular' => 'Note',
    'plural' => 'Rich Notes & Guidelines',
    'pinned_first_hint' => 'Pinned notes appear first',
    'types' => [
        'nutrition_guidelines' => 'General Nutrition Guidelines',
        'workout_plan' => 'Workout Plan',
        'health_note' => 'Health / Medical Note',
        'coach_followup' => 'Coach Follow-up',
        'reception_alert' => 'Reception Alert',
        'general' => 'General Note',
    ],
    'fields' => [
        'type' => 'Note Type',
        'title' => 'Title',
        'content' => 'Formatted Content',
        'linked_addon' => 'Link to Add-on (Optional)',
        'no_addon' => 'General on Member Profile',
        'is_pinned' => 'Pin to Top',
        'pinned_badge' => 'Pinned',
        'author' => 'Author',
    ],
    'editor' => [
        'font_family' => 'Font Family',
        'font_size' => 'Font Size (12–32px)',
        'toolbar' => 'Text formatting toolbar',
        'more_tools' => 'More formatting tools',
        'placeholder' => 'Write your formatted text here…',
        'groups' => [
            'history' => 'Undo and redo',
            'block' => 'Block type',
            'marks' => 'Text marks',
            'lists' => 'Lists',
            'align' => 'Alignment',
            'insert' => 'Insert',
            'font' => 'Typeface and size',
            'color' => 'Colour',
            'util' => 'Utilities',
        ],
    ],
    'actions' => [
        'create' => 'Add Formatted Note',
        'preview' => 'Preview',
        'pin' => 'Pin',
        'unpin' => 'Unpin',
    ],
];
