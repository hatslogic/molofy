<?php

use App\Modules\Auth\Models\User;
use App\Modules\Core\Repositories\CommonFilterRepository;
use App\Modules\Provider\Models\Provider;

test('CommonFilterRepository filters and searches direct and relational fields', function () {
    $repo = new CommonFilterRepository;

    $providerA = Provider::factory()->create(['company_name' => 'Alpha Marine']);
    $providerB = Provider::factory()->create(['company_name' => 'Beta Yachts']);

    $alice = User::factory()->create([
        'first_name' => 'Alice',
        'last_name' => 'Mariner',
        'email' => 'alice@example.test',
        'locale' => 'en',
        'created_at' => now()->subDays(10),
    ]);
    $bob = User::factory()->create([
        'first_name' => 'Bob',
        'last_name' => 'Skipper',
        'email' => 'bob@example.test',
        'locale' => null,
        'created_at' => now()->subMonths(2),
    ]);

    $alice->providers()->attach($providerA, ['role' => 'owner', 'is_active' => true]);
    $bob->providers()->attach($providerB, ['role' => 'staff', 'is_active' => true]);

    // filterWithDirectFields: empty, scalar, array
    expect($repo->filterWithDirectFields(User::query(), 'first_name', '')->count())->toBe(2)
        ->and($repo->filterWithDirectFields(User::query(), 'first_name', 'Alice')->pluck('id')->all())->toBe([$alice->id])
        ->and($repo->filterWithDirectFields(User::query(), 'first_name', ['Alice', 'Bob'])->count())->toBe(2);

    // searchWithDirectFields: empty and matching
    expect($repo->searchWithDirectFields(User::query(), 'first_name', '')->count())->toBe(2)
        ->and($repo->searchWithDirectFields(User::query(), 'first_name', 'ali')->pluck('id')->all())->toBe([$alice->id]);

    // filterWithWhereHasRelationFields: empty, scalar, array
    expect($repo->filterWithWhereHasRelationFields(User::query(), 'providers', 'company_name', '')->count())->toBe(2)
        ->and($repo->filterWithWhereHasRelationFields(User::query(), 'providers', 'company_name', 'Alpha Marine')->pluck('id')->all())->toBe([$alice->id])
        ->and($repo->filterWithWhereHasRelationFields(User::query(), 'providers', 'company_name', ['Alpha Marine', 'Beta Yachts'])->count())->toBe(2);

    // filterHasRelation: empty and non-empty
    expect($repo->filterHasRelation(User::query(), '')->count())->toBe(2)
        ->and($repo->filterHasRelation(User::query(), 'providers')->count())->toBe(2);

    // filterWithNestedWhereHasRelationFields: empty, scalar, array
    expect($repo->filterWithNestedWhereHasRelationFields(User::query(), 'providers', 'users', 'first_name', '')->count())->toBe(2)
        ->and($repo->filterWithNestedWhereHasRelationFields(User::query(), 'providers', 'users', 'first_name', 'Alice')->pluck('id')->all())->toBe([$alice->id])
        ->and($repo->filterWithNestedWhereHasRelationFields(User::query(), 'providers', 'users', 'first_name', ['Alice', 'Bob'])->count())->toBe(2);

    // filterWithDirectDateFields: empty, single, multiple
    $aliceDate = $alice->created_at->toDateString();
    $bobDate = $bob->created_at->toDateString();
    expect($repo->filterWithDirectDateFields(User::query(), 'created_at', '')->count())->toBe(2)
        ->and($repo->filterWithDirectDateFields(User::query(), 'created_at', $aliceDate)->pluck('id')->all())->toBe([$alice->id])
        ->and($repo->filterWithDirectDateFields(User::query(), 'created_at', [$aliceDate, $bobDate])->count())->toBe(2);

    // filterWithRelationalDateFields: empty, single, multiple
    $providerADate = $providerA->created_at->toDateString();
    expect($repo->filterWithRelationalDateFields(User::query(), 'providers', 'providers.created_at', '')->count())->toBe(2)
        ->and($repo->filterWithRelationalDateFields(User::query(), 'providers', 'providers.created_at', $providerADate)->count())->toBe(2)
        ->and($repo->filterWithRelationalDateFields(User::query(), 'providers', 'providers.created_at', [$providerADate])->count())->toBe(2);

    // searchToMultipleFields & searchToMultipleFieldsWithRelation
    expect($repo->searchToMultipleFields(User::query(), ['first_name', 'last_name'], 'skip')->pluck('id')->all())->toBe([$bob->id])
        ->and($repo->searchToMultipleFieldsWithRelation(User::query(), 'providers', ['company_name', 'provider_code'], 'Alpha')->pluck('id')->all())->toBe([$alice->id]);

    // filterWithWhereHasRelationLikeFields
    expect($repo->filterWithWhereHasRelationLikeFields(User::query(), 'providers', 'company_name', '')->count())->toBe(2)
        ->and($repo->filterWithWhereHasRelationLikeFields(User::query(), 'providers', 'company_name', 'Beta')->pluck('id')->all())->toBe([$bob->id]);

    // applyAgeFilter: day, month, year, default
    expect($repo->applyAgeFilter(User::query(), 5, 'day', 'created_at')->count())->toBe(2)
        ->and($repo->applyAgeFilter(User::query(), 1, 'month', 'created_at')->pluck('id')->all())->toBe([$bob->id])
        ->and($repo->applyAgeFilter(User::query(), 1, 'year', 'created_at')->count())->toBe(0)
        ->and($repo->applyAgeFilter(User::query(), 1, 'invalid', 'created_at')->count())->toBe(2);

    // filterWhereNullOrNotNull: direct & relational & invalid
    expect($repo->filterWhereNullOrNotNull(User::query(), 'locale', 99)->count())->toBe(2)
        ->and($repo->filterWhereNullOrNotNull(User::query(), 'locale', 1)->pluck('id')->all())->toBe([$alice->id])
        ->and($repo->filterWhereNullOrNotNull(User::query(), 'locale', 0)->pluck('id')->all())->toBe([$bob->id])
        ->and($repo->filterWhereNullOrNotNull(User::query(), 'company_name', 1, 'providers')->count())->toBe(2);

    // filterWithNestedOrWhere: direct & relational
    expect($repo->filterWithNestedOrWhere(User::query(), 'locale', ['en', 'null'])->count())->toBe(2)
        ->and($repo->filterWithNestedOrWhere(User::query(), 'company_name', ['Alpha Marine', 'null'], 'providers')->pluck('id')->all())->toBe([$alice->id]);
});

