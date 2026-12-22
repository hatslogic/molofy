# 12 — Action Plan

> **Re-review 2026-12-21** at `908383d`. Done items are struck through; new items are marked 🆕. The status of every 2026-12-18 finding is in the table at the end.

Effort: **S** ≤ ½ day · **M** 1–3 days · **L** > 3 days. Owner is a suggestion (BE = backend, FE = frontend, PO = product owner, OPS = devops).

## Phase 0 — Before any public go-live (this sprint)

| #   | ID(s)                        | Task                                                                                                                                       | Effort | Owner    | Status 12-21 |
| --- | ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ | ------ | -------- | ------------ |
| 1   | SEC-01, QA-03                | ~~Departure permissions, `Bookings Cancel` for close-with-cancel, 403 tests~~ — remaining: dataset 403 test over all admin routes          | S      | BE       | ✅ / 🟡      |
| 2   | SEC-02, BIZ-11               | Enforce `is_active` at login (password, passkey, PIN) + middleware, kill sessions on deactivation; deactivate instead of hard delete       | S–M    | BE       | 🔴           |
| 2a  | SEC-19 🆕                    | Operator portal: no `Auth::login()` of a shared user (own guard or portal-only session); until then block `settings/*` for `boat_operator` | S–M    | BE       | 🆕           |
| 3   | SEC-03, ARC-03               | Feature-flag or disable public `booking.store` confirmation until payments exist; payments design spike                                    | S + M  | BE, PO   | 🔴           |
| 4   | SEC-04                       | Named rate limiter on public booking POSTs (incl. `start`); cap holds per IP/session                                                       | S      | BE       | 🔴           |
| 5   | SEC-05, PRIV-04              | Token-gated confirmation page                                                                                                              | S      | BE       | 🔴           |
| 5a  | FE-08, PRIV-11 🆕            | Booking draft store: persist only boat/date/guests (`pick`), never the visitor form                                                        | S      | FE       | 🆕           |
| 6   | QA-01, QA-02, OPS-01, OPS-02 | CI on pull requests, PostgreSQL service, branch protection                                                                                 | S      | OPS      | 🔴           |
| 6a  | OPS-12 🆕                    | Permissions/roles via migration or a mandatory deploy seeding step                                                                         | S      | BE + OPS | 🆕           |
| 7   | BIZ-01, REF-01               | Single seat-inventory calculator using `seat_taking` statuses                                                                              | S      | BE       | 🔴           |
| 8   | BIZ-02                       | Lock bookings in departure close; one cancellation engine (REF-02)                                                                         | M      | BE       | 🔴           |
| 9   | BIZ-03, FE-04                | Guest picks departure time; calendar, `start` pre-check and booking use the same departure                                                 | M      | BE + FE  | 🔴           |
| 10  | FE-01, BIZ-05, PRIV-10       | Server-computed quote shown on Create/Summary; remove client price maths                                                                   | M      | BE + FE  | 🔴           |
| 11  | VAL-05, PRIV-01              | Required Terms acceptance stored with document version                                                                                     | S      | BE + FE  | 🔴           |
| 12  | SEC-07                       | `textContent` in flash toast                                                                                                               | S      | FE       | 🔴           |

## Phase 1 — Next sprint

