# ADDEVA TRACE (staging)

Port of MONOPORT TRACE, with separate SQLite storage and development-mode cookies. This branch is not deployed by the website workflow. Do not merge this directory into a served document root. PHP-FPM availability, Nginx routing, database initialization, cleanup, authentication, privacy/consent integration and real browser tests must be completed before enabling collection.

- Public site: https://addeva.jp/trace-mode/ (authenticated; production and dev links), https://addeva.jp/trace-collect/ (POST collector, public tracking.js)
- Dashboard: https://dev.addeva.jp/trace/ (authenticated)
- Code: /opt/addeva-trace/{private,public}; writable data: /var/lib/addeva-trace; runtime config: private/config.php (not committed).
- Config example defaults to disabled. No credentials or data are included.
- Integration pending: add tracking.js to production common head only after verification. On actual successful contact API response only, invoke window.addevaTrace?.recordContactSuccess(); never send form fields or ticket IDs. Dev origin is rejected. Query parameters and private pages are excluded. Review current privacy and opt-out design before activation.
- Preserve 30-day retention and schedule cleanup before production collection. PHP syntax and end-to-end tests pending.