test('boolean field filters apply false and ignore empty values', function () {
    $repo = new CommonFilterRepository;

    $active = User::factory()->create([
        'email' => 'active@example.test',
    ]);
    $inactive = User::factory()->inactive()->create([
        'email' => 'inactive@example.test',
    ]);

    expect($repo->filterWithBooleanFields(User::query(), 'is_active', false)->pluck('id')->all())
        ->toBe([$inactive->id])
        ->and($repo->filterWithBooleanFields(User::query(), 'is_active', '0')->pluck('id')->all())
        ->toBe([$inactive->id])
        ->and($repo->filterWithBooleanFields(User::query(), 'is_active', true)->pluck('id')->all())
        ->toBe([$active->id])
        ->and($repo->filterWithBooleanFields(User::query(), 'is_active', '1')->pluck('id')->all())
        ->toBe([$active->id])
        ->and($repo->filterWithBooleanFields(User::query(), 'is_active', '')->count())->toBe(2)
        ->and($repo->filterWithBooleanFields(User::query(), 'is_active', 'maybe')->count())->toBe(2);
});

test('direct field filters ignore false values on non-boolean fields', function () {
    $repo = new CommonFilterRepository;

    User::factory()->create([
        'first_name' => 'Alice',
        'email' => 'alice@example.test',
    ]);
    User::factory()->create([
        'first_name' => 'Bob',
        'email' => 'bob@example.test',
    ]);

    expect($repo->filterWithDirectFields(User::query(), 'first_name', false)->count())->toBe(2);
});

test('search treats LIKE wildcards as literal characters', function () {
    $repo = new CommonFilterRepository;

    $literal = User::factory()->create([
        'first_name' => '100%_off',
        'email' => 'literal@example.test',
    ]);
    User::factory()->create([
        'first_name' => 'Alice',
        'email' => 'alice@example.test',
    ]);

    expect($repo->searchToMultipleFields(User::query(), ['first_name'], '%')->pluck('id')->all())->toBe([$literal->id])
        ->and($repo->searchToMultipleFields(User::query(), ['first_name'], '_')->pluck('id')->all())->toBe([$literal->id])
        ->and($repo->searchToMultipleFields(User::query(), ['first_name'], '100%')->pluck('id')->all())->toBe([$literal->id])
        ->and($repo->searchWithDirectFields(User::query(), 'first_name', '%')->pluck('id')->all())->toBe([$literal->id])
        ->and($repo->searchToMultipleFieldsWithRelation(User::query(), 'providers', ['company_name'], '%')->count())->toBe(0)
        ->and($repo->filterWithWhereHasRelationLikeFields(User::query(), 'providers', 'company_name', '%')->count())->toBe(0);
});
