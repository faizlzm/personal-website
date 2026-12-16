# Hostinger Deployment — Final Integration

## 1. Scope

Deploy the single-administrator Faiz Portfolio and Faiz Studio application to Hostinger.

Production domain: https://faizlzm.com

The initial release uses Laravel and Filament authentication with active administrator authorization. MFA is deferred to a future security enhancement by owner decision.

Production approval still requires all applicable security, backup, and browser verification checks.

## 2. Hosting layout

Private application root:

`$HOME/faiz-portfolio`

Public document root:

`$HOME/domains/faizlzm.com/public_html`

Existing applications that must be preserved:

- beautycontest/
- pu/
- pupr/
- surat-teguran-djps-pu/

The existing `$HOME/laravel-app` directory belongs to a separate application and must not be modified.

Never copy the entire Laravel project into public_html.

## 3. Release preparation

Use an approved commit and verify:

- All automated tests pass.
- Composer and NPM dependency audits are reviewed.
- Vite production build succeeds.
- GitHub Actions CI passes.
- Local deployment preflight passes.
- The production environment and database remain separate from development.

Build assets locally or through CI.

Production does not require Node.js.

Transfer release files through SSH or SFTP with checksum verification.

Never transfer local environment credentials, development databases, private media fixtures, node_modules, logs or Git metadata to the public directory.

## 4. Backup preparation

Before updating the server:

- Confirm the actual application and public directory paths.
- Record the current release commit.
- Back up the current application source and configuration.
- Back up the production database and private media.
- Back up existing root-level public_html files.
- Record the current HTTP behavior of existing applications.
- Store backups outside public_html.
- Verify backup integrity and maintain a restore procedure.

Do not delete, overwrite or synchronize existing application directories.

## 5. Application update

Install production dependencies using the existing lockfile.

```sh
composer2 install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer2 check-platform-reqs --no-dev
```

Use the verified Composer executable available on the server.

Preserve the existing production environment file and APP_KEY.

Do not regenerate APP_KEY on an existing installation.

Review migration status before applying any new migration.

Do not repeat baseline seeding or administrator creation on an initialized production database.

## 6. Public path configuration

Configure APP_PUBLIC_PATH in the server environment file using the verified absolute path to:

`$HOME/domains/faizlzm.com/public_html`

The application uses the standard Laravel public directory when APP_PUBLIC_PATH is not configured.

Clear configuration cache after changing the environment.

Verify the effective public path through Artisan before publishing assets.

## 7. Public files integration

Deploy the Hostinger-specific entry point:

`deploy/hostinger/index.php`

Deploy the Hostinger-specific rewrite configuration:

`deploy/hostinger/.htaccess`

Copy the approved Vite build directory and required public assets to the actual document root.

Publish or synchronize Filament assets after verifying the effective public path.

Expected portfolio-owned public files and directories:

- index.php
- .htaccess
- favicon.ico
- build/
- css/
- js/
- fonts/

Preserve existing application directories and hosting validation paths.

Move the obsolete default.php to a verified private backup location if it is still present and no longer needed.

Never create a public symlink for private media.

Verify that no sensitive files, application source, database dumps, logs or credentials are exposed.

## 8. Application verification

After public integration:

- Verify PHP CLI and web PHP compatibility.
- Verify the actual public path.
- Verify Vite manifest and assets.
- Verify Filament CSS, JavaScript and fonts.
- Clear or rebuild application caches as needed.
- Run strict deployment preflight.

```sh
php artisan portfolio:preflight --production
```

Resolve all blocking failures before release.

The shared-webroot preflight excludes the four known existing application directories. It does not certify the security of those applications.

## 9. Browser smoke testing

Verify the following:

- Homepage and projects catalogue return successful responses.
- Missing routes return the correct 404 response.
- Robots and sitemap use the production domain.
- HTTPS and secure session cookies work.
- Administrator login and logout work.
- Guest and unauthorized administrator access are denied.
- Login rate limiting is effective.
- Filament and Livewire requests work.
- Media uploads and private previews work.
- Draft content remains private.
- Publication updates appear on the public website.
- Active CV downloads work.
- Sensitive files cannot be accessed through the public domain.
- Public and admin layouts work on mobile and desktop.
- No unexpected browser console errors or debug traces appear.

Use controlled test fixtures. Do not use production content as disposable test data.

## 10. Existing application verification

Verify that the following applications continue to work:

- /beautycontest/
- /pu/
- /pupr/
- /surat-teguran-djps-pu/

Check representative nested routes and assets, not only each application homepage.

Compare results with the recorded pre-deployment baseline.

If regression is detected, stop and restore the previous root configuration.

## 11. Release approval

Initial production release requires:

- All automated checks passing.
- Successful browser and authorization checks.
- Verified backup and restore readiness.
- Existing applications unaffected.
- Owner-approved portfolio content.
- Explicit acknowledgment that MFA is deferred.
- Recorded release commit and rollback procedure.

Keep main at its prior baseline until release approval.

Merge and tag the approved release only after the final verification is complete.