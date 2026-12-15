# V0.4 Admin Dashboard & Theme

## Scope
Native Filament admin panel (`admin`), one full-width custom widget (`StudioOverview`), grouped navigation, custom logo and additive admin stylesheet, public website shortcut, a read-only data projection. No new routes, tables, permissions, dependencies, seeding or uploads. Future editors and media resources intentionally absent.

## Architecture
`AdminPanelProvider` preserves login/auth middleware and registers the widget, render hooks and StudioNavigation. `StudioOverview::canView()` checks the active admin panel and the existing database-backed AdminGuard. `getViewData()` authorizes again; `StudioDashboardService::snapshot(User)` also enforces AdminGuard before any domain query. No Livewire write methods or public mutable model properties are exposed. Views escape user-facing text. Public preview photo uses `PortfolioQueryService` / the protected public media route. No raw file paths, summary text or credential IDs are displayed.

## Reporting rules
- Total: non-deleted rows of Project, Experience, Achievement, Certification, Technology, Education and Affiliation; no category records, media or profiles in denominator.
- Published: model `published()` scope and published category for project/technology. Draft: stored draft state. Pending: total minus published minus draft; for example future publication or category unavailable. Pending is not a database enum. Section visibility and featured filters are separate. Hidden sections may have published records.
- Readiness: profile photo exists, at least one valid cover/screenshot per project, at least one cover/evidence file per achievement, certification document exists, active resume PDF exists. Paths and MIME metadata are checked through existing `PrivateMediaFiles`; file content and authenticity are not verified. Missing files across local/remote storage are flagged. Zero-record groups are excluded from applicable count. All non-deleted draft and published content is included in readiness.
- Recent activity: latest eight by ID, fixed label mappings, escaped actor and date. No summary body or secret fields.
- Queries are uncached and executed on dashboard request; publication counts are separate aggregate queries, readiness relations eager-loaded. Suitable for portfolio-sized data; profile and optimize with the actual remote DB if it becomes slow. No polling.

## Integration
See package README: preserve provider, replace widget list, register logo/render hooks and navigation, add independent Vite CSS input. Existing Filament stylesheet remains; custom CSS only targets the admin panel / studio classes. No frontend CSS or route changes. The native dashboard header remains, and new editor actions are shown as unavailable until their modules exist. Profile photo remains optional.

## Verification
`StudioDashboardTest`: seeded snapshot, publication states, media readiness / active resume, bounded audit events without summary, dashboard rendering, guest/nonadmin, inactive admin, login and public separation. Use in-memory SQLite before any tests. Then run full regression, Composer audit, and manual checks at desktop/tablet/mobile and with sidebar collapsed. Verify login/logout and website link. Production security, database TLS and actual Hostinger runtime remain V0.8/V1.0 checks.
