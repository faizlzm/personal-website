# Software Requirements Specification (SRS)
Faiz Personal Portfolio & CMS | v1.0 — rancangan 15 Desember 2026

## Tujuan dan sumber
Landing page `portofolio_faiz_v3_5_warm.html` dan admin `faiz_studio_v1.html` diperiksa langsung. Keduanya prototype standalone; bukan aplikasi Laravel. Fitur production di bawah adalah spesifikasi usulan, bukan klaim sudah dibangun. Desain Warm Editorial dipertahankan: ivory #FAF9F6, navy #142338, orange #C45120, peach #F8D5BA, border #E8E3DC. Bahasa publik/admin Inggris, dokumentasi Indonesia. Pengguna: pengunjung anonim dan satu administrator. Registrasi publik tidak ada.

## Scope dan prioritas
P0 = wajib sebelum go-live; P1 = peningkatan sesudah core stabil (dapat masuk rilis pertama jika cukup); P2 = di luar MVP. Tidak ada microservices, public API, blog, visitor analytics, multilingual, scheduled publishing, payment, real-time server, atau contact form pada P0. Contact melalui tautan email/social. Tidak ada Data Lab; marquee afiliasi tetap dipertahankan.

| ID | Prioritas | Kebutuhan | Acceptance criteria |
|---|---|---|---|
| FR-01 | P0 | Landing full-width, floating sidebar, scrollspy, mobile nav | Tidak tertutup navigasi, tidak horizontal overflow 320–2560 px, section tersembunyi tidak ada di nav |
| FR-02 | P0 | Hero dan foto asli, CTA, aurora/reveal/parallax/hover | Animasi baru hanya di Home; reduced-motion dihormati; tidak ada emoji, tidak ada label Personal Portfolio |
| FR-03 | P0 | About dan quick stats editable | Data tersimpan dan tampak setelah publish/save, urutan sesuai admin |
| FR-04 | P0 | Marquee afiliasi | Bergerak kiri, loop seamless, hover pause desktop, tanpa tombol pause, statis bila reduced-motion; Career Journey langsung di bawah |
| FR-05 | P0 | Career Journey | List kontribusi expandable, urutan deterministik, logo opsional |
| FR-06 | P0 | Projects | Filter kategori, featured projects di Home, katalog /projects, detail slug; hanya published |
| FR-07 | P0 | Technology Toolbox | Filter kategori, ikon dan nama; hanya published |
| FR-08 | P0 | Education | Institusi, program, periode, IPK opsional |
| FR-09 | P0 | Achievements | Cover foto, galeri multi image/PDF, caption, urutan, akses hanya bukti published |
| FR-10 | P0 | Certifications | Issuer, issue date, expiry/credential ID/verification URL opsional, thumbnail dan dokumen; empty state jujur |
| FR-11 | P0 | Contact, CV, footer | Link valid bila tersedia; CV download hanya jika aktif; tidak ada link palsu |
| FR-12 | P0 | Login/logout admin | Anonim tidak dapat membaca admin/draft; hanya akun admin aktif; throttle; 2FA TOTP/recovery codes sebelum go-live |
| FR-13 | P0 | Dashboard | Hitungan nyata, quick actions, checklist media, recent activity |
| FR-14 | P0 | Hero/About/Contact settings | Form tervalidasi, live preview hero, simpan konten singleton; preview privat |
| FR-15 | P0 | CRUD records | Projects, affiliations, experience, technologies, education, achievements, certifications; search/filter/order |
| FR-16 | P0 | Draft/preview/publish/unpublish | Default draft, preview admin, publikasi tervalidasi, unpublished menghilang dari publik dan file |
| FR-17 | P0 | Taxonomy | Kategori proyek/teknologi dapat ditambah/edit/urut; hapus diblokir jika digunakan |
| FR-18 | P0 | Media Library | Upload/reuse/preview, alt text, validasi MIME/size, blokir delete aset terpakai, private storage |
| FR-19 | P0 | CV management | Upload PDF, version, active CV tunggal, ganti dengan transaksi |
| FR-20 | P0 | Site settings | Site identity, SEO default, section visibility, theme CSS tokens, speed marquee; Home wajib tampil |
| FR-21 | P0 | Audit activity | Catat tindakan admin, actor, waktu, target; jangan catat secret/dokumen mentah |
| FR-22 | P1 | Drag-and-drop ordering | Simpan urutan dalam transaksi; panah naik/turun tetap alternatif keyboard |
| FR-23 | P1 | Revisi konten & full-page draft preview | Published snapshot tetap publik saat revisi draft; tidak menjadi prasyarat P0 |
| FR-24 | P1 | Backup JSON portable | Import tervalidasi dan versi schema; tidak memulihkan akun/secret, backup produksi tetap DB+files |

## Nonfunctional requirements
| ID | Target usulan | Cara verifikasi |
|---|---|---|
| NFR-01 | HTTPS, APP_DEBUG=false, .env dan storage privat di luar webroot | Request terhadap .env, storage, draft, log: 403/404 tanpa bocoran |
| NFR-02 | Auth+policy, CSRF, session secure/HttpOnly/SameSite, TOTP | Feature tests negatif, throttle, logout invalidate |
| NFR-03 | XSS/URL injection/upload traversal dicegah | Escape Blade, sanitasi rich text, whitelist http/https, MIME nyata, random path |
| NFR-04 | Target mobile LCP <=2.5s, CLS <=0.1; INP <=200ms saat data lapangan tersedia | Lighthouse mobile untuk LCP/CLS dan TBT sebagai proxy; INP RUM sesudah cukup traffic; bukan jaminan |
| NFR-05 | Initial public payload target <=1.5 MB (compressed transfer, kecuali download atas aksi user) | Network audit mobile, WebP, lazy load non-hero, dimensi gambar |
| NFR-06 | WCAG 2.2 AA sebagai target | Kontras, keyboard, focus, alt, dialog escape, reduced-motion, label SVG |
| NFR-07 | Hostinger Premium tanpa daemon/Node runtime | Composer platform checks CLI/web, hPanel limits, staging smoke test |
| NFR-08 | Backup DB+files harian, target RPO 24 jam/RTO 4 jam | Restore staging teruji; simpan salinan off-host yang aman |
| NFR-09 | Maintainability | Pint, tests, migrations, lockfiles, modular Blade/Filament, no secrets in Git |
| NFR-10 | Privacy | Hanya data yang diizinkan; sensor credential ID bila perlu, tidak unggah data internal/PII pihak lain |

## Perbedaan prototype dan production
Prototype publik memakai array JS dan modal proyek; production menggunakan Eloquent dan halaman detail slug (modal bukti tetap ada). Prototype admin memakai localStorage, text stack comma-separated, period display string, kategori hard-coded dan data URL; production menggantinya dengan relasi, tanggal terstruktur (label opsional), MySQL, media file dan auth. Status draft/published pada data contoh tidak otomatis menjadi status produksi. Sertifikasi kosong; dua penghargaan ada dalam prototype tetapi bukti belum tersedia. Nama CampSpace/Calmspace belum pasti. Foto, kontak, izin dokumen, seluruh klaim dan nama proyek perlu divalidasi sebelum publikasi.
