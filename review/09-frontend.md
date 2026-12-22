# 09 — Front-end Review (Vue 3 + Inertia v3 + TypeScript)

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

Overall the front end is tidy: `<script setup lang="ts">`, `strict: true` in `tsconfig`, only 3 real `any` usages, no `console.log`, Wayfinder-generated typed routes, composables for shared logic, and a complete translation set (all 624 `t('…')` keys used in Vue/TS exist in `de.json`, `en.json` and `it.json` — 1 240 keys each).

## Summary table

| ID    | Status   | Severity   | Finding                                                                                                                        |
| ----- | -------- | ---------- | ------------------------------------------------------------------------------------------------------------------------------ |
| FE-01 | 🔴 Open  | **High**   | Website prices are re-computed client-side from **rounded** display strings → Summary total can differ from the booking stored |
| FE-02 | 🔴 Open  | Medium     | Dates and money formatted with hard-coded `en-GB` / `€N` regardless of locale                                                  |
| FE-03 | 🔴 Open  | Medium     | `innerHTML` toast and `v-html` headings (see SEC-07, SEC-16)                                                                   |
| FE-04 | 🔴 Open  | Medium     | Wizard does not show/let the guest choose the departure time (BIZ-03)                                                          |
| FE-05 | 🔴 Open  | Low        | Hard-coded English fallbacks (`'Adults'`, `'Children'`, `'per guest'`) outside the translation system                          |
| FE-06 | 🔴 Open  | Low        | Large single-file components with 200–475 lines of scoped CSS each                                                             |
| FE-07 | 🔴 Open  | Low        | Hand-rolled QR encoder (479 lines)                                                                                             |
| FE-08 | ⬆️ Worse | **Medium** | `pinia-plugin-persistedstate` / `localStorage` — ensure no booking/guest data is persisted                                     |
| FE-09 | 🔴 Open  | Low        | Accessibility checks for the custom calendar and guest counters                                                                |
| FE-10 | 🔴 Open  | Low        | List pages driven by `POST` (no URL state) — see REF-09                                                                        |
| FE-11 | 🔴 Open  | Info       | Toolchain: `vite` overridden to `@voidzero-dev/vite-plus-core`; `sass` pinned to 1.77.6                                        |
| FE-12 | 🆕 New   | Low        | `html5-qrcode` is unmaintained upstream; local `node_modules` lacks it so `vue-tsc` fails until `npm ci`                       |

---

## FE-01 — Client-side price drift (High)

Flow:

1. `WebsiteCatalogService::formatMoney()` formats prices with `number_format($amount, 0, '.', '')` → `€49.50` becomes the **string `"€50"`** (rounded to whole euros).
2. `bookingPrice.ts::parseMoney()` parses that display string back to a number (`50`).
3. `calcPrice()` multiplies, then `Math.round()`s the deposit to whole euros.
4. `Create.vue`, `Summary.vue`, `BookingSummaryCard.vue` display these totals.
5. The server (`WebsiteBookingService::buildLines()`) uses the real `base_price` (49.50) and a cent-precise deposit.

So for any non-integer price (or deposit percentage that yields cents), **the total and deposit the guest agrees to on the Summary page differ from what is stored and later charged**. That is a consumer-law problem (price shown at order must equal price charged) as well as a bug. Additional differences:

- Client `fixed_per_seat` deposit uses `adults + children`; the server uses only seat-consuming categories.
- Client ignores `consumes_seat`.
- `parseMoney()` strips everything except digits and `.` — a German-formatted `"49,50 €"` would parse as `4950`.

**Fix:** The server is the single source of truth for money. Return a `quote` from the server for the current selection (`POST booking/draft` already prices everything — expose `lines`, `total`, `deposit`, `balance` from the pending booking on the summary page; for the live preview on `Create.vue`, add a lightweight `GET booking/quote?boat=&date=&adults=&children=` that calls the same `BookingPricer` without creating a hold). Send amounts as integer cents + a server-formatted string. Delete `calcPrice()`/`parseMoney()`.

## FE-02 — Locale-unaware formatting (Medium)

```ts
new Date(`${iso}T12:00:00`).toLocaleDateString('en-GB', { … })   // formatBookingDate / formatBookingDateShort
`€${Math.round(amount)}`                                          // formatMoney
```

German and Italian guests see English month/weekday names and `€50` instead of `50 €` / `50,00 €`. Use the active locale from Inertia shared props:

```ts
const fmtMoney = (minor: number, locale: string) =>
    new Intl.NumberFormat(locale, {
        style: "currency",
        currency: "EUR",
    }).format(minor / 100);
```

Also `new Date('YYYY-MM-DDT12:00:00')` is parsed in the **browser's** timezone; it works for a date-only label, but passing the boat timezone (`timeZone: 'Europe/Rome'`) to `Intl.DateTimeFormat` is safer for anything with a time.

## FE-03 — HTML sinks (Medium)