| #   | ID(s)                            | Task                                                                                                                       | Effort | Owner    | Status 12-21 |
| --- | -------------------------------- | -------------------------------------------------------------------------------------------------------------------------- | ------ | -------- | ------------ |
| 13  | BIZ-04                           | Lock order convention + `attempts: 3` on seat transactions                                                                 | S      | BE       | 🔴           |
| 14  | BIZ-06, BIZ-19 🆕, REF-12, QA-05 | Boat-local time accessors; fix move dialog, e-mail placeholders, list date filters **and operator portal**; boundary tests | M      | BE       | 🔴           |
| 15  | BIZ-07, OPS-03, PRIV-03          | Scheduler: expire holds/bookings, purge abandoned PII, prune logs                                                          | M      | BE + OPS | 🔴           |
| 16  | BIZ-09, BIZ-10, REF-10           | Domain events + queued listeners; confirmation/operator/cancellation mails after commit                                    | M      | BE       | 🔴           |
| 17  | BIZ-08                           | Decide and implement or remove `online_seat_limit`                                                                         | S      | PO + BE  | 🔴           |
| 18  | SEC-06                           | Signed ticket QR (server-side), revoke on cancel — scanner is live now                                                     | M      | BE + FE  | 🔴           |
| 18a | SEC-20 🆕, PRIV-12 🆕            | Scope operator lookup by provider first; throttle lookup/check-in; drop guest e-mail/phone from response                   | S      | BE       | 🆕           |
| 18b | BIZ-20 🆕                        | Agree and configure a late-boarding grace window                                                                           | S      | PO + BE  | 🆕           |
| 19  | SEC-08, VAL-04                   | Escape Markdown in mail placeholders; tighten visitor field rules; split postcode/city; ISO country codes                  | S–M    | BE + FE  | 🔴           |
| 20  | SEC-09, OPS-06                   | Security headers + trusted proxies + HTTPS forcing                                                                         | S      | BE + OPS | 🔴           |
| 21  | VAL-01..03                       | List FormRequests for users/providers/bookings; escape LIKE                                                                | S      | BE       | 🔴           |
| 22  | PRIV-02                          | Decide on allergies/health data; encrypt + restrict or drop                                                                | S + M  | PO + BE  | 🔴           |
| 23  | SEC-10                           | Hash provider PIN, show once; per-link lockout + alert; higher-entropy scan link                                           | S      | BE       | 🟡           |
| 24  | SEC-11, PRIV-05, OBS-02          | `Bookings Export` permission; audit log for exports, booking mutations and check-ins                                       | M      | BE       | 🔴           |

## Phase 2 — Hardening & maintainability

| #   | ID(s)                                  | Task                                                                                                               | Effort          | Owner    | Status 12-21 |
| --- | -------------------------------------- | ------------------------------------------------------------------------------------------------------------------ | --------------- | -------- | ------------ |
| 25  | REF-03                                 | `Money` value object / `brick/money` + cast                                                                        | M               | BE       | 🔴           |
| 26  | REF-04, STD-02, STD-09, STD-14 🆕      | Enums for statuses, sources, permissions; TS export; enforce `Operator Portal Access` server-side                  | M               | BE + FE  | 🔴           |
| 27  | REF-05, STD-01                         | Clean `CommonFilterRepository`; remove PHPStan excludes; plan level 8                                              | S               | BE       | 🔴           |
| 28  | REF-06, REF-07, REF-08                 | Split `WebsiteBookingService`, thin website controller, shared draft request/DTO                                   | M               | BE       | 🔴           |
| 29  | REF-09, FE-10                          | List pages on GET with query string — now including departures index and departure bookings                        | M               | FE + BE  | ⬆️           |
| 30  | ARC-01, ARC-02                         | Policies; architecture tests for module dependencies                                                               | M               | BE       | 🔴           |
| 31  | STD-03, STD-04, STD-05                 | `$fillable`, `Model::shouldBeStrict()`, `strict_types`, `final`, `readonly`                                        | M (incremental) | BE       | 🔴           |
| 32  | FE-02, FE-05                           | `Intl` formatting by locale; translate fallbacks                                                                   | S               | FE       | 🔴           |
| 33  | QA-04, QA-06, QA-07                    | Concurrency tests on PostgreSQL; Browser E2E for wizard in CI; Vitest for utilities and `bookingDraft` store       | M               | BE + FE  | 🔴           |
| 34  | OPS-04, OPS-05, OPS-07, OBS-01, OBS-03 | Queue supervision, Dependabot composer/npm + audits, prod env template & runbook, error tracking, inventory alerts | M               | OPS      | 🔴           |
| 35  | PERF-01..04, PERF-10 🆕                | Availability cache, trigram indexes, Redis, deferred stats; eager-load boat in month view                          | M               | BE + OPS | 🔴           |
| 36  | REF-13, STD-12                         | Remove dead/starter-kit code (incl. `booking.checkout` stub and `generateBookingReference`) and temp docs          | S               | BE       | 🔴           |
| 37  | FE-12 🆕                               | Wrap `html5-qrcode` in a composable; test on operators' phones; plan replacement                                   | S               | FE       | 🆕           |

