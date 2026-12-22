# 01 — Security Review

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

Severity legend: Critical / High / Medium / Low. Each finding lists **Where**, **What**, **Impact**, **Fix**.

## Summary table

| ID     | Status      | Severity            | Finding                                                                                                                                            |
| ------ | ----------- | ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| SEC-01 | ✅ Resolved | **High**            | Departure routes have no permission middleware — any authenticated user can close departures, cancel bookings and queue refunds                    |
| SEC-02 | 🔴 Open     | **High**            | Deactivated users (`is_active = false`) can still log in and keep existing sessions                                                                |
| SEC-03 | 🔴 Open     | **High** (business) | Public bookings are set to `confirmed` with no payment                                                                                             |
| SEC-04 | 🔴 Open     | **High**            | No rate limiting on public booking endpoints — seat-hold / inventory exhaustion                                                                    |
| SEC-05 | 🔴 Open     | **Medium-High**     | Confirmation page exposes full guest PII to anyone holding the booking reference                                                                   |
| SEC-06 | 🔴 Open     | Medium              | Boarding-pass QR encodes only the booking reference (forgeable), not a signed token                                                                |
| SEC-07 | 🔴 Open     | Medium              | Flash toast renders `data.message` through `innerHTML` (still open from last review)                                                               |
| SEC-08 | 🔴 Open     | Medium              | Markdown injection in booking e-mails via guest-supplied names                                                                                     |
| SEC-09 | 🔴 Open     | Medium              | No security headers (CSP, HSTS, X-Frame-Options, Referrer-Policy) and no trusted-proxy config                                                      |
| SEC-10 | 🟡 Partly   | Medium              | Provider scan PIN stored reversibly and redisplayed in the admin UI                                                                                |
| SEC-11 | 🔴 Open     | Medium              | Unbounded PII export (CSV) without audit trail                                                                                                     |
| SEC-12 | 🔴 Open     | Low                 | `auth.user` shares the full User model to every Inertia page                                                                                       |
| SEC-13 | 🔴 Open     | Low                 | Locale cookie hard-codes `secure = false`; `SESSION_SECURE_COOKIE` not set in `.env.example`                                                       |
| SEC-14 | 🔴 Open     | Low                 | 40 models use `$guarded = []` (mass-assignment safety relies only on callers)                                                                      |
| SEC-15 | 🔴 Open     | Low                 | Resend-email actions have no throttle (mail flooding of guests/operators)                                                                          |
| SEC-16 | 🔴 Open     | Low                 | `v-html` used for translated headings (`SectionHead`, `AboutSection`, `Create.vue`)                                                                |
| SEC-17 | 🔴 Open     | Low                 | `.env.example` defaults: `APP_DEBUG=true`, `LOG_LEVEL=debug`, `SESSION_ENCRYPT=false`                                                              |
| SEC-18 | 🔴 Open     | Info                | Dead `app/Modules/Core/Http/Kernel.php` suggests a second middleware stack that is not used                                                        |
| SEC-19 | 🆕 New      | Medium              | Operator PIN login opens a full `web` session for a shared user account — reaches `auth`-only routes, ignores `users.is_active` and 2FA            |
| SEC-20 | 🆕 New      | Low                 | Operator lookup checks booking status before provider ownership; distinct messages reveal other providers' bookings; lookup/check-in not throttled |

---

## SEC-01 — Departures module has no authorisation (High)

**Where:** `app/Modules/Experience/Routes/web.php`; all four `app/Modules/Experience/Http/Requests/*Request.php` return `true` from `authorize()` with the comment _"access is limited by route middleware"_.

```php
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('departures', ...);
    Route::patch('departures/{departure}/seat-limit', ...);
    Route::post('departures/{departure}/close', ...);   // can cancel ALL bookings + queue refunds
    Route::post('departures/{departure}/reopen', ...);
});
```

Every other module wraps its routes in `permission:` middleware (`Bookings Cancel`, `Settings Edit`, …). Departures do not, and `PermissionSeeder` has no departure permissions at all. The test suite confirms it: `DepartureIndexTest` uses `User::factory()->create()` with **no role or permission** and successfully closes departures.

