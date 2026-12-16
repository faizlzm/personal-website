# V0.9 — Deployment preparation

## Scope and release gate
This feature adds an inspection-only CLI, a blank production configuration example, CI verification, and operations runbooks. No live deployment, migration, seed, publication, account creation or media import is performed by the overlay. V0.8 remains unchanged. PHP 8.4, Laravel 13, Filament 5, MySQL/MariaDB, a single Hostinger shared-hosting server, and locally/CI-built Vite assets are the target. Actual subscription capabilities are not yet verified.

## Preflight
`php artisan portfolio:preflight` inspects effective configuration, PHP extensions, local paths, Vite manifest, routes and public tree. Local production-only differences are warnings. In local mode database inspection is skipped unless `--database` is supplied. `--production` forces production config checks but does not connect to a non-production environment unless `--database` is also supplied. Actual `APP_ENV=production` automatically applies strict checks and reads the configured DB. Database operations are SELECT/schema inspections only; no credentials, key, admin identity or exception details are printed. Exit 1 means blocking failure; exit 0 is not production approval. Storage permissions are CLI checks, not web-user tests. Public scanning is a heuristic, not proof of webserver isolation. No public `storage` symlink is needed: protected media uses controllers. Check PHP upload/post limits and web GD separately in hPanel (PDF 10 MB, image 5 MB, recommend upload limit >= 10 MB and post limit >= 16 MB, memory >= 256 MB if plan permits).

## CI
`.github/workflows/portfolio-ci.yml` runs on main, develop, feature branches, and pull requests to main/develop. It uses temporary SQLite in memory, no deployment credentials, no production connection, read-only repository permission, lockfile installs, tests, Composer and npm audits, production assets, view/route cache checks. It does not deploy. npm audit blocks high/critical findings; lower findings still need review. Third-party action tags are conventional version tags, not immutable commit pins; review and pin trusted SHAs before a sensitive release workflow. Confirm workflow result on GitHub. Keep `phpunit.xml` forcing APP_ENV testing, DB_CONNECTION sqlite, DB_DATABASE :memory:, DB_URL empty, CACHE_STORE array; never point tests at hosted data. CI does not establish MariaDB compatibility or browser behavior.

## Production security gates (manual and mandatory)
- Public document root must expose only Laravel public files, never project root, `.env`, logs, backups, vendor, or private media. No symlinks in public for this app. Verify web and CLI PHP independently, including Composer platform requirements.
- HTTPS valid, secure cookies, debug disabled, no staging indexing, no public registration, admin-only access. Verify HTTP redirects at hosting layer; enable HSTS only after HTTPS is confirmed and scope reviewed. Review CSP separately in staging (Livewire/Vite/inline CSS may need allowances); do not add a blanket policy that breaks the panel.
- MFA is not implemented in the initial single-administrator release. The owner has explicitly deferred MFA to a future security enhancement. Production approval requires a strong unique administrator password, HTTPS, secure session cookies, login rate limiting, no public registration, active administrator authorization, and verified private media protection. Additional hosting-level access restrictions should be considered where compatible with Filament and Livewire. The residual risk of password-based authentication must be acknowledged.
- Test private media access as guest, admin and inactive admin; verify no direct public storage URL exposes drafts. PDF download only. Do not disable TLS verification or use chmod 777.
- Separate production DB and user from remote development DB, with credentials stored on server. Keep backups off webroot; do not use the local `.env` in production. Restore test and content approval required before release.

## References
- Laravel deployment: https://laravel.com/docs/13.x/deployment
- Filament deployment: https://filamentphp.com/docs/5.x/deployment
- Filament MFA: https://filamentphp.com/docs/5.x/users/multi-factor-authentication
- Hostinger SSH: https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger/
- Hostinger Composer: https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/
