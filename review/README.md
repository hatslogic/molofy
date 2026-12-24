# MOLOFY — Full Code Review

**Date:** 2026-12-18
**Commit reviewed:** `451a608` (Merge PR #40 `site-ui-backend`)
**Reviewer scope:** whole repository — `app/Modules/*` (≈13.9k lines PHP), `resources/js` (≈19.3k lines Vue/TS, excluding generated Wayfinder files), routes, config, migrations, tests, CI.

---

## 1. How to read this review

| File                                                                               | What it covers                                                                             |
| ---------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| [01-security.md](01-security.md)                                                   | Authentication, authorisation, public booking flow, XSS, secrets, headers, rate limiting   |
| [02-business-logic-and-data-integrity.md](02-business-logic-and-data-integrity.md) | Seat counting, holds, concurrency/locking, money handling, timezones, state machine        |
| [03-validation.md](03-validation.md)                                               | FormRequests, missing/weak rules, consistency between client and server validation         |
| [04-code-refactoring.md](04-code-refactoring.md)                                   | Duplication, dead code, extraction candidates, concrete refactor proposals                 |
| [05-coding-standards.md](05-coding-standards.md)                                   | PSR/Laravel conventions, typing, naming, PHPDoc, model conventions, enums                  |
| [06-complex-code.md](06-complex-code.md)                                           | Complexity hotspots, oversized classes/components, how to split them                       |
| [07-performance.md](07-performance.md)                                             | Queries, N+1, indexes, caching, exports, front-end bundle                                  |
| [08-qa-and-testing.md](08-qa-and-testing.md)                                       | Test coverage gaps, CI, manual QA checklist, regression test list                          |
| [09-frontend.md](09-frontend.md)                                                   | Vue/TS quality, price calculation drift, v-html, accessibility, i18n                       |
| [10-architecture-devops-observability.md](10-architecture-devops-observability.md) | Module boundaries, config, scheduler/queues, deployment, logging, monitoring               |
| [11-privacy-gdpr-compliance.md](11-privacy-gdpr-compliance.md)                     | Personal data handling, consent records, retention, exports (relevant for EU guests)       |
| [12-action-plan.md](12-action-plan.md)                                             | Prioritised backlog with IDs, effort and owner suggestion; status of the 2026-12-10 review |

Every finding has an ID (e.g. `SEC-03`) so it can be copied into tickets. Severity scale:

| Severity     | Meaning                                                                                  |
| ------------ | ---------------------------------------------------------------------------------------- |
| **Critical** | Exploitable now or causes direct money/booking loss in production. Fix before go-live.   |
| **High**     | Real security or correctness defect with a plausible trigger. Fix in the current sprint. |
| **Medium**   | Defect or risk with a narrower trigger, or one that will bite as features land.          |
| **Low**      | Hygiene, maintainability, minor UX/consistency.                                          |

## 2. Method

- Static review only. PHP is not installed on the review machine, so the Pest suite, PHPStan and Pint were **not executed**. Findings marked _(inferred)_ are reasoned from code, not reproduced.
- Read line by line: all routes, middleware, controllers, FormRequests, services and repositories in the Booking, Experience, Website, User, Provider, Setting, Auth and Core modules; booking-related migrations; CI workflow; `phpunit.xml`; `phpstan.neon`; the website booking pages and price utilities.
- Searched (not read line by line): remaining Vue components, models, seeders, factories, tests.
- `.env` values were not read.

## 3. Executive summary

The codebase is in good shape for its age: a clear modular monolith, typed PHP at PHPStan level 7, thin controllers, services with row locks around seat changes, idempotency keys on cancellations/refunds, translated UI, and a CI pipeline with a 90% coverage gate. The team clearly cares about conventions.

The risks are concentrated in **three areas**:

1. **Authorisation and account lifecycle.** The Departures module has no permission middleware (any logged-in user can close departures and cancel/refund bookings), and `is_active = false` users can still log in. (SEC-01, SEC-02)
2. **The public booking flow is open-ended.** A booking becomes `confirmed` without any payment, there is no rate limiting on the public POST endpoints, and the confirmation page reveals the guest's full name, e-mail, phone and address to anyone with the 6-character booking reference. (SEC-03, SEC-04, SEC-05)
3. **Seat and money consistency.** Seat availability is computed in two places with different status lists (overbooking risk), public calendar and booking pick different departures on the same day, money is handled as floats in some services and cents in others, and the client-side price on the Summary page is computed from rounded prices so it can differ from what the server stores. (BIZ-01 … BIZ-06, FE-01)

Several items from the 2026-12-10 review are still open — notably the user-deletion FK bug, the `innerHTML` toast sink and CI not running on pull requests. See [12-action-plan.md](12-action-plan.md#status-of-the-2026-12-10-review).

## 4. Scorecard

| Area                         | Rating                   | Comment                                                                                                                      |
| ---------------------------- | ------------------------ | ---------------------------------------------------------------------------------------------------------------------------- |
| Architecture / modularity    | 🟢 Good                  | Clear modules, services/repositories, thin controllers. Some cross-module coupling.                                          |
| Security                     | 🔴 Needs work            | Two High authz gaps, open public booking endpoints, PII exposure.                                                            |
| Data integrity / concurrency | 🟠 Fair                  | Locks exist, but inconsistent seat logic, lock order and money types.                                                        |
| Validation                   | 🟠 Fair                  | FormRequests everywhere, but list filters/sort/search not validated and some rules too loose.                                |
| Coding standards             | 🟢 Good                  | Typed, documented, Pint + Larastan. String-typed statuses instead of enums; `$guarded = []` on 40 models.                    |
| Complexity                   | 🟠 Fair                  | Three services >400 lines, several Vue pages >500 lines.                                                                     |
| Performance                  | 🟢 Good for current size | A few unbounded queries (export, availability window).                                                                       |
| Tests / QA                   | 🟠 Fair                  | 271 tests and coverage gate, but SQLite hides locking/pgsql behaviour; no tests for authz negatives, timezones, concurrency. |
| Front end                    | 🟢/🟠                    | Clean TS, strict mode. Price logic duplicated and lossy; a few `v-html` sinks.                                               |
| DevOps / observability       | 🟠 Fair                  | No scheduler, no security headers, CI only on push to `master`.                                                              |

## 5. Top 10 fixes (in order)

| #   | ID             | Fix                                                                                                          | Effort            |
| --- | -------------- | ------------------------------------------------------------------------------------------------------------ | ----------------- |
| 1   | SEC-01         | Add `permission:` middleware to all Departure routes (new `Departures View/Edit` permissions).               | S                 |
| 2   | SEC-02         | Block login and kill sessions for `is_active = false` users.                                                 | S                 |
| 3   | SEC-03         | Do not set `confirmed` without a successful payment; keep `pending_payment` until the webhook confirms.      | M (with payments) |
| 4   | SEC-04         | Rate-limit public booking POSTs and cap active holds per session/IP.                                         | S                 |
| 5   | SEC-05         | Gate the confirmation page with the booking's secure token (or the wizard session), not the reference alone. | S                 |
| 6   | BIZ-01         | One source of truth for "seat-taking statuses" and seat counting (`config('booking.groups.seat_taking')`).   | S                 |
| 7   | BIZ-02         | Use the same departure-selection rule in the public calendar and in booking.                                 | S                 |
| 8   | BIZ-04         | Consistent lock order (departure → booking) in every transaction.                                            | S                 |
| 9   | BIZ-05 / FE-01 | Integer cents (or a Money value object) end to end; Summary page should show server-computed totals.         | M                 |
| 10  | QA-01          | Run CI on pull requests against PostgreSQL; add authz-negative and concurrency tests.                        | M                 |

Effort: **S** ≤ ½ day, **M** 1–3 days, **L** > 3 days.