**Impact:** Today every user is a platform admin, so the blast radius is small. As soon as a narrower role exists (support agent, provider user, read-only finance), that user can close a departure with `cancel_bookings=true`, which cancels every booking on it and creates refund rows — bypassing the `Bookings Cancel` permission that the Booking module enforces.

**Fix:**

1. Add `Departures View` and `Departures Edit` to `PermissionSeeder`.
2. Wrap `index`/`show` in `permission:Departures View`; `seat-limit`/`reopen` in `permission:Departures Edit`; `close` in `permission:Departures Edit` **and** require `Bookings Cancel` when `cancel_bookings=true` (check in `CloseDepartureRequest::authorize()`).
3. Hide the sidebar entry / buttons by permission on the front end.
4. Add negative tests: a user without the permission gets 403 on each route.

**Update 12-21:** **Resolved.** `Experience/Routes/web.php` now wraps read routes in `permission:Departures View` and mutations in `permission:Departures Edit`; `CloseDepartureRequest::authorize()` additionally requires `Bookings Cancel` when `cancel_bookings` is true; both permissions are seeded for `platform_admin`; the sidebar entry is permission-gated; `DepartureIndexTest` has 403 tests for users without permissions, view-only users and editors without `Bookings Cancel`. Deployment note: see OPS-12.

## SEC-02 — Inactive users can log in (High)

**Where:** `FortifyServiceProvider` (no `Fortify::authenticateUsing`), `User::$is_active`, `UserService::update()`.

`is_active` is editable in the user admin and filterable in the list, but nothing reads it during authentication or per request. Deactivating an admin therefore has no security effect; their current session also keeps working.

**Fix:**

```php
Fortify::authenticateUsing(function (Request $request) {
    $user = User::where('email', Str::lower($request->email))->first();
    if ($user && $user->is_active && Hash::check($request->password, $user->password)) {
        return $user;
    }
    return null;
});
```

Plus an `EnsureUserIsActive` middleware in the `web` group (logs out and redirects if `is_active` became false), and on deactivation delete the user's rows from `sessions` (`SESSION_DRIVER=database`) and their passkeys/remember token. Passkey login must go through the same check. Also prevent users from deactivating themselves.

