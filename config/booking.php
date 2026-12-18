<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Booking statuses
    |--------------------------------------------------------------------------
    |
    | Stored booking_status values on boat_bookings.
    |
    */

    'statuses' => [
        'pending_payment',
        'confirmed',
        'partially_cancelled',
        'cancelled',
        'expired',
        'payment_unresolved',
    ],

    /*
    |--------------------------------------------------------------------------
    | Derived payment statuses
    |--------------------------------------------------------------------------
    |
    | Computed from payments/refunds (and payment_unresolved bookings).
    |
    */

    'payment_statuses' => [
        'paid',
        'pending',
        'failed',
        'refunded',
        'partially_refunded',
        'refund_pending',
        'examination_required',
    ],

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
    | Status groups
    |--------------------------------------------------------------------------
    |
    | Capability and query groups derived from the lists above.
    |
    */

    'groups' => [
        'cancellable' => [
            'pending_payment',
            'confirmed',
            'partially_cancelled',
            'payment_unresolved',
        ],
        'movable' => [
            'pending_payment',
            'confirmed',
            'partially_cancelled',
        ],
        'confirmed' => [
            'confirmed',
            'partially_cancelled',
        ],
        'closed' => [
            'cancelled',
            'expired',
        ],
        'unresolved_payment' => [
            'failed',
            'refund_pending',
            'examination_required',
        ],
        'seat_taking' => [
            'confirmed',
            'partially_cancelled',
            'payment_unresolved',
        ],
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
