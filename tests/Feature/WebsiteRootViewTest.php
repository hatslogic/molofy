<?php

use App\Modules\Auth\Models\User;

test('website routes use the website root view without leaking to subsequent requests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertViewIs('website');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('app');
});