**Update 12-21:** Still open — `FortifyServiceProvider` has no `authenticateUsing`, and there is no active-user middleware. The new operator PIN login is a second way in that also ignores `users.is_active` (it checks only the provider pivot's `is_active`) — see SEC-19.

## SEC-03 — Booking confirmed without payment (High, business critical)

**Where:** `WebsiteBookingService::confirmPendingBooking()` — docblock says _"payment step deferred"_; `BookingController::store()` routes straight to confirmation.

Anyone can complete the wizard and the booking flips to `confirmed`, which counts against `seat_limit` permanently (holds become `converted`). Combined with SEC-04, a script can fill every departure with fake confirmed bookings.

**Fix:** Keep the booking at `pending_payment` with its hold until the payment provider's webhook (signature-verified, idempotent via `payment_webhook_events`) marks the payment `succeeded`; only then confirm, convert the hold and send e-mails. Until payments are built, put the public `booking.store` route behind a feature flag or require manual admin confirmation.

## SEC-04 — No rate limiting on public endpoints (High)

**Where:** `app/Modules/Website/Routes/web.php` — `booking.start`, `booking.draft`, `booking.visitor-information.store`, `booking.store`; `locale.update`.

Each `POST booking/draft` from a new session creates a `pending_payment` booking and a 15-minute hold. There is no throttle, CAPTCHA, or cap on holds per IP/session. A loop of requests with fresh cookies keeps every departure "fully booked".

**Fix:**

- `RateLimiter::for('booking', fn (Request $r) => [Limit::perMinute(10)->by($r->ip()), Limit::perHour(30)->by($r->ip())])` and `->middleware('throttle:booking')` on the POST routes.
- Cap active holds per IP (store IP hash on the hold) and per session.
- Consider Cloudflare Turnstile / hCaptcha on the visitor step.
- Monitoring alert when held seats on a departure exceed X% (see OPS-04).

**Update 12-21:** Still open. `BookingController::start()` now also calls `WebsiteCatalogService::availabilityBySlug()` (12-month window) on every POST, so an unthrottled `POST booking/start` is now also a cheap way to load the database (PERF-01).

## SEC-05 — Confirmation page leaks guest PII by reference (Medium-High)

**Where:** `BookingController::confirmation()` → `findConfirmedByReference($ref)` → `confirmationBooking()` → `visitorFromBooking()`.

`GET /booking/confirmation?ref=MLF-2027-AB12CD` returns first/last name, e-mail, phone, street, postcode/city, country and special requests. The reference is `MLF-<year>-` + 6 upper-case alphanumerics (~2.2 × 10⁹ values) and is **designed to be shared** (shown on the boarding pass, in e-mails, read out at the pier). There is no session check and no throttle.

**Fix:** Require the booking's secret: the code already creates `secure_token_hash` for each booking. Redirect after `store()` to `/booking/confirmation/{token}` (or keep the reference in the session and only allow it for that session), look the booking up by `hash('sha256', $token)`, and use `hash_equals`. Add `throttle` to the route and return the same 404 for wrong reference and wrong token.

## SEC-06 — QR code is forgeable (Medium)

**Where:** `Confirmation.vue` → `qrPayload = bookingReference`; QR generated client-side in `website/utils/qrcode.ts`.

The scanner (to be built under the provider scan link) will receive only the reference, which anyone can type into a QR generator. `boat_booking_tickets` exists in the schema but is not used here.

**Fix:** Encode a server-issued signed value (e.g. `ticket_id.HMAC(ticket_id|booking_id|credential_version)`), generated server-side and stored in `boat_booking_tickets`; revoke on cancellation (the cancellation service already sets `revoked_at`). Validate at scan time with `hash_equals`.

**Update 12-21:** Still open, and now more relevant: the operator QR scanner exists (`operator/QrScan.vue` → `POST scan/providers/{key}/qr/lookup` → `check-in`). `OperatorCheckInService::parseReference()` accepts the bare reference (or a `Booking reference:` line), so a QR generated from any known reference boards that booking's guests; the real guest then gets "already allowed in". `boat_booking_tickets` is still unused.

## SEC-07 — `innerHTML` toast sink (Medium, open since 2026-12-10)

**Where:** `resources/js/lib/flashToast.ts` line 29.

```ts
el.innerHTML = `<div class="toast-body">${data.message}</div> ...`;
```

Messages are translation strings today, but the next toast that includes a boat name, guest name or validation message becomes stored XSS in the admin panel.

**Fix:** Build the DOM with `textContent`:

```ts
const body = document.createElement("div");
body.className = "toast-body";
body.textContent = data.message;
```

**Update 12-21:** Still open (`flashToast.ts` line 29). The operator scanner now also calls `showToast()` with a server-supplied `message`.

## SEC-08 — Markdown injection in booking e-mails (Medium)

**Where:** `BookingNotificationService::render()` replaces `{{ guest_name }}` with guest input; `resources/views/mail/booking-template.blade.php` uses `<x-mail::message>` + `{!! nl2br(e($body)) !!}`.

`e()` escapes HTML, but the body is still parsed as **Markdown**. A guest named `[Refund form](https://evil.example)` produces a clickable link in the operator e-mail (`boat_operator_booking`), which is a phishing vector against providers.

**Fix:** Escape Markdown control characters in substituted values (`[`, `]`, `(`, `)`, `*`, `_`, `` ` ``, `#`, `>`, `!`, `|`) or render the template as HTML view (not markdown) with `{{ }}` escaping. Also restrict names in `StoreWebsiteBookingVisitorRequest` (see VAL-05).

## SEC-09 — Missing security headers / proxy config (Medium)

No middleware sets `Content-Security-Policy`, `Strict-Transport-Security`, `X-Frame-Options`/`frame-ancestors`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`. `bootstrap/app.php` does not call `$middleware->trustProxies(...)`; behind a load balancer `request()->ip()` (used by the login throttle) will be the proxy IP, so **one user failing logins locks everyone out**, and URLs may be generated as `http`.

**Fix:** Add a `SecurityHeaders` middleware (or `spatie/laravel-csp`) to the `web` group; configure `trustProxies(at: [...])` per environment; set `URL::forceScheme('https')` in production.

## SEC-10 — Provider PIN stored reversibly (Medium)

**Where:** `BoatProviderScanAccess` (`pin_encrypted` cast `encrypted`), `ProviderResource` returns the decrypted PIN to admins with `Providers Edit`; `ProviderScanAccessService` sends it by e-mail.

A PIN only needs to be verified, not read back. Anyone with `Providers Edit` (or DB + `APP_KEY`) can read every provider's PIN. The scan link suffix is 6 random lowercase alphanumerics after predictable company initials.

**Fix:** Store `pin_hash` (`Hash::make`), show the PIN **once** after regeneration (flash), never again. When the scan endpoint is built: throttle per link and per IP (e.g. 5 attempts / 15 min), lock after N failures, log attempts, and bind to `credential_version`. Increase the link entropy to ≥ 128 bits (`Str::random(32)`).

**Update 12-21:** **Partly addressed.** The PIN check endpoint now exists: `OperatorAuthService::login()` uses `hash_equals`, a per-(link, IP) limiter (5 per 60 s) plus route `throttle:5,1`, regenerates the session, and binds the session to `credential_version` so renewing credentials ends existing sessions (tested). Still open: the PIN is still stored with the `encrypted` cast and returned by `ProviderResource`; limits are per IP only — no lockout or alert per link, so a distributed guesser is not stopped (10⁶ PINs); the link suffix is still 6 lowercase characters after the company initials.

## SEC-11 — Unbounded PII export without audit (Medium)

**Where:** `BookingController::export()` → `BookingsExport` (all bookings matching filters, including guest contact data).

Any user with `Bookings View` can download every guest's personal data with no limit and no record. (`NeutralizesSpreadsheetFormulas` for CSV injection is a good control.)

**Fix:** Separate `Bookings Export` permission; log each export (user, filters, row count) to `activity_log`; consider queueing large exports and e-mailing a time-limited signed download link.

## SEC-12 — Full user model shared to the front end (Low)

**Where:** `HandleInertiaRequests::share()` → `'user' => $request->user()`.

Sensitive columns are hidden, but `is_platform_admin`, `last_login_at`, `two_factor_confirmed_at`, `preferred_language` etc. go to every page including the public website (when an admin browses it). Use a small `AuthUserResource` with only the fields the UI needs.

## SEC-13 — Locale cookie flags (Low)

**Where:** `LocaleController::update()` — `cookie('locale', $locale, 60*24*365, '/', null, null, false)`; the 6th argument `secure` is `null`, and `httpOnly` is `false`. The cookie is also excluded from encryption. Value is whitelisted on read, so impact is low. Use `secure: $request->isSecure()`, `httpOnly: true`, `sameSite: 'lax'`, and document `SESSION_SECURE_COOKIE=true` for production.

## SEC-14 — `$guarded = []` on 40 models (Low)

All controller paths currently pass `$request->validated()` or explicit arrays, so this is not exploitable today. It is a trap for future code (`Model::create($request->all())`). Prefer explicit `$fillable` on models that receive user input (`BoatBooking`, `BoatBookingContactDetail`, `Provider`, `Boat`, settings models) and keep `Model::preventSilentlyDiscardingAttributes()` on in non-production.

## SEC-15 — Resend e-mail actions are not throttled (Low)

`bookings.resend-confirmation` / `resend-operator` can be clicked repeatedly; every click sends a mail and writes a `boat_email_notifications` row. Add `throttle:5,1` and disable the button while the request is in flight.

## SEC-16 — `v-html` with translation strings (Low)

`SectionHead.vue` (`titleHtml` prop), `AboutSection.vue`, `BoatRelatedSection.vue`, `HeroSection.vue`, `Create.vue`. Content comes from `lang/*.json`, so the risk is a malicious or careless translation PR. Safer pattern: translation with placeholders and a slot, e.g. `t('Find your {em} on the water')` rendered via `<i18n-t>`-style component, or sanitise with DOMPurify and allow only `<em>`. `TwoFactorSetupModal` (`qrCodeSvg` from Fortify) and the boarding-pass QR (`qrSvg` from local generator) are acceptable.

## SEC-17 — Unsafe `.env.example` defaults (Low)

`APP_DEBUG=true`, `LOG_LEVEL=debug`, `SESSION_ENCRYPT=false`, `MAIL_FROM_ADDRESS=hello@example.com`, `APP_NAME=Laravel`. Fine for local, but add a `.env.production.example` (or a deployment checklist) with `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, real `APP_URL`, queue/cache drivers.

## SEC-18 — Dead HTTP Kernel (Info)

`app/Modules/Core/Http/Kernel.php` is not used by Laravel 11+ (middleware lives in `bootstrap/app.php`), but it lists a different `web` stack (no `EncryptCookies`, no `SetLocale`). A developer may "fix" middleware there and believe it applies. Delete it.

---

## SEC-19 — Operator PIN login creates a full user session (Medium) 🆕

**Where:** `OperatorAuthService::login()` → `Auth::login($user)` on the `web` guard; `ProviderRepository::findOperatorUser()`; `routes/settings.php`.

A correct 6-digit PIN logs the browser in as the provider's `boat_operator` **User** (shared by everyone at the pier who knows the PIN). That session is a normal authenticated session, so:

- every route guarded only by `auth`/`verified` is reachable — today `PATCH settings/profile` lets anyone with the PIN change the shared account's name and **e-mail** (which also clears `email_verified_at`); any future `auth`-only route is exposed too;
- `findOperatorUser()` checks `provider_users.is_active` but not `users.is_active` (SEC-02), and `Auth::login()` skips the user's 2FA challenge;
- check-ins are recorded as `checked_in_by_user_id` = the shared user, so there is no per-person accountability (OBS-02).

**Fix:** Do not log in a `User` for the portal. Keep the portal on its own session keys (as `EnsureOperatorAuthenticated` already does) or a dedicated `operator` guard with no access to `web` routes; record the scan link / device and an optional staff name on each check-in. If a user login is kept, check `users.is_active`, block `settings/*` for the `boat_operator` role, and add tests for both.

## SEC-20 — Operator lookup leaks other providers' bookings (Low) 🆕

**Where:** `OperatorCheckInService::getBooking()`; `Provider/Routes/web.php` (`qr/lookup`, `check-in`).

The checks run in this order: not found → **not confirmed** → **not your provider** → not today → past → already checked in. An operator of provider A therefore learns, for any reference, whether it exists, whether it is confirmed, and that it belongs to someone else. Neither endpoint is throttled.

**Fix:** Scope the query by provider (`where('provider_id', $provider->id)`) so foreign and unknown references return the same "No booking was found" message; then check status. Add `throttle:30,1` to `qr/lookup` and `check-in`.

## Good security controls observed

- Permission middleware on Booking, Provider, Setting and User routes; `scopeBindings()` on provider→boat.
- Fortify login throttle (5/min per email+IP) and 2FA throttle; password confirmation on the security page; `throttle:6,1` on password update.
- Registration is disabled; admin users get a reset link instead of a chosen password.
- Sort columns whitelisted (`UserRepository::SORTABLE_COLUMNS`, `BookingRepository::SORTABLE`).
- CSV formula neutralisation (`NeutralizesSpreadsheetFormulas`).
- Booking secret stored as SHA-256 hash, `secure_token_*` hidden on the model.
- Self-deletion blocked; account deletion requires password.
- Seeder default password only in `local`.
- `persist-credentials: false` and pinned action SHAs in CI.

- _New 12-21:_ operator portal — session regenerated on PIN login, session bound to scan key and `credential_version`, revoked links 404, provider scoping on check-in, partial unique index `boat_booking_check_ins_active_booking_unique` against double check-in, row lock in `allowIn()`, and a dedicated test file (`OperatorPortalTest`).
