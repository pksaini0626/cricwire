<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Banned Words for Ball Notes & Match Updates
    |--------------------------------------------------------------------------
    | Case-insensitive word-boundary matched against scorer/organiser notes
    | and match update messages before saving.
    */
    'banned_words' => [
        'fuck',
        'shit',
        'bitch',
        'asshole',
        'bastard',
        'chutiya',
        'madarchod',
        'bhenchod',
        'bhosdike',
        'harami',
        'kamina',
        'kutta',
        'saala',
        'gandu',
        'randi',
        'lodu',
        'mc',
        'bc',
    ],

    /*
    |--------------------------------------------------------------------------
    | Match Update Types (Hinglish Labels)
    |--------------------------------------------------------------------------
    */
    'match_update_types' => [
        'rain_delay' => 'Baarish ki wajah se ruka',
        'light_issue' => 'Light ki dikkat',
        'player_injury' => 'Player ko chot',
        'innings_break' => 'Innings break',
        'general' => 'General update',
    ],
];
