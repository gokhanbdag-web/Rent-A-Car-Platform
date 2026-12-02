# Rent a Car development roadmap

1. Import isolated source and validate baseline.
2. Design vehicle, fleet and rental schema; replace villa demo data.
3. Adapt booking engine to date/time, fleet availability and pickup/return times.
4. Adapt admin, vendor and public UI, translations and SEO.
5. Add driver rules, extras, deposits, contracts, inspections and maintenance.
6. Validate payments, authorization, concurrency and full regression tests.
7. Configure independent deployment only after explicit approval.

## Scope decision
No branch or vehicle location management, geographic search, maps, or pickup/return branch selection. Vehicles belong directly to rental companies (or the single operator). Remove inherited villa location modules, routes, menus, filters, demo data and related schema dependencies during conversion. Customer billing addresses are unaffected. Implementation pending.
