# Rent a Car feature inventory

Status: inherited code, not yet validated for vehicle rentals.

- Inherited: installer, authentication, single/multi-vendor modes, CMS, themes, translations, payment adapters, finance, notifications.
- Planned: vehicle brands/models, fleet units, hourly pickup/return, availability, pricing, extras, driver eligibility, deposits, inspections, maintenance, contracts, reporting.
- Completed: local source isolation; deployment scripts removed; remote update checker disabled.
- Tested: see local validation results; no production certification.

## Scope decision
No branch or fixed vehicle location management, geographic vehicle search, or pickup/return branch selection. Customer-selected delivery and return addresses are supported in scope, with address autocomplete, separate pickup/return addresses, selected address and coordinates stored per reservation. Use OpenStreetMap-based address autocomplete, reusing the existing Villa implementation where suitable. Google Places and Google Maps APIs must not be used. Optional delivery fees remain a design decision. Public Nominatim must not be used for client-side autocomplete; verify the inherited provider and its usage policy before integration. Vehicles belong directly to rental companies (or the single operator). Remove inherited villa geographic listing modules, routes, menus, filters, demo data and related schema dependencies; assess existing autocomplete code for reuse in delivery address selection. Customer billing addresses are unaffected. Implementation pending.

Delivery address autocomplete is exposed exclusively in the reservation form, not in homepage search, vehicle listings, filters, vehicle editing or standalone admin location modules. Selected delivery address is stored with the reservation and displayed in its details. OpenStreetMap-based provider only. Implementation pending.
