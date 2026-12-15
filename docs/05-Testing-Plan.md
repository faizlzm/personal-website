# Testing plan
Status awal: NOT RUN seluruh test production. Prototype HTML bukan bukti hasil pengujian Laravel. Gunakan PHPUnit/Pest + Filament/Livewire testing helpers, browser Chromium/Firefox/WebKit jika tersedia, MySQL integration tests, Lighthouse, keyboard review. Test DB terpisah dan Storage::fake untuk unit/feature; staging real disk untuk integration.

| ID | Skenario | Expected | Trace |
|---|---|---|---|
| T01 | Guest buka admin, preview, Livewire action | Redirect login/401/403, no leak | FR-12,NFR-02 |
| T02 | User non-admin/inactive login atau direct request | Ditolak | FR-12 |
| T03 | Repeated login, invalid CSRF, logout, MFA/recovery | Throttle, 419 sesuai flow, invalid session, MFA enforcement | FR-12 |
| T04 | Home published content & hidden sections | Order baseline, nav matching, draft absent | FR-01,03,20 |
| T05 | Resize 320/375/768/1024/1440/2560 | Tidak overlap atau overflow; mobile navigation | FR-01 |
| T06 | Motion normal & reduced | Hero only plus marquee; static reduced; no pause button | FR-02,04,NFR-06 |
| T07 | Project create draft→preview→publish→unpublish | Public detail/filter correctly; draft 404 | FR-06,15,16 |
| T08 | Duplicate slug / invalid category / deleted category | Unique validation, publication blocked | FR-16,17 |
| T09 | Published record edit + Save Draft | Ditolak sampai explicit unpublish; Save & Publish atomic | FR-16 |
| T10 | Featured count/order / filtered pages | Max 6 Home; katalog all published, pagination 12 | FR-06 |
| T11 | Technology filter/category mutation | Hanya published, FK/taxonomy restrictions | FR-07,17 |
| T12 | Experience dates/current; education GPA | Invalid values rejected, precision display correct | FR-05,08 |
| T13 | Achievement multi image/PDF gallery, keyboard escape | Correct ordered evidence, no unavailable file | FR-09 |
| T14 | Certification missing document/issuer/date and bad expiry | Publish rejected; optional fields gracefully hidden | FR-10 |
| T15 | CV upload/activate/replace & direct old link | New active download, old unauthorized | FR-11,19 |
| T16 | Upload renamed PHP/HTML/SVG, malformed image, oversize, traversal | Rejected; no executable or path escape | FR-18,NFR-03 |
| T17 | Draft file UUID guessed, unpublished/deleted file access | 404 public; admin preview permitted; no-store | FR-16,18,NFR-01 |
| T18 | Media shared with public + draft; delete referenced media | Visibility rule enforced; delete blocked | FR-18 |
| T19 | XSS rich text, javascript URL, invalid hex/CTA | Sanitized or rejected, no script execution | NFR-03,FR-20 |
| T20 | Save content after cache warm | Fresh content after commit; rollback doesn't publish | FR-14–21 |
| T21 | Upload success, DB failure; physical delete failure | Cleanup/orphan log, no broken references | FR-18 |
| T22 | Dashboard counts & audit actions | DB-real counts, redacted history | FR-13,21 |
| T23 | Empty projects/certs/CV/contact | No fictional info, no broken action, nav correct | FR-06,10,11 |
| T24 | SEO title, description, canonical, noindex admin | Correct metadata; no draft in sitemap | FR-20 |
| T25 | Lighthouse mobile/keyboard/contrast | NFR-04–06 targets measured; document exceptions | NFR-04–06 |
| T26 | Staging PHP CLI/web + Composer + storage read/write, migrations | Actual platform compatible; no Node runtime | NFR-07 |
| T27 | HTTPS, /.env, /vendor, /storage/logs, draft media | No sensitive bytes or debug output | NFR-01 |
| T28 | DB+media backup restore staging, rollback release | Record counts, references, CV and image verify | NFR-08 |
| T29 | Audit repository and dependencies | No secrets, checks pass, lockfile reproducible | NFR-09,10 |

## Acceptance checklist before launch
All P0 FR tests pass; severity critical/high unresolved = no-go. Verify original content and publishing permission. Test direct HTTP access, not only hidden UI. Capture date, environment, browser, evidence and actual result for each test. Performance targets are goals, not guarantees. Retest PHP upload limits with maximum allowed batch and storage budget. Inspect hPanel CPU, RAM, inode/IO and PHP workers during realistic load; if resource limits reached optimize before release. No fake results in status report.
