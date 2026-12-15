# Hostinger Premium deployment runbook (draft)
## Preflight — mandatory, not yet performed
Verify actual subscription limits and web/CLI PHP 8.4 availability in hPanel (plan versions differ). Enable SSH, check `php -v`, `php -m`, `composer2 --version`, `composer2 check-platform-reqs` after installing dependencies. Confirm required PHP extensions from Laravel/Filament lockfiles (PDO MySQL, mbstring, intl, fileinfo, openssl, XML, ctype, curl, tokenizer, DOM, session, etc.), GD/WebP or supported image optimizer, disk/inodes, PHP memory/time/upload/post limits. MySQL version/SQL mode and FK/constraints validated on actual server. Do not assume Linux paths, document root editing, symlinks, cron minimum interval or resource capacity until tested. Verify SSL and backups. No VPS/daemon required by design.

## Prepare local/CI
Use PHP 8.4 and Composer 2, initialize Laravel 13 and install Filament 5 using official install guide and resolve dependencies. Pin compatible versions via composer.lock/package-lock.json. Run `composer validate`, `composer audit`, `npm ci`, `npm run build`, `php artisan test`, style checks and production artifact smoke test. Build assets locally, include public/build manifest and Filament assets. Do not ship node_modules, test fixtures or .env. Keep git private, production credentials outside repo. Production no Node runtime. Use sync queue, no Redis, no supervisor.

## Directory layout
Preferred: webroot points directly to `<app>/public` if host allows it. Alternative (confirm hPanel behavior): sibling directories within domain; app source/config/private data outside public_html. Copy only public assets to public_html; adapt existing Laravel 13 public/index.php bootstrap/autoload/maintenance paths to sibling `portfolio`, and configure application's public path consistently for both HTTP and CLI (including Vite manifest and Filament assets). Test rather than assume a stock index.php works. Do not move .env or vendor into public_html; do not symlink private media.
```
<domain>/portfolio/{app,bootstrap,config,database,resources,routes,storage,vendor,.env,artisan}
<domain>/public_html/{index.php,.htaccess,build,css,js,images,robots.txt}
```
If neither safe layout works, stop deployment and resolve hosting configuration. For media, use private controller so storage:link is not required for confidential files. If a truly public disk is introduced later, only link that disk and verify correct target.

## Production environment (example, fill secure values server-side)
```dotenv
APP_NAME="Faiz Portfolio"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
APP_KEY= # generate once, preserve across releases and backup securely
DB_CONNECTION=mysql
DB_HOST= # hPanel actual host
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
LOG_CHANNEL=daily
LOG_LEVEL=warning
```
Check Laravel config keys against generated project; private disk root and session settings explicit. No public registration. Use MFA, strong password, secure backup of recovery codes; establish admin through protected command or Filament make:user followed by admin activation and MFA. Do not share real .env in chat or Git.

## Deploy sequence (commands illustrative, use verified PHP CLI and app path)
1. Create MySQL DB/user with appropriate permissions, set HTTPS/domain. Back up old DB and storage (if any), prepare rollback artifact, deploy staging first.
2. Upload release outside webroot and compiled public assets. Run `composer2 install --no-dev --prefer-dist --optimize-autoloader --no-interaction` with production PHP; `composer2 check-platform-reqs`. If host resource limits prevent install, prepare vendor in compatible Linux build environment and verify again on host.
3. First installation only: `php artisan key:generate --force` if key empty. Preserve on all updates. Configure writable storage/bootstrap/cache with least privilege, no chmod 777. `php artisan optimize:clear` in controlled window; note it may clear app cache; ensure session preserved separately.
4. Run `php artisan migrate --force` only after backup and reviewed migration. First install seed only baseline settings and validated draft records via explicit seeder (idempotent, no credentials). Never run migrate:fresh in production.
5. Publish/sync Filament assets using the command documented for installed version (check `php artisan list`); verify actual public path. Build assets must match manifest; ensure index.php/.htaccess are correct. Enable maintenance if necessary for non-atomic shared-host deployment, keep maintenance minimal. `php artisan optimize` after env and paths final, verify route cache compatibility; if fails, clear and resolve. Filament optimize only if supported.
6. Smoke: /up, home, /projects, project slug, admin login+MFA, upload PDF/photo, private preview, publish/unpublish, CV download, no .env/log access. Check console, error logs, hPanel resource usage. `php artisan up` if maintenance used; recheck public endpoints.
7. Use hPanel cron only if necessary for scheduled cleanup/backup, command uses actual PHP path and app/artisan. No queue daemon. Avoid overlapping cleanup; verify cron frequency permitted. Backup DB + private media consistently to protected off-host location, encrypt where appropriate, record restore steps. Do not rely on provider backup frequency alone.

## Rollback and operations
If smoke fails: maintenance, restore prior source+assets+lockfiles (matching manifest), revert config as required, restore verified consistent database+media backup when schema incompatible (warn about post-backup changes), clear/rebuild caches and smoke again. Prefer forward-compatible migrations for later releases. Keep stable APP_KEY and private storage across updates. Review logs, rotate sensitive credentials if exposed, update supported dependencies after staging. No guarantee of package compatibility until T26–28 pass.

## Official documentation (verified 15 December 2026)
- Laravel deployment: https://laravel.com/docs/13.x/deployment
- Laravel file storage: https://laravel.com/docs/13.x/filesystem
- Filament 5 installation: https://filamentphp.com/docs/5.x/introduction/installation
- Filament 5 testing: https://filamentphp.com/docs/5.x/testing/overview
- Hostinger resource limits: https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/
- Hostinger SSH: https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger/
- Hostinger Composer: https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/
- Hostinger PHP extensions: https://www.hostinger.com/support/4667515-how-to-manage-php-extensions-and-options-in-hostinger/
- Hostinger cron: https://www.hostinger.com/support/1583765-how-many-cron-jobs-can-you-set-up-in-hostinger/
