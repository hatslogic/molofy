# 11 — Privacy, GDPR & Consumer-Law Compliance

> **Re-review 2026-12-21** at `908383d`. A **Status** column was added to every finding. ✅ resolved · 🟡 partly fixed · 🔴 still open · ⬆️ got worse · 🆕 new in this run. Text of unchanged findings is kept from the 2026-12-18 review; changes are marked _Update 12-21_.

MOLOFY sells boat trips in Italy (La Maddalena) to guests from across the EU, UK and beyond, and stores guest contact data, addresses and free-text requests. GDPR applies; Italian/EU consumer law applies to the booking flow. This is a technical review, not legal advice — confirm the points marked ⚖️ with the client's DPO/lawyer.

## Summary table

| ID      | Status  | Severity    | Finding                                                                                               |
| ------- | ------- | ----------- | ----------------------------------------------------------------------------------------------------- |
| PRIV-01 | 🔴 Open | **High** ⚖️ | Terms/Privacy acceptance and the waiver of the 14-day withdrawal right are not recorded (VAL-05)      |
| PRIV-02 | 🔴 Open | **High** ⚖️ | `boat_bookings.allergies` column and free-text `special_requests` may hold health data (Art. 9 GDPR)  |
| PRIV-03 | 🔴 Open | Medium      | No retention/deletion: abandoned `pending_payment` bookings keep full guest PII indefinitely          |
| PRIV-04 | 🔴 Open | Medium      | Guest PII exposed by booking reference on the confirmation page (SEC-05)                              |
| PRIV-05 | 🔴 Open | Medium      | Unbounded CSV export of guest PII without logging (SEC-11)                                            |
| PRIV-06 | 🔴 Open | Medium      | No data-subject tooling (access/export/erasure for a guest)                                           |
| PRIV-07 | 🔴 Open | Low         | Newsletter consent stored without double opt-in, IP/user-agent or text version                        |
| PRIV-08 | 🔴 Open | Low         | Activity log stores full before/after values (`logAll()`) — will include PII once enabled on bookings |
| PRIV-09 | 🔴 Open | Low         | Cookie/consent banner and third-party scripts not reviewed                                            |
| PRIV-10 | 🔴 Open | Low ⚖️      | Price shown at order must equal price charged (FE-01)                                                 |
| PRIV-11 | 🆕 New  | Medium      | Guest contact details and special requests stored in browser `localStorage` (booking draft store)     |
| PRIV-12 | 🆕 New  | Low         | Operator scan response returns guest e-mail and mobile number for every scanned booking               |

---

## PRIV-01 — Consent and withdrawal waiver

The Summary page says "By booking you accept our Terms … Privacy" and states that leisure services with a fixed date have no 14-day withdrawal right. Under the EU Consumer Rights Directive, services related to leisure activities for a specific date are exempt from the withdrawal right (Art. 16(l)), so the waiver text itself may not be required — but the **acceptance of the Terms** that form the contract must be provable. The schema already has `boat_booking_consents(consent_type, document_version, accepted, accepted_at)` and `legal_documents`.

**Fix:** explicit checkbox; persist `terms` and `privacy_notice` consent rows with the `legal_documents.version` in force, timestamp, hashed IP and user-agent; snapshot or version the documents so you can show exactly what the guest accepted.

## PRIV-02 — Special-category data

`allergies` (text) exists on `boat_bookings`; `special_requests` is free text (500 chars) where guests will write "I'm pregnant", "wheelchair", "nut allergy". That is health data (Art. 9) and needs an Art. 9(2) condition (explicit consent), minimisation and stricter access.

**Fix:** if allergies are really needed, collect them with explicit consent text, encrypt at rest (`encrypted` cast), restrict visibility to roles that need it (operator on the day), exclude from CSV export by default, and delete soon after the trip. Add helper text on `special_requests` discouraging health details, or route them through the same consented field.

## PRIV-03 — Retention

Nothing deletes or anonymises data:

- Abandoned wizard bookings (`pending_payment`, never confirmed) keep name, e-mail, phone, address forever (BIZ-07).
- Completed bookings: no retention period defined (Italian tax/accounting typically 10 years for invoices — but contact/address can be minimised earlier).
- `boat_email_notifications.recipient_email`, `sessions`, `activity_log`, `failed_jobs` payloads (contain rendered e-mail bodies with names).

**Fix:** a documented retention schedule + scheduled anonymisation job (e.g. abandoned bookings after 30 days; contact details of completed bookings after X months, keeping reference/amounts for accounting), `activitylog:clean` with retention, prune `failed_jobs`.

**Update 12-21:** Still open. In addition, the browser keeps its own copy of the visitor form in `localStorage` (PRIV-11), outside any server-side retention rule.

## PRIV-04 / PRIV-05

See SEC-05 (token-gated confirmation page) and SEC-11 (export permission + audit log).

## PRIV-06 — Data-subject requests

Admins can edit a guest's contact details but cannot find all bookings of an e-mail address, export them, or erase/anonymise them. Add an admin action "Guest data request" (search by e-mail → export JSON/PDF → anonymise where no legal hold).

## PRIV-07 — Newsletter consent

`syncNewsletterConsent()` records `accepted` + `accepted_at` with `document_version = 'website-v1'` (hard-coded). For email marketing in DE/AT/IT, double opt-in is the norm; store the consent text version from `legal_documents`, IP hash and user-agent, and expose an unsubscribe path. Do not hand consent to a mailing tool before confirmation.

## PRIV-08 — Activity log content

`LogsModelActivity` uses `logAll()->logOnlyDirty()`. When added to bookings/contact details (OBS-02), it will duplicate PII into `activity_log.properties` with no retention. Use `logOnly([...])` with non-PII fields, or mask (`'email' => '***'`), and set `delete_records_older_than_days`.

## PRIV-09 — Cookies and third parties

Cookies observed: session, XSRF, `appearance`, `locale`, `sidebar_state` (all functional — no consent needed). Verify no analytics/marketing scripts, fonts from Google CDN, or embedded maps load before consent (check `website.blade.php` and gallery/maps components). Self-host fonts (in 2022 a Munich court awarded damages over a site passing visitor IPs to Google Fonts).

## PRIV-10 — Price transparency

The total and deposit shown at the moment of booking must match what is charged (FE-01). Also show the balance payable on board and the free-cancellation deadline in the boat's local time on the Summary and in the confirmation e-mail.

## PRIV-11 — Guest data in browser storage (Medium) 🆕

The booking draft store (FE-08) writes name, e-mail, phone, address and special requests to `localStorage` with no expiry; it is removed only if the guest reaches the Confirmation page or starts a booking for another boat. On a shared or public device the next user can read it, and the privacy notice would have to describe this storage. Fix as in FE-08; if any draft is kept client-side, keep it to non-personal fields.

## PRIV-12 — Operator sees more than needed (Low) 🆕

`OperatorCheckInService::format()` returns the guest's e-mail address and mobile number on every scan. For boarding, name, guest count and ticket lines are enough. Drop contact details from the response (or show the phone only when the operator taps "Call guest", and log that).

## Records the client will need

- Record of processing activities (Art. 30): guest booking data, operator data, admin users.
- DPA (Art. 28) with hosting, mail provider, payment provider, and with operators if they receive guest data (operator e-mail with guest list).
- Privacy notice content matching the actual processing above.
