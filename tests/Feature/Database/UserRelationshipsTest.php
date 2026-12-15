<?php

use App\Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

test('user model defines all expected relationships', function () {
    $user = User::factory()->make();

    expect($user->providers())->toBeInstanceOf(BelongsToMany::class)
        ->and($user->scanAccessRenewals())->toBeInstanceOf(HasMany::class)
        ->and($user->updatedDepositSettings())->toBeInstanceOf(HasMany::class)
        ->and($user->updatedCancellationSettings())->toBeInstanceOf(HasMany::class)
        ->and($user->bookings())->toBeInstanceOf(HasMany::class)
        ->and($user->bookingNotes())->toBeInstanceOf(HasMany::class)
        ->and($user->bookingCancellations())->toBeInstanceOf(HasMany::class)
        ->and($user->initiatedRefunds())->toBeInstanceOf(HasMany::class)
        ->and($user->bookingMoves())->toBeInstanceOf(HasMany::class)
        ->and($user->checkInsPerformed())->toBeInstanceOf(HasMany::class)
        ->and($user->checkInsUndone())->toBeInstanceOf(HasMany::class)
        ->and($user->auditLogs())->toBeInstanceOf(HasMany::class);
});
