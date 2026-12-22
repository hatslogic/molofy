# 02 — Business Logic, Concurrency & Data Integrity

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

This is the area with the most correctness risk: seat inventory, holds, money and timezones.

## Summary table

| ID     | Status  | Severity | Finding                                                                                                      |
| ------ | ------- | -------- | ------------------------------------------------------------------------------------------------------------ |
| BIZ-01 | 🔴 Open | **High** | Two seat-counting implementations disagree on which statuses take seats → overbooking                        |
| BIZ-02 | 🔴 Open | **High** | Closing a departure does not lock its bookings → concurrent admin cancel can double-cancel and double-refund |
| BIZ-03 | 🔴 Open | **High** | Public calendar and booking pick different departures on the same day                                        |
| BIZ-04 | 🔴 Open | Medium   | Inconsistent lock order (departure↔booking) → deadlocks under load                                           |
| BIZ-05 | 🔴 Open | Medium   | Money handled as `float` in some services and integer cents in others                                        |
| BIZ-06 | 🔴 Open | Medium   | Times shown/compared in UTC instead of the boat timezone (move dialog, e-mails, list filters)                |
| BIZ-07 | 🔴 Open | Medium   | Pending bookings and holds never expire in the database; no scheduler                                        |
| BIZ-08 | 🔴 Open | Medium   | `online_seat_limit` is editable but never used anywhere                                                      |
| BIZ-09 | 🔴 Open | Medium   | Website-confirmed bookings send no e-mail to guest or operator                                               |
| BIZ-10 | 🔴 Open | Medium   | Departure closure: no guest notification, active holds not released                                          |
| BIZ-11 | 🔴 Open | Medium   | User deletion fails for any user with history (FK `restrictOnDelete`) — open since 2026-12-10                |
| BIZ-12 | 🔴 Open | Medium   | Deposit settings are updated in place — history lost (open since 2026-12-10)                                 |
| BIZ-13 | 🔴 Open | Low      | E-mail log marked `sent` inside `toMail()`, before the transport actually sends                              |
| BIZ-14 | 🔴 Open | Low      | `ticketCategories()` falls back to the _first_ category as "adult"                                           |
| BIZ-15 | 🔴 Open | Low      | `cancelCheckIn()` runs without a transaction/lock                                                            |
| BIZ-16 | 🔴 Open | Low      | Booking reference generation is check-then-insert (rare 500 on collision)                                    |
| BIZ-17 | 🔴 Open | Low      | Partial-cancellation deposit rounding can strand cents                                                       |
| BIZ-18 | 🔴 Open | Info     | Booking statuses/state transitions are strings spread over config, services and Vue                          |
| BIZ-19 | 🆕 New  | Medium   | Operator portal shows departure times in UTC and picks "today" by app timezone                               |
| BIZ-20 | 🆕 New  | Low      | Check-in is refused from the scheduled departure minute — no grace window for late boarding                  |

---

## BIZ-01 — Seat counting disagrees between modules (High)

| Code path                                                                                                                                   | Statuses that take seats                                     |
| ------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| `DepartureAvailabilityService::SEAT_CONSUMING_BOOKING_STATUSES` (public calendar, website booking, admin departures page, seat-limit check) | `confirmed`, `partially_cancelled`                           |
| `config('booking.groups.seat_taking')` used by `BookingRepository::freeSeats()` (admin move dialog)                                         | `confirmed`, `partially_cancelled`, **`payment_unresolved`** |

A booking in `payment_unresolved` (money may have been taken) still occupies seats from the admin's point of view, but the website sells those seats again. The two `freeSeats`/`remainingSeats` implementations also duplicate the hold query.

**Fix:** Delete the constant; make `DepartureAvailabilityService::remainingSeats()` the only seat calculator, reading `config('booking.groups.seat_taking')` (better: a `BookingStatus::seatTaking()` enum method — see STD-02). Have `BookingRepository::freeSeats()` call it. Add a test that a `payment_unresolved` booking reduces public availability.

