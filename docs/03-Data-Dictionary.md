# Data Dictionary & ERD

21 tabel domain (termasuk users). Laravel framework tables dan storage MFA mengikuti migrasi package; tidak dihitung dalam ERD domain. Semua definisi berikut adalah rancangan migrasi, belum SQL yang dieksekusi.

## Conventions
- InnoDB, utf8mb4; BIGINT unsigned PK. DATE tidak punya zona; DATETIME UTC. Boolean map ke MySQL TINYINT(1). Singleton profiles/site_settings id=1 dijaga service dan constraint bila didukung.
- NOT NULL/NULL sebagaimana tabel. Semua FK RESTRICT kecuali CASCADE/SET NULL yang disebutkan; soft delete tidak memicu FK cascade. Pada hard purge, pivot boleh cascade, media tetap diproteksi.
- Index untuk semua FK; published lists composite `(status, deleted_at, sort_order, id)`; featured projects `(status, deleted_at, is_featured, sort_order)`; category filters `(category_id, status, deleted_at, sort_order)`; audit `(user_id, created_at)`. Unique pivot pairs dan slug.
- CHECK bila DB mendukung; service validation tetap wajib. Constraint status/published_at, GPA, dates, hex, precision, 0–100 crop, singleton dan marquee bounds. Jangan mengandalkan CHECK lintas tabel; business rules via service transaction.
- Project/technology category draft FK boleh null, publish service wajib kategori aktif. Kategori memakai status dan soft delete; tidak dipublikasikan jika parent dependency invalid.
- Activity log subject_type/subject_id sengaja tidak FK polymorphic untuk menyimpan histori setelah purge.
- Media visibility mengikuti FK langsung dan gallery links, bukan flag public pada file.

## Relasi dan cardinality
- profiles 1:N profile_stats/social_links; users 1:N media_assets/activity_logs.
- project_categories 1:N projects; technology_categories 1:N technologies; projects N:M technologies via project_technology.
- projects 1:N project_media; achievements 1:N achievement_media; media_assets 1:N masing-masing gallery link.
- Media 1:N berbagai cover/logo/thumbnail/document refs, masing-masing record memiliki 0..1 pada setiap role (resumes wajib satu PDF).
- site_settings 0..1 active_resume_id. CV tidak perlu status tambahan: aktif = pointer singleton.

## Tabel

