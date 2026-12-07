# Rent a Car feature inventory

Status: inherited code, not yet validated for vehicle rentals.

- Inherited: installer, authentication, single/multi-vendor modes, CMS, themes, translations, payment adapters, finance, notifications.
- Planned: vehicle brands/models, fleet units, hourly pickup/return, availability, pricing, extras, driver eligibility, deposits, inspections, maintenance, contracts, reporting.
- Completed: local source isolation; deployment scripts removed; remote update checker disabled.
- Tested: see local validation results; no production certification.

## Scope decision
No branch or fixed vehicle location management, geographic vehicle search, or pickup/return branch selection. Customer-selected delivery and return addresses are supported in scope, with address autocomplete, separate pickup/return addresses, selected address and coordinates stored per reservation. Use OpenStreetMap-based address autocomplete, reusing the existing Villa implementation where suitable. Google Places and Google Maps APIs must not be used. Optional delivery fees remain a design decision. Public Nominatim must not be used for client-side autocomplete; verify the inherited provider and its usage policy before integration. Vehicles belong directly to rental companies (or the single operator). Remove inherited villa geographic listing modules, routes, menus, filters, demo data and related schema dependencies; assess existing autocomplete code for reuse in delivery address selection. Customer billing addresses are unaffected. Implementation pending.

Delivery address autocomplete is exposed exclusively in the reservation form, not in homepage search, vehicle listings, filters, vehicle editing or standalone admin location modules. Selected delivery address is stored with the reservation and displayed in its details. OpenStreetMap-based provider only. Implementation pending.

## Delivery radius validation (planned)
- General admin settings: business address using existing OpenStreetMap-based autocomplete, validated latitude/longitude, configurable positive delivery radius in kilometres or unlimited.
- Reservation form: calculate distance as soon as suggestion coordinates are available and on selection; show out-of-area warning and prevent continuation for invalid delivery addresses.
- Use Haversine straight-line radius (not diameter or driving distance); boundary inclusive. Revalidate server-side before reservation creation, using trusted address coordinates and current settings; do not trust client distance. Missing coordinates must not silently bypass a finite radius.
- No standalone branch/location module or geographic vehicle search. Business address autocomplete is an explicit exception to reservation-only autocomplete.
- For multi-vendor mode, per-company versus global delivery origin remains to be confirmed. Test boundary, unlimited, missing coordinates and tampered requests. Implementation pending.

## Rental core implementation
- Implemented, CI passed in PR #1: standalone Haversine delivery radius validation and rental period overlap / 24-hour billing calculation.
- Pending: database, settings, trusted geocoding, booking integration, fleet locking, UI and removal of villa modules. No production readiness claim.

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

## Fleet schema
- Implemented: vehicle model catalog, plate-level fleet units and rental allocations. MySQL 8 smoke and PHP core checks passed on resolved PR #2 head; merged. Booking integration and locking pending.

Commercial release gates: see DEVELOPMENT_ROADMAP.md. All additional commercial scope remains planned until implemented and verified.

- Stage 1 partial: removed 15 external calendar routes; internal availability routes retained. UI, services, migrations, branding and demo cleanup pending. CI pending.

- Removed external calendar action from shared availability template and removed obsolete URL assignments. Remaining navigation and schema dependencies require verification.

- External calendar services, templates and obsolete dedicated tests removed; migration 068 drops integration metadata while preserving availability records. Full dependency and installation verification pending.

- Migration 068 regression test added to MySQL CI: legacy linked and manual availability preserved, all four integration tables removed, migration rerun safe. CI verification pending.

- Stage 1 partial: retired standalone admin geographic location CRUD/import and bulk property geocoding endpoints; retained shared address lookup and legacy schema until dependent vehicle catalog conversion. Remaining menu, demo, branding and public geographic filters pending.

- Removed retired location menu entries from shared admin shell and replaced visible admin/installer brand strings. Legacy demo data, templates and public geographic filters still pending; no destructive data migration applied.

- Stage 1: installer now forces clean installation and no longer offers the inherited Villa demo option. Rental demo, remaining seeded CMS content and geographic storefront filters remain pending. CI verification pending.

- Removed geographic request parameters and SQL predicates from the legacy public listing route, and removed its five geographic form controls. Rebranded route-level fallback site name and updater user agent. Homepage destination widgets, legacy scripts and seeded CMS content remain pending. CI verification pending.

- Removed unreachable inherited demo-vendor and Villa homepage-template installer branches, selected the editable clean homepage, and removed obsolete listing geographic JavaScript. Historical migrations and homepage destination components remain pending; CI verification pending.

- Stage 1: homepage no longer queries geographic destination listings or live destination counts. Remaining destination widgets and inherited demo CMS content pending. CI verification pending.

