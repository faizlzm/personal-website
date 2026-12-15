# System Design & application flow
## Arsitektur
Satu aplikasi Laravel 13 / PHP 8.4, MySQL, Blade/Tailwind/Alpine untuk publik; Filament 5/Livewire 4 untuk admin. Composer dan npm lockfiles dikomit, npm build lokal/CI; production tidak memerlukan Node, Redis, queue worker persisten, WebSocket atau VPS. File cache, file session, sync queue. UTC dalam DB, Asia/Jakarta untuk tampilan admin; date-only tetap date-only. UTF-8 utf8mb4. Tema publik dan admin menggunakan token CSS, bukan CSS bebas dari admin.

```mermaid
flowchart TD
 V[Visitor] --> P[Blade public controllers]
 A[Administrator] --> F[Filament admin authenticated]
 P --> Q[PublishedContent queries]
 F --> S[Content services + policies + validation]
 S --> D[(MySQL)]
 Q --> D
 Q --> C[File cache]
 S -->|invalidate after commit| C
 S --> M[Private media storage]
 P --> G[Authorized media controller]
 F --> G
 G --> M
```

## Routes dan akses
| Method/path | Akses | Tanggung jawab |
|---|---|---|
| GET / | Public | Home, only published content, visible sections |
| GET /projects | Public | Katalog paginated 12/page, filter category slug |
| GET /projects/{slug} | Public | Case study published, 404 jika tidak ditemukan/draft |
| GET /cv/download | Public | Unduh CV aktif melalui controller, 404 jika belum ada |
| GET /media/{uuid} | Public/authorized | Hanya media dengan referensi published yang terlihat; admin boleh via route privat |
| GET /admin/media/{uuid} | Admin | Preview privat incl. draft, no-store |
| GET /admin/preview/projects/{id} | Admin | Preview record termasuk draft; no-store, noindex |
| GET /admin/login | Anonymous | Login Filament |
| /admin/* | Admin | Filament pages/resources/actions; middleware + policies |
| GET /sitemap.xml | Public | Only accessible public canonical pages |
| GET /robots.txt | Public | Sitemap reference and crawl guidance, not security |
| GET /up | Monitoring | Basic health tanpa secret (DB smoke test terpisah) |
Tidak membuat public write API. Route publik bukan raw filesystem path; route admin menggunakan session dan CSRF pada mutation. Public media UUID bukan authorization: periksa referensi sah pada setiap request. Jika section disembunyikan, hanya akses melalui referensi publik lain yang masih valid; katalog/detail proyek tetap tersedia independen dari visibility Home. No-store untuk media sensitif/unpublish guarantee; gunakan ETag/revalidation untuk aset publik bila sesuai, tidak mengklaim dapat menarik file yang sudah diunduh.

## Business rules
- BR-01: Record baru default draft; status hanya draft/published. published_at wajib ketika published, null ketika draft. Soft-delete menyembunyikan record langsung. Urutan sort_order asc lalu id; reorder atomic. Count dashboard dari DB bukan angka tetap.
- BR-02: Publish membutuhkan field minimum per tabel. Draft dapat belum lengkap selain title; validasi publish lebih ketat. Perubahan published disimpan hanya lewat aksi Save & Publish setelah konfirmasi. Save Draft pada record published ditolak sampai admin memilih Unpublish secara eksplisit. Tidak ada snapshot revision di P0; preview perubahan yang belum disimpan bersifat lokal/admin-only. P1 dapat menambah revision terpisah.
- BR-03: Slug proyek unik, dibuat dari title, tidak berubah otomatis setelah publish pertama; perubahan manual slug pascapublikasi tidak diizinkan P0. Reservasi slug termasuk soft-deleted agar URL tidak direbut. Category published diperlukan saat project/technology publish; unpublish kategori yang masih dipakai published record diblokir. Nama ambigu dibiarkan draft.
- BR-04: Featured hanya memengaruhi Home; proyek published non-featured tetap pada katalog. Default 6 featured pertama; filter sesuai kategori aktif. Empty state/section auto-hide (bila tidak ada item, kecuali Home/contact sesuai konfigurasi). Nav berasal dari section yang benar-benar tampil. Home wajib aktif.
- BR-05: Education/experience gunakan date precision year/month/day; field period_label untuk mempertahankan tampilan, bukan sumber kebenaran urutan. current=true mengharuskan end=null; end >= start. GPA value <= scale dan scale >0, boleh null. Certification expiry >= issued. Jangan menganggap sertifikat tanpa expiry otomatis aktif selamanya; tampilkan hanya data tersedia.
- BR-06: Evidence foto/PDF dapat banyak untuk achievements dan projects; certification satu document utama + thumbnail. Cover dan dokumen asli boleh dipilih dari Media Library. Achievement publish memerlukan cover atau bukti sah minimal satu; certification publish membutuhkan issuer, issued_on dan document; project publish butuh slug, kategori, short_description dan cover atau screenshot; dokumen wajib tidak boleh placeholder. Foto/dokumen harus diizinkan untuk publikasi. Credential ID boleh disembunyikan.
- BR-07: CV version baru draft sampai PDF tersedia; aktivasi mengganti active_resume_id secara transaksi, hanya CV aktif bisa diunduh publik. CV lama tetap privat. Tidak ada CV fiktif.
- BR-08: Profile/settings adalah singleton (id=1), Save Changes langsung berlaku setelah validasi; preview terpisah tanpa save. Hex hanya #RRGGBB; marquee 12–60 detik; tidak ada arbitrary script/CSS. CTA Home mengarah anchor internal atau CV, tombol CV disembunyikan jika tidak ada file. Link kontak mailto dibangun dari email tervalidasi, external URL hanya http/https.
- BR-09: Semua media privat by default. Publik hanya jika referenced oleh record published yang dapat diakses atau singleton publik. Media dapat digunakan ulang; draft yang berbagi media publik tidak menjadikan file privat kembali—admin diberi peringatan. Jangan gunakan satu asset untuk draft confidential dan konten publik.
- BR-10: Upload validate extension + detected MIME, ukuran, decode image, re-encode JPG/PNG/WebP, remove EXIF, random UUID storage path, block SVG/HTML/executable pada MVP; PDF disajikan dengan nosniff dan attachment atau viewer terisolasi. Batasi total request dan file count; thumbnail yang merupakan turunan mengikuti authorization original. File yang masih direferensikan (termasuk draft, soft-deleted dan CV lama) tidak bisa dihapus. Purge eksplisit setelah unlink. Tidak ada remote URL fetch otomatis.
- BR-11: Mutasi, audit dan status menggunakan DB transaction; cache invalidation after commit. Upload staging cleanup jika DB gagal; hapus file secara aman setelah commit, log kegagalan dan retry cleanup; jangan menganggap filesystem atomic bersama DB.
- BR-12: Hanya user is_admin && is_active dapat mengakses panel; tidak ada UI register. Provision via command, password kuat, MFA, recovery code offline. Admin preview tidak boleh di-cache oleh browser/CDN. Activity log tanpa secret, password, atau isi sertifikat.

## Alur publikasi
```mermaid
stateDiagram-v2
 [*] --> Draft
 Draft --> Draft: save / edit
 Draft --> Published: validate + publish
 Published --> Published: save and publish (explicit)
 Published --> Draft: unpublish
 Draft --> Trash: soft delete
 Published --> Trash: confirm delete
 Trash --> Draft: restore
```
Admin: login + MFA → pilih modul → create/edit → upload/choose media → preview privat → validasi publish → transaction + audit → cache invalidation → public request mengambil published record. Pengunjung: buka Home → filter projects → buka detail → lihat gallery; klik CV jika aktif. Tidak ada pemrosesan konten publik lewat LocalStorage.

## File storage & cache
`storage/app/private/media/{uuid}/original.ext` dan turunan `thumb.webp`; metadata DB menyimpan path relatif, MIME, size, dimensions. Public controller melakukan authorization berdasarkan relasi aktual (service MediaVisibility), stream file dari disk, no-store untuk draft. Jangan membuat symlink ke disk privat. Aset build publik saja; symlink hanya bila ada disk public khusus aset yang memang selalu public. Cache data publik (TTL 10 menit) dengan satu versioned key, bump after commit pada record/settings/media relation changes; jangan cache respons admin atau file draft. Laravel file cache tidak perlu Redis. Hindari global flush yang mengganggu session.

## Struktur kode usulan
```
app/
  Models/                       # Eloquent
  Policies/                     # akses & ownership/admin
  Enums/PublicationStatus.php
  Http/Controllers/PublicSite/  # Home, Project, Resume, Media
  Services/                     # Publication, Media, MediaVisibility, PortfolioCache, Audit, Resume
  Filament/Resources/           # records & taxonomies
  Filament/Pages/               # Dashboard, Hero, About, Contact, SiteSettings, MediaLibrary, Resume
  Providers/Filament/AdminPanelProvider.php
resources/views/layouts/public.blade.php
resources/views/pages/{home,projects/index,projects/show}.blade.php
resources/views/components/sections/ # hero,about,affiliations,experience,projects,skills,education,achievements,certifications,contact
resources/views/components/ui/       # project-card, gallery, nav, etc.
resources/css/app.css
resources/js/app.js
routes/web.php
database/{migrations,seeders,factories}/
tests/{Feature,Unit}/
docs/
```
Gunakan Filament Resources untuk daftar+form, RelationManagers untuk gallery dan teknologi proyek, custom Livewire page untuk singleton/preview. Reuse komponen Blade publik pada preview bila memungkinkan. Jangan memuat Alpine dua kali dalam satu layout. Admin theme boleh berbeda detail dari prototype karena komponen native Filament.
