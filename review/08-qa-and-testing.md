# 08 — QA & Testing

## 1. Current state

| Item                             | Status                                                                                                                                   |
| -------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Framework                        | Pest 5 (+ Laravel plugin, Browser plugin with Playwright)                                                                                |
| Tests                            | ≈271 test cases; Feature-heavy (Bookings 1 046 lines, Providers 743, Departures 637, Users 449, Website booking 386, Website routes 394) |
| Coverage gate                    | `--min=90` on Unit+Feature                                                                                                               |
| Static checks in `composer test` | Pint, PHPStan L7, vite-plus check, Wayfinder generate, `vue-tsc`                                                                         |
| CI trigger                       | `push` to `master` **only**                                                                                                              |
| Test database                    | SQLite `:memory:` (production is PostgreSQL 18)                                                                                          |
| Browser suite                    | 3 files (auth, settings, welcome); not run in CI                                                                                         |
| Front-end unit tests             | None                                                                                                                                     |

Strengths: realistic feature tests that drive HTTP + Inertia assertions, factories for every model, tests for overbooking and "seats taken before confirmation", schema/relationship tests, deposit-setting service tests.

## 2. Structural gaps

### QA-01 — CI does not protect `master` (High)

`on: push: branches: [master]` means PRs merge untested; failures are discovered after merge. Add:

```yaml
on:
    pull_request:
    push:
        branches: [master]
```

and make the workflow a **required status check** with branch protection.

### QA-02 — SQLite hides production behaviour (High)

- `lockForUpdate()` is a no-op on SQLite → none of the locking/concurrency code is exercised.
- PostgreSQL-only constraints (deposit `EXCLUDE`, departures `CHECK`) are created only when driver is `pgsql` → never tested.
- `||` concatenation, boolean casting (VAL-01), `timestampTz` behaviour differ.

**Fix:** add a `services: postgres:18` container in CI and run Feature tests against it (`DB_CONNECTION=pgsql`). Keep SQLite locally if speed matters, but CI must use PostgreSQL.

### QA-03 — No authorisation-negative tests (High)

Tests act as users created by `User::factory()` with no permissions and still succeed on departure routes — the suite passes _because_ SEC-01 exists. Add a dataset-driven test that iterates over every admin route and asserts 403 for a user without the route's permission, and 302→login for guests.

### QA-04 — No concurrency tests (Medium)

Seat holds, confirm, move, close and cancel all depend on row locks. With PostgreSQL in CI, add tests that open two DB connections (or use `pcntl_fork`/parallel processes) to simulate: two guests confirming the last seat; close-departure vs cancel-booking (BIZ-02); confirm vs move (BIZ-04).

### QA-05 — No timezone tests at day boundaries (Medium)

Add fixtures with departures at 00:30 and 23:30 Europe/Rome and assert: calendar day, booking list date filter, move dialog time, e-mail placeholders (BIZ-06).

### QA-06 — Browser/E2E for the public wizard (Medium)

Pest Browser tests exist but only for auth/settings/welcome. The revenue path (choose boat → date → guests → visitor → summary → confirm) has no E2E test. Add one happy path and one "seat taken meanwhile" path, run in CI (separate job, on PR).

### QA-07 — Front-end logic untested (Low)

`website/utils/bookingPrice.ts` (pricing/deposit maths), `composables/bookings/useBookingFilters.ts`, `qrcode.ts` have no unit tests. Add Vitest (comes with the Vite toolchain) for pure utilities; FE-01 bugs would have been caught.

### QA-08 — Coverage % vs coverage of risk (Info)

90 % line coverage is met while the highest-risk branches (authz, concurrency, timezones, money rounding) are untested. Track a **risk-based test list** (below) alongside the percentage.

## 3. Regression tests to add (ticket-ready)

