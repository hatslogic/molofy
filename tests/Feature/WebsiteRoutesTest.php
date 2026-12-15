<?php

use Inertia\Testing\AssertableInertia as Assert;

test('website boat pages render their Inertia components', function () {
    $this->get(route('boats.index'))
        ->assertOk()
        ->assertViewIs('website')
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Index')
            ->has('experiences', 3));

    $this->get(route('boats.show', 'discover-the-caribbean-of-europe'))
        ->assertOk()
        ->assertViewIs('website')
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/boats/Show')
            ->where('experience.id', 1)
            ->where('experience.slug', 'discover-the-caribbean-of-europe')
            ->where('experience.title', 'Discover the Caribbean of Europe'));

    $this->get(route('boats.show', 'missing-boat'))->assertNotFound();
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

test('booking pages accept an optional boat query parameter', function () {
    $this->get(route('booking.create', ['boat' => 'discover-the-caribbean-of-europe']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Create')
            ->where('boat', 'discover-the-caribbean-of-europe'));

    $this->get(route('booking.visitor-information', ['boat' => 'discover-the-caribbean-of-europe']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/VisitorInformation')
            ->where('boat', 'discover-the-caribbean-of-europe'));

    $this->get(route('booking.summary', ['boat' => 'discover-the-caribbean-of-europe']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Summary')
            ->where('boat', 'discover-the-caribbean-of-europe'));
});
