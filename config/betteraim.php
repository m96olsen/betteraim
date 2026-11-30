<?php

// Nivåer och funktioner (docs/beslut.md #5).
// Så länge billing_enabled är false får alla tillgång till allt.
return [
    'billing_enabled' => env('BETTERAIM_BILLING', false),

    'features' => [
        'sessions' => 'free',
        'history' => 'free',
        'analysis' => 'premium',
        'coach' => 'premium',
    ],
];
