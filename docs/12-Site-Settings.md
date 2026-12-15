# V0.7 — Site Settings & Configuration

Base: V0.6, commit `5126188` as reported by the owner. The package is built from the V0.1–V0.6 overlays, not a fresh GitHub checkout. The administrator theme remains independent of the public theme. No dependencies, authentication middleware, public route definitions, private disk setup, or existing CV workflow are replaced.

## Configuration modules

| Admin route | Purpose |
|---|---|
| `/admin/site-settings` | List the one seeded site configuration (ID 1) |
| `/admin/site-settings/1/edit` | General, Branding, SEO, Appearance tabs |
| `/admin/sections` | List the ten known sections; show effective visibility and rail status |
| `/admin/sections/{record}/edit` | Update section heading, subtitle, navigation label/visibility and numeric order |

Dashboard quick actions link to both modules. Existing activity logs receive action codes `update_site_settings` and `update_section`; summaries do not store raw form content. No create/delete operations are provided. All writes pass through `StudioSettingsService` and the existing `AdminGuard`, `PortfolioWriteLock`, `AuditService` and `PortfolioCacheService`. Only the singleton ID 1 is edited. `active_resume_id` is deliberately excluded: continue to use Resume / CV to activate a version.

### General and Branding

- Website name: brand accessibility label and `og:site_name`. The default title remains the profile name unless Default SEO title is set (project pages retain their own titles).
- Text logo: default `faiz.`; a final period is accent-colored. Image logo, when set, takes priority. Clear the image selection to return to the text logo.
- Footer text: optional; empty restores the default copyright line.
- Logo, favicon, social image: select uploaded JPEG/PNG/WebP assets from Media library. Existing private-file validation checks both allowed MIME and storage availability. PDF/SVG and missing files are rejected. Saving a branding image makes its referenced file publicly accessible; only choose assets intended for public use. Removing a reference hides the file only if no other public reference exists. No special ICO upload support is added; use a square raster image for the favicon.

### SEO and Appearance

- SEO title (160 characters), description (320), social image, existing canonical URL, escaped output. Individual project titles retain precedence. No analytics scripts, arbitrary HTML, custom JS or external URLs are accepted.
- Five hex tokens: accent, background, ink, soft, border. Defaults preserve the Warm Editorial palette. Public CSS consumes these tokens; decorative gradients and neutral shades remain intentionally warm. Admin retains the established Deep Navy theme. Check color contrast manually before publishing palette changes.
- Home animation toggle controls hero motion only; OS reduced-motion preference still applies. Affiliation marquee duration is independently configurable 12–60 seconds (24 default), higher = slower. No new visible pause button is added; existing reduced-motion behavior is retained.

### Sections and navigation

- Section keys are allowlisted and immutable. Home stays visible, first, and present in navigation. Edit Home copy in Profile, not Sections.
- Other sections use order values 1–1000; ties resolve by record ID. Default order remains Home, About, Affiliations, Experience, Projects, Skills, Education, Achievements, Certifications, Contact. Keep Affiliations before Experience for the agreed default. Use numeric ordering rather than drag-and-drop.
- Heading/subtitle overrides are optional. About and Contact retain Profile-based defaults; when an override is entered, it takes priority in the public section. Affiliations supports a heading and optional subtitle. Section number labels follow the visible public order, excluding Home and Affiliations.
- Show section: if false, section and associated navigation item are hidden. Existing media visibility rules still apply, and project catalogue/case studies remain separately public when published. Show navigation icon: hides only the icon, not the content; label is the accessible name and desktop tooltip, not persistent visible text. Affiliations has no icon by default; optional icon can be enabled. Home down arrow links to the first visible non-Home section.
- Changing settings does not publish draft projects or other draft records.

## Data dictionary addendum

| Table | Column | Type | Default | Validation |
|---|---|---|---|---|
| site_settings | brand_text | VARCHAR(40) NOT NULL | `faiz.` | required text, max 40 |
| sections | nav_label | VARCHAR(60) NULL | NULL | optional text, max 60 |
| sections | nav_visible | BOOLEAN NOT NULL | true | Home forced visible, Affiliations seeded false |

Migrations `2026_12_15_000022_*` and `2026_12_15_000023_*` are additive. The second migration backfills existing Affiliations navigation to false to preserve the original rail. The revised baseline seeder applies this same default only when creating new records; do not reseed the existing dev DB. No existing columns, rows, or files are deleted by the up migrations. The down migrations remove only the added columns (and their new settings values); coordinate code rollback and backup before use. MariaDB DDL may auto-commit; do not blindly retry a partially failed migration.

## Acceptance checklist

1. Backup the development database in hPanel/phpMyAdmin, and verify Laravel uses only the dedicated portfolio development DB, not another website database. Keep the local private media directory backed up separately. Stop the dev server before copying.
2. Apply overlay and run commands in the package README. Verify the two migrations and four new admin routes; existing content counts should remain unchanged. If a migration or route fails, stop and inspect its first error.
3. Confirm settings form displays defaults, `Site settings` and `Sections` sidebar items, dashboard quick actions, and V0.7 workspace label.
4. Edit temporary SEO title/footer and preview Home, then restore the original values. Set hero animation off/on and check motion; change marquee duration and restore 24. Check desktop and mobile when a real/test affiliation exists.
5. Hide About from navigation only (content remains), then hide section (content and navigation disappear). Restore both. Reorder two sections and confirm order/numbering, then restore default order. Home must remain first and visible; confirm catalogue is still accessible.
6. Use disposable non-sensitive images if testing branding; verify public logo, favicon, OG tag and file access; clear references, remove disposable asset if unused. Real profile photo, certificates and CV remain deferred. If dev uses remote Hostinger DB, media bytes still reside in the local Laravel storage unless deliberately deployed; metadata alone is not a file backup.
7. Verify Activity Log records settings/section updates, and verify normal project/media/CV screens still work. Re-run full tests and Composer audit. Do not merge until checks pass. Existing V0.6 manual media workflow still needs verification if not already exercised.
8. Hostinger compatibility is a deployment target, not a verified runtime result. Keep PHP version/extensions, private storage, APP_URL, MariaDB migration, Vite build and document root verification in the staging/release checklist. Do not point production at the development DB or expose storage/app/private.

## Test scope

15 new `StudioSiteSettingsTest` methods: baseline, SEO escaping, appearance tokens, input validation, protected fields, section visibility, order, image references, invalid image rejection, cache invalidation, admin routes, authorization, and three Livewire edit flows. `StudioDashboardTest` now expects V0.7 and both configuration quick actions. Target after merge: 76 passed tests (61 previous + 15 new); assertion count to be determined by the actual test run. Static PHP lint does not prove Blade compilation, MariaDB or Livewire behavior.
