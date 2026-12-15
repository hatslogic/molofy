<?php

namespace App\Modules\Setting\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Setting\Http\Requests\UpdateBoatDepositSettingRequest;
use App\Modules\Setting\Models\BoatDepositSetting;
use App\Modules\Setting\Services\BoatDepositSettingService;
use Inertia\Inertia;
use Inertia\Response;

class BoatDepositSettingController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @param  BoatDepositSettingService  $depositSettingService  Service handling deposit setting persistence.
     */
    public function __construct(
        private readonly BoatDepositSettingService $depositSettingService,
    ) {}

    /**
     * Show the deposit settings page.
     *
     * @return Response Inertia response for the deposit settings page.
     */
    public function edit(): Response
    {
        return $this->page(
            selectedTarget: (string) session('selected_target', 'global'),
        );
    }

    /**
     * Save the deposit setting and return the refreshed page.
     *
     * @param  UpdateBoatDepositSettingRequest  $request  Validated deposit setting request.
     * @return Response Inertia response with the updated settings and a success toast.
     */
    public function update(UpdateBoatDepositSettingRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $target = (string) $request->validated('target');

        $this->depositSettingService->save($request->depositData(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deposit settings saved.')]);

        return $this->page(selectedTarget: $target);
    }

    /**
     * Render the deposit settings page with targets and active settings.
     *
     * A target is what the rule applies to: "global" (all boats), "boat-{id}" or "experience-{id}".
     *
     * @param  string  $selectedTarget  Target key to preselect (falls back to the first target).
     * @return Response Inertia response for the deposit settings page.
     */
    private function page(string $selectedTarget): Response
    {
        $targets = $this->targets();

        if (! collect($targets)->contains(fn (array $item): bool => $item['value'] === $selectedTarget)) {
            $selectedTarget = $targets[0]['value'] ?? 'global';
        }

        return Inertia::render('deposit-settings/Index', [
            'targets' => $targets,
            'selectedTarget' => $selectedTarget,
            'settingsByTarget' => $this->settingsByTarget(),
        ]);
    }

    /**
     * Build the select options for global, boat and experience targets.
     *
     * A target is what the rule applies to: "global" (all boats), "boat-{id}" or "experience-{id}".
     *
     * @return list<array{value: string, label: string, labels?: array<string, string>, group: string}>
     */
    private function targets(): array
    {
        $targets = [
            [
                'value' => 'global',
                'label' => 'Global (all boats)',
                'group' => 'Global',
            ],
        ];

        $boats = Boat::query()
            ->orderBy('id')
            ->get(['id', 'name']);

        foreach ($boats as $boat) {
            $targets[] = [
                'value' => 'boat-'.$boat->id,
                'label' => $boat->name,
                'labels' => $boat->getTranslations('name'),
                'group' => 'Boats',
            ];
        }

        $experiences = BoatExperience::query()
            ->orderBy('id')
            ->get(['id', 'title']);

        foreach ($experiences as $experience) {
            $targets[] = [
                'value' => 'experience-'.$experience->id,
                'label' => $experience->title,
                'labels' => $experience->getTranslations('title'),
                'group' => 'Experiences',
            ];
        }

        return $targets;
    }

    /**
     * Map each target key to its currently active deposit rule and value.
     *
     * A target is what the rule applies to: "global" (all boats), "boat-{id}" or "experience-{id}".
     *
     * @return array<string, array{rule_type: string, value: string|null, updated_by_name: string|null, updated_at: string|null}>
     */
    private function settingsByTarget(): array
    {
        $map = [];

        $settings = BoatDepositSetting::query()
            ->whereNull('effective_to')
            ->with('updatedBy')
            ->get(['boat_id', 'experience_id', 'rule_type', 'percentage', 'fixed_amount', 'updated_by', 'updated_at']);

        foreach ($settings as $setting) {
            $key = match (true) {
                $setting->boat_id !== null => 'boat-'.$setting->boat_id,
                $setting->experience_id !== null => 'experience-'.$setting->experience_id,
                default => 'global',
            };

            $map[$key] = [
                'rule_type' => (string) $setting->rule_type,
                'value' => $setting->rule_type === 'percentage'
                    ? (string) $setting->percentage
                    : (string) $setting->fixed_amount,
                'updated_by_name' => $setting->updatedBy?->name,
                'updated_at' => $setting->updated_at?->toIso8601String(),
            ];
        }

        return $map;
    }
}
