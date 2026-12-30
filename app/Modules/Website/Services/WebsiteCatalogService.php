<?php

namespace App\Modules\Website\Services;

use App\Modules\Boat\Models\Boat;
use App\Modules\Boat\Models\BoatAmenityCatalog;
use App\Modules\Boat\Models\BoatImage;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingPricer;
use App\Modules\Booking\Services\SeatInventory;
use App\Modules\Core\Support\Money;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceImage;
use App\Modules\Experience\Services\ExperiencePriceService;
use App\Modules\Setting\Services\BoatDepositSettingService;
use App\Modules\Website\Models\WebsiteGalleryMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Build public website catalog payloads from active experiences and boats.
 *
 * @phpstan-type WebsiteExperienceCard array{id: int, slug: string, title: string, location: string, description: string, image: string, duration: string, capacity: string, vessel: string, vesselIcon: string, priceFrom: string}
 * @phpstan-type WebsiteFooterExperience array{label: string, slug: string}
 * @phpstan-type WebsiteBoatAmenity array{icon: string, label: string}
 * @phpstan-type WebsiteDeposit array{rule_type: string, percentage: float|null, fixed_amount: float|null}
 * @phpstan-type WebsiteExperienceDetail array{id: int, slug: string, name: string, headline: string, typeLabel: string, vessel: string, location: string, departure: string, capacity: int, priceAdult: string, priceChild: string, adultLabel: string, childLabel: string, adultAgeRange: string|null, childAgeRange: string|null, languages: list<string>, included: list<string>, bring: list<string>, itinerary: list<string>, requirements: list<string>, gallery: list<string>, intro: string, description: list<string>, specs: array<string, string>, amenities: list<WebsiteBoatAmenity>, time: string, duration: string, guidelines: list<string>, policy: list<string>, deposit: WebsiteDeposit}
 * @phpstan-type WebsiteAvailabilityDay array{free: int, status: string, time: string, adultPrice: string, childPrice: string}
 * @phpstan-type WebsiteGalleryItem array{src: string, caption: string, alt: string, wide: bool, tall: bool, path: string, filename: string}
 */
class WebsiteCatalogService
{
    /** Days ahead to expose departure availability on the public site. */
    private const AVAILABILITY_WINDOW_MONTHS = 12;

    /** Remaining seats at or below this count are shown as limited. */
    private const FEW_PLACES_THRESHOLD = 3;

    /** Seconds public availability maps stay cached between inventory changes. */
    private const AVAILABILITY_CACHE_SECONDS = 60;

    /** Fallback online deposit percentage when no active setting exists. */
    private const DEFAULT_DEPOSIT_PERCENTAGE = 10.0;

    /** @var list<string> */
    private const GUIDELINES = [
        'Please arrive at the meeting point 20 minutes before departure. The boat cannot wait for late guests.',
        'Bring a valid photo ID, swimwear, a towel, sun protection and a light jacket for the return trip.',
        'Children are welcome; child life jackets are on board. Please share their age in your special requests.',
        'The skipper may adjust the route on the day based on wind, sea conditions and National Park rules.',
        'The La Maddalena Archipelago is a National Park: please leave no litter and do not collect sand, shells or stones.',
    ];

    /** @var list<string> */
    private const POLICY = [
        'Free cancellation: cancel at least 24 hours before departure for a full refund of your online deposit.',
        'Late cancellation or no-show: the online deposit is non-refundable.',
        'Weather cancellation: if the provider cancels because of bad weather, MOLOFY helps with a refund or rebooking.',
        'Cancellation or booking changes: please contact MOLOFY for support.',
    ];

    /**
     * Create a catalog service that reuses departure seat and deposit settings.
     */
    public function __construct(
        private readonly SeatInventory $seatInventory,
        private readonly BoatDepositSettingService $depositSettings,
        private readonly BookingPricer $pricer,
        private readonly ExperiencePriceService $prices,
    ) {}

