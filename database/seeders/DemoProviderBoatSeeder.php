<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Boat\Models\BoatAmenityCatalog;
use App\Modules\Boat\Models\BoatImage;
use App\Modules\Boat\Models\BoatType;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceImage;
use App\Modules\Experience\Models\BoatExperienceItinerary;
use App\Modules\Experience\Models\BoatExperienceListItem;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Experience\Models\BoatExperienceType;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Models\ProviderAddress;
use App\Modules\Provider\Models\ProviderType;
use App\Modules\Provider\Services\OperatorAuthService;
use App\Modules\Provider\Services\ProviderScanAccessService;
use App\Modules\Setting\Models\BoatDepositSetting;
use Database\Seeders\Concerns\SeedsTranslations;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoProviderBoatSeeder extends Seeder
{
    use SeedsTranslations;

    public function run(): void
    {
        $providerType = ProviderType::query()->where('code', 'boat_operator')->firstOrFail();
        $amenities = $this->seedAmenities();

        foreach ($this->operators() as $operator) {
            $provider = $this->seedProvider($operator, $providerType);
            $boat = $this->seedBoat($provider, $operator, $amenities);
            $experience = $this->seedExperience($boat, $operator);
            $this->seedImages($boat, $experience, $operator);
            $this->seedCategoriesAndPrices($experience, $operator);
            $this->seedItinerary($experience);
            $this->seedDepartures($experience, $boat, $operator);
            $this->seedListItems($experience);
        }

        $this->seedGlobalDeposit();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function operators(): array
    {
        return [
            [
                'code' => 'DEMO-BOAT-OPERATOR',
                'company' => 'Molofy Demo Boat Operator',
                'contact' => 'Demo Operator',
                'email' => 'demo-boat-operator@example.test',
                'phone' => '+390000000000',
                'language' => 'de',
                'pin' => '482913',
                'payment_methods' => ['cash', 'card', 'bank_transfer'],
                'address' => ['Via del Porto 1', 'Napoli', '80133'],
                'boat' => [
                    'name' => ['de' => 'Molofy Demo-Boot', 'en' => 'Molofy Demo Boat', 'it' => 'Barca demo Molofy'],
                    'type' => 'motorboat',
                    'capacity' => 12,
                    'online' => 10,
                    'length' => '10.50',
                    'width' => '3.20',
                    'cabins' => 1,
                    'port' => ['de' => 'Demo-Hafen', 'en' => 'Demo Port', 'it' => 'Porto demo'],
                    'area' => ['de' => 'Demo-Hafen', 'en' => 'Demo Marina', 'it' => 'Marina demo'],
                    'pier' => ['de' => 'Demo-Pier 1', 'en' => 'Demo Pier 1', 'it' => 'Molo demo 1'],
                    'skipper' => 'Demo Skipper',
                    'skipper_phone' => '+390000000001',
                    'amenities' => ['shade', 'snorkel', 'drinks'],
                ],
                'experience' => [
                    'code' => 'DEMO-SUNSET-CRUISE',
                    'slug' => 'demo-sunset-cruise',
                    'type' => 'sightseeing',
                    'title' => ['de' => 'Sonnenuntergangs-Ausflug', 'en' => 'Sunset Cruise', 'it' => 'Crociera al tramonto'],
                    'short' => ['de' => 'Dreistündige Fahrt bei Sonnenuntergang.', 'en' => 'A three-hour cruise at sunset.', 'it' => 'Una crociera di tre ore al tramonto.'],
                    'description' => ['de' => 'Abfahrt vom Hafen, Fahrt entlang der Küste und Rückkehr zum selben Steg.', 'en' => 'Depart from the marina, cruise along the coast, and return to the same pier.', 'it' => 'Partenza dalla marina, navigazione lungo la costa e ritorno allo stesso molo.'],
                    'minutes' => 180,
                    'start' => '17:00:00',
                    'end' => '20:00:00',
                    'max_tickets' => 10,
                    'adult_price' => '100.00',
                    'child_price' => '60.00',
                    'images' => [
                        'images/website/boat-day-excursion.jpg',
                        'images/website/gallery-sunset.jpg',
                        'images/website/gallery-on-deck.jpg',
                        'images/website/gallery-helm.jpg',
                    ],
                ],
                'departures' => [
                    ...$this->dateRange('2026-12-01', '2027-01-31'),
                    '2027-06-15',
                    '2027-07-06',
                    '2027-08-10',
                ],
            ],
            [
                'code' => 'DEMO-COAST-CHARTER',
                'company' => 'Coast Charter Demo',
                'contact' => 'Lucia Marino',
                'email' => 'coast-charter@example.test',
                'phone' => '+390000000010',
                'language' => 'it',
                'pin' => '253614',
                'payment_methods' => ['card', 'bank_transfer'],
                'address' => ['Lungomare 12', 'Sorrento', '80067'],
                'boat' => [
                    'name' => ['de' => 'Küstenstern', 'en' => 'Coastal Star', 'it' => 'Stella costiera'],
                    'type' => 'sailing',
                    'capacity' => 8,
                    'online' => 6,
                    'length' => '12.00',
                    'width' => '3.80',
                    'cabins' => 2,
                    'port' => ['de' => 'Hafen Sorrent', 'en' => 'Sorrento Harbour', 'it' => 'Porto di Sorrento'],
                    'area' => ['de' => 'Sorrent', 'en' => 'Sorrento', 'it' => 'Sorrento'],
                    'pier' => ['de' => 'Pier 2', 'en' => 'Pier 2', 'it' => 'Molo 2'],
                    'skipper' => 'Marco Esposito',
                    'skipper_phone' => '+390000000011',
                    'amenities' => ['shade', 'wifi', 'shower'],
                ],
                'experience' => [
                    'code' => 'DEMO-MORNING-SAIL',
                    'slug' => 'demo-morning-sail',
                    'type' => 'sailing',
                    'title' => ['de' => 'Morgen-Segeltörn', 'en' => 'Morning Sail', 'it' => 'Veleggiata del mattino'],
                    'short' => ['de' => 'Vier Stunden entlang der Küste.', 'en' => 'Four hours along the coast.', 'it' => 'Quattro ore lungo la costa.'],
                    'description' => ['de' => 'Segeltörn am Vormittag mit Badestopp.', 'en' => 'A morning sail with a swimming stop.', 'it' => 'Veleggiata mattutina con sosta per il bagno.'],
                    'minutes' => 240,
                    'start' => '09:00:00',
                    'end' => '13:00:00',
                    'max_tickets' => 6,
                    'adult_price' => '120.00',
                    'child_price' => '70.00',
                    'images' => [
                        'images/website/boat-sailing-yacht.jpg',
                        'images/website/gallery-cove.jpg',
                        'images/website/gallery-shallows.jpg',
                        'images/website/gallery-anchorage.jpg',
                    ],
                ],
                'departures' => [
                    ...$this->dateRange('2026-12-01', '2027-01-31'),
                    '2027-06-16',
                    '2027-07-07',
                    '2027-08-11',
                ],
            ],
            [
                'code' => 'DEMO-ISLAND-TRIPS',
                'company' => 'Island Trips Demo',
                'contact' => 'Elena Rossi',
                'email' => 'island-trips@example.test',
                'phone' => '+390000000020',
                'language' => 'en',
                'pin' => '371846',
                'payment_methods' => ['cash', 'card'],
                'address' => ['Via Mare 8', 'Capri', '80073'],
                'boat' => [
                    'name' => ['de' => 'Inselwind', 'en' => 'Island Breeze', 'it' => 'Brezza dell\'isola'],
                    'type' => 'catamaran',
                    'capacity' => 16,
                    'online' => 12,
                    'length' => '14.20',
                    'width' => '6.40',
                    'cabins' => 0,
                    'port' => ['de' => 'Hafen Capri', 'en' => 'Capri Harbour', 'it' => 'Porto di Capri'],
                    'area' => ['de' => 'Capri', 'en' => 'Capri', 'it' => 'Capri'],
                    'pier' => ['de' => 'Pier 3', 'en' => 'Pier 3', 'it' => 'Molo 3'],
                    'skipper' => 'Giulia Conti',
                    'skipper_phone' => '+390000000021',
                    'amenities' => ['snorkel', 'drinks', 'shower'],
                ],
                'experience' => [
                    'code' => 'DEMO-ISLAND-HOP',
                    'slug' => 'demo-island-hop',
                    'type' => 'island',
                    'title' => ['de' => 'Insel-Ausflug', 'en' => 'Island Hop', 'it' => 'Giro delle isole'],
                    'short' => ['de' => 'Tagesausflug zu zwei Buchten.', 'en' => 'A day trip to two coves.', 'it' => 'Gita di un giorno verso due calette.'],
                    'description' => ['de' => 'Fahrt zu zwei Buchten mit Zeit zum Schwimmen.', 'en' => 'A trip to two coves with time to swim.', 'it' => 'Gita verso due calette con tempo per nuotare.'],
                    'minutes' => 360,
                    'start' => '10:00:00',
                    'end' => '16:00:00',
                    'max_tickets' => 12,
                    'adult_price' => '150.00',
                    'child_price' => '90.00',
                    'images' => [
                        'images/website/boat-motor-yacht.jpg',
                        'images/website/gallery-islet.jpg',
                        'images/website/gallery-cliff.jpg',
                        'images/website/gallery-aerial-coast.jpg',
                    ],
                ],
                'departures' => [
                    ...$this->dateRange('2026-12-01', '2027-01-31'),
                    '2027-06-18',
                    '2027-07-09',
                    '2027-08-13',
                ],
            ],
        ];
    }

    /**
     * Build inclusive calendar dates for demo departures.
     *
     * @return list<string>
     */
    private function dateRange(string $from, string $to): array
    {
        $dates = [];
        $day = Carbon::parse($from, 'Europe/Rome')->startOfDay();
        $end = Carbon::parse($to, 'Europe/Rome')->startOfDay();

        while ($day->lte($end)) {
            $dates[] = $day->toDateString();
            $day->addDay();
        }

        return $dates;
    }

    /**
     * @param  array<string, mixed>  $operator
     */
    private function seedProvider(array $operator, ProviderType $providerType): Provider
    {
        $provider = Provider::query()->updateOrCreate(
            ['provider_code' => $operator['code']],
            [
                'company_name' => $operator['company'],
                'contact_person' => $operator['contact'],
                'email' => $operator['email'],
                'phone' => $operator['phone'],
                'preferred_language' => $operator['language'],
                'accepted_payment_methods' => $operator['payment_methods'],
                'status' => 'active',
            ],
        );

        $provider->providerTypes()->syncWithoutDetaching([$providerType->id]);

        BoatProviderScanAccess::query()->updateOrCreate(
            ['provider_id' => $provider->id],
            [
                'scan_link' => app(ProviderScanAccessService::class)->buildScanLink($provider->company_name),
                'pin_encrypted' => $operator['pin'],
                'is_active' => true,
                'credential_version' => 1,
                'renewed_at' => now(),
                'renewed_by' => null,
            ],
        );

        $this->seedOperatorUser($provider, $operator);

        [$line, $city, $postalCode] = $operator['address'];

        ProviderAddress::query()->updateOrCreate(
            [
                'provider_id' => $provider->id,
                'address_type' => 'office',
            ],
            [
                'address_line_1' => $line,
                'address_line_2' => null,
                'city' => $city,
                'postal_code' => $postalCode,
                'state' => 'NA',
                'country_code' => 'IT',
                'is_primary' => true,
            ],
        );

        return $provider;
    }

    /**
     * Create or update the boat-operator user linked to the provider.
     *
     * @param  array<string, mixed>  $operator
     */
    private function seedOperatorUser(Provider $provider, array $operator): void
    {
        $parts = preg_split('/\s+/', trim((string) $operator['contact']), 2) ?: [];
        $firstName = trim((string) ($parts[0] ?? 'Operator')) ?: 'Operator';
        $lastName = trim((string) ($parts[1] ?? 'Portal')) ?: 'Portal';

        $user = User::query()->updateOrCreate(
            ['email' => $operator['email']],
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'password' => Hash::make(Str::password(32)),
                'is_platform_admin' => false,
                'is_active' => true,
                'preferred_language' => $operator['language'],
            ],
        );

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $user->syncRoles([OperatorAuthService::ROLE_BOAT_OPERATOR]);

        $provider->users()->syncWithoutDetaching([
            $user->id => ['role' => 'owner', 'is_active' => true],
        ]);
    }

    /**
     * @return array<string, BoatAmenityCatalog>
     */
    private function seedAmenities(): array
    {
        $catalog = [
            'shade' => ['de' => 'Schatten', 'en' => 'Shade', 'it' => 'Ombra'],
            'snorkel' => ['de' => 'Schnorchel', 'en' => 'Snorkel', 'it' => 'Boccaglio'],
            'drinks' => ['de' => 'Getränke', 'en' => 'Drinks', 'it' => 'Bevande'],
            'wifi' => ['de' => 'WLAN', 'en' => 'Wi-Fi', 'it' => 'Wi-Fi'],
            'shower' => ['de' => 'Dusche', 'en' => 'Shower', 'it' => 'Doccia'],
        ];

        $amenities = [];

        foreach ($catalog as $code => $name) {
            $amenities[$code] = BoatAmenityCatalog::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $this->tr($name),
                    'is_active' => true,
                ],
            );
        }

        return $amenities;
    }

    /**
     * @param  array<string, mixed>  $operator
     * @param  array<string, BoatAmenityCatalog>  $amenities
     */
    private function seedBoat(Provider $provider, array $operator, array $amenities): Boat
    {
        $details = $operator['boat'];
        $boatType = BoatType::query()->where('code', $details['type'])->firstOrFail();

        $boat = Boat::query()->updateOrCreate(
            ['provider_id' => $provider->id],
            [
                'name' => $this->tr($details['name']),
                'boat_type_id' => $boatType->id,
                'max_capacity' => $details['capacity'],
                'online_seat_limit' => $details['online'],
                'length_meters' => $details['length'],
                'width_meters' => $details['width'],
                'cabin_count' => $details['cabins'],
                'home_port' => $this->tr($details['port']),
                'description' => $this->tr($operator['experience']['short']),
                'general_departure_area' => $this->tr($details['area']),
                'meeting_instructions' => $this->tr([
                    'de' => 'Treffen Sie uns 15 Minuten vor Abfahrt.',
                    'en' => 'Meet us 15 minutes before departure.',
                    'it' => 'Incontriamoci 15 minuti prima della partenza.',
                ]),
                'exact_meeting_point' => $this->tr($details['pier']),
                'skipper_name' => $details['skipper'],
                'skipper_phone' => $details['skipper_phone'],
                'onboard_languages' => ['de', 'en', 'it'],
                'skipper_included' => true,
                'pets_allowed' => false,
                'timezone' => 'Europe/Rome',
                'is_active' => true,
            ],
        );

        /** @var list<string> $amenityCodes */
        $amenityCodes = $details['amenities'];

        $boat->amenities()->sync(
            collect($amenityCodes)
                ->map(fn (string $code): int => $amenities[$code]->id)
                ->all(),
        );

        return $boat;
    }

    /**
     * @param  array<string, mixed>  $operator
     */
    private function seedExperience(Boat $boat, array $operator): BoatExperience
    {
        $trip = $operator['experience'];
        $experienceType = BoatExperienceType::query()->where('code', $trip['type'])->firstOrFail();

        return BoatExperience::query()->updateOrCreate(
            ['internal_code' => $trip['code']],
            [
                'boat_id' => $boat->id,
                'slug' => $trip['slug'],
                'title' => $this->tr($trip['title']),
                'short_description' => $this->tr($trip['short']),
                'description' => $this->tr($trip['description']),
                'booking_type' => 'seat_based',
                'experience_type_id' => $experienceType->id,
                'duration_minutes' => $trip['minutes'],
                'default_departure_time' => $trip['start'],
                'default_return_time' => $trip['end'],
                'min_tickets' => 1,
                'max_tickets' => $trip['max_tickets'],
                'is_active' => true,
                'sort_order' => 0,
            ],
        );
    }

    /**
     * Attach public demo gallery images to the boat and experience.
     *
     * @param  array<string, mixed>  $operator
     */
    private function seedImages(Boat $boat, BoatExperience $experience, array $operator): void
    {
        /** @var list<string> $paths */
        $paths = $operator['experience']['images'] ?? [];

        if ($paths === []) {
            return;
        }

        $title = (string) $experience->getTranslation('title', 'en');

        BoatExperienceImage::query()->where('experience_id', $experience->id)->delete();
        BoatImage::query()->where('boat_id', $boat->id)->delete();

        foreach ($paths as $index => $relativePath) {
            $path = asset(ltrim($relativePath, '/'));
            $alt = $this->tr([
                'de' => $title,
                'en' => $title,
                'it' => $title,
            ]);

            BoatExperienceImage::query()->create([
                'experience_id' => $experience->id,
                'file_path' => $path,
                'alt_text' => $alt,
                'is_primary' => $index === 0,
                'is_public' => true,
                'sort_order' => $index,
            ]);

            if ($index === 0) {
                BoatImage::query()->create([
                    'boat_id' => $boat->id,
                    'file_path' => $path,
                    'alt_text' => $alt,
                    'is_primary' => true,
                    'is_public' => true,
                    'sort_order' => 0,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $operator
     */
    private function seedCategoriesAndPrices(BoatExperience $experience, array $operator): void
    {
        $trip = $operator['experience'];
        $season = BoatExperienceSeason::query()->updateOrCreate(
            ['experience_id' => $experience->id],
            [
                'name' => $this->tr([
                    'de' => 'Saison '.$operator['code'],
                    'en' => 'Season '.$operator['code'],
                    'it' => 'Stagione '.$operator['code'],
                ]),
                'start_date' => now()->startOfYear()->toDateString(),
                'end_date' => now()->endOfYear()->toDateString(),
                'is_active' => true,
            ],
        );

        $categories = [
            ['adult', ['de' => 'Erwachsene', 'en' => 'Adult', 'it' => 'Adulto'], 18, null, true, $trip['adult_price'], 0],
            ['child', ['de' => 'Kind', 'en' => 'Child', 'it' => 'Bambino'], 3, 17, true, $trip['child_price'], 1],
        ];

        foreach ($categories as [$code, $name, $minAge, $maxAge, $consumesSeat, $price, $sortOrder]) {
            $category = BoatExperienceCategory::query()->updateOrCreate(
                [
                    'experience_id' => $experience->id,
                    'code' => $code,
                ],
                [
                    'name' => $this->tr($name),
                    'min_age' => $minAge,
                    'max_age' => $maxAge,
                    'consumes_seat' => $consumesSeat,
                    'base_price' => $price,
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ],
            );

            BoatCategoryPrice::query()->updateOrCreate(
                [
                    'experience_category_id' => $category->id,
                    'period_type' => 'season',
                    'start_date' => $season->start_date,
                    'end_date' => $season->end_date,
                ],
                [
                    'season_id' => $season->id,
                    'price' => $price,
                    'currency' => 'EUR',
                ],
            );
        }
    }

    private function seedItinerary(BoatExperience $experience): void
    {
        $stops = [
            ['de' => 'Abfahrt', 'en' => 'Departure', 'it' => 'Partenza'],
            ['de' => 'Badestopp', 'en' => 'Swimming Stop', 'it' => 'Sosta per il bagno'],
            ['de' => 'Rückkehr', 'en' => 'Return', 'it' => 'Ritorno'],
        ];

        foreach ($stops as $sortOrder => $title) {
            BoatExperienceItinerary::query()->updateOrCreate(
                [
                    'experience_id' => $experience->id,
                    'sort_order' => $sortOrder,
                ],
                [
                    'title' => $this->tr($title),
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $operator
     */
    private function seedDepartures(BoatExperience $experience, Boat $boat, array $operator): void
    {
        $trip = $operator['experience'];
        [$startHour, $startMinute] = array_map('intval', explode(':', $trip['start']));
        [$endHour, $endMinute] = array_map('intval', explode(':', $trip['end']));

        foreach ($operator['departures'] as $date) {
            $departureAt = Carbon::parse($date, 'Europe/Rome')->setTime($startHour, $startMinute);

            BoatDeparture::query()->updateOrCreate(
                [
                    'experience_id' => $experience->id,
                    'departure_at' => $departureAt,
                ],
                [
                    'boat_id' => $boat->id,
                    'return_at' => $departureAt->copy()->setTime($endHour, $endMinute),
                    'physical_capacity' => $operator['boat']['capacity'],
                    'seat_limit' => $operator['boat']['online'],
                    'status' => 'open',
                    'closure_reason' => null,
                    'closed_at' => null,
                ],
            );
        }
    }

    private function seedListItems(BoatExperience $experience): void
    {
        $items = [
            [BoatExperienceListItem::TYPE_INCLUDED, 0, ['de' => 'Skipper', 'en' => 'Skipper', 'it' => 'Skipper']],
            [BoatExperienceListItem::TYPE_INCLUDED, 1, ['de' => 'Schwimmwesten', 'en' => 'Life Jackets', 'it' => 'Giubbotti di salvataggio']],
            [BoatExperienceListItem::TYPE_BRING, 0, ['de' => 'Handtuch', 'en' => 'Towel', 'it' => 'Telo']],
        ];

        foreach ($items as [$listType, $sortOrder, $title]) {
            BoatExperienceListItem::query()->updateOrCreate(
                [
                    'experience_id' => $experience->id,
                    'list_type' => $listType,
                    'sort_order' => $sortOrder,
                ],
                [
                    'title' => $this->tr($title),
                ],
            );
        }

        BoatExperienceListItem::query()
            ->where('experience_id', $experience->id)
            ->where(function ($query) use ($items): void {
                foreach ($items as [$listType, $sortOrder]) {
                    $query->where(function ($match) use ($listType, $sortOrder): void {
                        $match->where('list_type', '!=', $listType)
                            ->orWhere('sort_order', '!=', $sortOrder);
                    });
                }
            })
            ->delete();
    }

    private function seedGlobalDeposit(): void
    {
        BoatDepositSetting::query()->updateOrCreate(
            [
                'experience_id' => null,
                'effective_to' => null,
            ],
            [
                'scope_type' => 'global',
                'boat_id' => null,
                'rule_type' => 'percentage',
                'percentage' => '20.00',
                'fixed_amount' => null,
                'effective_from' => '2000-01-01 00:00:00+00',
                'updated_by' => null,
            ],
        );
    }
}
