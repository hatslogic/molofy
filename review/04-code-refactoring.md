# 04 — Code Refactoring Opportunities

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

Ordered by value. Each item says **why**, **what**, and a sketch of the target shape. None of these change behaviour on their own unless noted; do them behind the regression tests in [08-qa-and-testing.md](08-qa-and-testing.md).

## Summary table

| ID     | Status   | Priority | Refactor                                                                                            |
| ------ | -------- | -------- | --------------------------------------------------------------------------------------------------- |
| REF-01 | 🔴 Open  | High     | Consolidate seat availability into one service (fixes BIZ-01)                                       |
| REF-02 | 🔴 Open  | High     | One cancellation/refund engine used by admin cancel _and_ departure close (fixes BIZ-02, BIZ-10)    |
| REF-03 | 🔴 Open  | High     | `Money` value object / cast; remove float arithmetic and ad-hoc `cents()`/`money()` helpers         |
| REF-04 | 🔴 Open  | High     | Backed enums for booking/departure/payment/hold statuses + transition guard                         |
| REF-05 | 🔴 Open  | Medium   | Clean up `CommonFilterRepository` (≈60% unused copy-paste, undefined helper, excluded from PHPStan) |
| REF-06 | 🔴 Open  | Medium   | Split `WebsiteBookingService` (756 lines) into pricing, holds, reference, persistence               |
| REF-07 | 🔴 Open  | Medium   | Move presentation mapping out of `Website\BookingController` into Resources                         |
| REF-08 | 🔴 Open  | Medium   | Share draft rules/DTO across the three website booking FormRequests                                 |
| REF-09 | ⬆️ Worse | Medium   | Use GET + query string for list pages instead of `POST …/filter`                                    |
| REF-10 | 🔴 Open  | Medium   | Domain events for booking lifecycle (confirmed, cancelled, moved) + queued listeners                |
| REF-11 | 🔴 Open  | Medium   | Single source for defaults (deposit %, free-cancel hours, hold minutes, countries, referrals)       |
| REF-12 | 🔴 Open  | Low      | Boat-local time accessors on `BoatDeparture`                                                        |
| REF-13 | 🔴 Open  | Low      | Remove dead/starter-kit code                                                                        |
| REF-14 | 🔴 Open  | Low      | Replace filesystem-scanning module loader with explicit module providers                            |

---

## REF-01 — One seat-availability calculator

**Today:** `DepartureAvailabilityService::bookedSeats()/heldSeats()/remainingSeats()` and `BookingRepository::freeSeats()` both sum booking items and holds, with different status lists.

**Target:**

```php
final class SeatInventory
{
    /** @param list<int> $departureIds  @return array<int, SeatCount> */
    public function forDepartures(array $departureIds, ?int $ignoreBookingId = null): array;
    public function remaining(BoatDeparture $departure, ?int $ignoreBookingId = null): int;
}
```

- Reads `BookingStatus::seatTaking()`.
- Used by Website, Departures admin, Move, Seat-limit adjust, Catalog.
- `SeatCount` DTO: `limit`, `booked`, `held`, `checkedIn`, `remaining`.

## REF-02 — One cancellation engine

**Today:** `BookingCancellationService` (floats, notifications, ticket revoke, hold release, free-period rules) and `DepartureClosureService::cancelBooking()/queueRefunds()` (cents, no notification, no ticket revoke) implement the same domain operation twice.

**Target:**

```php
final class BookingCanceller
{
    public function cancel(BoatBooking $locked, CancellationRequest $req, User $by): BoatBookingCancellation;
}
// CancellationRequest: type (full|partial), source (enum), reason, quantities, forceRefund (bool)
```

`DepartureClosureService::close()` locks bookings and calls `BookingCanceller` with `source = provider`, then dispatches `BookingCancelled` events. Notifications move to a listener (REF-10).

## REF-03 — Money

**Today:** `round((float) $x, 2)` in ~30 places; `cents()`/`money()` private helpers in `DepartureClosureService`; `formatMoney()` in `WebsiteCatalogService` (0 decimals) and in `Website\BookingController` (`rtrim(number_format…)`); `formatMoney()` again in `bookingPrice.ts`.

**Target:**