    /**
     * List active experiences as card payloads for grids and featured sections.
     *
     * When $date is provided, only experiences with enough free seats on that
     * local calendar day are returned.
     *
     * @return list<WebsiteExperienceCard>
     */
    public function listCards(?string $date = null, ?int $guests = null): array
    {
        $query = $this->publicExperiences()->with($this->cardRelations());

        if ($date !== null) {
            $matchingIds = $this->experienceIdsAvailableOn($date, max(1, $guests ?? 1));

            if ($matchingIds === []) {
                return [];
            }

            $query->whereIn('id', $matchingIds);
        }

        return array_values(
            $query
                ->get()
                ->map(fn (BoatExperience $experience): array => $this->toCard($experience))
                ->all(),
        );
    }

    /**
     * Experience IDs that have an open departure with enough free seats on a local date.
     *
     * @return list<int>
     */
    private function experienceIdsAvailableOn(string $date, int $guestsNeeded): array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return [];
        }

        $departures = BoatDeparture::query()
            ->where('status', 'open')
            ->where('departure_at', '>=', Carbon::parse($date.' 00:00:00', 'UTC')->subDay())
            ->where('departure_at', '<=', Carbon::parse($date.' 23:59:59', 'UTC')->addDay())
            ->whereIn('experience_id', $this->publicExperiences()->select('id'))
            ->with('boat:id,timezone')
            ->get(['id', 'experience_id', 'boat_id', 'departure_at']);

        if ($departures->isEmpty()) {
            return [];
        }

        /** @var list<int> $ids */
        $ids = $departures->modelKeys();
        $seatCounts = $this->seatInventory->forDepartures($ids);
        $matching = [];

        foreach ($departures as $departure) {
            $timezone = (string) ($departure->boat?->timezone ?: config('app.timezone'));

            if ($departure->departure_at->copy()->setTimezone($timezone)->toDateString() !== $date) {
                continue;
            }

            if ($seatCounts[(int) $departure->id]->remaining >= $guestsNeeded) {
                $matching[(int) $departure->experience_id] = true;
            }
        }

        return array_keys($matching);
    }

    /**
     * Global online deposit percentage for marketing copy on the public site.
     */
    public function publicDepositPercentage(): float
    {
        $setting = $this->depositSettings->findActive(null, null);

        if (
            $setting !== null
            && $setting->rule_type === 'percentage'
            && $setting->percentage !== null
        ) {
            return (float) $setting->percentage;
        }

        return self::DEFAULT_DEPOSIT_PERCENTAGE;
    }

    /**
     * Ordered marketing gallery items for the public home page.
     *
     * @return list<WebsiteGalleryItem>
     */
    public function galleryItems(): array
    {
        return array_values(
            WebsiteGalleryMedia::query()
                ->ordered()
                ->get()
                ->map(fn (WebsiteGalleryMedia $item): array => [
                    'src' => $item->url,
                    'caption' => $item->caption,
                    'alt' => $item->alt,
                    'wide' => $item->is_wide,
                    'tall' => $item->is_tall,
                    'path' => $item->path,
                    'filename' => $item->filename,
                ])
                ->all(),
        );
    }

    /**
     * Related experience cards excluding the current experience.
     *
     * @return list<WebsiteExperienceCard>
     */
    public function relatedCards(int $excludeId): array
    {
        return array_values(
            $this->publicExperiences()
                ->whereKeyNot($excludeId)
                ->with($this->cardRelations())
                ->limit(3)
                ->get()
                ->map(fn (BoatExperience $experience): array => $this->toCard($experience))
                ->all(),
        );
    }

    /**
     * Active public experiences as compact footer navigation links.
     *
     * @return list<WebsiteFooterExperience>
     */
    public function listFooterLinks(): array
    {
        return array_values(
            $this->publicExperiences()
                ->get(['id', 'slug', 'title', 'sort_order'])
                ->map(fn (BoatExperience $experience): array => [
                    'label' => (string) $experience->title,
                    'slug' => (string) $experience->slug,
                ])
                ->all(),
        );
    }

    /**
     * Load one public experience detail by slug, or null when missing.
     *
     * @return WebsiteExperienceDetail|null
     */
    public function findDetailBySlug(string $slug): ?array
    {
        $experience = $this->publicExperiences()
            ->where('slug', $slug)
            ->with($this->detailRelations())
            ->first();

        return $experience === null ? null : $this->toDetail($experience);
    }

    /**
     * Public catalog detail for a booking, or a minimal payload when the experience is no longer public.
     *
     * @return WebsiteExperienceDetail
     */
    public function detailForBooking(BoatBooking $booking): array
    {
        $booking->loadMissing(['departure.experience', 'departure.boat']);
        $departure = $booking->departure;
        $experience = $departure === null ? null : $departure->experience;
        $slug = $experience === null ? '' : (string) $experience->slug;

        $detail = $slug === '' ? null : $this->findDetailBySlug($slug);

        if ($detail === null) {
            return $this->minimalDetailForBooking($booking, $slug);
        }

        $timezone = (string) ($departure->boat->timezone ?: config('app.timezone'));

        return [...$detail, 'time' => $this->departureTime($departure, $timezone)];
    }

    /**
     * Departure and return time of a departure in the given timezone.
     */
    private function departureTime(BoatDeparture $departure, string $timezone): string
    {
        $start = $departure->departure_at->copy()->setTimezone($timezone)->format('H:i');
        $end = $departure->return_at->copy()->setTimezone($timezone)->format('H:i');

        return "{$start} – {$end}";
    }

    /**
     * Build a minimal experience payload for confirmation when catalog lookup fails.
     *
     * @return WebsiteExperienceDetail
     */
    private function minimalDetailForBooking(BoatBooking $booking, string $slug): array
    {
        $departure = $booking->departure;
        $experience = $departure === null ? null : $departure->experience;
        $boat = $departure === null ? null : $departure->boat;
        $timezone = (string) (($boat === null ? null : $boat->timezone) ?: config('app.timezone'));

        return [
            'id' => $experience === null ? 0 : (int) $experience->id,
            'slug' => $slug !== '' ? $slug : (string) ($experience === null ? '' : $experience->slug),
            'name' => $experience === null ? '' : (string) $experience->title,
            'headline' => $experience === null ? '' : (string) ($experience->short_description ?? ''),
            'typeLabel' => '',
            'vessel' => $boat === null ? '' : (string) $boat->name,
            'location' => $boat === null ? '' : (string) ($boat->home_port ?? ''),
            'departure' => $boat === null ? '' : (string) ($boat->general_departure_area ?? $boat->home_port ?? ''),
            'capacity' => $boat === null ? 0 : (int) ($boat->max_capacity ?? 0),
            'priceAdult' => '',
            'priceChild' => '',
            'adultLabel' => 'Adults',
            'childLabel' => 'Children',
            'adultAgeRange' => null,
            'childAgeRange' => null,
            'languages' => [],
            'included' => [],
            'bring' => [],
            'itinerary' => [],
            'requirements' => [],
            'gallery' => [],
            'intro' => $experience === null ? '' : (string) ($experience->short_description ?? ''),
            'description' => [],
            'specs' => [],
            'amenities' => [],
            'time' => $departure === null ? '' : $this->departureTime($departure, $timezone),
            'duration' => '',
            'guidelines' => [],
            'policy' => [],
            'deposit' => [
                'rule_type' => (string) $booking->deposit_rule_type,
                'percentage' => $booking->deposit_percentage !== null ? (float) $booking->deposit_percentage : null,
                'fixed_amount' => $booking->deposit_fixed_amount !== null ? (float) $booking->deposit_fixed_amount : null,
            ],
        ];
    }

    /**
     * Departure availability keyed by local Y-m-d for the next year.
     *
     * @return array<string, WebsiteAvailabilityDay>
     */
    public function availabilityBySlug(string $slug): array
    {
        /** @var array<string, WebsiteAvailabilityDay> $availability */
        $availability = Cache::remember(
            $this->availabilityCacheKey($slug),
            self::AVAILABILITY_CACHE_SECONDS,
            fn (): array => $this->buildAvailabilityBySlug($slug),
        );

        return $availability;
    }

    /**
     * Drop cached public availability after seat inventory changes.
     */
    public function forgetAvailabilityBySlug(string $slug): void
    {
        Cache::forget($this->availabilityCacheKey($slug));
    }

    /**
     * Compute uncached departure availability for a public experience slug.
     *
     * @return array<string, WebsiteAvailabilityDay>
     */
    private function buildAvailabilityBySlug(string $slug): array
    {
        $experience = $this->publicExperiences()
            ->where('slug', $slug)
            ->with([
                'boat:id,timezone',
                'categories' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
                'categories.prices.season',
            ])
            ->first();

        if ($experience === null || $experience->boat === null) {
            return [];
        }

        $timezone = (string) ($experience->boat->timezone ?: config('app.timezone'));
        $from = now($timezone)->startOfDay();
        $to = $from->copy()->addMonths(self::AVAILABILITY_WINDOW_MONTHS);

        $departures = BoatDeparture::query()
            ->where('experience_id', $experience->id)
            ->where('status', 'open')
            ->where('departure_at', '>=', $from->copy()->utc())
            ->where('departure_at', '<', $to->copy()->utc())
            ->orderBy('departure_at')
            ->get(['id', 'departure_at', 'return_at', 'seat_limit', 'status']);

        if ($departures->isEmpty()) {
            return [];
        }

        /** @var list<int> $ids */
        $ids = $departures->map(fn (BoatDeparture $departure): int => (int) $departure->id)->all();
        $seatCounts = $this->seatInventory->forDepartures($ids);

        $availability = [];

        foreach ($departures as $departure) {
            $date = $departure->departure_at->copy()->setTimezone($timezone)->toDateString();
            $free = $seatCounts[(int) $departure->id]->remaining;
            $status = $this->publicAvailabilityStatus($free);

            if (! isset($availability[$date]) || $free > $availability[$date]['free']) {
                $localDate = Carbon::parse($date, $timezone);
                $availability[$date] = [
                    'free' => $free,
                    'status' => $status,
                    'time' => $this->departureTime($departure, $timezone),
                    'adultPrice' => $this->formatMoney($this->resolvedCategoryPrice($experience, 'adult', $localDate)),
                    'childPrice' => $this->formatMoney($this->resolvedCategoryPrice($experience, 'child', $localDate, true)),
                ];
            }
        }

        return $availability;
    }

    /**
     * Cache key for a slug's public availability map.
     */
    private function availabilityCacheKey(string $slug): string
    {
        return 'website.availability.'.$slug;
    }

    /**
     * Base query for experiences shown on the public website.
     *
     * @return Builder<BoatExperience>
     */
    private function publicExperiences(): Builder
    {
        return BoatExperience::query()
            ->active()
            ->whereHas('boat', fn (Builder $query) => $query->active())
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Eager-load relations needed to build experience cards.
     *
     * @return array<int|string, string|\Closure>
     */
    private function cardRelations(): array
    {
        return [
            'boat.boatType',
            'boat.images' => fn ($query) => $query->where('is_public', true)->orderByDesc('is_primary')->orderBy('sort_order'),
            'images' => fn ($query) => $query->where('is_public', true)->orderByDesc('is_primary')->orderBy('sort_order'),
            'categories' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
            'categories.prices.season',
        ];
    }

    /**
     * Eager-load relations needed to build experience detail pages.
     *
     * @return array<int|string, string|\Closure>
     */
    private function detailRelations(): array
    {
        return [
            'boat.boatType',
            'boat.amenities' => fn ($query) => $query->where('is_active', true),
            'boat.images' => fn ($query) => $query->where('is_public', true)->orderByDesc('is_primary')->orderBy('sort_order'),
            'experienceType',
            'images' => fn ($query) => $query->where('is_public', true)->orderByDesc('is_primary')->orderBy('sort_order'),
            'includedItems',
            'bringItems',
            'itineraries',
            'categories' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
            'categories.prices.season',
        ];
    }

    /**
     * Map an experience to the card payload used by grids and featured lists.
     *
     * @return WebsiteExperienceCard
     */
    private function toCard(BoatExperience $experience): array
    {
        $boat = $experience->boat;
        [$adult] = $this->pricer->ticketCategories($experience);
        $vesselCode = (string) ($boat->boatType->code ?? '');
        $gallery = $this->galleryUrls($experience);
        $timezone = (string) ($boat->timezone ?: config('app.timezone'));
        $fromPrice = $adult === null
            ? null
            : (string) $this->prices->lowestPrice($adult, now($timezone));

        return [
            'id' => (int) $experience->id,
            'slug' => (string) $experience->slug,
            'title' => (string) $experience->title,
            'location' => (string) ($boat->home_port ?? ''),
            'description' => (string) $experience->short_description,
            'image' => $gallery[0] ?? '',
            'duration' => $this->formatDuration((int) $experience->duration_minutes),
            'capacity' => $this->formatCapacity($boat, $experience),
            'vessel' => (string) ($boat->boatType->name ?? ''),
            'vesselIcon' => $this->vesselIcon($vesselCode),
            'priceFrom' => $this->formatMoney($fromPrice),
        ];
    }

    /**
     * Map an experience to the detail payload used by show and booking pages.
     *
     * @return WebsiteExperienceDetail
     */
    private function toDetail(BoatExperience $experience): array
    {
        $boat = $experience->boat;
        [$adult, $child] = $this->pricer->ticketCategories($experience);
        $adultPrice = $adult === null ? null : (string) $adult->base_price;
        $childPrice = $child === null ? $adultPrice : (string) $child->base_price;
        $start = $this->formatClock($experience->default_departure_time);
        $end = $this->formatClock($experience->default_return_time);
        $duration = $this->formatDuration((int) $experience->duration_minutes);
        $languages = $this->languages($boat);
        $gallery = $this->galleryUrls($experience);
        $description = $this->paragraphs((string) $experience->description);
        $requirements = $this->paragraphs((string) ($experience->participation_requirements ?? ''));

        return [
            'id' => (int) $experience->id,
            'slug' => (string) $experience->slug,
            'name' => (string) $experience->title,
            'headline' => (string) $experience->short_description,
            'typeLabel' => (string) ($experience->experienceType->name ?? ''),
            'vessel' => (string) ($boat->boatType->name ?? ''),
            'location' => (string) ($boat->home_port ?? ''),
            'departure' => (string) ($boat->general_departure_area ?? $boat->home_port ?? ''),
            'capacity' => (int) ($boat->max_capacity ?? $experience->max_tickets ?? 0),
            'priceAdult' => $this->formatMoney($adultPrice),
            'priceChild' => $this->formatMoney($childPrice),
            'adultLabel' => $this->categoryName($adult, 'Adults'),
            'childLabel' => $this->categoryName($child, 'Children'),
            'adultAgeRange' => $this->categoryAgeRange($adult),
            'childAgeRange' => $this->categoryAgeRange($child),
            'languages' => $languages,
            'included' => array_values(
                $experience->includedItems
                    ->map(fn ($item): string => (string) $item->title)
                    ->all(),
            ),
            'bring' => array_values(
                $experience->bringItems
                    ->map(fn ($item): string => (string) $item->title)
                    ->all(),
            ),
            'itinerary' => array_values(
                $experience->itineraries
                    ->map(fn ($item): string => (string) $item->title)
                    ->all(),
            ),
            'requirements' => $requirements,
            'gallery' => $gallery,
            'intro' => (string) $experience->short_description,
            'description' => $description === [] ? [(string) $experience->description] : $description,
            'specs' => $this->specs($experience, $boat, $start, $end, $duration, $languages),
            'amenities' => $this->amenities($boat),
            'time' => $start !== '' && $end !== '' ? "{$start} – {$end}" : ($start !== '' ? $start : ''),
            'duration' => $duration,
            'guidelines' => self::GUIDELINES,
            'policy' => self::POLICY,
            'deposit' => $this->depositFor($experience),
        ];
    }

    /**
     * Resolve the public deposit rule for an experience (experience → boat → global).
     *
     * @return WebsiteDeposit
     */
    private function depositFor(BoatExperience $experience): array
    {
        $setting = $this->depositSettings->resolveForBooking(
            $experience->boat_id,
            $experience->id,
        );

        if ($setting === null) {
            return [
                'rule_type' => 'percentage',
                'percentage' => self::DEFAULT_DEPOSIT_PERCENTAGE,
                'fixed_amount' => null,
            ];
        }

        return [
            'rule_type' => (string) $setting->rule_type,
            'percentage' => $setting->percentage !== null ? (float) $setting->percentage : null,
            'fixed_amount' => $setting->fixed_amount !== null ? (float) $setting->fixed_amount : null,
        ];
    }

    /**
     * Map the boat's active amenities into website amenity payloads.
     *
     * @return list<WebsiteBoatAmenity>
     */
    private function amenities(?Boat $boat): array
    {
        if ($boat === null) {
            return [];
        }

        return array_values(
            $boat->amenities
                ->map(fn (BoatAmenityCatalog $amenity): array => [
                    'icon' => (string) ($amenity->icon ?: 'check'),
                    'label' => (string) $amenity->name,
                ])
                ->all(),
        );
    }

    /**
     * Build the key/value specs block shown on the experience detail page.
     *
     * @param  list<string>  $languages
     * @return array<string, string>
     */
    private function specs(
        BoatExperience $experience,
        ?Boat $boat,
        string $start,
        string $end,
        string $duration,
        array $languages,
    ): array {
        $specs = [
            'Boat type' => '',
            'Duration' => $duration,
        ];

        if ($boat !== null) {
            $specs['Boat type'] = (string) ($boat->boatType->name ?? '');

            if ($boat->skipper_included !== null) {
                $specs['Skipper included'] = $boat->skipper_included ? __('Yes') : __('No');
            }

            $departure = (string) ($boat->general_departure_area ?? $boat->home_port ?? '');
            if ($departure !== '') {
                $specs['Departure'] = $departure;
            }

            if ($boat->length_meters !== null) {
                $specs['Length'] = rtrim(rtrim(number_format((float) $boat->length_meters, 2, '.', ''), '0'), '.').' m';
            }

            if ($boat->cabin_count !== null) {
                $specs['Cabins'] = (string) $boat->cabin_count;
            }
        }

        if ($start !== '') {
            $specs['Departure time'] = $start;
        }

        if ($end !== '') {
            $specs['Return time'] = $end;
        }

        if ($languages !== []) {
            $specs['Languages'] = implode(', ', $languages);
        }

        return array_filter($specs, fn (string $value): bool => $value !== '');
    }

    /**
     * Resolve a formatted category price for a local date, falling back to adult when asked.
     */
    private function resolvedCategoryPrice(
        BoatExperience $experience,
        string $code,
        Carbon $localDate,
        bool $fallbackToAdult = false,
    ): ?string {
        $category = $this->categoryByCode($experience, $code);

        if ($category === null && $fallbackToAdult) {
            $category = $this->categoryByCode($experience, 'adult')
                ?? $experience->categories->first();
        }

        if ($category === null && $code === 'adult') {
            $category = $experience->categories->first();
        }

        if ($category === null) {
            return null;
        }

        return (string) $this->prices->unitPrice($category, $localDate);
    }

    /**
     * Find an active ticket category by code.
     */
    private function categoryByCode(
        BoatExperience $experience,
        string $code,
    ): ?BoatExperienceCategory {
        /** @var BoatExperienceCategory|null $category */
        $category = $experience->categories->firstWhere('code', $code);

        return $category;
    }

    /**
     * Resolve a category display name with a fallback when missing.
     */
    private function categoryName(?BoatExperienceCategory $category, string $fallback): string
    {
        if ($category === null) {
            return $fallback;
        }

        $name = trim((string) $category->name);

        return $name !== '' ? $name : $fallback;
    }

    /**
     * Format the age range label for a ticket category from min_age / max_age.
     */
    private function categoryAgeRange(?BoatExperienceCategory $category): ?string
    {
        if ($category === null) {
            return null;
        }

        $min = $category->min_age;
        $max = $category->max_age;

        if ($min !== null && $max !== null) {
            return $min.'–'.$max;
        }

        if ($min !== null) {
            return $min.'+';
        }

        if ($max !== null) {
            return 'up to '.$max;
        }

        return null;
    }

    /**
     * Collect public experience image URLs, falling back to public boat images.
     *
     * @return list<string>
     */
    private function galleryUrls(BoatExperience $experience): array
    {
        $experienceImages = array_values(
            $experience->images
                ->map(fn (BoatExperienceImage $image): string => $this->storageUrl((string) $image->file_path))
                ->filter()
                ->all(),
        );

        if ($experienceImages !== []) {
            return $experienceImages;
        }

        return array_values(
            $experience->boat->images
                ->map(fn (BoatImage $image): string => $this->storageUrl((string) $image->file_path))
                ->filter()
                ->all(),
        );
    }

    /**
     * Turn a stored file path into a browser URL, leaving absolute paths unchanged.
     */
    private function storageUrl(string $path): string
    {
        if ($path === '') {
            return '';
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Format a duration in minutes as a short human-readable label.
     */
    private function formatDuration(int $minutes): string
    {
        if ($minutes <= 0) {
            return '';
        }

        if ($minutes % 60 === 0) {
            $hours = intdiv($minutes, 60);

            return $hours === 1
                ? __('1 hour')
                : __(':count hours', ['count' => $hours]);
        }

        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        if ($hours === 0) {
            return __(':count minutes', ['count' => $remainder]);
        }

        if ($hours === 1) {
            return __('1 hour :count minutes', ['count' => $remainder]);
        }

        return __(':hours hours :minutes minutes', [
            'hours' => $hours,
            'minutes' => $remainder,
        ]);
    }

    /**
     * Format guest capacity for experience cards.
     */
    private function formatCapacity(?Boat $boat, BoatExperience $experience): string
    {
        $capacity = (int) ($boat->max_capacity ?? $experience->max_tickets ?? 0);

        return $capacity > 0
            ? __('Up to :count guests', ['count' => $capacity])
            : '';
    }

    /**
     * Format a decimal amount with the configured currency symbol.
     */
    private function formatMoney(?string $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }

        return Money::fromDecimal($amount)->format();
    }

    /**
     * Format a time value as HH:mm, or an empty string when invalid.
     */
    private function formatClock(mixed $time): string
    {
        if ($time === null || $time === '') {
            return '';
        }

        try {
            return Carbon::parse((string) $time)->format('H:i');
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Normalize onboard language codes to uppercase labels.
     *
     * @return list<string>
     */
    private function languages(?Boat $boat): array
    {
        if ($boat === null) {
            return [];
        }

        /** @var mixed $languages */
        $languages = $boat->getAttribute('onboard_languages');

        if (! is_array($languages)) {
            return [];
        }

        return array_values(array_map(
            fn (mixed $language): string => Str::upper((string) $language),
            $languages,
        ));
    }

    /**
     * Split multi-paragraph text into trimmed non-empty paragraphs.
     *
     * @return list<string>
     */
    private function paragraphs(string $text): array
    {
        $parts = preg_split('/\R{2,}/', trim($text)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== ''));
    }

    /**
     * Map a boat type code to the website vessel icon name.
     */
    private function vesselIcon(string $code): string
    {
        return match ($code) {
            'sailing' => 'sailboat',
            default => 'ship',
        };
    }

    /**
     * Map remaining seats to the public calendar status label.
     */
    private function publicAvailabilityStatus(int $free): string
    {
        if ($free <= 0) {
            return 'full';
        }

        if ($free <= self::FEW_PLACES_THRESHOLD) {
            return 'few';
        }

        return 'available';
    }
}
