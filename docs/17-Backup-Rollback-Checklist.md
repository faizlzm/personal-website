# Backup, restore and release checklist

## Consistent backup
Before deploying, stop writes (maintenance/access restriction; wait for active uploads/jobs), then export target database using Hostinger tools or compatible MariaDB/MySQL dump utility with secure credential handling (no password in CLI arguments). Back up `storage/app/private` together with database and current release code, matching built assets, lockfiles, and server configuration including APP_KEY. Store encrypted or protected off-host copies, never in public_html or Git. Record timestamp, release commit, database name (not password), file counts, checksum and restore owner. Provider backup alone is not sufficient. Restore database and media into a separate isolated instance first, check DB/media consistency, admin access and CV; do not overwrite production for a drill.

## Rollback
If release fails, restrict traffic and writes. Save current failure logs privately and identify the last good release. Restore prior source, matching public assets and vendor from matching lockfile; keep APP_KEY and media. If schema/data changes are incompatible, restore the verified matching database/media snapshot together after assessing post-backup data loss and getting owner approval. Do not blindly run migrate:rollback or migrate:fresh. Clear/rebuild config, route, view and Filament caches as needed; verify strict preflight and browser smoke; reopen traffic only after success. Record incident and fix forward on a feature branch.

## Approval checklist
- [ ] All automated tests pass on local and CI; dependency audits reviewed.
- [ ] PHP 8.4, extensions, MariaDB and actual webroot confirmed in staging.
- [ ] Separate staging/production DB and media paths; no secrets in source or artifacts.
- [ ] Production HTTPS, cookie, debug, robots and sitemap behavior verified.
- [ ] Administrator login, authorization, rate limiting, logout and private media protection verified; no public registration.
- [ ] Owner acknowledges that MFA is deferred and accepts the residual password-based authentication risk.
- [ ] Backup and restore rehearsal completed; rollback artifact retained.
- [ ] Strict preflight and browser/authorization checks passed.
- [ ] Owner reviewed profile, CV, proof, project content and publication choices.
- [ ] Approved release commit recorded, main/tag only after approval.
