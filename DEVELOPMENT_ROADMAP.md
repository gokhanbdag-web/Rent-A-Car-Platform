# Rent a Car development roadmap

1. Import isolated source and validate baseline.
2. Design vehicle, fleet and rental schema; replace villa demo data.
3. Adapt booking engine to date/time, fleet availability and pickup/return times.
4. Adapt admin, vendor and public UI, translations and SEO.
5. Add driver rules, extras, deposits, contracts, inspections and maintenance.
6. Validate payments, authorization, concurrency and full regression tests.
7. Configure independent deployment only after explicit approval.

## Scope decision
No branch or fixed vehicle location management, geographic vehicle search, or pickup/return branch selection. Customer-selected delivery and return addresses are supported in scope, with address autocomplete, separate pickup/return addresses, selected address and coordinates stored per reservation. Use OpenStreetMap-based address autocomplete, reusing the existing Villa implementation where suitable. Google Places and Google Maps APIs must not be used. Optional delivery fees remain a design decision. Public Nominatim must not be used for client-side autocomplete; verify the inherited provider and its usage policy before integration. Vehicles belong directly to rental companies (or the single operator). Remove inherited villa geographic listing modules, routes, menus, filters, demo data and related schema dependencies; assess existing autocomplete code for reuse in delivery address selection. Customer billing addresses are unaffected. Implementation pending.

Delivery address autocomplete is exposed exclusively in the reservation form, not in homepage search, vehicle listings, filters, vehicle editing or standalone admin location modules. Selected delivery address is stored with the reservation and displayed in its details. OpenStreetMap-based provider only. Implementation pending.

## Delivery radius validation (planned)
- General admin settings: business address using existing OpenStreetMap-based autocomplete, validated latitude/longitude, configurable positive delivery radius in kilometres or unlimited.
- Reservation form: calculate distance as soon as suggestion coordinates are available and on selection; show out-of-area warning and prevent continuation for invalid delivery addresses.
- Use Haversine straight-line radius (not diameter or driving distance); boundary inclusive. Revalidate server-side before reservation creation, using trusted address coordinates and current settings; do not trust client distance. Missing coordinates must not silently bypass a finite radius.
- No standalone branch/location module or geographic vehicle search. Business address autocomplete is an explicit exception to reservation-only autocomplete.
- For multi-vendor mode, per-company versus global delivery origin remains to be confirmed. Test boundary, unlimited, missing coordinates and tampered requests. Implementation pending.

## Competitor parity backlog (R10 listing supplied by owner, 2026-12-03)
All items below are planned or inherited pending rental-specific verification, not completed claims.
- Installer/demo: preserve single/multi-company installer, optional car-only demo, responsive theme, safe isolated demo mode (no real payments or outbound notifications).
- Localization: English source/default, Turkish, German, French, Arabic (RTL), Russian; public/admin strings, content, language selector and persisted preference; retain extensible languages.
- SEO/CMS: vehicle structured data, sitemap, robots, metadata, SEO analysis, blog CRUD/categories/cover/slug/reading time/view counter/rich editor, editable legal and custom pages, visual editor; verify inherited features. Optional consent-aware Analytics and three disabled-by-default AdSense placements; no Google Maps/Places.
- Booking: staged vehicle selection, pickup/return addresses and times, price summary, payment choice, transfer account and reference, secure guest lookup using reference plus email verification, customer booking history/details/cancellation; preserve online payments and refund flows.
- Fleet/admin: AJAX CRUD, model and plate-level units, fuel/transmission/seats/luggage/color, daily price, active status, sort order; configurable equipment groups/icons with 40+ initial equipment options; multiple photos, primary photo, preview, drag ordering/deletion, client Canvas compression plus server MIME/size validation. Dashboard totals, available/rented/maintenance counts, monthly revenue chart, latest ten bookings/five members, pending approvals; status filters, approve/reject/complete, admin notes, customer/payment details, member status.
- Delivery: no branches or fixed vehicle locations; business address and reservation-only delivery/return autocomplete via OSM, radius/unlimited and server validation; weekly hours, closed days, holidays and exceptions; validate pickup/return times.
- Rental rules: global and vehicle-specific rules, AJAX CRUD/order, min/max rental days, advance booking limit, driver age/license tenure, mileage limits/overage, deposits. Preserve seasonal rates, extras, maintenance, inspections, contracts and fleet locking roadmap.
- Notifications: reuse SMTP/outbox and Netgsm; add Telegram bot token/chat ID and test send, WhatsApp configurable approved API endpoint/token and test send; event toggles for registration, booking, approval/rejection/cancellation. Encrypt secrets, redact logs, restrict endpoint requests against SSRF.
- Settings: identity/logo/favicon, homepage, contact/social, bank transfer, SMTP, SEO/analytics/ads, rental rules, languages. Audit admin/auth/fleet/booking actions with timestamps/IP subject to retention/privacy. Verify CSRF, output escaping, prepared statements, session rotation/cookie flags, configurable throttling, upload validation and server access hardening.
- Preserve inherited marketplace approvals, commissions/payouts, finance, PayTR/iyzico, refunds, favorites, verified reviews, messaging, themes where suitable; verify independently. Competitor claims are not independently tested.

