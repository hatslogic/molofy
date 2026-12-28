<?php

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Setting\Models\BoatDepositSetting;
use App\Modules\Website\Database\Seeders\WebsiteGalleryMediaSeeder;
use App\Modules\Website\Http\Controllers\BookingController;
use App\Modules\Website\Models\WebsiteGalleryMedia;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create an active public experience with adult pricing for website tests.
 */
function websiteExperience(array $overrides = []): BoatExperience
{
    $experience = BoatExperience::factory()->create(array_merge([
        'slug' => 'demo-island-hop',
        'is_active' => true,
        'title' => [
            'de' => 'Insel-Ausflug',
            'en' => 'Island hop',
            'it' => 'Giro delle isole',
        ],
        'short_description' => [
            'de' => 'Tagesausflug.',
            'en' => 'A day trip.',
            'it' => 'Gita di un giorno.',
        ],
        'description' => [
            'de' => 'Beschreibung.',
            'en' => 'Description.',
            'it' => 'Descrizione.',
        ],
    ], $overrides));

    $experience->boat->update(['is_active' => true]);

    BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'adult',
        'name' => [
            'de' => 'Erwachsene',
            'en' => 'Adults',
            'it' => 'Adulti',
        ],
        'base_price' => '150.00',
        'min_age' => 9,
        'max_age' => 99,
        'is_active' => true,
        'sort_order' => 0,
    ]);

    BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'child',
        'name' => [
            'de' => 'Kinder',
            'en' => 'Children',
            'it' => 'Bambini',
        ],
        'base_price' => '90.00',
        'min_age' => 2,
        'max_age' => 8,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    return $experience->fresh(['boat', 'categories']);
}

beforeEach(function () {
    app()->setLocale('en');
});

