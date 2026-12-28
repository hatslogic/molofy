<?php

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;

test('each module language directory keeps the same keys in english german and italian', function () {
    $langDirectories = collect(File::directories(app_path('Modules')))
        ->map(fn (string $modulePath): string => $modulePath.'/lang')
        ->filter(fn (string $langPath): bool => File::isDirectory($langPath))
        ->values();

    expect($langDirectories)->not->toBeEmpty();

    foreach ($langDirectories as $langPath) {
        expect(File::exists($langPath.'/en.json'))->toBeTrue()
            ->and(File::exists($langPath.'/de.json'))->toBeTrue()
            ->and(File::exists($langPath.'/it.json'))->toBeTrue();

        $english = File::json($langPath.'/en.json');
        $german = File::json($langPath.'/de.json');
        $italian = File::json($langPath.'/it.json');

        expect($english)->toBeArray()
            ->and($german)->toBeArray()
            ->and($italian)->toBeArray()
            ->and(array_keys($german))->toBe(array_keys($english))
            ->and(array_keys($italian))->toBe(array_keys($english));
    }
});

test('module language files do not repeat the same translation key', function () {
    $seen = [];

    foreach (File::directories(app_path('Modules')) as $modulePath) {
        $englishPath = $modulePath.'/lang/en.json';

        if (! File::exists($englishPath)) {
            continue;
        }

        foreach (array_keys(File::json($englishPath)) as $key) {
            expect($seen)->not->toHaveKey($key);
            $seen[$key] = true;
        }
    }

    expect($seen)->not->toBeEmpty();
});

test('german translations resolve from user core website and booking module files', function () {
    App::setLocale('de');

    expect(__('Create User'))->toBe('Benutzer erstellen')
        ->and(__('Save Changes'))->toBe('Änderungen speichern')
        ->and(__('About MOLOFY'))->toBe('Über MOLOFY')
        ->and(__('Booking cancelled successfully.'))->toBe('Buchung erfolgreich storniert.');
});

test('german validation messages still come from the root laravel language files', function () {
    App::setLocale('de');

    $response = $this->from(route('login'))
        ->post(route('login.store'), []);

    $response->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe('Das Feld E-Mail-Adresse ist erforderlich.');
});
