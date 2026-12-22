# 07 — Performance & Scalability

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

For the current data volume (a handful of boats, thousands of bookings) performance is not a problem. Indexes on the hot paths are already good (`boat_booking_holds_inventory_index (departure_id, status, expires_at)`, `boat_bookings (departure_id, booking_status)`, `boat_booking_check_ins (departure_id, undone_at)`, unique `(experience_id, departure_at)` on departures), lists are eager-loaded, and the CSV export is chunked (`FromQuery` + `WithCustomChunkSize`). The items below matter at season peak or as data grows.

## Summary table

| ID      | Status  | Impact | Finding                                                                                 |
| ------- | ------- | ------ | --------------------------------------------------------------------------------------- |
| PERF-01 | 🔴 Open | Medium | Public availability recomputed on every page view for a 12-month window, uncached       |
| PERF-02 | 🔴 Open | Medium | `LOWER(col) LIKE '%term%'` searches cannot use B-tree indexes                           |
| PERF-03 | 🔴 Open | Medium | Infrastructure defaults: sessions, cache and queue all on the database                  |
| PERF-04 | 🔴 Open | Low    | Stats run three aggregate queries over the whole bookings table on every filter request |
| PERF-05 | 🔴 Open | Low    | Small N+1s in refund calculation and booking list mapping                               |
| PERF-06 | 🔴 Open | Low    | Seat queries per request duplicated (catalog + booking + Inertia props)                 |
| PERF-07 | 🔴 Open | Low    | Front-end bundle: several heavy UI libraries; hand-rolled QR encoder                    |
| PERF-08 | 🔴 Open | Low    | Module loader scans the filesystem on each boot                                         |
| PERF-09 | 🔴 Open | Info   | No query/perf monitoring in place                                                       |
| PERF-10 | 🆕 New  | Low    | N+1: `dateReached()` lazy-loads `boat` for every departure in the admin month view      |

---

## PERF-01 — Cache public availability

`WebsiteCatalogService::availabilityBySlug()` loads all open departures for 12 months and runs `remainingSeats()` (3 queries: departures, booked sum with join, held sum). It is called on every booking wizard page (`bookingProps()` is shared by create, visitor, summary, checkout, confirmation) and on boat detail pages _(inferred)_.

**Fix:** cache per experience for 30–60 s (`Cache::flexible()` in Laravel 11+ for stale-while-revalidate) keyed by `experience_id`, bust on hold/booking/departure change via model events. Only pass `availability` to the pages that render the calendar (`create`), not to visitor/summary/confirmation.

**Update 12-21:** Still open; `POST booking/start` now computes the same 12-month availability (SEC-04).

## PERF-02 — Search

`searchToMultipleFields()` wraps every column in `LOWER()` with a leading wildcard. On PostgreSQL add the `pg_trgm` extension and GIN indexes:

```sql
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE INDEX boat_booking_contact_details_search_idx ON boat_booking_contact_details
  USING gin ((lower(first_name || ' ' || last_name || ' ' || email)) gin_trgm_ops);
CREATE INDEX boat_bookings_reference_trgm_idx ON boat_bookings USING gin (lower(booking_reference) gin_trgm_ops);
```

and use `ILIKE` on the same expression. Also note `"first_name || ' ' || last_name"` is PostgreSQL/SQLite syntax — on MySQL `||` is logical OR (fine as long as the project stays on PostgreSQL; document it).

## PERF-03 — Infra drivers

`.env.example`: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`. Spatie Permission caches permissions in the default store, so every request reads the cache table. For production use Redis for cache/session/queue (or at least cache + queue), and run a supervised `queue:work` with `--max-time` (mails are `ShouldQueue`). Configure `config/permission.php` cache store accordingly.

## PERF-04 — Stats

`BookingRepository::stats()` runs a `COUNT/SUM CASE` over all bookings plus two more filtered counts on every `POST bookings/filter`. Cache for 60 s or compute once per page load with `Inertia::defer()` so the table renders first.

## PERF-05 — Small N+1s

- `DepartureClosureService::queueRefunds()` → `$payment->refunds()->whereIn(...)->sum()` per payment (query in loop). Eager-load `payments.refunds` (already done in `BookingCancellationService`).
- `ProviderResource` counts experiences via `$this->boats->sum(fn => $boat->experiences->count())` — fine if eager-loaded (it is), but `withCount` is cheaper.
- Turn on `Model::preventLazyLoading(! app()->isProduction())` (STD-03) to catch the rest in tests.

## PERF-06 — Duplicate seat queries

A single wizard request computes seats in `availabilityBySlug()` and again in `assertSelectionFitsDeparture()`/`confirmPendingBooking()`. The second set must stay (under lock), but the first can come from cache (PERF-01).

## PERF-07 — Front end

- Dependencies include Bootstrap 5 + `bootstrap-vue-next`, FullCalendar (4 packages), `choices.js`, `flatpickr`, `simplebar-vue`, Iconify. Make sure FullCalendar/choices/flatpickr are imported only in the admin pages that use them (dynamic `import()`), and that the public `website.ts` entry does not pull admin theme code. Run `vite build --report` / `rollup-plugin-visualizer` once and record bundle sizes.
- `website/utils/qrcode.ts` (479 lines) is a hand-written QR encoder; a library is smaller to maintain and the QR should come from the server anyway (SEC-06).
- Gallery images (`website_gallery_media`): serve responsive sizes (`srcset`), modern formats (WebP/AVIF) and `loading="lazy"`.
- `sass` is pinned to `1.77.6` (old); newer Dart Sass compiles faster and removes deprecation warnings for `@import`.

## PERF-08 — Boot-time filesystem scan

`ModuleServiceProvider::boot()` and `ModuleRouteService::register()` call `File::directories()` and `File::exists()` for each module on every request. Negligible with OPcache, but explicit module providers (REF-14) remove it and make `route:cache` behaviour obvious.

## PERF-09 — Monitoring

No Telescope/Pulse/Nightwatch configured (env flags exist in `phpunit.xml`). Add **Laravel Pulse** (slow queries, slow requests, queue throughput) or Nightwatch in staging/production and log slow queries (`DB::whenQueryingForLongerThan(500, ...)`).

## PERF-10 — Lazy boat load per departure (Low) 🆕

`DepartureAvailabilityService::monthDepartures()` loads departures through `boatDepartures()` (eager-loads `experience.experienceType` only) and then calls `withManagementFlags()` → `BoatDeparture::dateReached()` → `loadMissing('boat')` for **each** departure: one extra query per departure in the month view. Pass the already-loaded boat (`$departure->setRelation('boat', $boat)`) or add `boat` to the eager load.