## BIZ-02 — Departure close races with booking cancel (High)

`DepartureClosureService::close()` locks the **departure** row, then loads bookings with `->get()` (no `lockForUpdate`). `BookingCancellationService::cancel()` locks the **booking** row only. If an admin cancels booking X while another admin closes its departure:

1. Closure reads X as `confirmed` with its items.
2. Cancellation locks X, cancels it, creates refund A (`admin-refund:…`).
3. Closure creates a second cancellation (`departure-close-…` key — different, so the unique index does not stop it), sets `cancelled_quantity = quantity` and queues refund B against the same payment (its `refundable` check reads refunds via a fresh query, but the deposit math uses the stale items).

Result: two cancellation rows and potentially two refunds for the same seats.

**Fix:** In `close()`, select bookings with `->lockForUpdate()` and re-check status per booking inside the loop; extract a single `BookingCanceller` used by both services so the refund rules (`within_free_period`, always-refunded sources, max refundable) live in one place. Add a uniqueness guard: one _full_ cancellation per booking (partial unique index `WHERE cancellation_type = 'full'` in PostgreSQL).

## BIZ-03 — Calendar vs booking pick different departures (High)

- `WebsiteCatalogService::availabilityBySlug()` — for each local date keeps the departure with the **most free seats**.
- `WebsiteBookingService::findOpenDepartureForDate()` — books the **earliest** open departure on that date (`orderBy('departure_at')->first()`).

With two departures on one day (morning sold out, afternoon free) the calendar shows "available", the guest picks the date, and booking fails with "fully booked" (or books the wrong time). The wizard also never shows which time is being booked.

**Fix:** Expose departures (id + time) per date in the availability payload, let the guest choose, and post `departure_id` (validated: belongs to experience, open, future). If the product truly is one departure per day, enforce it with a unique index on `(experience_id, local_date)` and use the same selection in both places.

**Update 12-21:** Still open. `BookingController::start()` now pre-checks seats using `availabilityBySlug()` — the calendar's "most free seats" rule — while the booking still takes the earliest departure. With a sold-out morning and a free afternoon, `start` passes and the visitor step fails later, so the mismatch moved one step further into the wizard.

## BIZ-04 — Lock order inversion (Medium)

| Transaction                                      | Lock order                      |
| ------------------------------------------------ | ------------------------------- |
| `WebsiteBookingService::persistWizardBooking()`  | departure → booking             |
| `WebsiteBookingService::confirmPendingBooking()` | booking → departure             |
| `BookingMoveService::move()`                     | booking → target departure      |
| `DepartureClosureService::close()`               | departure → (bookings unlocked) |

Two transactions taking the same two rows in opposite order deadlock in PostgreSQL; one gets `SQLSTATE[40P01]` and a 500. SQLite tests never show it.

**Fix:** Document and follow one rule: **departure(s) first, ordered by id, then bookings ordered by id**. In `confirmPendingBooking()` read the booking unlocked to get `departure_id`, lock the departure, then lock the booking and re-check its state. Wrap seat-critical transactions in `DB::transaction($fn, attempts: 3)` so deadlock victims retry.

## BIZ-05 — Floats vs cents (Medium)

- `WebsiteBookingService`, `BookingCancellationService`, `BookingStateService` use `float` + `round(..., 2)`.
- `DepartureClosureService` converts to integer cents (`cents()`/`money()` helpers).
- Front end computes with JS numbers and rounds deposit to whole euros (FE-01).

`0.1 + 0.2` style errors are absorbed by `round()` most of the time, but accumulated partial cancellations and per-line deposit allocation can drift by a cent, and the two cancellation paths can produce different refunds for the same booking.

**Fix:** Introduce a small `Money` value object (integer minor units + currency) or use `brick/money`; cast decimal columns with a custom `MoneyCast`. Move `cents()`/`money()` there. All arithmetic in integers; format only at the edge.

