# 12 — Action Plan

Effort: **S** ≤ ½ day · **M** 1–3 days · **L** > 3 days. Owner is a suggestion (BE = backend, FE = frontend, PO = product owner, OPS = devops).

## Phase 0 — Before any public go-live (this sprint)

| #   | ID(s)                        | Task                                                                                                                             | Effort | Owner   |
| --- | ---------------------------- | -------------------------------------------------------------------------------------------------------------------------------- | ------ | ------- |
| 1   | SEC-01, QA-03                | Departure permissions (`Departures View/Edit`), require `Bookings Cancel` for close-with-cancel; 403 tests for every admin route | S      | BE      |
| 2   | SEC-02, BIZ-11               | Enforce `is_active` at login + middleware, kill sessions on deactivation; replace hard delete with deactivation/soft delete      | S–M    | BE      |
| 3   | SEC-03, ARC-03               | Feature-flag or disable public `booking.store` confirmation until payments exist; write the payments design spike                | S + M  | BE, PO  |
| 4   | SEC-04                       | Named rate limiter on public booking POSTs; cap holds per IP/session                                                             | S      | BE      |
| 5   | SEC-05, PRIV-04              | Token-gated confirmation page                                                                                                    | S      | BE      |
| 6   | QA-01, QA-02, OPS-01, OPS-02 | CI on pull requests, PostgreSQL service, branch protection                                                                       | S      | OPS     |
| 7   | BIZ-01, REF-01               | Single seat-inventory calculator using `seat_taking` statuses                                                                    | S      | BE      |
| 8   | BIZ-02                       | Lock bookings in departure close; one cancellation engine (REF-02)                                                               | M      | BE      |
| 9   | BIZ-03, FE-04                | Guest picks departure time; calendar and booking use the same departure                                                          | M      | BE + FE |
| 10  | FE-01, BIZ-05, PRIV-10       | Server-computed quote shown on Create/Summary; remove client price maths                                                         | M      | BE + FE |
| 11  | VAL-05, PRIV-01              | Required Terms acceptance stored with document version                                                                           | S      | BE + FE |
| 12  | SEC-07                       | `textContent` in flash toast                                                                                                     | S      | FE      |

## Phase 1 — Next sprint

| #   | ID(s)                   | Task                                                                                                      | Effort | Owner    |
| --- | ----------------------- | --------------------------------------------------------------------------------------------------------- | ------ | -------- |
| 13  | BIZ-04                  | Lock order convention + `attempts: 3` on seat transactions                                                | S      | BE       |
| 14  | BIZ-06, REF-12, QA-05   | Boat-local time accessors; fix move dialog, e-mail placeholders, list date filters; boundary tests        | M      | BE       |
| 15  | BIZ-07, OPS-03, PRIV-03 | Scheduler: expire holds/bookings, purge abandoned PII, prune logs                                         | M      | BE + OPS |
| 16  | BIZ-09, BIZ-10, REF-10  | Domain events + queued listeners; confirmation/operator/cancellation mails after commit                   | M      | BE       |
| 17  | BIZ-08                  | Decide and implement or remove `online_seat_limit`                                                        | S      | PO + BE  |
| 18  | SEC-06                  | Signed ticket QR (server-side), revoke on cancel                                                          | M      | BE + FE  |
| 19  | SEC-08, VAL-04          | Escape Markdown in mail placeholders; tighten visitor field rules; split postcode/city; ISO country codes | S–M    | BE + FE  |
| 20  | SEC-09, OPS-06          | Security headers + trusted proxies + HTTPS forcing                                                        | S      | BE + OPS |
| 21  | VAL-01..03              | List FormRequests for users/providers/bookings; escape LIKE                                               | S      | BE       |
| 22  | PRIV-02                 | Decide on allergies/health data; encrypt + restrict or drop                                               | S + M  | PO + BE  |
| 23  | SEC-10                  | Hash provider PIN, show once; higher-entropy scan link                                                    | S      | BE       |
| 24  | SEC-11, PRIV-05, OBS-02 | `Bookings Export` permission; audit log for exports and booking mutations                                 | M      | BE       |

## Phase 2 — Hardening & maintainability

| #   | ID(s)                                  | Task                                                                                                               | Effort          | Owner    |
| --- | -------------------------------------- | ------------------------------------------------------------------------------------------------------------------ | --------------- | -------- |
| 25  | REF-03                                 | `Money` value object / `brick/money` + cast                                                                        | M               | BE       |
| 26  | REF-04, STD-02, STD-09                 | Enums for statuses, sources, permissions; TS export                                                                | M               | BE + FE  |
| 27  | REF-05, STD-01                         | Clean `CommonFilterRepository`; remove PHPStan excludes; plan level 8                                              | S               | BE       |
| 28  | REF-06, REF-07, REF-08                 | Split `WebsiteBookingService`, thin website controller, shared draft request/DTO                                   | M               | BE       |
| 29  | REF-09, FE-10                          | List pages on GET with query string                                                                                | M               | FE + BE  |
| 30  | ARC-01, ARC-02                         | Policies; architecture tests for module dependencies                                                               | M               | BE       |
| 31  | STD-03, STD-04, STD-05                 | `$fillable`, `Model::shouldBeStrict()`, `strict_types`, `final`, `readonly`                                        | M (incremental) | BE       |
| 32  | FE-02, FE-05                           | `Intl` formatting by locale; translate fallbacks                                                                   | S               | FE       |
| 33  | QA-04, QA-06, QA-07                    | Concurrency tests on PostgreSQL; Browser E2E for wizard in CI; Vitest for utilities                                | M               | BE + FE  |
| 34  | OPS-04, OPS-05, OPS-07, OBS-01, OBS-03 | Queue supervision, Dependabot composer/npm + audits, prod env template & runbook, error tracking, inventory alerts | M               | OPS      |
| 35  | PERF-01..04                            | Availability cache, trigram indexes, Redis, deferred stats                                                         | M               | BE + OPS |
| 36  | REF-13, STD-12                         | Remove dead/starter-kit code and temp docs                                                                         | S               | BE       |

---

## Status of the 2026-12-10 review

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
