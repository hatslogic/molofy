# 06 — Complex Code & Hotspots

Metrics below are line counts from the working tree (excluding migrations, seeders and generated Wayfinder files). They are a proxy, not a verdict — but the largest files coincide with the riskiest logic (seats, money, guest data).

## 1. Largest PHP classes

| Lines | File                                                   | Comment                                                                                                                                   |
| ----- | ------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------- |
| 768   | `Website/Services/WebsiteCatalogService.php`           | Catalog cards, details, specs, amenities, gallery, availability, price formatting, policy text constants — at least four responsibilities |
| 756   | `Booking/Services/WebsiteBookingService.php`           | Orchestration + pricing + deposit allocation + holds + references + contact mapping + countries (REF-06)                                  |
| 438   | `Website/Http/Controllers/BookingController.php`       | ~45 % is view-model mapping (REF-07)                                                                                                      |
| 431   | `Core/Repositories/CommonFilterRepository.php`         | Mostly unused copy-paste (REF-05)                                                                                                         |
| 422   | `Experience/Services/DepartureAvailabilityService.php` | Seat maths + list/calendar presenters + booking list + seat-limit write                                                                   |
| 399   | `Booking/Repositories/BookingRepository.php`           | Filters, stats, export, move candidates, duplicate seat maths                                                                             |
| 314   | `Booking/Services/BookingCancellationService.php`      | Single method `cancel()` is 70 lines                                                                                                      |
| 253   | `Booking/Http/Resources/BookingDetailResource.php`     | `toArray()` is 80 lines                                                                                                                   |

## 2. Longest methods

| Lines | Method                                             | Why it is complex                                                                                                                                                                                         | Suggested split                                                                                                          |
| ----- | -------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| 80    | `WebsiteBookingService::persistPendingBooking()`   | Builds 20 attributes with nested ternaries (`$provider === null ? ($boat === null ? null : $boat->provider_id) : $provider->id`), creates/updates booking, replaces items, upserts contact, syncs consent | `BookingSnapshot::fromDeparture($departure)` for denormalised names/ids; `replaceItems()`; `GuestContactMapper::apply()` |
| 80    | `BookingDetailResource::toArray()`                 | Large array with derived states and permissions                                                                                                                                                           | Sub-resources: `BookingItemsResource`, `BookingTimelineResource`, `BookingAbilities`                                     |
| 70    | `BookingCancellationService::cancel()`             | Lock, guard, type coercion (partial→full), quantities, amounts, free-period rule, create rows, refunds, finalize, notify                                                                                  | `CancellationPlan` value object computed by a pure function (easy to unit-test), then `apply(plan)`                      |
| 60    | `WebsiteCatalogService::toDetail()`                | Maps 30 keys incl. formatting and translations                                                                                                                                                            | `ExperienceDetailResource`                                                                                               |
| 53    | `WebsiteBookingService::persistWizardBooking()`    | Find, lock, guard, price, deposit, cancellation settings, persist, hold                                                                                                                                   | Fine after REF-06 extracts pricer/holds                                                                                  |
| 52    | `Website\BookingController::confirmationBooking()` | Mapping + adult/child classification by category `code`                                                                                                                                                   | Resource class                                                                                                           |
| 50    | `DepartureClosureService::cancelBooking()`         | Re-implements cancellation                                                                                                                                                                                | Delete; call `BookingCanceller` (REF-02)                                                                                 |

## 3. Cognitive-complexity patterns to remove

### 3.1 Nested null ternaries

```php
'provider_id' => $provider === null
    ? ($boat === null ? null : $boat->provider_id)
    : $provider->id,
'boat_id' => $boat === null ? $departure->boat_id : $boat->id,
```

`$departure->boat_id` and `$boat->provider_id` are non-nullable foreign keys; these branches exist only to satisfy nullable relation types. Use the FK columns directly (`$departure->boat_id`, `$departure->boat->provider_id`) and `?->` for names. Same in `assertSelectionFitsDeparture()` capacity computation.

### 3.2 Silent type coercion of the request intent

In `BookingCancellationService::cancel()` a _partial_ request that cancels every remaining unit silently becomes _full_, and quantities are recomputed. Correct behaviour, but hidden in the middle of the method. Make it explicit in a `CancellationPlan::fromRequest()` with a unit test per branch.

### 3.3 Re-implemented aggregation in PHP vs SQL

`bookings()` in `DepartureAvailabilityService` computes `guests` with two collection sums and refund totals per row; `BookingStateService` computes guests again for the admin list. Put guest/seat aggregates on the model as `withSum()` subqueries or a single accessor.

### 3.4 Many boolean/string flags in one method signature

`BookingMoveService::move(BoatBooking, int, string, User, ?string)` and `DepartureClosureService::close(BoatDeparture, bool, string, User)` — boolean parameters (`$cancelBookings`) are hard to read at call sites. Use small command DTOs (`MoveBookingCommand`, `CloseDepartureCommand`) or named arguments consistently.

### 3.5 Inertia props built inline in controllers

`DepartureController::index()` decides between `departures`/`list`/`null` with four ternaries on `$view` and `$boat`. Move into `DepartureIndexViewModel` or use `Inertia::optional()` / partial reloads.

## 4. Front-end hotspots

| Lines | Component                                      | Notes                                                                                                                                                                           |
| ----- | ---------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 945   | `pages/website/booking/Confirmation.vue`       | ~436 lines are scoped CSS. Script mixes formatting, QR generation, print/download and layout. Extract `BoardingPass.vue`, `BookingLines.vue`; move CSS to a shared SCSS partial |
| 755   | `pages/website/booking/VisitorInformation.vue` | Form state + validation messages + country/referral lists (duplicated with backend, VAL-08). Extract `useVisitorForm()` composable                                              |
| 731   | `website/components/BoatDetailMain.vue`        | ~475 lines CSS. Split specs, amenities, itinerary sections                                                                                                                      |
| 696   | `website/layouts/components/header/index.vue`  | Header with menu, locale switcher, mobile nav — split                                                                                                                           |
| 548   | `website/components/BookingFlowHero.vue`       | —                                                                                                                                                                               |
| 544   | `pages/website/booking/Create.vue`             | Date picker + guest picker + price; price logic should come from server (FE-01)                                                                                                 |
| 479   | `website/utils/qrcode.ts`                      | Hand-rolled QR encoder. Replace with a maintained library (`qrcode`, ~20 KB) — fewer bugs, and the QR should be server-signed anyway (SEC-06)                                   |

Rule of thumb for the team: a page component > 300 lines of **script+template** or a service > 300 lines is a review trigger to split.

## 5. Suggested complexity gates

- Add `phpmetrics/phpmetrics` or `nunomaduro/phpinsights` in CI (report-only first) with thresholds: cyclomatic complexity per method ≤ 10, class length ≤ 400.
- `eslint-plugin-vue` rules `vue/max-lines-per-block` (script ≤ 250) and `max-lines-per-function` (≤ 60) as warnings.

## 6. Update 12-21

Sizes now (lines): `WebsiteCatalogService` 770, `WebsiteBookingService` 756, `Website\BookingController` 450, `DepartureAvailabilityService` 441, `DepartureController` 208, new `OperatorCheckInService` 203. Front end: `Confirmation.vue` 950, `VisitorInformation.vue` 810, `Create.vue` 628, new `website/stores/bookingDraft.ts` 253, new `operator/QrScan.vue` 343. Nothing from sections 1–4 has been split yet; the new operator classes are well sized.
