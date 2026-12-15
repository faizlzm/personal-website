# Implementation roadmap
| Milestone | Deliverable / dependency | Gate |
|---|---|---|
| M0 | Baseline HTML and docs v1.0, confirm data/requirements | User approves rules & scope |
| M1 | Laravel 13 skeleton, PHP 8.4, MySQL, Filament 5, CI, auth | composer install, migrations, admin login, platform check |
| M2 | Migrations, enums, models, factories, policies, seed draft | FK, unique constraints, publish validation, media authorization tests |
| M3 | Public Blade from V3.5, photo, nav, filters, case studies | Responsive + reduced motion, empty states, published-only |
| M4 | Admin core resources, singleton pages, media, CV, dashboard | FR-12–21 test passes, no localStorage authority |
| M5 | Integration, security, accessibility, performance | P0 checklist green, backup restore |
| M6 | Staging Hostinger Premium + production release | SSH/PHP extensions/storage/config verified; rollback prepared |
| M7 | P1 enhancements | User prioritizes revision, drag-and-drop, JSON portability |

## Seed and migration plan
1. Framework users/migrations, actual MFA persistence as required by selected implementation. Never hardcode password or recovery codes.
2. media_assets, resumes, profiles, site_settings, sections, profile_stats, social_links.
3. project_categories, technology_categories, projects, technologies, project_technology, project_media.
4. affiliations, experiences, educations, achievements, achievement_media, certifications, activity_logs. Reverse dependency order for down.
5. Seed fixed section keys and theme; public copy from HTML as owner-approved baseline, photo imported only with authorization. Import rest as draft (no fake certification, no invented dates). Categories reviewed before publish. No mass publishing based on prototype status.
6. Confirm CampSpace vs Calmspace, actual CV, contact URLs, logos, project thumbnails, real award proof, skill list, dates and certs. Redact confidential data, especially internal work dashboards. Review accessibility alt text.

## Definition of done
Feature meets acceptance criteria, has tests, follows Laravel conventions, no secrets in repo, migration tested against target MySQL, reviewed security/validation/media, no regression to public design. Use branch per feature, PR or self-review, commit lockfiles, release tag, changelog. No destructive migration without verified backup. No promised go-live date until staging is validated.
