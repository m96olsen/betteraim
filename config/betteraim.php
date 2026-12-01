<?php

// Nivåer och funktioner (docs/beslut.md #5).
// Så länge billing_enabled är false får alla tillgång till allt.
return [
    'billing_enabled' => env('BETTERAIM_BILLING', false),

    // Tävlingar: vapengrupp krävs, klass är valbar per tävling (data, inte kod)
    'weapon_groups' => ['A', 'B', 'C', 'R'],
    'classes' => ['1', '2', '3', 'VY', 'VÄ', 'Dam'],
    'max_lanes' => 30,

    'features' => [
        'sessions' => 'free',
        'history' => 'free',
        'analysis' => 'premium',
        'coach' => 'premium',
    ],
];
