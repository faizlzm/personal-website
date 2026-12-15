# V0.6 — Media & Documents

Base: V0.5, user checkpoint 553d3bd. Uses existing media_assets, resumes, project_media, achievement_media, site_settings and content foreign keys. No migrations, composer/npm dependencies or new public routes. Filament v5 native resources, existing V0.4 theme.

## Workflow

- Media & documents / Media library (`/admin/media`): searchable table; MIME filter; size, alt text and current reference visibility; open file through the existing authenticated preview route; edit alt text; delete only when unreferenced. Upload media (`/admin/media/create`) accepts one file at a time. A successful upload does not automatically make it public.
- Personal content / Profile / Identity: select Profile photo, set horizontal/vertical alignment 0–100 (50 centered), save. Profile changes are immediately public. Photo is not cropped destructively.
- Portfolio / Projects: create a draft and save. Edit and select Cover image, or use Manage gallery on the edit page (top action). Choose up to 20 images, add label/caption and drag to order. Save the dialog separately from main form. Publish category first, then publish project; existing V0.2 validations remain authoritative.
- Credentials / Achievements: save draft, edit, Manage evidence (up to 20 images/PDFs), or select cover. Unpublish first to change gallery/evidence on published records. Select logos or technology icons in existing editors. Certifications: select thumbnail and certificate file in Credential & evidence; keep credential ID private unless intended for public view.
- Resume / CV (`/admin/resumes`): upload PDF to library, create version with PDF and optional issue date, then Activate. Activation replaces active pointer; older versions remain inactive. Deactivate removes public CV availability; delete only inactive version (does not delete PDF). Library can delete PDF only when no reference remains. Never use CV PDFs in unrelated public references; shared assets may be visible through another public record.
- Quick actions Upload media and Update CV now enabled. Activity Log records upload, metadata changes, gallery changes and resume actions. Labels/metadata are not raw audit summaries.

## File storage and security

Existing V0.2 MediaService validates JPEG/PNG/WebP/PDF, MIME and extension, max 5 MiB images / 10 MiB PDF, image pixel cap 12 million and max side 6000 px, re-encodes image to WebP (max 1920 px long edge, quality 82), and makes a max 480 px thumbnail. PDF validation is MIME/header validation, not malware scanning or full document parsing. PDFs are served as downloads. No SVG, executable types or original image metadata. `storeFiles(false)` passes a temporary upload to the existing MediaService, and path tampering protection rejects existing client-supplied paths. Use local private disk for Livewire temporary uploads, not a public disk. Do not turn on Filament page-wide DB transactions for the upload page; the core upload service manages its own transaction and cleanup.

Physical file path `storage/app/private/media/<uuid>/original.webp` or `original.pdf`, plus `thumb.webp` for images. Never expose private files via public symlink, public document root or direct storage URLs. MediaVisibilityService decides access from live references, including content visibility. MediaService prevents deletion while referenced even by soft-deleted content. Draft-only gallery updates are atomic under existing write lock and audit/cache services; gallery link IDs are recreated, not preserved. Metadata updates apply to all usages of a shared asset. Resume versions are immutable; create a new version to change PDF or version label. No full malware scan, bulk uploader, grid thumbnail layout, physical crop tool, restore UI or multi-admin conflict detection.

## Local development vs Hostinger

Your development app uses remote MariaDB on Hostinger but PHP writes files to the local Windows filesystem. A database backup does not include those files. Use a separate dev DB; do not point a deployed production app at the dev DB while uploading locally. At production release, use a production database on Hostinger and copy approved media files (entire `storage/app/private/media` tree, preserving paths/UUIDs) together with corresponding DB records, or upload content anew using deployed admin. Back up DB and physical files together. Keep Laravel project/private storage outside public document root, expose only public directory, ensure writable storage/bootstrap/cache, use local disk and compatible PHP version/extensions. No storage:link is required for these protected media routes. Do not commit personal images, certificates or CV files. Review remote database IP allowlist and remove dev access when no longer needed. Actual hosting runtime and upload limits must be verified in hPanel at release.

Suggested local settings: PHP upload_max_filesize=10M (or 12M), post_max_size=16M or larger, memory_limit=256M (subject to hosting constraints). Ensure GD WebP and fileinfo are available. Livewire temporary upload limit must allow 10 MiB, temporary disk local (set FILESYSTEM_DISK=local; inspect config if Livewire was customized). Restart `php artisan serve` after php.ini changes. EXIF orientation may require preparing the picture before upload; existing core re-encodes pixel data without an explicit EXIF orientation correction.

## Tests

Keep phpunit.xml DB_CONNECTION=sqlite, DB_DATABASE=:memory:, DB_URL empty, force=true, APP_ENV=testing. Tests guard the effective driver and database before migrations. Run `php artisan config:clear`, then `php artisan test --filter=StudioMediaDocumentsTest` (11 new cases), `php artisan test` (61 target based on prior 50), and `composer audit`. Tests not executed in package builder (no Laravel runtime/vendor, Composer, GD or PDO drivers). Manual test with disposable image/PDF: upload, preview, link to draft, reject delete while referenced, publish category and project if testing publication, verify public result, unpublish, detach, delete test file, verify activity log. To test CV, use only a disposable PDF explicitly safe to expose; activation makes it public. Deactivate/remove version and then delete PDF. For actual profile/CV wait until ready. Avoid re-seeding/migrate:fresh on remote database.

## References for implementation

- https://filamentphp.com/docs/5.x/forms/file-upload — storeFiles(false), path tampering protection, file size and preview behavior.
- https://filamentphp.com/docs/5.x/resources/creating-records — custom record creation.
- https://filamentphp.com/docs/5.x/actions/modals — action schema and form state.
