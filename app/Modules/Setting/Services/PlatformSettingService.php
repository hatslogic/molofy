<?php

namespace App\Modules\Setting\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Setting\Models\PlatformSetting;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlatformSettingService
{
    /**
     * Get a platform setting value by key.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $setting = PlatformSetting::query()->where('key', $key)->first();

        return $setting === null ? $default : $setting->value;
    }

    /**
     * Store a platform setting value.
     */
    public function put(string $key, mixed $value, ?User $user = null): PlatformSetting
    {
        $setting = PlatformSetting::query()->firstOrNew(['key' => $key]);
        $setting->fill([
            'value' => $value,
            'updated_by' => $user?->id,
            'updated_at' => now(),
        ])->save();

        return $setting;
    }

    /**
     * Booking lock values for the settings page.
     *
     * @return array{lock_days_before: int, lock_time: string, timezone: string, updated_by_name: string|null, updated_at: string|null}
     */
    public function bookingLock(): array
    {
        /** @var Collection<string, PlatformSetting> $rows */
        $rows = PlatformSetting::query()
            ->with('updatedBy')
            ->whereIn('key', [
                PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE,
                PlatformSetting::BOOKING_CUTOFF_TIME,
                PlatformSetting::BOOKING_CUTOFF_TIMEZONE,
            ])
            ->get()
            ->keyBy('key');

        $time = $rows->get(PlatformSetting::BOOKING_CUTOFF_TIME);
        $days = $rows->get(PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE);
        $timezone = $rows->get(PlatformSetting::BOOKING_CUTOFF_TIMEZONE);

        return [
            'lock_days_before' => (int) ($days === null ? 0 : $days->value),
            'lock_time' => $this->formatLockTime($time === null ? null : $time->value),
            'timezone' => (string) ($timezone === null ? 'Europe/Rome' : $timezone->value),
            'updated_by_name' => $time?->updatedBy?->name,
            'updated_at' => $time?->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Save the booking lock settings.
     *
     * @param  array{lock_days_before: int, lock_time: string, timezone: string}  $data
     */
    public function saveBookingLock(array $data, User $user): void
    {
        DB::transaction(function () use ($data, $user): void {
            $this->put(PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE, $data['lock_days_before'], $user);
            $this->put(PlatformSetting::BOOKING_CUTOFF_TIME, $data['lock_time'], $user);
            $this->put(PlatformSetting::BOOKING_CUTOFF_TIMEZONE, $data['timezone'], $user);
        });
    }

    /**
     * Whether a departure may still be booked under the booking lock rule.
     */
    public function isDepartureBookable(CarbonInterface $departureAt, ?CarbonInterface $now = null): bool
    {
        $timezone = (string) $this->get(PlatformSetting::BOOKING_CUTOFF_TIMEZONE, 'Europe/Rome');
        $lockTime = $this->formatLockTime(
            $this->get(PlatformSetting::BOOKING_CUTOFF_TIME, '00:00'),
            'H:i:s',
        );
        $cutoff = $departureAt->copy()
            ->timezone($timezone)
            ->startOfDay()
            ->subDays((int) $this->get(PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE, 0))
            ->setTimeFromTimeString($lockTime);

        return ($now ?? now())->copy()->timezone($timezone)->lt($cutoff);
    }

    /**
     * Normalize a stored lock time to H:i or H:i:s.
     */
    private function formatLockTime(mixed $value, string $format = 'H:i'): string
    {
        return Carbon::parse((string) ($value ?: '00:00'))->format($format);
    }
}
