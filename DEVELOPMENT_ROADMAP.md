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
