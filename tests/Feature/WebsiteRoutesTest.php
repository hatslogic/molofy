<?php

use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Setting\Models\BoatDepositSetting;
use App\Modules\Website\Database\Seeders\WebsiteGalleryMediaSeeder;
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
    'booking summary' => ['booking.summary', 'website/booking/Summary'],
    'booking checkout' => ['booking.checkout', 'website/booking/Checkout'],
    'booking confirmation' => ['booking.confirmation', 'website/booking/Confirmation'],
    'legal terms' => ['legal.terms', 'website/legal/Terms'],
    'legal privacy' => ['legal.privacy', 'website/legal/Privacy'],
]);

test('booking pages accept an optional boat query parameter from the catalog', function () {
    websiteExperience(['slug' => 'demo-island-hop']);

    $this->get(route('booking.create', ['boat' => 'demo-island-hop']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Create')
            ->where('boat', 'demo-island-hop')
            ->where('experience.slug', 'demo-island-hop')
            ->has('availability')
            ->has('experiences', 0));

    $this->get(route('booking.visitor-information', [
        'boat' => 'demo-island-hop',
        'date' => '2027-06-18',
        'adults' => 1,
        'children' => 0,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/VisitorInformation')
            ->where('boat', 'demo-island-hop')
            ->where('experience.slug', 'demo-island-hop')
            ->where('date', '2027-06-18')
            ->where('adults', 1)
            ->where('children', 0));

    $this->get(route('booking.summary', [
        'boat' => 'demo-island-hop',
        'date' => '2027-06-18',
        'adults' => 1,
        'children' => 2,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Summary')
            ->where('boat', 'demo-island-hop')
            ->where('experience.slug', 'demo-island-hop')
            ->where('date', '2027-06-18')
            ->where('adults', 1)
            ->where('children', 2));

    $this->get(route('booking.create', ['boat' => 'missing-boat']))->assertNotFound();
});
