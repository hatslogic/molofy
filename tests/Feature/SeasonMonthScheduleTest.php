<?php

use App\Modules\Experience\Models\BoatExperienceSeason;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

test('month season command seeds the current-year catalog', function () {
    $this->artisan('experience:seed-monthly-seasons')->assertSuccessful();

    expect(BoatExperienceSeason::query()->active()->count())->toBe(12);
});

test('month seasons are scheduled for january first', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $scheduled): bool => str_contains((string) $scheduled->command, 'experience:seed-monthly-seasons'));

    expect($event)->toBeInstanceOf(Event::class)
        ->and($event->expression)->toBe('5 0 1 1 *');
});
