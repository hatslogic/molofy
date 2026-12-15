<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Core\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BoatController extends Controller
{
    /**
     * Show the list of boat experiences.
     */
    public function index(): Response
    {
        return Inertia::render('website/boats/Index', [
            'experiences' => $this->experiences(),
        ]);
    }

    /**
     * Show a single boat experience by slug.
     */
    public function show(string $slug): Response
    {
        $experience = collect($this->experiences())->firstWhere('slug', $slug);

        abort_if($experience === null, 404);

        return Inertia::render('website/boats/Show', [
            'experience' => $experience,
        ]);
    }

    /**
     * Return the static experiences. Replace with a database query later and keep the same array shape.
     *
     * @return list<array{id: int, slug: string, title: string, short_description: string, description: string, duration_minutes: int, price_from: string|null}>
     */
    private function experiences(): array
    {
        $experiences = [
            [
                'id' => 1,
                'title' => 'Discover the Caribbean of Europe',
                'short_description' => 'Explore the islands, crystal-clear water and beaches of the La Maddalena Archipelago.',
                'description' => 'A full-day boat trip that departs from Palau and visits the surrounding islands with swim stops and lunch on board.',
                'duration_minutes' => 420,
                'price_from' => '150.00',
            ],
            [
                'id' => 2,
                'title' => 'Maddalena sailing day',
                'short_description' => 'A calm day under sail on a classic yacht, with swim stops in quiet coves.',
                'description' => 'A sailing day that departs from Cannigione towards Caprera and Santo Stefano.',
                'duration_minutes' => 510,
                'price_from' => '135.00',
            ],
            [
                'id' => 3,
                'title' => 'Private motor yacht',
                'short_description' => 'A private charter for your group, with flexible stops around the archipelago.',
                'description' => 'A private motor yacht charter departing from Porto Cervo with lunch and drinks included.',
                'duration_minutes' => 480,
                'price_from' => '240.00',
            ],
        ];

        $result = [];

        foreach ($experiences as $experience) {
            $result[] = [
                ...$experience,
                'slug' => Str::slug($experience['title']),
            ];
        }

        return $result;
    }
}