## Scope exclusion: external calendar synchronization
- External iCal import/export, feed URLs, scheduled synchronization, external calendar settings, logs and related UI are excluded from Rent a Car. Remove inherited implementation and obsolete schema dependencies after checking shared references; do not modify Villa repository.
- Preserve internal fleet availability calendar, booking overlap prevention, maintenance blocks and pickup/return scheduling. No external calendar integration planned. Code cleanup pending.

## Commercial 1.0 release gates (ordered)
1. Baseline and isolation: CI, remove villa branding/demo/location/iCal code and obsolete dependencies; preserve internal availability.
2. Fleet: model catalog, plate units, ownership, CRUD, equipment groups/40+ seeds, color/luggage, media compression/gallery, ordering, status.
3. Booking: time windows, transactional allocation locks, hold expiry, maintenance blocks, manual booking, extension, cancellation, staged checkout.
4. Delivery: OSM business and reservation addresses, trusted coordinates, radius/unlimited, hours and holiday exceptions; no branches or geographic search.
5. Pricing: daily/weekly/monthly, seasonal/weekend, limits, mileage, tax, discounts, immutable quote, optional delivery fees.
6. Rules/extras: global and vehicle rules, driver age/license, extra driver/seat, protection, deposit and cancellation terms.
7. Payments: transfer/reference, PayTR/iyzico, refunds, reconciliation, pay on delivery, deposit/preauthorization subject to provider support.
8. Operations: handover/return, odometer/fuel, damage photos, late/overage fees, tolls/fines, service/inspection/insurance reminders, contracts/PDF, vehicle profit. KABIS readiness subject to official access.
9. Customer: auth/reset/profile, booking history/details/extension/cancel, secure guest lookup, payments, documents, favorites/reviews/messages.
10. Admin/vendor: dashboards, permissions, approvals, commissions/payouts, finance, audit, reports/CSV.
11. Notifications: SMTP, Netgsm, in-app, Telegram, WhatsApp, event toggles, test send, retries and secret protection.
12. Frontend: responsive premium home/list/detail/checkout/account/vendor, non-geographic filters, themes/header/footer/navigation/typography.
13. CMS/SEO/GEO: visual editor, blog, metadata, canonical, structured data, sitemap/robots/hreflang, consent-aware optional Analytics and AdSense.
14. Localization: EN source/default, TR/DE/FR/AR/RU, RTL, complete UI/content/messages, extensible languages.
15. Installer/demo/update: requirements, single/multi modes, clean/car demo, safe demo, migrations, signed update integrity and rollback design.
16. Security/performance/privacy: auth isolation, CSRF/XSS/SQLi, uploads, session/rate limits, webhooks, retention/deletion, accessibility, backup/restore.
17. Commercial package: ZIP, licenses/assets, install/update/admin/vendor manuals, hosting matrix, screenshots, accurate sales inventory, support policy, version/changelog.
18. Release acceptance: fresh install and upgrade, both modes, concurrency, delivery, payments/refunds, operations, six languages/RTL, browser/mobile, security, demo isolation, packaging, no obsolete villa features. No release until evidence recorded. Live deployment requires separate approval.

Status: PR #1 core and PR #2 additive fleet schema merged with PHP/MySQL CI; no full application acceptance yet. Each subsequent PR updates FEATURES.md and records tests. Open decisions: per-company delivery origin, delivery fees, billing policy, payment provider preauthorization, official KABIS access, licensing/update distribution.
