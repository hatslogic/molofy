<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Filterable entry statuses
    |--------------------------------------------------------------------------
    |
    | List filter values only. "none" is derived for cancelled bookings in the UI.
    |
    */

    'entry_statuses' => [
        'checked_in',
        'not_checked_in',
    ],

    /*
    |--------------------------------------------------------------------------
    | Always-refunded cancellation sources
    |--------------------------------------------------------------------------
    |
    | These sources refund the guest even outside the free cancellation period.
    |
    */

    'always_refunded_sources' => [
        'provider',
        'weather',
    ],

];
