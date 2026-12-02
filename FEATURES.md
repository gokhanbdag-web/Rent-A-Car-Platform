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

## Fleet schema
- Implemented, pending integration and database verification: vehicle model catalog, plate-level fleet units, rental allocation time windows and indexes. No branch or geographic vehicle fields. Legacy booking linkage is transitional; transaction locking and application integration remain pending.

- Added MySQL 8 fleet migration smoke CI, including repeat application and multiple plates per model; results pending.
