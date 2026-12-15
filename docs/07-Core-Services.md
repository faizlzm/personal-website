# V0.2 Core Services & Security

## Contracts

Semua service mutasi menerima `User $actor` eksplisit, memeriksa status admin aktif dari database, dan menulis audit yang hanya berisi kode tindakan dan identitas record. Service mutasi konten memakai transaksi dan lock pada singleton `site_settings.id=1` sebagai koordinasi antar service. Semua writer berikutnya harus mengikuti lock ini. Lock row tidak diuji concurrency pada MariaDB dalam paket ini; SQLite test memeriksa logika. Cache versi konten menggunakan key prefix khusus (TTL 600 detik), tidak melakukan global flush. Jangan gunakan cache untuk keputusan akses, record sensitif atau file. Pada V0.3 gunakan query status/visibility aktual untuk menentukan konten yang dapat tampil, baru cache bagian public non-sensitif jika diperlukan.

| Service | API utama |
|---|---|
| PublicationService | `createDraft(User, class-string, array): Model`, `saveDraft(User, Model, array): Model`, `publish(User, Model, array = []): Model`, `unpublish(User, Model): Model`, `delete(User, Model): void`, `setSectionVisibility(User, Section, bool): void` |
| MediaService | `upload(User, UploadedFile, ?string $alt): MediaAsset`, `delete(User, MediaAsset): void` |
| MediaVisibilityService | `isPublic(MediaAsset): bool`, `isReferenced(MediaAsset): bool` |
| ResumeService | `create(User, MediaAsset, string $version, ?string $issuedOn): Resume`, `activate(User, Resume): void`, `deactivate(User): void`, `activeFile(): ?MediaAsset` |
| PortfolioCacheService | `rememberPublic(string, Closure): mixed`, `invalidate(): void` |
| AuditService | `record(User, string $action, Model): ActivityLog` |

Helpers: `AdminGuard`, `PortfolioWriteLock`, `PrivateMediaFiles`. Service injection via container Laravel. Policy ditemukan otomatis berdasarkan konvensi `app/Policies/{Model}Policy.php`. Tidak perlu provider baru. Kelas `User` baseline tidak ditimpa. Tidak ada API mutation publik.

## Publication rules

- Model baru draft; field `status`, `published_at`, dan atribut di luar `$fillable` tidak diterima dari payload. Publish menyimpan status dan timestamp bersama-sama. Save Draft pada record published ditolak; gunakan Save & Publish dengan konfirmasi di UI berikutnya. Slug dihasilkan otomatis jika tidak diberikan, unik termasuk soft-delete; dibekukan sejak draft pertama disimpan karena skema V0.1 tidak memiliki `first_published_at`.
- Project butuh title, slug, kategori published, deskripsi singkat dan cover/screenshot yang tersedia. Technology membutuhkan kategori published. Kategori yang digunakan published content tidak dapat di-unpublish/delete. Maksimal 6 published featured projects; katalog tidak dibatasi. Affiliation membutuhkan logo pada saat publish.
- Experience/Education memvalidasi urutan tanggal, flag current, precision, dan rentang GPA. Achievement butuh cover atau evidence tersedia. Certification butuh issuer, issue date, document yang tersedia; tanggal expiry konsisten. Verifikasi keaslian bukti dan izin publikasi tetap tanggung jawab admin. Validasi URL membatasi http/https; teks case study disimpan sebagai data, bukan markup aman. Escape output Blade; rich text HTML membutuhkan sanitasi allowlist sebelum rendering (V0.3/V0.5).
- Delete soft-deletes konten; media yang masih direferensikan draft, soft-deleted record, atau CV lama tidak bisa dihapus. Tidak ada restore/force-delete otomatis. Home tidak dapat disembunyikan lewat service.

## Private media

File di `storage/app/private/media/{uuid}/original.webp|pdf`, dengan `thumb.webp` untuk gambar. Metadata MIME, ukuran dan dimensi ada di `media_assets`. Gambar JPG/PNG/WebP max 5 MB, 12 megapiksel, sisi max 6000 px; decode GD dan encode ulang WebP max 1920 px (thumbnail 480 px), tanpa EXIF. Orientasi EXIF belum dinormalisasi; periksa hasil foto yang diunggah. PDF max 10 MB; periksa MIME, ekstensi, header. Tolak SVG/HTML/format lain. Tidak mengambil file remote. File upload di luar transaksi yang sudah berjalan; transaksi DB dibuat sendiri oleh service; cleanup bila gagal, dengan log bila tidak dapat dipastikan. Penghapusan file dilakukan setelah commit; kegagalan cleanup dicatat untuk penanganan manual. Tidak ada filesystem transaction atomik dengan DB. Tidak ada antivirus/validasi semantik PDF. Batas jumlah file per request dan policy upload Livewire disiapkan ketika editor terintegrasi.

Public controller memeriksa referensi DB setiap request: profile dan settings publik, CV aktif, project published dengan category published, section visible untuk affiliation/experience/education/achievement/certification, serta teknologi published dengan kategori published (skills atau penggunaan oleh proyek published). Project catalogue independen dari toggle section Home. Public path tidak memberikan akses ekstra kepada admin; preview privat menggunakan route terpisah `/admin/media-preview/{uuid}` dan session web + pemeriksaan admin aktif dalam controller. Guest/non-admin 403 pada preview; media tanpa public reference 404. Thumbnail mewarisi akses original. Semua response no-store, nosniff, PDF attachment. UUID bukan authorization. File yang sudah pernah diunduh tidak dapat ditarik kembali. Satu file yang dipakai konten publik dan draft masih dapat diakses dari referensi publik.

## CV

`site_settings.active_resume_id` adalah satu-satunya penunjuk CV aktif. Aktivasi memerlukan PDF tersedia; CV lama disimpan privat bila tidak ada referensi publik lain. `/cv/download` mengembalikan 404 bila tidak ada CV aktif/tersedia. CV dan sertifikasi nyata harus diunggah oleh pemilik setelah siap; jangan menggunakan dokumen dummy di database development yang kemudian dipublikasikan.

## Integrasi UI berikutnya

Jangan menggunakan create/update/delete otomatis Filament untuk record publikasi; custom action memanggil PublicationService dan menampilkan ValidationException. Policies tidak memaksa semua raw Eloquent writes melewati service; UI belum dibuat. Attachment/detachment galeri dan project_technology harus menjadi operasi service terkontrol dengan validasi, lock, audit, revalidasi publish dan invalidasi cache. Form Profile/SiteSetting/SocialLink/ProfileStat harus memvalidasi input, membatasi perubahan singleton dan media, memakai lock/audit/invalidate. Implementasi editor tersebut dan live preview belum ada. UI perlu konfirmasi izin publikasi dokumen, warning shared asset, CSRF, MFA, sanitasi HTML, dan rate limiting. Jangan ekspos API write publik.

## Tests

`PortfolioCoreServicesTest` berisi 15 test untuk status, required evidence/category, slug, featured limit, tanggal/GPA/URL, Home visibility, media public vs draft/shared, soft-deleted refs, upload WebP, CV, cache after commit/rollback, dan admin authorization. File bukti test adalah fixture sementara, bukan dokumen sungguhan. Test baru memeriksa SQLite :memory: sebelum migration. No database Hostinger write selama automated test yang terisolasi. Hasil eksekusi masih perlu diverifikasi lokal; syntax lint bukan bukti lulus test.

Referensi Laravel 13: https://laravel.com/docs/13.x/authorization ; https://laravel.com/docs/13.x/filesystem ; https://laravel.com/docs/13.x/validation ; https://laravel.com/docs/13.x/database .
