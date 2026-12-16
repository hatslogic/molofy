<?php

namespace App\Modules\Setting\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Setting\Models\BoatDepositSetting;
use Illuminate\Support\Facades\DB;

class BoatDepositSettingService
{
    /**
     * Update the active deposit setting for the target, or create it if none exists.
     *
     * @param  array{
     *     scope_type: string,
     *     boat_id: int|null,
     *     experience_id: int|null,
     *     rule_type: string,
     *     percentage: float|null,
     *     fixed_amount: float|null
     * }  $data  Validated deposit payload for the target.
     * @param  User  $user  The user making the change.
     * @return BoatDepositSetting The updated or newly created deposit setting.
     */
    public function save(array $data, User $user): BoatDepositSetting
    {
        return DB::transaction(function () use ($data, $user): BoatDepositSetting {
            $active = $this->findActive($data['boat_id'], $data['experience_id']);

            if ($active !== null) {
                $active->update([
                    'scope_type' => $data['scope_type'],
                    'rule_type' => $data['rule_type'],
                    'percentage' => $data['percentage'],
                    'fixed_amount' => $data['fixed_amount'],
                    'updated_by' => $user->id,
                ]);

                return $active->refresh();
            }

            return BoatDepositSetting::query()->create([
                'scope_type' => $data['scope_type'],
                'boat_id' => $data['boat_id'],
                'experience_id' => $data['experience_id'],
                'rule_type' => $data['rule_type'],
                'percentage' => $data['percentage'],
                'fixed_amount' => $data['fixed_amount'],
                'effective_from' => now(),
                'effective_to' => null,
                'updated_by' => $user->id,
            ]);
        });
    }

    /**
     * Find the currently active (open-ended) deposit setting for a boat or experience.
     *
     * @param  int|null  $boatId  Boat id, or null when not boat-scoped.
     * @param  int|null  $experienceId  Experience id, or null when not experience-scoped.
     * @return BoatDepositSetting|null The active setting, or null if none exists.
     */
    public function findActive(?int $boatId, ?int $experienceId): ?BoatDepositSetting
    {
        return BoatDepositSetting::query()
            ->where('boat_id', $boatId)
            ->where('experience_id', $experienceId)
            ->whereNull('effective_to')
            ->latest('effective_from')
            ->first();
    }

    /**
     * Resolve the deposit rule for a booking: experience, then boat, then global.
     *
     * @param  int|null  $boatId  Boat id for boat-scoped rules.
     * @param  int|null  $experienceId  Experience id for experience-scoped rules.
     * @return BoatDepositSetting|null The most specific active setting, or null if none exist.
     */
    public function resolveForBooking(?int $boatId, ?int $experienceId): ?BoatDepositSetting
    {
        if ($experienceId !== null) {
            $experienceSetting = $this->findActive(null, $experienceId);

            if ($experienceSetting !== null) {
                return $experienceSetting;
            }
        }

        if ($boatId !== null) {
            $boatSetting = $this->findActive($boatId, null);

            if ($boatSetting !== null) {
                return $boatSetting;
            }
        }

        return $this->findActive(null, null);
    }
}