test('website boat pages render catalog props from the database', function () {
    $experience = websiteExperience();
    $start = Carbon::parse('2027-06-18 10:00:00', 'Europe/Rome')->utc();

    BoatDeparture::factory()->create([
        'experience_id' => $experience->id,
        'boat_id' => $experience->boat_id,
        'departure_at' => $start,
        'return_at' => $start->copy()->addHours(6),
        'status' => 'open',
        'seat_limit' => 10,
        'physical_capacity' => 12,
    ]);

    $this->get(route('boats.index'))
        ->assertOk()
        ->assertViewIs('website')
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Index')
            ->has('experiences', 1)
            ->where('experiences.0.slug', 'demo-island-hop')
            ->where('experiences.0.title', 'Island hop')
            ->where('experiences.0.priceFrom', '€150')
            ->where('filters.date', null)
            ->where('filters.guests', null));

    $this->get(route('boats.index', ['date' => '2027-06-18', 'guests' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Index')
            ->has('experiences', 1)
            ->where('filters.date', '2027-06-18')
            ->where('filters.guests', 2));

    $this->get(route('boats.index', ['date' => '2027-07-06', 'guests' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Index')
            ->has('experiences', 0)
            ->where('filters.date', '2027-07-06')
            ->where('filters.guests', 2));

    $this->get(route('boats.show', 'demo-island-hop'))
        ->assertOk()
        ->assertViewIs('website')
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Show')
            ->where('experience.slug', 'demo-island-hop')
            ->where('experience.name', 'Island hop')
            ->where('experience.priceAdult', '€150')
            ->where('experience.adultLabel', 'Adults')
            ->where('experience.childLabel', 'Children')
            ->where('experience.adultAgeRange', '9–99')
            ->where('experience.childAgeRange', '2–8')
            ->where('experience.deposit.rule_type', 'percentage')
            ->where('experience.deposit.percentage', 10)
            ->has('related')
            ->has('availability.2027-06-18')
            ->where('availability.2027-06-18.free', 10)
            ->where('availability.2027-06-18.status', 'available'));

    $this->get(route('boats.show', 'missing-boat'))->assertNotFound();
});

test('payment unresolved bookings reduce public seat availability', function () {
    $experience = websiteExperience();
    $start = Carbon::parse('2027-06-18 10:00:00', 'Europe/Rome')->utc();

    $departure = BoatDeparture::factory()->create([
        'experience_id' => $experience->id,
        'boat_id' => $experience->boat_id,
        'departure_at' => $start,
        'return_at' => $start->copy()->addHours(6),
        'status' => 'open',
        'seat_limit' => 10,
        'physical_capacity' => 12,
    ]);

    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'payment_unresolved',
    ]);

    BoatBookingItem::factory()->for($booking, 'booking')->create([
        'experience_category_id' => $experience->categories->firstWhere('code', 'adult')->id,
        'quantity' => 3,
        'unit_price' => '100.00',
        'line_total' => '300.00',
    ]);

    $this->get(route('boats.show', $experience->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('availability.2027-06-18.free', 7));
});

test('june month prices change catalog from-price and availability while other months keep base', function () {
    $experience = websiteExperience();
    $adult = $experience->categories->firstWhere('code', 'adult');
    $child = $experience->categories->firstWhere('code', 'child');
    $this->seed(BoatExperienceSeasonSeeder::class);
    $season = BoatExperienceSeason::month(6);
    assert($season instanceof BoatExperienceSeason);

    BoatCategoryPrice::query()->create([
        'experience_category_id' => $adult->id,
        'season_id' => $season->id,
        'period_type' => 'season',
        'start_date' => $season->start_date,
        'end_date' => $season->end_date,
        'price' => '180.00',
        'currency' => 'EUR',
    ]);
    BoatCategoryPrice::query()->create([
        'experience_category_id' => $child->id,
        'season_id' => $season->id,
        'period_type' => 'season',
        'start_date' => $season->start_date,
        'end_date' => $season->end_date,
        'price' => '110.00',
        'currency' => 'EUR',
    ]);

    foreach (['2027-06-18', '2027-07-06'] as $localDate) {
        $start = Carbon::parse("{$localDate} 10:00:00", 'Europe/Rome')->utc();
        BoatDeparture::factory()->create([
            'experience_id' => $experience->id,
            'boat_id' => $experience->boat_id,
            'departure_at' => $start,
            'return_at' => $start->copy()->addHours(6),
            'status' => 'open',
            'seat_limit' => 10,
            'physical_capacity' => 12,
        ]);
    }

    $this->get(route('boats.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('experiences.0.priceFrom', '€150'));

    $this->get(route('boats.show', 'demo-island-hop'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('experience.priceAdult', '€150')
            ->where('experience.priceChild', '€90')
            ->where('availability.2027-06-18.adultPrice', '€180')
            ->where('availability.2027-06-18.childPrice', '€110')
            ->where('availability.2027-07-06.adultPrice', '€150')
            ->where('availability.2027-07-06.childPrice', '€90'));
});

test('website experience detail localises duration and skipper key facts', function () {
    $experience = websiteExperience([
        'slug' => 'locale-trip',
        'duration_minutes' => 180,
    ]);
    $experience->boat->update(['skipper_included' => true]);

    $this->withSession(['locale' => 'de'])
        ->get(route('boats.show', 'locale-trip'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Show')
            ->where('experience.duration', '3 Stunden')
            ->where('experience.specs.Duration', '3 Stunden')
            ->where('experience.specs.Skipper included', 'Ja')
            ->where(
                'experience.guidelines.0',
                'Please arrive at the meeting point 20 minutes before departure. The boat cannot wait for late guests.',
            )
            ->where(
                'experience.policy.0',
                'Free cancellation: cancel at least 24 hours before departure for a full refund of your online deposit.',
            ));
});

test('website experience detail uses the active deposit setting percentage', function () {
    websiteExperience(['slug' => 'deposit-trip']);

    BoatDepositSetting::query()->create([
        'scope_type' => 'global',
        'boat_id' => null,
        'experience_id' => null,
        'rule_type' => 'percentage',
        'percentage' => 22,
        'fixed_amount' => null,
        'effective_from' => now(),
        'effective_to' => null,
        'updated_by' => null,
    ]);

    $this->get(route('boats.show', 'deposit-trip'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Show')
            ->where('experience.deposit.rule_type', 'percentage')
            ->where('experience.deposit.percentage', 22));
});

test('website home page includes experience cards from the database', function () {
    websiteExperience(['slug' => 'home-featured-trip']);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->has('experiences', 1)
            ->where('experiences.0.slug', 'home-featured-trip')
            ->where('depositPercentage', 10));
});

test('website home page includes ordered gallery media from the database', function () {
    $this->seed(WebsiteGalleryMediaSeeder::class);

    $covePath = '/images/website/gallery-cove.jpg';
    $coveUrl = asset('images/website/gallery-cove.jpg');

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->has('galleryItems', 8)
            ->where('galleryItems.0.path', $covePath)
            ->where('galleryItems.0.filename', 'gallery-cove.jpg')
            ->where('galleryItems.0.caption', 'Hidden coves')
            ->where('galleryItems.0.src', $coveUrl)
            ->where('galleryItems.0.wide', true)
            ->where('galleryItems.7.filename', 'gallery-marina.jpg'));
});

test('website gallery page includes ordered gallery media from the database', function () {
    $this->seed(WebsiteGalleryMediaSeeder::class);

    $this->get(route('gallery'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Gallery')
            ->has('galleryItems', 8)
            ->where('galleryItems.0.filename', 'gallery-cove.jpg'));
});

test('website gallery media seeder is idempotent by filename', function () {
    $this->seed(WebsiteGalleryMediaSeeder::class);
    $this->seed(WebsiteGalleryMediaSeeder::class);

    expect(WebsiteGalleryMedia::query()->count())->toBe(8)
        ->and(WebsiteGalleryMedia::query()->ordered()->value('filename'))
        ->toBe('gallery-cove.jpg')
        ->and(WebsiteGalleryMedia::query()->ordered()->value('path'))
        ->toBe('/images/website/gallery-cove.jpg');
});

test('website pages share active experiences for the footer', function () {
    websiteExperience([
        'slug' => 'footer-morning-sail',
        'title' => [
            'de' => 'Morgen-Segeltörn',
            'en' => 'Morning sail',
            'it' => 'Vela del mattino',
        ],
    ]);
    websiteExperience([
        'slug' => 'footer-island-hop',
        'title' => [
            'de' => 'Insel-Ausflug',
            'en' => 'Island hop',
            'it' => 'Giro delle isole',
        ],
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->has('footerExperiences', 2)
            ->where('footerExperiences.0.slug', 'footer-morning-sail')
            ->where('footerExperiences.0.label', 'Morning sail')
            ->where('footerExperiences.1.slug', 'footer-island-hop')
            ->where('footerExperiences.1.label', 'Island hop'));
});

test('website home page uses the global deposit percentage for marketing copy', function () {
    BoatDepositSetting::query()->create([
        'scope_type' => 'global',
        'boat_id' => null,
        'experience_id' => null,
        'rule_type' => 'percentage',
        'percentage' => 22,
        'fixed_amount' => null,
        'effective_from' => now(),
        'effective_to' => null,
        'updated_by' => null,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/Home')
            ->where('depositPercentage', 22));
});

test('website static, booking, and legal pages render their Inertia components', function (string $routeName, string $component) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertViewIs('website')
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'about' => ['about', 'website/About'],
    'gallery' => ['gallery', 'website/Gallery'],
    'contact' => ['contact', 'website/Contact'],
    'booking create' => ['booking.create', 'website/booking/Create'],
    'booking visitor information' => ['booking.visitor-information', 'website/booking/VisitorInformation'],
    'booking checkout' => ['booking.checkout', 'website/booking/Checkout'],
    'booking confirmation' => ['booking.confirmation', 'website/booking/Confirmation'],
    'legal terms' => ['legal.terms', 'website/legal/Terms'],
    'legal privacy' => ['legal.privacy', 'website/legal/Privacy'],
]);

test('booking summary without a pending booking session redirects to visitor information', function () {
    $this->get(route('booking.summary'))
        ->assertRedirect(route('booking.visitor-information'));
});

test('booking pages read draft data from the session via post start', function () {
    $experience = websiteExperience(['slug' => 'demo-island-hop']);
    $start = Carbon::parse('2027-06-18 10:00:00', 'Europe/Rome')->utc();

    BoatDeparture::factory()->create([
        'experience_id' => $experience->id,
        'boat_id' => $experience->boat_id,
        'departure_at' => $start,
        'return_at' => $start->copy()->addHours(6),
        'status' => 'open',
        'seat_limit' => 10,
        'physical_capacity' => 12,
    ]);

    $this->post(route('booking.start'), [
        'boat' => 'demo-island-hop',
        'date' => '2027-06-18',
        'adults' => 1,
        'children' => 0,
    ])
        ->assertRedirect(route('booking.create'))
        ->assertSessionHas(BookingController::DRAFT_SESSION_KEY);

    $this->get(route('booking.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Create')
            ->where('boat', 'demo-island-hop')
            ->where('experience.slug', 'demo-island-hop')
            ->has('availability')
            ->has('experiences', 0));

    $this->get(route('booking.visitor-information'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/VisitorInformation')
            ->where('boat', 'demo-island-hop')
            ->where('experience.slug', 'demo-island-hop')
            ->where('date', '2027-06-18')
            ->where('adults', 1)
            ->where('children', 0));

    $this->withSession([
        BookingController::DRAFT_SESSION_KEY => [
            'boat' => 'demo-island-hop',
            'date' => '2027-06-18',
            'adults' => 1,
            'children' => 2,
        ],
    ])->get(route('booking.summary'))
        ->assertRedirect(route('booking.visitor-information'));

    $this->post(route('booking.visitor-information.store'), [
        'boat' => 'demo-island-hop',
        'date' => '2027-06-18',
        'adults' => 1,
        'children' => 2,
        'firstName' => 'Alex',
        'lastName' => 'Example',
        'email' => 'alex@example.com',
        'phone' => '+49 170 1234567',
        'street' => 'Example Street 12',
        'postalCity' => '80331 Munich',
        'country' => 'Germany',
        'referral' => 'Google search',
        'requests' => null,
        'newsletter' => false,
    ])->assertRedirect(route('booking.summary'));

    $this->get(route('booking.summary'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Summary')
            ->where('boat', 'demo-island-hop')
            ->where('experience.slug', 'demo-island-hop')
            ->where('date', '2027-06-18')
            ->where('adults', 1)
            ->where('children', 2)
            ->where('visitor.email', 'alex@example.com'));

    $this->post(route('booking.start'), ['boat' => 'missing-boat'])->assertNotFound();
});
