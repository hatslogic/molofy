# MOLOFY — Full Code Review

**Date:** 2026-12-21 (re-run of the 2026-12-18 review)
**Commit reviewed:** `908383d` (branch `code-review`; 20 commits after `451a608`, incl. PR #41 booking draft, #42 admin departures, #43 site-ui-backend, and the `operator-module` merge)
**Previous run:** 2026-12-18 at `451a608` — the earlier text is in git history (`6f5108f`).
**Reviewer scope:** whole repository, with a line-by-line pass over everything changed since `451a608` (69 files, +3 519 / −447): operator portal (PIN login, QR check-in, experiences list), departure permissions, Pinia booking draft store, website booking wizard changes, seeders.

---

## 1. How to read this review

| File                                                                               | What it covers                                                                             |
| ---------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| [01-security.md](01-security.md)                                                   | Authentication, authorisation, public booking flow, operator portal, XSS, secrets, headers |
| [02-business-logic-and-data-integrity.md](02-business-logic-and-data-integrity.md) | Seat counting, holds, concurrency/locking, money handling, timezones, check-in             |
| [03-validation.md](03-validation.md)                                               | FormRequests, missing/weak rules, consistency between client and server validation         |
| [04-code-refactoring.md](04-code-refactoring.md)                                   | Duplication, dead code, extraction candidates, concrete refactor proposals                 |
| [05-coding-standards.md](05-coding-standards.md)                                   | PSR/Laravel conventions, typing, naming, PHPDoc, model conventions, enums                  |
| [06-complex-code.md](06-complex-code.md)                                           | Complexity hotspots, oversized classes/components, how to split them                       |
| [07-performance.md](07-performance.md)                                             | Queries, N+1, indexes, caching, exports, front-end bundle                                  |
| [08-qa-and-testing.md](08-qa-and-testing.md)                                       | Test coverage gaps, CI, manual QA checklist, regression test list                          |
| [09-frontend.md](09-frontend.md)                                                   | Vue/TS quality, price calculation drift, client storage, v-html, accessibility, i18n       |
| [10-architecture-devops-observability.md](10-architecture-devops-observability.md) | Module boundaries, config, scheduler/queues, deployment, logging, monitoring               |
| [11-privacy-gdpr-compliance.md](11-privacy-gdpr-compliance.md)                     | Personal data handling, consent records, retention, exports (relevant for EU guests)       |
| [12-action-plan.md](12-action-plan.md)                                             | Prioritised backlog; status of every 2026-12-18 item                                       |

Every finding has an ID (e.g. `SEC-03`) so it can be copied into tickets, and every summary table now has a **Status** column: ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Severity scale:

| Severity     | Meaning                                                                                  |
| ------------ | ---------------------------------------------------------------------------------------- |
| **Critical** | Exploitable now or causes direct money/booking loss in production. Fix before go-live.   |
| **High**     | Real security or correctness defect with a plausible trigger. Fix in the current sprint. |
| **Medium**   | Defect or risk with a narrower trigger, or one that will bite as features land.          |
| **Low**      | Hygiene, maintainability, minor UX/consistency.                                          |

## 2. Method

- Static review. PHP is still not installed on the review machine, so the Pest suite, PHPStan and Pint were **not executed**. `vue-tsc --noEmit` was run: no errors except `QrScan.vue` not finding `html5-qrcode`, because the local `node_modules` predates that dependency (it is in `package-lock.json`; CI runs `npm ci`).
- Every 2026-12-18 finding was re-checked against `908383d` (grep plus reading the relevant code), and every file changed since `451a608` was read line by line.
- Findings marked _(inferred)_ are reasoned from code, not reproduced. `.env` values were not read.

## 3. Executive summary

**What changed since 12-18.** One of the ten top fixes is done: **SEC-01** (departure permissions) is resolved properly — route middleware, an extra `Bookings Cancel` check for close-with-cancel, seeded permissions, a gated menu entry and 403 tests. SEC-10 is partly addressed by the new PIN check endpoint (throttled, session bound to credential version). Everything else from 12-18 is still open; no Critical or High item other than SEC-01 has moved.

**New since 12-18** (10 findings, none Critical or High):

1. **Operator portal** (new feature, generally well built and well tested). The PIN login signs the browser in as a shared `boat_operator` user, which reaches `auth`-only routes such as profile edit and ignores `users.is_active` (SEC-19, Medium). Operator times are in UTC and the experiences list uses the app timezone (BIZ-19, Medium). Lookup reveals other providers' bookings (SEC-20) and returns guest e-mail/phone (PRIV-12). The QR scanner now exists, so the forgeable reference-only QR (SEC-06) matters in practice.
2. **Booking draft in `localStorage`** — the previous review asked for no guest data in web storage; PR #41 now persists the whole visitor form (name, e-mail, phone, address, special requests) with no expiry (FE-08 ⬆️ Medium, PRIV-11).
3. Smaller items: departures list moved further to `POST …/filter` (REF-09 ⬆️), N+1 boat load in the month view (PERF-10), seed-only permissions as a deploy risk (OPS-12), permission vs role check (STD-14), unmaintained QR library (FE-12), and a check-in cut-off at the departure minute (BIZ-20).

**The three risk areas from 12-18 are unchanged:** account lifecycle (SEC-02), the open public booking flow (SEC-03/04/05: confirmed without payment, no rate limit, PII by reference), and seat/money consistency (BIZ-01…06, FE-01). CI still runs only on push to `master`, on SQLite.

## 4. Scorecard

| Area                         | 12-18         | 12-21         | Comment                                                                                             |
| ---------------------------- | ------------- | ------------- | --------------------------------------------------------------------------------------------------- |
| Architecture / modularity    | 🟢 Good       | 🟢 Good       | Operator portal follows controller → service → repository; operator login reuses the `web` guard.   |
| Security                     | 🔴 Needs work | 🔴 Needs work | SEC-01 fixed; SEC-02…05 open; new SEC-19/20.                                                        |
| Data integrity / concurrency | 🟠 Fair       | 🟠 Fair       | No change to seat logic, lock order or money types; check-in has a lock and a partial unique index. |
| Validation                   | 🟠 Fair       | 🟠 Fair       | Unchanged; one more inline `validate()`.                                                            |
| Coding standards             | 🟢 Good       | 🟢 Good       | New code is typed and documented; still no enums, `$guarded = []` on 40 models.                     |
| Complexity                   | 🟠 Fair       | 🟠 Fair       | Big website pages grew (Confirmation 950, VisitorInformation 810 lines).                            |
| Performance                  | 🟢 Good       | 🟢 Good       | One new N+1 (PERF-10).                                                                              |
| Tests / QA                   | 🟠 Fair       | 🟠 Fair       | ≈290 tests; good authz tests for departures and operator portal; CI trigger and SQLite unchanged.   |
| Front end                    | 🟢/🟠         | 🟠 Fair       | Guest PII now persisted in `localStorage`; price logic still client-side.                           |
| DevOps / observability       | 🟠 Fair       | 🟠 Fair       | No scheduler, headers or CI change.                                                                 |

## 5. Top 10 fixes now (in order)

| #   | ID             | Fix                                                                                                                      | Effort            |
| --- | -------------- | ------------------------------------------------------------------------------------------------------------------------ | ----------------- |
| 1   | SEC-02, SEC-19 | Block login for `is_active = false` (password, passkey **and** PIN); keep the operator portal off the `web` user session | S–M               |
| 2   | SEC-03         | Do not set `confirmed` without a successful payment; feature-flag public confirmation until payments exist               | M (with payments) |
| 3   | SEC-04         | Rate-limit public booking POSTs (`start`, `draft`, `visitor-information`, `summary`) and cap holds per IP                | S                 |
| 4   | SEC-05         | Gate the confirmation page with the booking's secure token, not the reference alone                                      | S                 |
| 5   | FE-08, PRIV-11 | Stop persisting the visitor form in `localStorage`; keep only boat/date/guests                                           | S                 |
| 6   | BIZ-01         | One source of truth for seat-taking statuses and seat counting                                                           | S                 |
| 7   | BIZ-02, BIZ-03 | Lock bookings in departure close; same departure-selection rule in calendar, `start` and booking                         | M                 |
| 8   | BIZ-06, BIZ-19 | Boat-local time accessors used in move dialog, e-mails, list filters and the operator portal                             | M                 |
| 9   | SEC-06         | Signed, server-issued ticket QR now that the scanner is live; revoke on cancel                                           | M                 |
| 10  | QA-01, QA-02   | CI on pull requests against PostgreSQL; branch protection                                                                | S–M               |

Effort: **S** ≤ ½ day, **M** 1–3 days, **L** > 3 days.
