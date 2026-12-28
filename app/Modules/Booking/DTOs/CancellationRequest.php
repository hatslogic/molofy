<?php

namespace App\Modules\Booking\DTOs;

use App\Modules\Booking\Enums\CancellationSource;

/**
 * Inputs for cancelling a booking in full or in part.
 */
final readonly class CancellationRequest
{
    /**
     * Create a cancellation request.
     *
     * @param  list<array{id: int, quantity: int}>  $quantities
     */
    public function __construct(
        public string $type,
        public CancellationSource $source,
        public string $reason,
        public array $quantities = [],
    ) {}
}
