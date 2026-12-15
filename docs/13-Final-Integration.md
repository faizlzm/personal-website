# V0.8 — Final Integration & Quality Assurance

Baseline: V0.7 / `dc29846` on `feature/final-integration`. This additive release introduces no schema or dependency changes. Preserve the existing publication service, policies, private media disk, admin access and Warm Editorial theme.

## Integration contract

- Admin create → draft; publication through the existing authorized service, with category and required evidence checks. Published edits are live; unpublish before private edits. Public detail, catalogue, sitemap and media endpoints all reflect current publication state. The existing admin media preview remains private; this release does not add a separate full-page draft preview.
- `/sitemap.xml` uses the same project publication query as the catalogue. Home and catalogue are always included; project URLs are listed only when their project and category are published and not deleted, with publication time reached. Hiding the home projects section does not hide the catalogue. Sitemap lists up to 49,998 project URLs plus two fixed URLs; if the site grows beyond that, implement a sitemap index. Sitemap deliberately has no private files, admin routes or CV URLs.
- `/robots.txt`: development/staging (APP_ENV other than production) disallows crawling; production disallows `/admin` and advertises sitemap. Robots directives are not access control; keep staging behind access restrictions if it is online. Remove the Laravel skeleton's static `public/robots.txt` so the route is actually used, including on Hostinger. Do not expose the project root.
- Canonical and `og:url` use `APP_URL`, which must be an HTTP(S) origin (no subdirectory, query, credentials or fragment). For the local site use `http://127.0.0.1:8000`; production uses the verified HTTPS domain. Category/page URLs are self-canonical, tracking parameters are ignored, invalid and out-of-range pages return 404. Existing SEO text, favicon and OG image settings remain.
- Public HTML and discovery routes send no-store, nosniff, SAMEORIGIN and strict-origin-when-cross-origin. Nonproduction adds noindex. Existing media controller keeps its stricter CSP/sandbox and no-store/noindex; no weakening of admin auth or CSRF. Global CSP/HSTS, host restriction, TLS and admin-specific headers require staged verification; not claimed as complete here.
- Custom 403/404/419/500 views use no Vite, models or database queries. They do not display exception details. In local debug mode Laravel may show the debug exception instead of the 500 page; test with APP_DEBUG=false. Do not enable debug in production.
- Affiliation marquee is opt-in to motion via browser JS capability/preferences, with a pause/resume control, scrollable static fallback and no duplicate accessible content. Hero background animation ends after 4.5 seconds. Mobile rail gains larger touch targets and footer clearance; focus and text wrapping are improved. Admin UI adjustments are additive to native Filament.
- Performance: sitemap fetches only project slugs, no gallery, technology or media eager loads. No public HTML or visibility caching is introduced: drafts and revoked media must not leak via stale caches. Browser performance and MariaDB query timings still need measurement on staging.

## Manual acceptance checklist (development only)

Do not publish existing seeded drafts merely to test. Use throwaway non-sensitive fixtures in an isolated local/testing environment. The automated suite uses SQLite in memory and fake file storage. If manually testing with the dedicated remote development DB, back up DB and local private media first; use only temporary data and clean it through normal admin actions. No reset/reseed of the remote DB.

| ID | Check | Expected |
|---|---|---|
| INT-01 | Dashboard → Profile; save a temporary headline in isolated test; restore | Public home changes immediately, audit recorded |
| INT-02 | Temporary category + image + draft project; preview; publish; edit; unpublish | Draft detail/media unavailable publicly; admin media preview only; published case study, catalogue, sitemap and media visible; removal immediate |
| INT-03 | Admin dashboard, profile, project editor, media and settings at 1440/768/390/320px | Forms usable; sidebar scrolls; no clipped critical actions; native validation remains |
| INT-04 | Public home/projects/detail at those widths, keyboard Tab/Shift+Tab, reduced motion | Focus visible, skip link works, nav reachable, motion pause/resume; no horizontal body overflow |
| INT-05 | Unknown slug and unauthorized preview; automated 419/500 | Correct HTTP status, branded message; no exception data in non-debug mode |
| INT-06 | `/robots.txt`, `/sitemap.xml`, HTML head; check via DevTools Network | Correct content types, canonical origin and query handling, only public URLs; dev noindex |
| INT-07 | Incognito `/admin`, preview URL, unpublished project and media, inactive administrator tests | Login required or denied; draft media never public; no-store and noindex media |
| INT-08 | Network/Performance DevTools on home and catalogue, Lighthouse on staging | No missing assets, no uncaught JS, record measured load and accessibility scores; no fabricated targets/results |
| INT-09 | Run targeted and complete tests, Composer audit, Vite build | All green; no new advisories reported; no unexpected changes |
| INT-10 | Review admin guide and release checklist | Owner can manage content and understands visibility rules |

## Release gate

V0.8 is accepted only after full tests, real Blade/Livewire rendering, local manual checks and build pass. Record actual results and commit reviewed files. Do not merge to main or deploy before V0.9 readiness and V1.0 release. Actual MariaDB query timing, PHP extension and hosting configuration, backup/restore rehearsal, MFA verification and production smoke tests remain separate gates. No actual photo/CV is required for code integration; real content can remain unpublished.
