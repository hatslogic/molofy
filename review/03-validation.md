# 03 — Validation Review

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

Overall: every write endpoint uses a FormRequest, rules are explicit, and services re-check business invariants under locks (good defence in depth). The gaps are in **read/filter endpoints**, **free-text fields on the public site**, and **consistency** between layers.

## Summary table

| ID     | Status  | Severity | Finding                                                                                                          |
| ------ | ------- | -------- | ---------------------------------------------------------------------------------------------------------------- |
| VAL-01 | 🔴 Open | Medium   | User and Provider `filter()` endpoints use a raw `Request` — `status` goes straight into `where('is_active', …)` |
| VAL-02 | 🔴 Open | Medium   | `BookingListValidationRequest` does not validate `search`, `sort_by`, `sort_order`, `per_page`                   |
| VAL-03 | 🔴 Open | Medium   | `LIKE` search does not escape `%` and `_`; no max length on user/provider search                                 |
| VAL-04 | 🔴 Open | Medium   | Public visitor form: names, phone and address accept any characters including newlines and Markdown              |
| VAL-05 | 🔴 Open | Medium   | No server-side record/validation of Terms & Privacy acceptance on booking                                        |
| VAL-06 | 🔴 Open | Low      | `DepartureIndexRequest`: `experience` rule depends on `boat`; without `boat` every experience id fails           |
| VAL-07 | 🔴 Open | Low      | Inconsistent max lengths for the same concept (phone 30 / 40 / 50) and no normalisation of guest e-mail          |
| VAL-08 | 🔴 Open | Low      | Enumerations duplicated as literals in rules (`cancellation_source`, referral list, countries)                   |
| VAL-09 | 🔴 Open | Low      | Inline `$request->validate()` in controllers (`resendConfirmation`, `LocaleController`)                          |
| VAL-10 | 🔴 Open | Low      | Date rules do not express business limits (past dates, booking window) at request level                          |
| VAL-11 | 🔴 Open | Low      | Provider boat schedule cannot express overnight trips (`return_time` must be `after` departure)                  |
| VAL-12 | 🔴 Open | Low      | `move`/`cancel` item ids validated only by existence, not ownership, at request level                            |
| VAL-13 | 🔴 Open | Info     | `authorize()` returns `true` everywhere — fine with route middleware, but see SEC-01                             |

---

## VAL-01 — Unvalidated filter endpoints (Medium)

**Where:** `UserController::filter()`, `ProviderController::filter()`.

```php
'status' => $request->string('status')->toString(),   // → where('is_active', 'anything')
```

On PostgreSQL, `WHERE is_active = 'abc'` raises `invalid input syntax for type boolean` → 500 _(inferred)_. `per_page` is clamped in the repository (good), `search` has no length limit.

**Fix:** `UserListRequest` / `ProviderListRequest`:

```php
'search'     => ['nullable', 'string', 'max:100'],
'status'     => ['nullable', Rule::in(['0', '1'])],
'sort_by'    => ['nullable', Rule::in(UserRepository::SORTABLE_COLUMNS)],
'sort_order' => ['nullable', Rule::in(['asc', 'desc'])],
'per_page'   => ['nullable', 'integer', 'between:5,50'],
```

and map `status` to a real boolean before querying.

## VAL-02 — Booking list: missing rules (Medium)

`search`, `sort_by`, `sort_order`, `per_page` are read in `BookingController::filters()` without validation. The repository whitelists sort and clamps paging, so this is safe, but invalid input is silently replaced instead of reported, and `search` length is unlimited (it runs `LOWER(col) LIKE` across 5 columns and two `whereHas`). Add the same four rules as above with `search max:100`.

## VAL-03 — LIKE wildcards (Medium)

`CommonFilterRepository::searchToMultipleFields()` builds `'%'.mb_strtolower($searchText).'%'`. A search of `%` or `_` matches everything; a long string of `%_%_%…` creates expensive patterns. Escape:

```php
$escaped = addcslashes(mb_strtolower($searchText), '%_\\');
$query->whereRaw("LOWER({$field}) LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
```

`searchToMultipleFieldsWithRelation()` and `filterWithWhereHasRelationLikeFields()` (unused) do not even lower-case.

## VAL-04 — Public visitor form accepts anything (Medium)

**Where:** `StoreWebsiteBookingVisitorRequest`.