## BIZ-06 — Timezone bugs (Medium)

`departure_at` is stored in UTC and the boat has a `timezone`. Most of the code converts correctly (`DepartureAvailabilityService::rows()`, `confirmationBooking()`, `dateReached()`), but:

| Where                                                  | Problem                                                                                                                  |
| ------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------ |
| `BookingService::moveOptions()`                        | `departure_at->format('Y-m-d')`, `format('H:i')` in UTC → move dialog shows times 1–2 h off for Europe/Rome              |
| `BookingNotificationService::render()`                 | `departure_date`/`departure_time` placeholders in UTC → **guests receive the wrong departure time by e-mail**            |
| `BookingRepository::applyDepartureFilters()`           | `departure_at >= '2027-06-18'` compares a local date with a UTC timestamp → bookings near midnight fall on the wrong day |
| `BookingDetailResource`, `BookingResource`, CSV export | verify — same pattern likely (_inferred_)                                                                                |

**Fix:** Add `BoatDeparture::localDepartureAt(): CarbonImmutable` (and `localReturnAt`) and use it everywhere for display. For date-range filters, convert the local day boundaries to UTC per boat, or store a generated `departure_local_date` column. Add tests with a departure at 23:30 local.

**Update 12-21:** Still open in the three places listed. The same pattern was copied into the new operator portal — see BIZ-19.

## BIZ-07 — Nothing expires (Medium)

- Holds are ignored after `expires_at` (good), but their `status` stays `active` forever and the parent booking stays `pending_payment` forever. The `expired` status in `config/booking.php` is never written.
- `routes/console.php` only has `inspire`; there is no scheduler.
- Admin stats and lists include an ever-growing number of abandoned `pending_payment` bookings with guest PII (see PRIV-03).

**Fix:** Scheduled job every minute/5 minutes: mark expired holds `released`, mark their bookings `expired` (only if still `pending_payment` and no payment in progress), and purge abandoned PII after N days. Register in `routes/console.php` with `Schedule::job(...)->everyFiveMinutes()->withoutOverlapping()`.

## BIZ-08 — `online_seat_limit` has no effect (Medium)

`ProviderBoatController` lets admins set a boat's _online_ seat limit and validates it against `max_capacity`, but no availability or booking code reads it. Either the website should cap online sales at `min(departure.seat_limit, boat.online_seat_limit)` (and the remainder is for walk-ins/phone), or the field should be removed. Clarify with the product owner; today an admin will believe they limited online sales.

## BIZ-09 — No confirmation e-mails for website bookings (Medium)

`confirmPendingBooking()` does not call `BookingNotificationService`. Guests get no confirmation and operators get no booking mail — only admin "resend" sends them. Dispatch both (queued, after commit: `DB::afterCommit` / `ShouldQueueAfterCommit`).

## BIZ-10 — Departure closure side effects (Medium)

`DepartureClosureService::close(cancelBookings: true)` cancels bookings and queues refunds, but:

- does **not** e-mail guests (admin single cancel does);
- does not revoke tickets (`BookingCancellationService` does);
- does not release active holds / expire `pending_payment` bookings on that departure;
- does not write an activity/audit entry for each cancellation.

Reuse the same canceller (BIZ-02) so all side effects are identical.

## BIZ-11 — User deletion FK bug (Medium, still open)

`users` is referenced with `restrictOnDelete()` by `boat_booking_notes.user_id`, `boat_booking_moves.moved_by`, `boat_booking_cancellations.cancelled_by`, `boat_refunds.initiated_by`, `boat_booking_check_ins.*`, `audit_logs.user_id`, `boat_deposit_settings.updated_by`, `boat_cancellation_settings.updated_by`, `boat_provider_scan_access.renewed_by`, `boat_bookings.customer_user_id`. `UserService::delete()` and `ProfileController::destroy()` hard-delete → `QueryException` / 500 for any admin who has ever touched a booking.