---

## Status of the 2026-12-18 review

| Area                                        | Resolved | Partly | Worse                | Still open                              | New in 12-21     |
| ------------------------------------------- | -------- | ------ | -------------------- | --------------------------------------- | ---------------- |
| Security (SEC-01…18)                        | SEC-01   | SEC-10 | —                    | SEC-02…09, 11…18                        | SEC-19, SEC-20   |
| Business logic (BIZ-01…18)                  | —        | —      | —                    | all 18 (BIZ-03 now also hits `start()`) | BIZ-19, BIZ-20   |
| Validation (VAL-01…13)                      | —        | —      | —                    | all 13                                  | —                |
| Refactoring (REF-01…14)                     | —        | —      | REF-09               | the other 13                            | —                |
| Standards (STD-01…13)                       | —        | —      | —                    | all 13                                  | STD-14           |
| Performance (PERF-01…09)                    | —        | —      | —                    | all 9                                   | PERF-10          |
| QA (QA-01…08)                               | —        | QA-03  | —                    | the other 7                             | T-18…T-24        |
| Front end (FE-01…11)                        | —        | —      | FE-08 (Low → Medium) | the other 10                            | FE-12            |
| DevOps/observability (OPS-01…11, OBS-01…06) | —        | —      | —                    | all 17                                  | OPS-12           |
| Privacy (PRIV-01…10)                        | —        | —      | —                    | all 10                                  | PRIV-11, PRIV-12 |

Per-finding detail is in the Status column of each file.

### Earlier history

#### Status of the 2026-12-10 review (as recorded on 2026-12-18)

| 2026-12-10 item                                                      | Status on 2026-12-18                                                                             | Now tracked as |
| -------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ | -------------- |
| User deletion fails for users with history (`restrictOnDelete`)      | **Open** — more FKs added since (notes, moves, cancellations, refunds, check-ins)                | BIZ-11         |
| Deposit settings overwrite history                                   | **Open**                                                                                         | BIZ-12         |
| Race on first deposit save (exclusion constraint → 500)              | **Open** _(not re-verified)_                                                                     | BIZ-12         |
| E-mail sent inside transaction before commit (`UserService::create`) | **Open**                                                                                         | REF-10         |
| Pgsql-only guards untested (CI on SQLite)                            | **Open**                                                                                         | QA-02          |
| CI only on push to `master`                                          | **Open**                                                                                         | QA-01          |
| `CommonFilterRepository` raw SQL by concatenation                    | **Open**; also found unused/undefined code                                                       | REF-05, VAL-03 |
| S1 — no payment webhook/signature                                    | **Open**, and bookings now confirm without payment                                               | SEC-03, ARC-03 |
| S2 — toast `innerHTML`                                               | **Open**                                                                                         | SEC-07         |
| S3 — locale cookie `secure=false`                                    | **Open**                                                                                         | SEC-13         |
| S4 — seeder default password guarded by `isLocal()`                  | Acceptable as is                                                                                 | —              |
| S5 — full User model shared to front end                             | **Open**                                                                                         | SEC-12         |
| Dead `Core/Http/Kernel.php`                                          | **Open**                                                                                         | SEC-18, REF-13 |
| Public boat list hard-coded vs DB (two sources of truth)             | **Resolved** — website now reads boats/experiences from the database via `WebsiteCatalogService` | —              |
| "No code writes to booking/payment tables"                           | **Resolved** for bookings (website wizard, admin actions); payments still schema-only            | —              |

## Suggested ticket template

```
Title: [SEC-05] Gate booking confirmation page with secure token
Severity: Medium-High
Context: review/01-security.md#sec-05
Acceptance criteria:
- /booking/confirmation requires a valid token; wrong/missing token → 404
- Route throttled (30/min/IP)
- Regression test T-04 added and green on PostgreSQL CI
```