- Replaced desktop and mobile homepage geographic search inputs with vehicle name search. Remaining legacy destination widgets and seeded CMS content pending. CI verification pending.

- Stage 1 homepage cleanup: removed legacy destination, holiday style and gallery sections where rendered as standalone blocks; updated rental-facing default copy and reset the inherited English homepage CMS content on fresh installation. Legacy property schema, shared card components and other inherited seed migrations remain pending conversion; CI pending.

- Stage 1: retired eight seed-only villa demonstration migrations without changing migration identifiers; retained review schema migration but removed demo reviewer and review inserts. Fresh installer removes inherited disabled demo reviewer accounts. Existing upgraded databases are not bulk-purged by these changes. Remaining legacy schema and runtime features pending conversion; CI pending.

- Stage 1: retired public geographic destination listing query; legacy destination URLs redirect to the catalog. Core and database checks on previous commit f407c67 all passed. New commit CI pending. Legacy geographic templates, property model and booking dependencies still require conversion.

- Stage 1: replaced inherited default site branding, catalog and email/SEO copy with rental wording; retired Mediterranean holiday homepage seeds. Updated both theme manifests and shared header/render branding defaults. Existing database overrides and legacy property runtime remain pending; CI pending. Previous commit 4d07bdb passed four CI checks.

- Stage 1: removed destination and holiday concept controls from the homepage design registry, filtered retired sections from stored designs, hid retired homepage sections in admin, removed geographic details from shared legacy cards, and removed the destination navigation suggestion. Existing listing prices retain nightly labels until actual fleet billing is integrated. Previous commit a4719e4 passed all four CI checks; current CI pending.

- Stage 1: removed geographic matching and location fields from the legacy catalog suggestion endpoint, removed obsolete listing location autocomplete script, and updated public catalog labels for rental use. Kept legacy URL and price units for compatibility until fleet integration. Previous commit 7f09834 passed all four CI checks; new checks pending.

- Stage 1: removed remaining homepage country query and inherited stock-photo defaults; replaced guest-age selection with passenger count on desktop and mobile, updated pickup/return labels, and added a homepage scope regression test to CI. Legacy catalog capacity fields still use property schema; fleet integration pending. Previous commit a47ec1e passed four checks.

- Stage 1: fixed homepage regression test failure by removing orphaned geographic autocomplete and guest-age scripts and remaining stock-photo CSS fallback. All static prohibited markers verified absent before commit. New CI pending; previous commit database passed but core failed.

- Stage 2 / PR #7: public catalog and featured homepage cards now read published vehicle_models with active fleet_units, not legacy properties. New /araclar and /api/vehicles/suggest routes; old catalog/suggestion paths retained as aliases. Supports make/model, seats, segment, fuel, transmission, sorting, pagination and date overlap filtering (midnight boundaries only; final allocation pending). Daily rate and currency come from fleet model. Read-only cards intentionally omit booking links until fleet checkout exists. MySQL integration test added; CI pending. Fleet administration, photos, actual booking, legacy homepage secondary queries and legacy detail routes remain pending.

- Stage 2 / PR #7: admin-only vehicle model create/edit/publish/archive; rental partner assignment on creation; physical unit create/edit, unique normalized registration plate, non-decreasing odometer, active/maintenance/inactive/archive status. CSRF and permission guards on all mutations; existing records preserved. Admin menu links to fleet manager. Fixed public catalog partial paths to match ThemeManager contract. Added MySQL CRUD/validation integration test. Previous commit 1e6e235 passed all four checks; current CI pending. Vendor self-service, media, equipment and legacy admin/booking route conversion remain pending.

- Stage 2 / PR #7: added repeatable migration 069, 50 equipment choices, color and luggage capacity, equipment assignment, single-photo upload with MIME/dimension/size validation, 30-photo gallery, cover/reordering/deletion, storage-backed media serving and cover photos on catalog cards. Approved vendors manage only their own vehicle models, units, details and images; owner is forced server-side, public catalog excludes unapproved vendor models. Added MySQL equipment, gallery ordering and tenant-isolation checks. Previous commit 70637d2 passed four checks. Browser upload, client compression, multi-file drag-and-drop, public detail gallery and legacy vendor dashboard counts remain pending; current CI pending.

- PR #7: verified c3e7c86 gallery/equipment/vendor implementation and its four successful CI checks. Extended catalog cards with ordered public galleries, equipment lists, color and luggage; batch-load metadata without N+1 queries. Vendor fleet routes require marketplace mode; public media requires an active unit. Integration coverage checks public gallery/specs and removal of rejected partners from catalog. New CI pending. Browser upload, compression and multi-file drag/drop remain pending; no live deployment.