See SEC-07 (toast `innerHTML`) and SEC-16 (`v-html` on translated headings). Recommended pattern for "text with emphasis":

```vue
<h2 class="section-title">
  <TransWithEm :text="t('Find your [em]experience[/em] on the water')" />
</h2>
```

where `TransWithEm` splits on the markers and renders `<em>` nodes — no HTML parsing.

## FE-04 — Departure time not visible (Medium)

The wizard picks a **date**; the server books the earliest open departure that day (BIZ-03). The guest never confirms the time. Show available departures (time + free seats) for the chosen date and submit a `departure_id`.

## FE-05 — Untranslated fallbacks (Low)

`bookingPrice.ts::categoryLabels()` falls back to `'Adults'`/`'Children'`; `depositLabel()` returns `` `${…} per guest` ``; PHP `Website\BookingController::fallbackExperience()` also returns `'Adults'`/`'Children'`. Use `t()` / `__()`.

## FE-06 — Component size (Low)

`Confirmation.vue` 945 lines (436 CSS), `VisitorInformation.vue` 755, `BoatDetailMain.vue` 731 (475 CSS), header 696. Move shared website styles to SCSS partials under `resources/css/website/` and split components (see [06-complex-code.md](06-complex-code.md#4-front-end-hotspots)).

**Update 12-21:** Still open; the files grew: `Confirmation.vue` 950 lines, `VisitorInformation.vue` 810, `Create.vue` 628, new `operator/QrScan.vue` 343.

## FE-07 — QR code (Low)

`website/utils/qrcode.ts` re-implements QR encoding. Replace with a maintained library or render the QR server-side as part of the signed ticket (SEC-06).

## FE-08 — Persisted client state (Medium, was Low)

`theme/stores/layout.ts` persists layout preferences (fine). `useAppearance.ts` and `providers/Index.vue` use `localStorage` for UI choices (fine). Add a rule: **no guest data or booking draft in web storage** — the wizard currently keeps the draft in the server session (good); keep it that way.

**Update 12-21:** **Regressed.** PR #41 added `website/stores/bookingDraft.ts`, a Pinia store persisted to `window.localStorage` under `website-booking-draft`. Besides boat/date/guests it stores the whole visitor form: first/last name, e-mail, phone, street, postcode/city, country and **special requests** (possible health data, PRIV-02). It is cleared when the Confirmation page mounts (the visitor part is also reset when another boat is chosen); an abandoned booking leaves the data in the browser indefinitely, readable by any script on the origin and by the next user of a shared device. See PRIV-11.

**Fix:** Persist only `boatSlug`, `date`, `adults`, `children` (use the plugin's `pick` option), or move to `sessionStorage` with a short TTL; never persist the visitor form — the server session already restores submitted steps.

## FE-09 — Accessibility (Low)

Positive: calendar navigation buttons have `aria-label`, month label is `aria-live="polite"`, icons are `aria-hidden`. To verify:

- Calendar day cells: buttons with full accessible names ("18 June 2027, 4 places left"), `aria-disabled` for sold-out days, arrow-key navigation (WAI-ARIA grid pattern).
- Guest counters: `aria-live` announcement of new value; min/max state.
- Form errors linked with `aria-describedby`; focus first invalid field on submit.
- Colour contrast of "limited"/"sold out" badges.
- Run axe (e.g. `@axe-core/playwright` inside the Pest Browser suite).

## FE-10 — URL state for lists (Low)

See REF-09: use `GET` with query strings and Inertia partial reloads so filters survive refresh, back button and sharing.

## FE-11 — Toolchain notes (Info)

- `vite` is overridden to `npm:@voidzero-dev/vite-plus-core@8.3.8001` and the scripts use `vp`. Document why, and pin with Renovate/Dependabot grouping so the override does not silently drift from `laravel-vite-plugin` expectations.
- `sass` 1.77.6 is pinned; current Dart Sass deprecates `@import`. Plan the move to `@use`.
- `optionalDependencies` lists platform-specific Rollup/LightningCSS binaries for Linux/Windows only; macOS developers rely on npm resolving them — fine, but `npm ci` on a different OS can produce lockfile churn.
- `dependabot.yml` exists — make sure it covers both `composer` and `npm` ecosystems and `github-actions`.

## FE-12 — QR scanner dependency (Low) 🆕

- `html5-qrcode@2.3.9` was added for the operator scanner. Upstream is marked inactive (last release about three years ago, hundreds of open issues). It works, but pin it, wrap it in one composable (`useQrScanner`) so it can be swapped (e.g. for `qr-scanner` or the native `BarcodeDetector` with fallback), and test on the operators' actual phones.
- The reviewer's local `node_modules` predates the dependency, so `vue-tsc --noEmit` fails on `QrScan.vue` locally (`Cannot find module 'html5-qrcode'`); after `npm ci` it should pass. CI runs `npm ci`, so this is local only. Apart from that, `vue-tsc` reported no errors.