**Fix:** Never hard-delete staff users: deactivate (`is_active=false`, SEC-02) or use `SoftDeletes`. Remove the "delete account" option for admins or turn it into deactivation. Add a regression test with a user who has a note/cancellation.

**Update 12-21:** Still open (`UserRepository::delete()` hard-deletes). Operator check-ins now add rows to `boat_booking_check_ins.checked_in_by_user_id`, and operator users are real `users` rows linked through `provider_users`.

## BIZ-12 — Deposit settings overwritten (Medium, still open)

`BoatDepositSettingService::save()` updates the active row in place although the table has `effective_from/effective_to` and an exclusion constraint. Bookings do snapshot deposit values (good), so the impact is on reporting/audit ("what rule was active on 3 May?"). Close the current row (`effective_to = now()`) and insert a new one under a lock.

## BIZ-13 — E-mail status set too early (Low)

`BookingTemplateNotification::toMail()` updates the log to `sent` while building the message. If the SMTP transport then fails, `failed()` overwrites it — but with the `sync` queue, `failed()` is not called and the row stays `sent`. Listen to `Illuminate\Notifications\Events\NotificationSent` / `NotificationFailed` instead.

## BIZ-14 — Category fallback (Low)

`ticketCategories()` uses `$categories->get('adult') ?? $experience->categories->first()`. If an experience has only a `child` (or `infant`) category active, adults are priced at the child price. Fail closed: require an `adult` category or a flagged default.

## BIZ-15 — `cancelCheckIn()` (Low)

Reads the active check-in and updates it outside a transaction; two clicks create two notes and race on `undone_at`. Wrap in `DB::transaction` with `lockForUpdate()` on the check-in.

## BIZ-16 — Reference generation (Low)

`nextBookingReference()` loops on `exists()` then inserts. The unique index protects data, but a collision under concurrency throws a raw 500. Catch `UniqueConstraintViolationException` and retry, or generate inside the insert retry loop.

## BIZ-17 — Rounding in partial cancellations (Low)

`depositForQuantity()` rounds per call. Cancelling 1 of 3 tickets three times yields 3 × round(d/3) which may not equal `d`. Allocate the remainder to the last unit (as `allocateDeposit()` already does at booking time).

## BIZ-18 — Implicit state machine (Info)

Statuses (`pending_payment`, `confirmed`, `partially_cancelled`, `cancelled`, `expired`, `payment_unresolved`) and departure statuses (`open`, `closed`) are free strings checked with `===` in services, config groups, resources and Vue. Introduce backed enums and a single transition table (see STD-02, REF-05) so illegal transitions are impossible and the front end imports the same values (Wayfinder/TS enum generation).

## BIZ-19 — Operator portal uses UTC / app timezone (Medium) 🆕

**Where:** `OperatorCheckInService::format()`; `OperatorDepartureService::list()`.

- `format()` returns `departure_at->format('Y-m-d')` / `format('H:i')` and `return_at->format('H:i')` — UTC. For Europe/Rome the operator sees 08:00 for a 09:00 (winter) or 10:00 (summer) departure.
- `list()` builds the day window with `config('app.timezone')` (`UTC`), not the boat's timezone, and formats times in UTC. A 00:30 local departure is listed under the previous day; the default date is "today" in UTC.
- `getBooking()` itself compares dates in the boat timezone correctly, so the scanner can accept a booking that the experiences list shows on another day.

**Fix:** Use the boat-local accessors from REF-12 (`localDepartureAt()`) in both services; build `list()` bounds per boat timezone (or per provider default). Add tests with a 00:30 Europe/Rome departure (QA-05).

## BIZ-20 — No late-boarding window (Low, product decision) 🆕

`getBooking()` rejects check-in once `departure_at < now()`. Guests who reach the gangway a minute after the scheduled time — or a departure that leaves late — cannot be checked in from the portal, and the portal has no undo (admin only). Agree a grace window with the product owner (for example until `departure_at + 30 min`, or until `return_at`) and put it in config.