- `App\Modules\Core\Support\Money` (int minor units, `EUR`), with `fromDecimal(string)`, `add`, `subtract`, `multiply(int)`, `allocate(array $ratios)` (largest-remainder), `toDecimal(): string`, `format(locale)`.
- `MoneyCast` for `decimal(10,2)` columns.
- Front end receives both `amount_minor` and a server-formatted string; never re-computes totals (see FE-01).
- Consider `brick/money` instead of writing it.

## REF-04 — Enums and transitions

```php
enum BookingStatus: string {
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case PartiallyCancelled = 'partially_cancelled';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case PaymentUnresolved = 'payment_unresolved';

    /** @return list<self> */
    public static function seatTaking(): array { return [self::Confirmed, self::PartiallyCancelled, self::PaymentUnresolved]; }
    public function canTransitionTo(self $to): bool { /* table */ }
}
```

Same for `DepartureStatus` (`open`, `closed`), `HoldStatus` (`active`, `released`, `converted`), `PaymentStatus`, `RefundStatus`, `CancellationSource`, `CancellationType`. Cast on the models (`'booking_status' => BookingStatus::class`). Replace `config('booking.groups.*')` with enum methods; keep config only for things ops may change. Export enum values to TS (e.g. a small artisan command, or `spatie/typescript-transformer`).

## REF-05 — `CommonFilterRepository`

431 lines, excluded from PHPStan (`phpstan.neon` `excludePaths`). Of 15 public methods only `searchToMultipleFields()` and `filterWithDirectFields()` are used by app code. The rest (`filterAssetsByAgeGroup`, `applyAgeFilter` with default field `assets.created_at`, `filterWithDirectDateRange` calling **undefined** `convert_to_db_date()`, `getDateFromAge` reading non-existent `config('date.formats.read_date_format')`) are copied from another project and would fatal if called.

**Target:** delete unused methods; type the remaining two (`Builder $query`, `list<string> $fields`); escape LIKE (VAL-03); remove from `excludePaths`. Better: Eloquent local scopes (`scopeSearch`) or a `Builder::macro('whereLike', …)`. Delete `CommonFilterRepositoryTest` cases for removed methods.

## REF-06 — Split `WebsiteBookingService` (756 lines)

| New class                   | Methods moved                                                                                                     |
| --------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| `BookingPricer`             | `ticketCategories`, `buildLines`, `seatCountFromLines`, `resolveDeposit`, `allocateDeposit` (→ `Money::allocate`) |
| `SeatHoldManager`           | `syncActiveHold`, `convertActiveHold`, release/expire (also used by cancel and scheduler)                         |
| `BookingReferenceGenerator` | `nextBookingReference` (with unique-violation retry)                                                              |
| `GuestContactMapper`        | `splitPostalCity`, `countryCode/countryLabel`, newsletter consent sync                                            |
| `WebsiteBookingService`     | orchestration only: `reserveDraft`, `savePendingBooking`, `confirmPendingBooking`, finders                        |

`BookingPricer` must also be what `WebsiteCatalogService` uses to show prices, so the catalog, summary and stored booking cannot diverge.

## REF-07 — Thin the website `BookingController` (438 lines)

`visitorFromBooking()`, `confirmationBooking()` and `fallbackExperience()` (≈200 lines) are view-model mapping. Move to `WebsiteBookingVisitorResource`, `WebsiteBookingConfirmationResource`. `fallbackExperience()` duplicates `WebsiteCatalogService::detail` shape by hand — have the catalog return a minimal detail for inactive experiences instead.

## REF-08 — Website request duplication

`StartWebsiteBookingRequest`, `StoreWebsiteBookingRequest` and `StoreWebsiteBookingVisitorRequest` each re-declare `boat/date/adults/children` rules, messages, attributes, `prepareForValidation()` and a `draftData()` returning the same shape. Extract `abstract class WebsiteBookingDraftRequest` (or a trait) and a readonly DTO:

```php
final readonly class BookingDraft { public function __construct(public string $boat, public ?string $date, public int $adults, public int $children) {} }
```

Store the DTO (as array) in session and rehydrate in one place (`resolveDraft()`).

## REF-09 — List pages via `POST …/filter`

Users, Providers and Bookings render an empty shell on `GET` and load data via `POST /…/filter` that returns a full Inertia page. Consequences: filters are not in the URL (no bookmarking/sharing, back button loses state), browser shows "resubmit form?" on refresh, and the CSRF token is needed for reads. Inertia's idiomatic pattern is `GET /bookings?search=…&page=2` with `router.get(..., { preserveState: true, only: ['bookings'] })`, or `Inertia::defer()` for the slow part.

