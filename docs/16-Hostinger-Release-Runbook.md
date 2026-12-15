# Hostinger deployment — staging first

Do not execute this runbook on the current development database. Paths and PHP executable below are illustrative; confirm them through hPanel/SSH. Do not expose the admin panel until MFA and all release gates in docs/15 pass. Keep `main` at its prior baseline until approval.

## 1. Hosting and layout
Confirm actual PHP 8.4 web/CLI, required extensions and disk/inode/memory/upload limits; check `php -v`, `php -m`, `composer2 --version` (use verified executable). Create isolated staging and production databases, users and protected directories. Set staging behind access control; robots is not access control. Confirm SSL. Preferred document root is `/actual/app/public` with application source outside it. If Hostinger cannot set that root, stop and plan a separately tested sibling-public_html layout with consistent Laravel public path for CLI and web; do not move project files to public_html. Do not deploy by simply cloning repository into public_html.

## 2. Assemble release
Use the exact approved commit. On a clean local or CI checkout, `composer install` and `npm ci`, run `php artisan test`, `composer audit --locked`, `npm audit --audit-level=high`, `npm run build`. Build assets and preserve matching `public/build/` (including manifest), even if ignored by git. Transfer source and public build via approved private repository or SFTP/SSH; don't ship .env, node_modules, dev DB, private media, logs, .git or test fixtures. Production does not require Node. Install dependencies on host from lockfile:

```sh
composer2 install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer2 check-platform-reqs --no-dev
```

Use actual host Composer/PHP commands. No composer update on production. Fill `.env` on server from `.env.production.example`, real HTTPS domain and distinct production DB credentials. Generate key once on a new empty environment only: `php artisan key:generate --force`; preserve existing keys across deploy/rollback. Ensure `storage/app/private`, `storage/framework/cache/data`, `storage/framework/sessions`, `storage/framework/views`, `storage/logs`, `bootstrap/cache` exist and are writable to PHP using least privilege. Never create a public media symlink. Verify `public/hot` and static `public/robots.txt` absent.

## 3. Database and application
Review migrations and back up target database plus private media before any schema change. For a fresh empty database only, initialize schema and baseline drafts/settings; inspect seeder before executing; never seed an existing production DB blindly. On upgrades use only reviewed migrations. In restricted staging/maintenance:

```sh
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate:status
# After verifying target and backup:
php artisan migrate --force
# FIRST install only, after review:
php artisan db:seed --class=PortfolioBaselineSeeder --force
# FIRST admin only, interactively, if none exists:
php artisan portfolio:create-admin
```

Implement and test MFA before exposing admin. Verify command availability with `php artisan list` and sync Filament assets (`php artisan filament:assets` if supported). Run `php artisan optimize` and, when available, `php artisan filament:optimize`. If cache build fails, clear relevant caches and resolve before release. Run `php artisan portfolio:preflight --production` after setup (strict command queries current DB read-only). A failing command blocks release. Production configuration should not be copied back to local development.

## 4. Smoke test and approval
Check via browser and HTTP status: home and /projects 200; missing page 404; /robots.txt and /sitemap.xml use real domain in production; staging blocked from public access and indexing; `/up` if configured; admin guest redirect and authenticated login/MFA; media upload and private preview; draft remains hidden; publish/unpublish using staging-only fixture; active CV downloads and inactive returns 404; direct sensitive paths unavailable; correct responsive layout at 320/390/desktop; no asset errors or debug traces. Verify `/.env`, `/composer.json`, `/storage/logs/laravel.log`, `/.git/config` never return actual private content. Review actual hosting logs and resource usage. Test backup restore. Do not use real user data as a disposable fixture. After owner supplies and approves content, repeat smoke and approve release. Maintain a rollback artifact and release record. Only then consider merging develop to main and tagging the approved release.
