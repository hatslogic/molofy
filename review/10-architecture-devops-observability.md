# 10 — Architecture, DevOps & Observability

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

## 1. Architecture overview

```
app/Modules/
├── Core        base controller, middleware (locale, appearance, Inertia share), filters, activity-log trait, exports
├── Auth        User, Role, Fortify (login, 2FA, passkeys, reset), profile/security settings
├── User        admin user CRUD
├── Provider    operators, provider users, addresses, scan access (link + PIN), boat edits
├── Boat        boats, types, images, amenities
├── Experience  experiences, categories/prices, seasons, departures (+ availability & closure services)
├── Booking     bookings, items, holds, consents, contacts, notes, moves, tickets, check-ins, cancellations, e-mails; website booking service
├── Payments    payments, refunds, webhook events (schema only; no gateway yet)
├── Setting     deposit, cancellation, booking-lock, platform settings
└── Website     public pages, catalog, booking wizard controller, gallery
```

Strengths: one folder per bounded context with its own routes, migrations, factories, services, requests and resources; thin controllers; services own transactions; schema already models the future (tickets, webhooks, refunds, legal documents).

### ARC-01 — Cross-module coupling (Medium)

Modules reach into each other's models freely:

- `Experience\DepartureClosureService` creates `Booking` cancellations and `Payments` refunds.
- `Experience\DepartureAvailabilityService` queries `Booking` items/holds/check-ins and `Payments` refunds.
- `Booking\WebsiteBookingService` lives in **Booking** but is the Website wizard's engine and depends on `Setting` and `Experience`.
- `Auth\Models\User` declares relations to 10 models in 5 modules.

This is acceptable for a modular monolith, but make dependencies one-directional: **Website → Booking → Experience → Boat/Provider**, **Payments ↔ Booking via events**. Concretely: move seat inventory to Booking (it is booking data), have Experience ask Booking through an interface, and let Booking react to `DepartureClosed` via a listener (REF-10). Consider `deptrac` or `pest-plugin-arch` rules:

```php
arch('experience does not touch payments')
    ->expect('App\Modules\Experience')->not->toUse('App\Modules\Payments');
```

### ARC-02 — Policies instead of only route middleware (Medium)

All authorisation is route-level permission middleware. That cannot express _ownership_ (e.g. a future provider user may see only their own boats/bookings) — and provider users already exist in the schema (`provider_users`). Introduce Policies now (`BookingPolicy::view(User $u, BoatBooking $b)`) and call `$this->authorize()` / `can:` middleware, so multi-tenant scoping is in one place when provider logins arrive.

### ARC-03 — Payments design spike before code (High, process)

`payment_webhook_events`, `boat_payments`, `boat_refunds` exist; no gateway yet; bookings already confirm without payment (SEC-03). Before writing payment code, agree on: provider (Stripe/Adyen/Mollie), hosted vs embedded checkout (PCI SAQ A vs A-EP), webhook signature verification on the raw body, idempotency via `(provider, external_event_id)`, state machine (`pending_payment → confirmed | expired | payment_unresolved`), refund execution worker (refund rows are created `pending` today with no executor), reconciliation report, and what happens when a webhook arrives after the hold expired.

## 2. DevOps