**Update 12-21:** **Worse.** The departures page moved in the same direction: `GET departures` now renders an empty shell and the data comes from `POST departures/filter`; the details page loads bookings via `POST departures/{id}/bookings/filter`. Refresh, back and shared links lose the selected boat, month, view and search.

## REF-10 — Domain events

Introduce `BookingConfirmed`, `BookingCancelled`, `BookingMoved`, `DepartureClosed` events dispatched **after commit** (`ShouldDispatchAfterCommit`). Listeners: send guest/operator mail, write activity log, revoke ticket, recompute payment status. Removes cross-module calls from services (Experience currently imports Booking and Payments models directly) and makes BIZ-09/BIZ-10 one-line additions.

## REF-11 — Single source for defaults

| Value                  | Defined in                                                                                                                                          |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| Default deposit 10 %   | `WebsiteBookingService::DEFAULT_DEPOSIT_PERCENTAGE`, `WebsiteCatalogService::DEFAULT_DEPOSIT_PERCENTAGE`, `bookingPrice.ts DEFAULT_DEPOSIT_PERCENT` |
| Free-cancel hours 24   | `WebsiteBookingService::DEFAULT_FREE_CANCEL_HOURS`, seeder                                                                                          |
| Hold minutes 15        | `WebsiteBookingService::HOLD_MINUTES`                                                                                                               |
| Countries              | `WebsiteBookingService::COUNTRY_CODES`, Vue                                                                                                         |
| Referral sources       | `StoreWebsiteBookingVisitorRequest::referrals()`, Vue                                                                                               |
| Policy/guidelines text | `WebsiteCatalogService::POLICY/GUIDELINES` constants (content in code)                                                                              |

Move numbers to `config/booking.php` (or `PlatformSettingService`), lists to enums, and content (policy, guidelines) to `legal_documents`/translations so non-developers can change them.

## REF-12 — Local time accessors

```php
public function localDepartureAt(): CarbonImmutable { return $this->departure_at->toImmutable()->setTimezone($this->boatTimezone()); }
public function localReturnAt(): CarbonImmutable { ... }
public function localDate(): string { return $this->localDepartureAt()->toDateString(); }
```

Replace the ~10 hand-written `copy()->setTimezone($boat->timezone ?: config('app.timezone'))` calls and fix BIZ-06 in the places that forgot.

**Update 12-21:** Still open; the operator portal (BIZ-19) is a third consumer that needs these accessors.

## REF-13 — Dead and starter-kit code

- `app/Modules/Core/Http/Kernel.php` (unused).
- `app/Modules/Core/Providers/AppServiceProvider.php` (empty).
- `routes/console.php` `inspire` command.
- `pages/Dashboard.vue` placeholder text "Use the sidebar to manage your account."
- `composer.json` `"name": "laravel/vue-starter-kit"`, `.env.example` `APP_NAME=Laravel`.
- `booking.checkout` route/page — verify whether it is reachable; today confirmation is reached from `summary` directly.
- `resources/js/theme/components/FileUploader.vue`, `FilterBar.vue`, `theme/layouts/components/data.ts` (852 lines of menu data) — check which theme pieces are actually used; prune the template.
- `docs/_tmp_all_migrations_dump.txt`, `docs/MOLOFY_DATABASE_MIGRATION_PLAN (1).md` (space and "(1)" in name) — move or delete.

**Update 12-21:** Still open. `booking.checkout` is confirmed as a stub: `Checkout.vue` generates a **random** reference client-side (`generateBookingReference()` in `boardingQr.ts`) and links to `/booking/confirmation?ref=…`, which 404s. Remove the route, page and helper, or put them behind a flag until payments exist.

## REF-14 — Module loading

`ModuleServiceProvider` scans `app/Modules/*` on every boot for migrations and registers routes in an `app->booted()` callback. Works, but: file-system I/O per request (minor), ordering is alphabetical, and it interacts subtly with `route:cache`. Prefer one `ServiceProvider` per module listed in `bootstrap/providers.php`, each calling `loadRoutesFrom()` / `loadMigrationsFrom()`. This also gives each module a natural place for its bindings, observers and policies.
