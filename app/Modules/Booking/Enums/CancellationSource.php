<?php

namespace App\Modules\Booking\Enums;

/**
 * Who initiated a booking cancellation.
 */
enum CancellationSource: string
{
    case Guest = 'guest';
    case Provider = 'provider';
    case Weather = 'weather';
    case NoShow = 'no_show';
    case Other = 'other';
}
