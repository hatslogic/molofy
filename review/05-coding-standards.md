# 05 — Coding Standards & Conventions

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

The project already enforces a lot: Pint (`laravel` preset), Larastan level 7, PHPDoc with array shapes, constructor promotion, explicit return types, translation helpers on every user-facing string, and an `AGENTS.md` describing conventions. The points below are about **consistency** and a few conventions worth adding.

## Summary table

| ID     | Status  | Severity | Topic                                                                                                                                    |
| ------ | ------- | -------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| STD-01 | 🔴 Open | Medium   | PHPStan excludes two files; raise to level 8/9 gradually; add `larastan` strict rules                                                    |
| STD-02 | 🔴 Open | Medium   | Statuses, sources and types are free strings — use backed enums                                                                          |
| STD-03 | 🔴 Open | Medium   | `$guarded = []` on 40 of 41 models                                                                                                       |
| STD-04 | 🔴 Open | Low      | No `declare(strict_types=1)` in any of 203 PHP files                                                                                     |
| STD-05 | 🔴 Open | Low      | No `final` classes; `readonly` used inconsistently on promoted dependencies                                                              |
| STD-06 | 🔴 Open | Low      | Inconsistent FormRequest naming                                                                                                          |
| STD-07 | 🔴 Open | Low      | Inconsistent repository/service naming and responsibilities                                                                              |
| STD-08 | 🔴 Open | Low      | Untyped legacy code (`CommonFilterRepository`: `mixed $query`, `$value == ''`)                                                           |
| STD-09 | 🔴 Open | Low      | Magic strings for permissions in routes, controllers and Vue                                                                             |
| STD-10 | 🔴 Open | Low      | Missing PHPDoc on some public website controller methods; doc comments describe "moved to module" history                                |
| STD-11 | 🔴 Open | Low      | CI runs the suite twice and never runs the Browser suite                                                                                 |
| STD-12 | 🔴 Open | Low      | Git hygiene: `.DS_Store` files in working tree, `coverage/` in repo root, docs with temporary names                                      |
| STD-13 | 🔴 Open | Info     | Recommended project conventions to write down                                                                                            |
| STD-14 | 🆕 New  | Low      | `Operator Portal Access` permission is checked only in Vue; server checks the role name; `DashboardRedirectController` does not redirect |

---

## STD-01 — Static analysis gaps

- `phpstan.neon` excludes `CommonFilterRepository.php` (which contains calls to an undefined function, see REF-05) and `LogsModelActivity.php`. Excluded files are where bugs hide; fix and remove the exclusions.
- Level 7 is good. Plan: level 8 (nullability) after the enum refactor, then 9 for new modules. Enable `checkMissingIterableValueType`, `treatPhpDocTypesAsCertain: false`, and Larastan's `checkModelProperties: true`, `noUnnecessaryCollectionCall`.
- Add a baseline (`phpstan-baseline.neon`) instead of excludes when something cannot be fixed immediately.

## STD-02 — Enums instead of strings

Examples of stringly-typed domain values:

```php
$locked->booking_status !== 'pending_payment'
$departure->status !== 'open'
->where('status', 'active')                 // holds
$refund->status === 'succeeded'
$category->code === 'child'
$data['cancellation_source']                // 'guest'|'provider'|'weather'|'no_show'|'other'
'rule_type' === 'fixed_per_seat'
```

`AGENTS.md` already asks for TitleCase enum keys, so the team convention exists — it is just not applied to the domain. See REF-04.

## STD-03 — Mass assignment

40 models declare `protected $guarded = [];`; only `User` uses `$fillable`. Recommended convention:

- `$fillable` (explicit) on models written from request data (bookings, contact details, providers, boats, settings, users).
- `Model::shouldBeStrict(! app()->isProduction())` in a service provider — enables `preventLazyLoading`, `preventSilentlyDiscardingAttributes`, `preventAccessingMissingAttributes`. This would also surface N+1 issues in tests.

## STD-04 — `declare(strict_types=1)`

Zero of 203 files declare strict types. With heavy `(int)`/`(float)`/`(string)` casting around money and seats, strict types turn silent coercion into errors at function boundaries. Add to new files via a Pint rule (`declare_strict_types`) and roll out module by module (run the suite after each).

## STD-05 — `final` and `readonly`

- No class is `final`. Services, controllers, FormRequests, resources and DTOs are not designed for inheritance; `final` documents that and lets PHPStan reason better. (Tests mock via the container/interfaces, not inheritance.)
- Constructor dependencies: `UserController`, `BookingController`, `DepartureController`, `WebsiteBookingService` use `private readonly`; `ProviderController`, `ProviderBoatController`, `ProviderService`, `ProviderScanAccessService`, `ProviderBoatService`, `BookingCancellationService`, `BookingMoveService` use plain `private`. Standardise on `private readonly`.

## STD-06 — FormRequest naming