| #    | Test                                                                                                | Covers          |
| ---- | --------------------------------------------------------------------------------------------------- | --------------- |
| T-01 | User without `Departures Edit` gets 403 on seat-limit/close/reopen                                  | SEC-01          |
| T-02 | Inactive user cannot log in (password and passkey); active session is logged out after deactivation | SEC-02          |
| T-03 | `POST booking/draft` is throttled after N requests per IP                                           | SEC-04          |
| T-04 | Confirmation page returns 404 with correct reference but no/wrong token                             | SEC-05          |
| T-05 | Toast message containing `<img onerror>` renders as text (Vitest/DOM)                               | SEC-07          |
| T-06 | Guest name `[x](http://evil)` does not render a link in operator mail                               | SEC-08          |
| T-07 | `payment_unresolved` booking reduces public remaining seats                                         | BIZ-01          |
| T-08 | Closing a departure after a booking was cancelled creates no second cancellation/refund             | BIZ-02          |
| T-09 | Two departures on one day: calendar and booking target the same departure                           | BIZ-03          |
| T-10 | Move dialog and e-mail show boat-local times                                                        | BIZ-06          |
| T-11 | Expired holds are released and bookings marked `expired` by the scheduled job                       | BIZ-07          |
| T-12 | Website confirmation dispatches guest and operator notifications after commit                       | BIZ-09          |
| T-13 | Deleting/deactivating an admin with notes/cancellations does not 500                                | BIZ-11          |
| T-14 | Price €49.50 × 3 adults: Summary total equals stored `total_amount`                                 | FE-01, BIZ-05   |
| T-15 | `status=abc` on users filter returns 422, not 500 (on pgsql)                                        | VAL-01          |
| T-16 | Booking requires explicit terms acceptance; consent row stored with document version                | VAL-05, PRIV-01 |
| T-17 | Partial cancel 1+1+1 of 3 tickets: total cancelled deposit equals original deposit                  | BIZ-17          |

## 4. Manual QA checklist (per release)

### Public website

- [ ] Each boat page loads in DE / EN / IT; prices, dates and times show in boat-local time and the active locale's format.
- [ ] Booking wizard: choose boat → date → adults/children → visitor → summary → confirm. Totals on every step equal the confirmation page.
- [ ] Back/forward browser buttons in the wizard keep the draft; refreshing the summary page does not duplicate the booking.
- [ ] Open the wizard in two browsers for the last seat — second gets a clear "fully booked" message.
- [ ] Children-not-allowed experience rejects children with a friendly message.
- [ ] Validation messages show for every field, in the active language, and focus moves to the first error.
- [ ] Confirmation page/boarding pass prints correctly (A4 + mobile), QR scans.
- [ ] Terms/privacy links open the current documents.
- [ ] Locale switch keeps the current page.
- [ ] Mobile (iOS Safari, Android Chrome), desktop (Chrome, Firefox, Safari, Edge).

### Admin

- [ ] Login, 2FA, passkey, password reset e-mail, logout.
- [ ] Deactivated user cannot log in.
- [ ] Bookings list: every filter, sort, pagination, search by reference/name/e-mail; CSV export opens in Excel with umlauts (UTF-8 BOM) and no formula execution.
- [ ] Booking detail: edit contact, add note, move (times correct), resend first/second confirmation, resend operator mail, partial cancel, full cancel, undo check-in.
- [ ] Departures: calendar and list views, seat-limit change (can't go below sold + held, can't exceed capacity), close with/without cancelling bookings, reopen.
- [ ] Providers: list/table view, boat online seat limit, experience times, regenerate scan link + PIN (e-mail received).
- [ ] Settings: deposit (global/boat/experience), cancellation hours, booking lock.
- [ ] Users: create (reset mail), edit, deactivate, delete.

### E-mails

- [ ] Each template in DE/EN/IT renders placeholders, correct local times, sender name/address, no broken links; check in Gmail, Outlook, Apple Mail.

### Non-functional

- [ ] Lighthouse ≥ 90 performance/accessibility on home and boat detail (mobile).
- [ ] Keyboard-only navigation through the booking wizard; screen-reader labels on calendar days and counters.
- [ ] Security headers present (SEC-09); cookies `Secure`/`HttpOnly`/`SameSite` in production.
- [ ] `APP_DEBUG=false` on staging/production; error pages do not leak stack traces.

## 5. Test data & environments

- Keep `DemoProviderBoatSeeder`/`DemoBookingSeeder` local-only (they are), and add a **staging seeder** with anonymised realistic volume (e.g. 2 seasons × 5 boats × 2 departures/day × 80 % load) for performance and UAT.
- Use Mailpit in local/staging (Sail ships it) instead of `MAIL_MAILER=log`, so QA can review e-mails.
- Document a UAT sign-off checklist with the client for each module (booking, cancellation rules, deposit rules, provider scan).