| Field                   | Current                            | Suggested                                                                                                                                                                      |
| ----------------------- | ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `firstName`, `lastName` | `string, max:100`                  | `regex:/^[\pL\pM\s'’\-.]+$/u`, `max:100`, trim and collapse whitespace                                                                                                         |
| `email`                 | `email, max:255`                   | `email:rfc,strict` (+ `dns` in production), lower-case in `prepareForValidation`                                                                                               |
| `phone`                 | `string, max:40`                   | `regex:/^\+?[0-9\s()\-\/]{6,20}$/` or `propaganistas/laravel-phone` with country                                                                                               |
| `street`                | `string, max:255`                  | disallow control characters (`not_regex:/[\x00-\x1F]/`)                                                                                                                        |
| `postalCity`            | single field, split by first space | two fields `postal_code` + `city`; the heuristic in `splitPostalCity()` fails for "1010 Wien Innere Stadt" (works) but also for UK "SW1A 1AA London" (postcode becomes `SW1A`) |
| `country`               | label (`'Germany'`)                | ISO code (`DE`) as value, label only in UI; `'Other'` stores `null` and loses data                                                                                             |
| `requests`              | `string, max:500`                  | OK; note it may contain health data (see PRIV-02)                                                                                                                              |

Control characters and Markdown in names flow into e-mails (SEC-08) and CSV exports.

## VAL-05 — Terms/Privacy acceptance not captured (Medium)

`Summary.vue` shows "By booking you accept our Terms … Privacy" and a waiver of the 14-day withdrawal right, but `StoreWebsiteBookingRequest` has no `accept_terms` field and `persistPendingBooking()` stores only newsletter consent. The schema already has `boat_booking_consents(document_version)` and `legal_documents`.

**Fix:** Required checkbox `accept_terms => ['accepted']` (and a separate one for the withdrawal-right waiver, which EU consumer law expects to be explicit), store one consent row per document with the current `legal_documents.version`, timestamp, IP hash and user agent.

## VAL-06 — Departure filter dependency (Low)

```php
Rule::exists('boat_experiences', 'id')->where('boat_id', $this->integer('boat'))
```

If `boat` is omitted, `integer('boat')` is `0` and any `experience` fails with "selected experience is invalid", while the controller would otherwise default to the first boat. Use `->when($this->filled('boat'), …)` or add `required_with:experience` to `boat`.

**Update 12-21:** Still open; the rule now applies to `POST departures/filter` (the index page no longer validates input). The front end normally sends `boat`, so the impact is lower.

## VAL-07 — Inconsistent lengths and normalisation (Low)

| Concept                                  | Rule                                  | DB column     |
| ---------------------------------------- | ------------------------------------- | ------------- |
| Admin user phone                         | `max:30`                              | `string(30)`  |
| Guest phone (website)                    | `max:40`                              | `string(255)` |
| Guest phone (admin edit `mobile_number`) | `max:50`                              | `string(255)` |
| Guest e-mail (admin edit)                | `email, max:255`, **not lower-cased** | `string(255)` |

Admin edit allows values the website would reject and vice versa. Centralise in a `GuestContactRules` class reused by both requests; lower-case e-mail everywhere.

## VAL-08 — Enumerations as literals (Low)

- `BookingCancelValidationRequest`: `['guest','provider','weather','no_show','other']` — while `config('booking.always_refunded_sources')` names two of them.
- Referral list hard-coded in `StoreWebsiteBookingVisitorRequest::referrals()` **and** in the Vue page.
- Countries in `WebsiteBookingService::COUNTRY_CODES` **and** in the Vue page (_inferred_).

Use backed enums (`CancellationSource`, `ReferralSource`) with `Rule::enum()`, and share option lists with the front end via an Inertia prop or generated TS.

## VAL-09 — Inline validation (Low)

`BookingActionController::resendConfirmation()` and `LocaleController::update()` validate inline. For consistency with the rest of the codebase (and to keep controllers thin), use FormRequests (`ResendConfirmationRequest`).

**Update 12-21:** Still open, plus a new instance: `OperatorPortalController::list()` validates `date` inline.

## VAL-10 — Date rules (Low)

`StoreWebsiteBookingRequest.date` is only `date_format:Y-m-d`; "not in the past" and "within booking window (12 months)" are enforced in the service. Add `after_or_equal:today` (timezone caveat: compute "today" in the boat timezone, so a closure rule is better) and `before:+12 months` to fail fast with a field error instead of a deep service exception.

## VAL-11 — Overnight trips (Low)

`'default_return_time' => ['after:experiences.*.default_departure_time']` rejects sunset trips that return after midnight (e.g. 21:00 → 00:30). If those can exist, validate duration instead (or add a `returns_next_day` flag).

## VAL-12 — Ownership checks only in services (Low)

`items.*.id` (cancel) and `departure_id` (move) are checked by the services (`resolveCancelQuantities`, `assertValidTarget`), which is correct. Adding scoped rules (`Rule::exists('boat_booking_items','id')->where('booking_id', $booking->id)`) gives field-level error messages and protects future callers of the services.

---

## Good validation practices observed

- `prepareForValidation()` normalises booleans/integers and e-mail case in most requests.
- `Rule::in(config('booking.statuses'))` for list filters.
- Scoped `exists` rule in `ProviderBoatValidationRequest` (`where('boat_id', $boat->id)`) plus `distinct`.
- Custom attribute names and translated messages on public forms.
- Server re-validates seat availability under lock instead of trusting the client.