| ID     | Status  | Severity | Finding                                                                     | Fix                                                                                                                                                                                               |
| ------ | ------- | -------- | --------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| OPS-01 | 🔴 Open | High     | CI only on push to `master`                                                 | Run on `pull_request`; branch protection with required checks (QA-01)                                                                                                                             |
| OPS-02 | 🔴 Open | High     | CI on SQLite only                                                           | PostgreSQL 18 service in CI (QA-02)                                                                                                                                                               |
| OPS-03 | 🔴 Open | Medium   | No scheduler defined (`routes/console.php` has only `inspire`)              | Add hold/booking expiry, notification retry, PII purge, `activitylog:clean`, `queue:prune-failed`, `auth:clear-resets`; run `schedule:work`/cron in each environment                              |
| OPS-04 | 🔴 Open | Medium   | Queue worker not documented                                                 | Mails are `ShouldQueue` with `QUEUE_CONNECTION=database`; document Supervisor/Horizon config, `--tries`, `--backoff`, `--max-time`; alert on failed jobs                                          |
| OPS-05 | 🔴 Open | Medium   | Dependabot covers only `github-actions`                                     | Add `composer` and `npm` ecosystems with grouping and weekly schedule; add `composer audit` and `npm audit --omit=dev` to CI                                                                      |
| OPS-06 | 🔴 Open | Medium   | No security headers / proxy config                                          | See SEC-09                                                                                                                                                                                        |
| OPS-07 | 🔴 Open | Medium   | No production env template or deployment runbook                            | `.env.production.example` + `docs/deployment.md`: `APP_DEBUG=false`, `LOG_LEVEL`, `SESSION_SECURE_COOKIE`, Redis, mail, `php artisan optimize`, `migrate --force`, queue restart, rollback steps  |
| OPS-08 | 🔴 Open | Low      | `route:cache` with routes registered in `app->booted()`                     | Verify `php artisan route:cache && route:list` in CI; explicit module providers (REF-14) remove the doubt                                                                                         |
| OPS-09 | 🔴 Open | Low      | Sail image pins `postgres:18-alpine` but production version unknown         | Pin the same major in CI and production                                                                                                                                                           |
| OPS-10 | 🔴 Open | Low      | Backups/restore not documented                                              | DB backup schedule, retention, restore drill; encrypted at rest (contains guest PII)                                                                                                              |
| OPS-11 | 🔴 Open | Low      | `APP_KEY` rotation would break `secure_token_encrypted` and `pin_encrypted` | Use `APP_PREVIOUS_KEYS` when rotating; prefer hashes where values need not be read back (SEC-10)                                                                                                  |
| OPS-12 | 🆕 New  | Low      | New permissions and the `boat_operator` role exist only in seeders          | Create them in a migration (or make `db:seed --class=PermissionSeeder` + `RoleSeeder` a documented deploy step); otherwise admins get 403 on Departures after deploy and operator PIN logins fail |

**Update 12-21:** OPS-12 is new. CI is unchanged: still `push` to `master` only, SQLite only.

## 3. Observability

| ID     | Status  | Severity | Finding                                      | Fix                                                                                                                                                                                                                                                    |
| ------ | ------- | -------- | -------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| OBS-01 | 🔴 Open | Medium   | No error tracking configured                 | Sentry/Flare/Nightwatch with release tagging; scrub PII (`send_default_pii=false`)                                                                                                                                                                     |
| OBS-02 | 🔴 Open | Medium   | No business-level audit for bookings         | `LogsModelActivity` is on User, Provider, BoatDeparture and settings, **not** on `BoatBooking`, contact details, cancellations, refunds or check-ins. Add activity entries for cancel/move/contact edit/check-in undo/export (who, when, before/after) |
| OBS-03 | 🔴 Open | Medium   | No alerting on inventory anomalies           | Metric/alert: held seats per departure > 50 %, `pending_payment` count spike, failed e-mails, refunds `pending` > N days                                                                                                                               |
| OBS-04 | 🔴 Open | Low      | Logs default to `single` file, `debug` level | Daily/JSON logs to stdout in containers; `LOG_LEVEL=warning` in production; never log full guest PII                                                                                                                                                   |
| OBS-05 | 🔴 Open | Low      | Health check is `/up` only                   | Add DB/queue/cache checks (e.g. `spatie/laravel-health`) for uptime monitoring                                                                                                                                                                         |
| OBS-06 | 🔴 Open | Low      | E-mail delivery status                       | Use `NotificationSent/Failed` events (BIZ-13); optionally mail provider webhooks (bounces) to update `boat_email_notifications`                                                                                                                        |

## 4. Documentation

`README.md`, `docs/docker.md`, migration plans and the 2026-12-10 review exist — good. Missing:

- Architecture decision records (why modular monolith, why Inertia, money/time conventions).
- Domain glossary (departure vs experience vs category, hold vs booking, deposit vs balance).
- Booking state diagram (states + who can trigger each transition).
- Runbooks: "guest says they were charged but booking not confirmed", "provider can't scan", "refund stuck pending".