### `users` — Akun administrator

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `name` | `VARCHAR(150)` | NOT NULL | Display name |
| `email` | `VARCHAR(254)` | NOT NULL UNIQUE | Login |
| `password` | `VARCHAR(255)` | NOT NULL | Hash Laravel |
| `is_admin` | `BOOLEAN` | NOT NULL DEFAULT false | Hak admin |
| `is_active` | `BOOLEAN` | NOT NULL DEFAULT true | Status akun |
| `email_verified_at` | `DATETIME` | NULL | Jika verifikasi email dipakai |
| `remember_token` | `VARCHAR(100)` | NULL | Laravel session auth |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `media_assets` — Metadata aset privat

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `uuid` | `CHAR(36)` | NOT NULL UNIQUE | Public opaque identifier |
| `uploaded_by` | `BIGINT UNSIGNED` | FK users.id NULL | ON DELETE SET NULL |
| `disk` | `VARCHAR(32)` | NOT NULL DEFAULT local | Disk private |
| `path` | `VARCHAR(500)` | NOT NULL UNIQUE | Relative UUID path |
| `original_name` | `VARCHAR(255)` | NOT NULL | Display only |
| `mime_type` | `VARCHAR(100)` | NOT NULL | Validated MIME |
| `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | Bytes |
| `width` | `INT UNSIGNED` | NULL | Image dimension |
| `height` | `INT UNSIGNED` | NULL | Image dimension |
| `thumbnail_path` | `VARCHAR(500)` | NULL | Derived image |
| `alt_text` | `VARCHAR(255)` | NULL | Default accessible label |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `resumes` — Versi CV

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `version` | `VARCHAR(80)` | NOT NULL | Label version |
| `file_id` | `BIGINT UNSIGNED` | FK media_assets.id NOT NULL | PDF, RESTRICT |
| `issued_on` | `DATE` | NULL | CV updated date |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `site_settings` — Singleton konfigurasi

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `site_name` | `VARCHAR(150)` | NOT NULL | Faiz Portfolio |
| `logo_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `favicon_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `active_resume_id` | `BIGINT UNSIGNED` | FK resumes.id NULL | RESTRICT |
| `accent_color` | `CHAR(7)` | NOT NULL DEFAULT #C45120 | Hex |
| `background_color` | `CHAR(7)` | NOT NULL DEFAULT #FAF9F6 | Hex |
| `ink_color` | `CHAR(7)` | NOT NULL DEFAULT #142338 | Hex |
| `soft_color` | `CHAR(7)` | NOT NULL DEFAULT #F8D5BA | Hex |
| `border_color` | `CHAR(7)` | NOT NULL DEFAULT #E8E3DC | Hex |
| `hero_animation` | `BOOLEAN` | NOT NULL DEFAULT true | Home only |
| `marquee_seconds` | `SMALLINT UNSIGNED` | NOT NULL DEFAULT 24 | 12–60 |
| `seo_title` | `VARCHAR(160)` | NULL | Default metadata |
| `seo_description` | `VARCHAR(320)` | NULL | Default metadata |
| `og_image_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `footer_text` | `VARCHAR(255)` | NULL | Copyright/footer |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `profiles` — Singleton identitas dan Home/About/Contact

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `full_name` | `VARCHAR(150)` | NOT NULL | Name |
| `professional_title` | `VARCHAR(150)` | NULL | Role |
| `hero_eyebrow` | `VARCHAR(180)` | NULL | Label |
| `hero_headline` | `VARCHAR(180)` | NOT NULL | Primary headline |
| `hero_editorial` | `VARCHAR(180)` | NULL | Accent headline |
| `hero_description` | `TEXT` | NULL | Body |
| `profile_photo_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `photo_position_x` | `TINYINT UNSIGNED` | NOT NULL DEFAULT 50 | 0–100 percent |
| `photo_position_y` | `TINYINT UNSIGNED` | NOT NULL DEFAULT 50 | 0–100 percent |
| `primary_cta` | `VARCHAR(80)` | NULL | Project CTA label |
| `secondary_cta` | `VARCHAR(80)` | NULL | CV CTA label |
| `about_heading` | `VARCHAR(180)` | NULL | Heading |
| `biography` | `TEXT` | NULL | Plain text or sanitized rich text |
| `contact_heading` | `VARCHAR(180)` | NULL | Heading |
| `contact_description` | `TEXT` | NULL | Body |
| `contact_email` | `VARCHAR(254)` | NULL | Optional validated email |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `profile_stats` — Quick stats

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `profile_id` | `BIGINT UNSIGNED` | FK profiles.id NOT NULL | CASCADE |
| `label` | `VARCHAR(100)` | NOT NULL | Label |
| `value` | `VARCHAR(100)` | NOT NULL | Numeric or text |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Order |
| `is_visible` | `BOOLEAN` | NOT NULL DEFAULT true | Visible |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `social_links` — Kontak platform

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `profile_id` | `BIGINT UNSIGNED` | FK profiles.id NOT NULL | CASCADE |
| `platform` | `VARCHAR(50)` | NOT NULL | github/linkedin/instagram etc |
| `url` | `VARCHAR(2048)` | NOT NULL | http/https |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Order |
| `is_visible` | `BOOLEAN` | NOT NULL DEFAULT true | Visible |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `sections` — Visibility dan heading per section

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `key` | `VARCHAR(50)` | NOT NULL UNIQUE | Allowlisted key |
| `heading` | `VARCHAR(180)` | NULL | Optional override; Home/About/Contact heading from profile |
| `subtitle` | `TEXT` | NULL | Optional |
| `is_visible` | `BOOLEAN` | NOT NULL DEFAULT true | Home always true |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Fixed baseline; no reorder UI in P0 |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `project_categories` — Kategori proyek

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `name` | `VARCHAR(120)` | NOT NULL UNIQUE | Label |
| `slug` | `VARCHAR(140)` | NOT NULL UNIQUE | Filter key |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `technology_categories` — Kategori teknologi

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `name` | `VARCHAR(120)` | NOT NULL UNIQUE | Label |
| `slug` | `VARCHAR(140)` | NOT NULL UNIQUE | Filter key |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `projects` — Case study

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `category_id` | `BIGINT UNSIGNED` | FK project_categories.id NULL | RESTRICT; required publish |
| `title` | `VARCHAR(180)` | NOT NULL | Project name |
| `slug` | `VARCHAR(200)` | NOT NULL UNIQUE | Stable URL |
| `short_description` | `TEXT` | NULL | Required publish |
| `project_year` | `SMALLINT UNSIGNED` | NULL | Year |
| `role` | `VARCHAR(150)` | NULL | Personal role |
| `overview` | `LONGTEXT` | NULL | Sanitized rich text |
| `problem` | `LONGTEXT` | NULL | Sanitized rich text |
| `solution` | `LONGTEXT` | NULL | Sanitized rich text |
| `process` | `LONGTEXT` | NULL | Sanitized rich text |
| `responsibilities` | `LONGTEXT` | NULL | Sanitized rich text |
| `results` | `LONGTEXT` | NULL | Sanitized rich text |
| `cover_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `repository_url` | `VARCHAR(2048)` | NULL | http/https |
| `demo_url` | `VARCHAR(2048)` | NULL | http/https |
| `documentation_url` | `VARCHAR(2048)` | NULL | http/https |
| `is_featured` | `BOOLEAN` | NOT NULL DEFAULT false | Home |
| `seo_title` | `VARCHAR(160)` | NULL | Per project |
| `meta_description` | `VARCHAR(320)` | NULL | Per project |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `technologies` — Technology toolbox

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `category_id` | `BIGINT UNSIGNED` | FK technology_categories.id NULL | RESTRICT; required publish |
| `name` | `VARCHAR(120)` | NOT NULL UNIQUE | Technology |
| `icon_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `website_url` | `VARCHAR(2048)` | NULL | http/https |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `project_technology` — Project technology mapping

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `project_id` | `BIGINT UNSIGNED` | FK projects.id NOT NULL | CASCADE |
| `technology_id` | `BIGINT UNSIGNED` | FK technologies.id NOT NULL | RESTRICT |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Order; UNIQUE(project_id, technology_id) |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `project_media` — Project gallery

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `project_id` | `BIGINT UNSIGNED` | FK projects.id NOT NULL | CASCADE |
| `media_id` | `BIGINT UNSIGNED` | FK media_assets.id NOT NULL | RESTRICT |
| `label` | `VARCHAR(150)` | NULL | Display name |
| `caption` | `VARCHAR(500)` | NULL | Evidence context |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Order; UNIQUE(project_id, media_id) |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `achievement_media` — Achievement gallery

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `achievement_id` | `BIGINT UNSIGNED` | FK achievements.id NOT NULL | CASCADE |
| `media_id` | `BIGINT UNSIGNED` | FK media_assets.id NOT NULL | RESTRICT |
| `label` | `VARCHAR(150)` | NULL | Display name |
| `caption` | `VARCHAR(500)` | NULL | Evidence context |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Order; UNIQUE(achievement_id, media_id) |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `affiliations` — Marquee

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `name` | `VARCHAR(180)` | NOT NULL | Organization |
| `logo_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `website_url` | `VARCHAR(2048)` | NULL | http/https |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `experiences` — Career journey

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `position` | `VARCHAR(180)` | NOT NULL | Role |
| `organization` | `VARCHAR(180)` | NULL | Required publish |
| `employment_type` | `VARCHAR(80)` | NULL | Optional |
| `start_on` | `DATE` | NULL | Normalized first day for month/year precision |
| `end_on` | `DATE` | NULL | Normalized first day for month/year precision |
| `start_precision` | `VARCHAR(8)` | NULL | year/month/day |
| `end_precision` | `VARCHAR(8)` | NULL | year/month/day |
| `is_current` | `BOOLEAN` | NOT NULL DEFAULT false | End null if current |
| `period_label` | `VARCHAR(120)` | NULL | Display override |
| `description` | `TEXT` | NULL | Contributions |
| `logo_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `educations` — Riwayat pendidikan

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `institution` | `VARCHAR(180)` | NOT NULL | Institution |
| `degree` | `VARCHAR(180)` | NULL | Required publish |
| `start_on` | `DATE` | NULL | Date with precision |
| `end_on` | `DATE` | NULL | Date with precision |
| `start_precision` | `VARCHAR(8)` | NULL | year/month/day |
| `end_precision` | `VARCHAR(8)` | NULL | year/month/day |
| `is_current` | `BOOLEAN` | NOT NULL DEFAULT false | End null if current |
| `period_label` | `VARCHAR(120)` | NULL | Display override |
| `gpa` | `DECIMAL(5,2)` | NULL | 0 <= gpa <= scale |
| `gpa_scale` | `DECIMAL(5,2)` | NULL | Positive if GPA set |
| `logo_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `achievements` — Penghargaan

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `title` | `VARCHAR(180)` | NOT NULL | Award name |
| `award` | `VARCHAR(120)` | NULL | Rank or recognition |
| `organizer` | `VARCHAR(180)` | NULL | Organizer |
| `awarded_on` | `DATE` | NULL | Do not invent date |
| `description` | `TEXT` | NULL | Description |
| `cover_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `certifications` — Sertifikasi

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `title` | `VARCHAR(180)` | NOT NULL | Credential |
| `issuer` | `VARCHAR(180)` | NULL | Required publish |
| `issued_on` | `DATE` | NULL | Required publish |
| `expires_on` | `DATE` | NULL | Optional |
| `credential_id` | `VARCHAR(180)` | NULL | Optional |
| `show_credential_id` | `BOOLEAN` | NOT NULL DEFAULT false | Explicit public consent |
| `verification_url` | `VARCHAR(2048)` | NULL | http/https |
| `thumbnail_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT |
| `document_id` | `BIGINT UNSIGNED` | FK media_assets.id NULL | RESTRICT; required publish |
| `status` | `VARCHAR(12)` | NOT NULL DEFAULT draft | draft/published |
| `published_at` | `DATETIME` | NULL | UTC; sesuai status |
| `sort_order` | `INT UNSIGNED` | NOT NULL DEFAULT 0 | Ascending |
| `deleted_at` | `DATETIME` | NULL | Soft delete |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |

### `activity_logs` — Audit trail

| Field | Type | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Identifier |
| `user_id` | `BIGINT UNSIGNED` | FK users.id NULL | SET NULL |
| `action` | `VARCHAR(50)` | NOT NULL | create/update/publish/unpublish/delete etc |
| `subject_type` | `VARCHAR(100)` | NOT NULL | Allowlisted entity alias |
| `subject_id` | `BIGINT UNSIGNED` | NULL | Historical ID, no FK |
| `summary` | `VARCHAR(500)` | NULL | Redacted human-readable summary |
| `created_at` | `DATETIME` | NOT NULL | UTC |
| `updated_at` | `DATETIME` | NOT NULL | UTC |
