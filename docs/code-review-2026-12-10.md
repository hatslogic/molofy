# Molofy initial code review

**Date:** 2026-12-10

The main near-term risk is a user-deletion bug: deleting an admin who has settings or audit history should fail with a database error. The bigger risk is the payments surface, which is schema-only today.

## Scope and method

The review is static. The repo is a Laravel 13 app on PHP 8.4 with Inertia and Vue, using a modular layout under `app/Modules`. Git status was clean. I did not run the test suite or PHPStan, because PHP is not installed on the connected device. I did not read `.env` values.

- Read: routes, the booking, user, deposit and profile controllers and services, repositories, migrations for deposit, payments and FKs to `users`, CI workflow, `phpunit.xml`, and the frontend toast helper.
- Searched, not read line by line: the remaining PHP files and the 384 frontend files.
- Confirmed by search: the module `Kernel.php` is never referenced, and no code writes to booking or payment models.

## Architect

The modular monolith is clear: Auth, Boat, Booking, Payments, Setting, Provider, User and Website each have their own routes, services and migrations. Business logic sits in services and repositories.

The main concern is that the schema is ahead of the code. Booking, payment, refund, check-in and webhook tables exist, but no code writes to them. The public booking pages are Inertia shells. The public boat list is hard-coded in `BoatController`, while admins manage real `Boat` rows, so there are two sources of truth.

`app/Modules/Core/Http/Kernel.php` is never referenced. Laravel reads middleware from `bootstrap/app.php`, so this file is dead code that suggests middleware is configured in two places.

## Developer

Sort columns are whitelisted in `UserRepository`, self-deletion is blocked, and account deletion requires the current password. These are good.

- **Bug: user deletion will likely fail for any user with history.** `boat_deposit_settings.updated_by`, `boat_cancellation_settings.updated_by` and `audit_logs.user_id` all use `restrictOnDelete()` against `users`. `UserController::destroy` and `ProfileController::destroy` both hard-delete. The delete test only covers a fresh user, so it does not catch this. Not executed; inferred from the migrations.
- **Design: deposit settings overwrite history.** `BoatDepositSettingService::save()` updates the active row in place. The table has `effective_from` and `effective_to` and an exclusion constraint, which imply versioning. History is lost, so past deposit rules cannot be reconciled once bookings use them.
- **Race on first save.** Two first saves for the same target hit the exclusion constraint. The loser gets an unhandled exception and a 500.
- **Minor: email before commit.** `UserService::create()` sends the reset email inside the transaction, before commit. If the commit fails, the email has already gone out.

## Code reviewer

- **Pgsql-only guards are untested.** CI runs on SQLite. The deposit `CHECK` and `EXCLUDE` constraints are created only when the driver is `pgsql`, so the database-level invariants are never exercised in CI.
- **CI triggers only on push to `master`.** Pull requests are not checked before merge.
- **Raw SQL built by concatenation.** `CommonFilterRepository` concatenates column names into `whereRaw`. Every caller passes a constant today, so this is safe, but it invites injection later.
- **Good:** CI runs Pint, PHPStan, Pest and a 90% coverage gate, and the code follows its own conventions.

## Security findings

| #   | Severity         | Finding                                                                                                                                                  | Where                                    | Fix                                                                                                     |
| --- | ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| S1  | High, once built | No payment webhook route, signature check or controller yet. The unique `(provider, external_event_id)` key on `payment_webhook_events` is a good start. | Payments module                          | Verify the signature on the raw body, compute prices server-side, enforce idempotency and expire holds. |
| S2  | Medium           | The toast helper puts `data.message` into `innerHTML`. Safe today, but a flash that carries a boat or customer name becomes XSS.                         | `resources/js/lib/flashToast.ts`         | Use `textContent` or escape the message.                                                                |
| S3  | Medium           | `LocaleController` hard-codes the cookie `secure` flag to `false`. `SESSION_SECURE_COOKIE` is unset in `.env.example`.                                   | `LocaleController`, `config/session.php` | Derive `secure` from the request and document the production values.                                    |
| S4  | Low              | The seeder's local default password is guarded by `isLocal()`. `updateOrCreate` resets the password on every run.                                        | `PlatformAdminSeeder`                    | Keep the guard and keep the seeder out of production runs.                                              |
| S5  | Low              | `auth.user` shares the full User model to the frontend. Secrets are hidden, but other fields are exposed.                                                | `HandleInertiaRequests`                  | Share an explicit resource with only the fields the UI needs.                                           |

Good controls: permission middleware on each admin route group, throttled password reset, password confirmation on the security page, and no secrets in git.

## Manager

The foundation is solid: a clear modular structure, typed PHP, CI gates and database constraints where they matter. The near-term risk is a correctness bug, and the larger risk is the unbuilt payments surface.

1. **Now (small):** fix user deletion with soft deletes or deactivation, or change the history FKs to `nullOnDelete`. Add a regression test for a user with settings history. Also fix the toast sink (S2) and the cookie flag (S3).
2. **Before the booking build:** decide deposit versioning, closing the interval and inserting a new row under a locked transaction. Decide whether public boats come from the database or stay static.
3. **Before any payment code:** run a short design spike on webhooks, idempotency, refunds and hold expiry, and have it reviewed separately.
4. **Process:** run CI on pull requests, and add a Postgres service so the pgsql invariants are tested.

**Open question:** should the team keep the module `Kernel.php`, or delete it after confirming nothing loads it?