- PR #7: verified 9a7cde5 (four successful checks). Implemented atomic multi-photo upload (10 per batch, 30 per model, 15 MB each/50 MB batch), browser JPEG/WebP compression to maximum 1920px when beneficial, original PNG preservation, drop-zone selection, previews, drag-and-drop ordering with explicit save and keyboard/touch move buttons. Server validates exact gallery membership and vendor scope under transaction. Extended MySQL regression coverage for batch normalization, reorder, duplicates, stale order and cross-tenant rejection. Real browser/HTTP upload testing pending; new CI pending. No live deployment.

- Stage 3 / PR #8: introduced independent vehicle_reservations schema (070), avoiding legacy property bookings. Implemented customer-only CSRF-protected timed holds, 15-minute expiry without cron, deterministic unit selection with model and unit row locks, current locking overlap reads, half-open intervals, duplicate-request protection, daily-rate snapshot and base total, customer-scoped retrieval/cancellation, catalog overlap filtering and booking links. Times use Europe/Istanbul; expiry uses UTC. Temporary defaults: max 365 days, ceil per 24 hours; no payment or confirmed reservation transition yet. Added MySQL integration test for sequential overlap, boundaries, expiry, idempotency and ownership; simultaneous multi-connection test, admin booking management, checkout, maintenance blocks and legacy removal remain pending. CI pending.

- Stage 3 / PR #8: verified initial commit 1381f9c (4 successful checks). Added maintenance migration 071, admin reservation list/manual hold/confirmation/cancellation/extension, scheduled unit maintenance blocks and removal, customer-facing hourly catalog fields. Administrative operations lock the model then unit, reject overlap, preserve rate snapshot on extensions, and do not pretend to collect payment. Added real four-process concurrent allocation test (two units, four competing customers, exactly two successes and two rejections) plus maintenance/confirmation/extension integration checks. CI pending. Manual confirmation is an unpaid operator action; full staged checkout, payment reconciliation, vendor reservation UI, handover/return and browser testing remain pending. Existing legacy routes preserved; no live deployment.

- Stage 4 / PR #9: migration 072 adds one delivery policy per company (own fleet owner 0 or vendor ID), configurable 20/30/40 km radius or unlimited, verified business address, seven-day working hours and explicit closed holiday dates. Self-hosted/configured Photon OSM autocomplete is proxied by the server (RENTAL_PHOTON_URL environment variable required; no public Nominatim or Google); session-scoped random address tokens prevent browser coordinate tampering. Customer and admin reservation creation require a selected address and a configured owner policy, verify radius and both endpoint times inside the allocation transaction, and snapshot the address, origin and distance. Admin extensions validate return hours. Same address for delivery and return in this increment; radius is inclusive straight-line, not road distance or mathematical diameter. Admin manages all company settings; vendor self-service, separate return address, live provider/browser test and confirmation revalidation remain pending. CI adds deterministic provider fixtures, forged-token, radius, holiday and schedule tests; no external HTTP in CI. No deployment.

- PR #9: verified 9fdb50c (4 successful checks). Added repeatable 073 migration for separate return address snapshots, backfilled existing same-address reservations, mandatory independent server-resolved pickup/return address tokens on both customer and admin holds, independent distance checks, and idempotency comparison of both addresses. Approved marketplace vendors can manage only their own business delivery policy via authenticated owner scope; admin retains company selection. Confirmation revalidates both stored addresses and pickup/return hours against current company policy within transaction; extension rechecks return radius and time. Added integration tests for independent return radius, changed address replay, narrowed radius/holiday confirmation rejection, successful confirmation and extension rejection. CI pending. Live Photon configuration and browser end-to-end tests remain pending. No Google, branches or deployment.

- Stage 5 / PR #10: migration 074 adds per-model pricing policies and append-only reservation quote revisions. Integer-cent calculations support daily/7-day/30-day packages, weekend and inclusive non-overlapping seasonal daily overrides, min/max billable days, daily included km and overage rate, rental discount, per-leg flat and straight-line per-km delivery fees, configurable tax on discounted rental plus delivery, and rounding to cents. Admin and approved vendor use scoped vehicle pricing forms. Holds store exact itemized quote and frozen policy in transaction; confirmations do not reprice, extensions append a recalculated revision using original rates/policy and distances, retaining original quote. Previous reservations without snapshot cannot be extended automatically. Customer hold details show breakdown. Added arithmetic and database snapshot/extension tests. CI pending. Pre-hold quote acceptance, coupon codes, actual mileage settlement, jurisdiction-specific tax compliance and browser tests remain pending. No deployment.

- PR #10: corrected pricing settings to render as an independent form after the vehicle edit form; revision numbering now uses a current locking read to prevent stale transaction snapshots during concurrent extensions. CI pending.
