<?php

namespace App\Modules\Booking\Services;

use App\Modules\Core\Support\Money;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Services\ExperiencePriceService;
use App\Modules\Setting\Models\BoatDepositSetting;
use Illuminate\Support\Carbon;

class BookingPricer
{
    private const DEFAULT_DEPOSIT_PERCENTAGE = 10.0;

    /**
     * Create a pricer that can apply month season rates.
     */
    public function __construct(
        private readonly ExperiencePriceService $prices,
    ) {}

    /**
     * Resolve adult and optional child ticket categories for pricing.
     *
     * @return array{0: BoatExperienceCategory|null, 1: BoatExperienceCategory|null}
     */
    public function ticketCategories(BoatExperience $experience): array
    {
        $categories = $experience->categories->where('is_active', true)->keyBy('code');
        /** @var BoatExperienceCategory|null $adult */
        $adult = $categories->get('adult') ?? $experience->categories->first();
        /** @var BoatExperienceCategory|null $child */
        $child = $categories->get('child');

        return [$adult, $child];
    }

    /**
     * Build priced booking lines for adult and child quantities on an optional local date.
     *
     * @return list<array{category: BoatExperienceCategory, quantity: int, unit_price: float, line_total: float, deposit_allocated: float, consumes_seat: bool}>
     */
    public function buildLines(
        BoatExperienceCategory $adultCategory,
        int $adults,
        ?BoatExperienceCategory $childCategory,
        int $children,
        ?Carbon $localDate = null,
    ): array {
        $lines = [];

        if ($adults > 0) {
            $unit = $this->unitPrice($adultCategory, $localDate);
            $lines[] = [
                'category' => $adultCategory,
                'quantity' => $adults,
                'unit_price' => $unit->toFloat(),
                'line_total' => $unit->multiply($adults)->toFloat(),
                'deposit_allocated' => 0.0,
                'consumes_seat' => (bool) $adultCategory->consumes_seat,
            ];
        }

        if ($childCategory !== null && $children > 0) {
            $unit = $this->unitPrice($childCategory, $localDate);
            $lines[] = [
                'category' => $childCategory,
                'quantity' => $children,
                'unit_price' => $unit->toFloat(),
                'line_total' => $unit->multiply($children)->toFloat(),
                'deposit_allocated' => 0.0,
                'consumes_seat' => (bool) $childCategory->consumes_seat,
            ];
        }

        return $lines;
    }

    /**
     * Resolve a category unit price, using the month rate when a date is known.
     */
    public function unitPrice(BoatExperienceCategory $category, ?Carbon $localDate = null): Money
    {
        if ($localDate === null) {
            return Money::fromDecimal($category->base_price);
        }

        return Money::fromDecimal($this->prices->unitPrice($category, $localDate));
    }

    /**
     * Sum seat-consuming quantities from priced lines.
     *
     * @param  list<array{consumes_seat: bool, quantity: int}>  $lines
     */
    public function seatCountFromLines(array $lines): int
    {
        $seats = 0;

        foreach ($lines as $line) {
            if ($line['consumes_seat']) {
                $seats += $line['quantity'];
            }
        }

        return $seats;
    }

    /**
     * Sum priced line totals.
     *
     * @param  list<array{line_total: float}>  $lines
     */
    public function sumLineTotals(array $lines): Money
    {
        $total = Money::zero();

        foreach ($lines as $line) {
            $total = $total->add(Money::fromDecimal($line['line_total']));
        }

        return $total;
    }

    /**
     * Resolve deposit rule fields and amount for the booking totals.
     *
     * @return array{0: string, 1: string|null, 2: string|null, 3: Money}
     */
    public function resolveDeposit(?BoatDepositSetting $setting, Money $total, int $seats): array
    {
        if ($setting !== null && $setting->rule_type === 'fixed_per_seat') {
            $fixed = Money::fromDecimal($setting->fixed_amount);
            $amount = $fixed->multiply(max(0, $seats))->min($total);

            return ['fixed_per_seat', null, $fixed->toDecimal(), $amount];
        }

        $percentage = $setting?->percentage !== null
            ? (string) $setting->percentage
            : number_format(self::DEFAULT_DEPOSIT_PERCENTAGE, 2, '.', '');
        $amount = $total->percent($percentage)->nonNegative()->min($total);

        return ['percentage', Money::fromDecimal($percentage)->toDecimal(), null, $amount];
    }

    /**
     * Spread the booking deposit across line items so allocated amounts sum exactly.
     *
     * @param  list<array{category: BoatExperienceCategory, quantity: int, unit_price: float, line_total: float, deposit_allocated: float, consumes_seat: bool}>  $lines
     * @return list<array{category: BoatExperienceCategory, quantity: int, unit_price: float, line_total: float, deposit_allocated: float, consumes_seat: bool}>
     */
    public function allocateDeposit(array $lines, Money $depositAmount, Money $total): array
    {
        if ($lines === [] || ! $total->isPositive()) {
            return $lines;
        }

        $allocated = Money::zero();
        $lastIndex = count($lines) - 1;

        foreach ($lines as $index => $line) {
            if ($index === $lastIndex) {
                $lines[$index]['deposit_allocated'] = $depositAmount->subtract($allocated)->toFloat();

                continue;
            }

            $share = $depositAmount->portion(
                Money::fromDecimal($line['line_total'])->minor(),
                $total->minor(),
            );
            $lines[$index]['deposit_allocated'] = $share->toFloat();
            $allocated = $allocated->add($share);
        }

        return $lines;
    }
}