| Module     | Naming used                                                                                      |
| ---------- | ------------------------------------------------------------------------------------------------ |
| Booking    | `BookingCancelValidationRequest`, `BookingMoveValidationRequest`, `BookingListValidationRequest` |
| User       | `UserValidationRequest` (shared by store and update)                                             |
| Provider   | `ProviderBoatValidationRequest`                                                                  |
| Experience | `CloseDepartureRequest`, `UpdateDepartureSeatLimitRequest`, `DepartureIndexRequest`              |
| Setting    | `UpdateBoatDepositSettingRequest`                                                                |
| Website    | `StoreWebsiteBookingRequest`, `StartWebsiteBookingRequest`                                       |

Pick the Laravel convention `{Verb}{Resource}Request` (`CancelBookingRequest`, `MoveBookingRequest`, `ListBookingsRequest`, `StoreUserRequest`/`UpdateUserRequest`) and rename over time. Splitting `UserValidationRequest` into store/update also removes the `ignore($this->route('user'))` that is `null` on create.

## STD-07 — Layering consistency

- Some services call Eloquent directly (`WebsiteBookingService`, `DepartureAvailabilityService`, `DepartureClosureService`), others go through repositories (`BookingService` → `BookingRepository`, `UserService` → `UserRepository`). Both are fine — but choose one rule. Suggested: repositories for **reusable read queries** (lists, filters, stats); services may use models directly for **transactional writes**. Document it in `AGENTS.md`.
- Resource transformation is sometimes in services (`UserService::paginate()` maps to `UserResource`, `BookingService::detail()` resolves a resource), sometimes in controllers. Prefer controllers (HTTP concern).
- `paginate()` mappers call `request()` helper inside services (`->toArray(request())`) — pass the request in or transform in the controller.

## STD-08 — Legacy untyped code

`CommonFilterRepository` uses `mixed`/untyped params, loose comparisons (`$value == ''`, `$value == []`), docblocks with wrong names (`@param mixed $userStatus` for `$value`). Covered by REF-05.

## STD-09 — Permission strings

`'Bookings View'`, `'Bookings Edit'`, … appear in route files, `can()` calls, `PermissionSeeder` and Vue (`auth.permissions.includes('Bookings Edit')` _(inferred)_). A typo silently denies or (with `can()` on unknown permission) throws. Create `enum Permission: string { case BookingsView = 'Bookings View'; … }`, use `'permission:'.Permission::BookingsView->value` in routes, seed from `Permission::cases()`, and generate a TS union for the front end.

**Update 12-21:** Still open, and a new permission follows the same pattern (STD-14).

## STD-10 — Documentation comments

Most code has good PHPDoc. Gaps / noise:

- Website controllers (`HomeController`, `PageController`, `BoatController`) and `Website\BookingController` helpers have one-line docblocks without `@param`/`@return` while admin modules use full blocks — fine, but be consistent with `AGENTS.md`.
- Comments like _"User model moved to the Auth module."_, _"Service provider for the Core module."_ describe history, not behaviour; remove.
- Several docblocks restate the method name. Prefer documenting **why** (e.g. why holds are ignored for the current booking in `remainingSeats`).

## STD-11 — CI composition

`composer test` already chains Pint (`lint:check`), PHPStan, `npm run check`, Wayfinder generation, `vue-tsc` and Pest — good. Two gaps:

- `test:coverage` then runs the whole Pest suite a second time; run Pest once with `--coverage --min=90` instead to halve CI time.
- The `Browser` suite (`composer test:browser`, Pest browser plugin + Playwright) is never run in CI, so the public booking wizard has no end-to-end check. Add a separate job (can be nightly or on PRs touching `resources/js/pages/website`).

## STD-12 — Repository hygiene

- `.DS_Store` files under `app/`, `app/Modules/` and root (ignored, but present in the working tree — make sure they never get committed; `git ls-files` currently shows none, good).
- `coverage/` HTML report in project root (ignored; fine) — consider `storage/coverage`.
- `docs/` contains `MOLOFY_DATABASE_MIGRATION_PLAN (1).md` and `_tmp_all_migrations_dump.txt`; rename/remove.
- `AGENTS.md`, `boost.json` are in `.gitignore` while being the project's convention source; if the team relies on them, commit a curated copy (e.g. `CONTRIBUTING.md`).

## STD-13 — Conventions worth writing down

Add to `CONTRIBUTING.md` / `AGENTS.md`:

1. Lock order: departures before bookings, ascending ids.
2. Money: integers in minor units; `Money` value object; no floats.
3. Time: store UTC, display via `BoatDeparture::local*()`, never `format()` a UTC Carbon for users.
4. Status values: enums only.
5. Every route group declares a `permission:` middleware; `authorize()` returns `true` only with a comment naming that permission.
6. Side effects (mail, logs) are dispatched after commit.
7. New public endpoints get a named rate limiter.

## STD-14 — Operator portal permission and naming (Low) 🆕

- `PermissionSeeder` creates `Operator Portal Access`, but no route uses it; `EnsureOperatorAuthenticated` checks the role name `boat_operator` and the Vue dashboard/menu check the permission. Pick one (the permission) and enforce it server-side as well.
- `DashboardRedirectController` renders the dashboard instead of redirecting; the class doc says "operator vs admin UI is decided in Vue". Rename it (`DashboardController`) or make it redirect operators to the portal.
- The `operator-experiences` menu item has no `url`.
