# Rent a Car feature inventory

Status: inherited code, not yet validated for vehicle rentals.

- Inherited: installer, authentication, single/multi-vendor modes, CMS, themes, translations, payment adapters, finance, notifications.
- Planned: vehicle brands/models, fleet units, hourly pickup/return, availability, pricing, extras, driver eligibility, deposits, inspections, maintenance, contracts, reporting.
- Completed: local source isolation; deployment scripts removed; remote update checker disabled.
- Tested: see local validation results; no production certification.

## Scope decision
No branch or vehicle location management, geographic search, maps, or pickup/return branch selection. Vehicles belong directly to rental companies (or the single operator). Remove inherited villa location modules, routes, menus, filters, demo data and related schema dependencies during conversion. Customer billing addresses are unaffected. Implementation pending.
