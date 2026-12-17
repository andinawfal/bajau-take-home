# SiBantu - Aplikasi Seleksi Awal Bantuan Biaya Pendidikan

Take home test Fullstack Software Engineer untuk PT Bajau Escorindo.

SiBantu membantu sekolah mengelola pengajuan bantuan biaya pendidikan dari siswa, memverifikasi kelengkapan dokumen, menghitung skor pra-survei secara konsisten, dan mencatat keputusan asesor sebelum survei rumah. Aplikasi ini bukan sistem produksi sekolah, melainkan demonstrasi alur kerja yang bisa dijalankan lokal dalam hitungan menit.

## Fitur Utama

- Login tiga role: Siswa, Operator sekolah, dan Asesor. Siswa juga bisa mendaftar akun sendiri.
- Siswa mengisi satu pengajuan berisi data diri, data orang tua/wali, kondisi ekonomi, dan empat dokumen pendukung.
- Operator memeriksa dan memvalidasi dokumen, mengoreksi data, meminta revisi, memverifikasi pengajuan, serta mengatur bobot kriteria.
- Sistem menghitung skor otomatis, menyimpan breakdown per kriteria beserta snapshot bobot, dan memberi kategori rekomendasi awal.
- Asesor melihat ranking pengajuan terverifikasi, membuka detail, lalu memutuskan lanjut survei atau tidak. Override wajib menyertakan alasan dan tercatat.
- Rekap CSV dapat diunduh operator dan asesor, memakai UTF-8 BOM untuk Excel dan sanitasi sel berisiko formula.
- Seeder menyediakan 60 pengajuan sintetis dengan komposisi status lengkap, 240 dokumen dummy, dan akun demo tiap role.

## 1. Pemahaman Masalah

Sekolah dengan lebih dari 1.000 siswa memproses bantuan biaya pendidikan secara manual. Siswa menyerahkan data dan dokumen (termasuk SKTM), operator menginput ulang ke spreadsheet, lalu asesor menilai satu per satu. Alur ini lambat, rawan salah input, dan menghasilkan penilaian yang sulit dibandingkan secara konsisten.

Masalah utama yang ingin diselesaikan:

- Administrasi pengajuan dan dokumen tersebar dan memakan waktu.
- Data yang sudah diinput berulang mudah salah dan sulit ditelusuri.
- Penilaian manual tidak konsisten antarasesor.
- Sekolah butuh rekomendasi awal yang konsisten sebelum mengirim tim survei rumah, karena survei rumah mahal dan terbatas.

Tujuan SiBantu adalah mengotomasi administrasi, pengolahan data, dan penilaian awal. Keputusan akhir sekolah tetap dilakukan setelah survei rumah.

## 2. Pendekatan Penyelesaian

Aplikasi mengikuti alur pengajuan yang jelas dengan tiga role dan status yang bisa diaudit:

```mermaid
stateDiagram-v2
    [*] --> submitted: Siswa kirim pengajuan + 4 dokumen
    submitted --> revision: Operator minta revisi (catatan wajib)
    revision --> submitted: Siswa perbaiki data/dokumen lalu kirim ulang
    submitted --> verified: Operator verifikasi (4 dokumen valid), skor dihitung
    verified --> recommended: Asesor pilih lanjut survei
    verified --> not_recommended: Asesor pilih tidak lanjut survei
```

- **Siswa:** melihat status pengajuan, catatan operator saat revisi, dan dokumen yang sudah diunggah. Siswa tidak melihat skor atau ranking. Pengajuan hanya bisa diubah saat status `revision`.
- **Operator:** mencari pengajuan berdasarkan nama atau NISN, memfilter status, mengoreksi data saat status `submitted`, memvalidasi tiap dokumen (`valid` atau `invalid` dengan catatan), meminta revisi, memverifikasi dan menghitung skor, mengatur bobot kriteria, serta mengunduh CSV.
- **Asesor:** melihat daftar pengajuan terverifikasi (skor tertinggi dulu, seri diurutkan waktu kirim paling awal), membuka detail data dan dokumen, melihat breakdown skor, lalu menyimpan keputusan akhir satu kali. Jika keputusan berbeda dari rekomendasi sistem, alasan override minimal 10 karakter wajib diisi.

Logika skor tidak tercampur dengan HTTP atau database. `ScoringService` menerima data pengajuan dan daftar kriteria, lalu mengembalikan skor akhir, kategori, rekomendasi, dan breakdown. `ApplicationWorkflowService` menjaga transisi status di dalam transaksi database.

## 3. Asumsi dan Keputusan Teknis

| Keputusan | Alasan |
|---|---|
| Laravel 12 + Blade + SQLite | Stack ringan, mudah dijalankan lokal tanpa server database terpisah, cocok untuk take home yang mengutamakan kualitas solusi dan kesederhanaan. |
| Tailwind CSS 4 + Vite | Utilitas lokal untuk membangun tampilan responsif tanpa memuat CDN atau resource eksternal saat aplikasi berjalan. |
| Tema terang bergaya Cal.com | Fokus pada keterbacaan data, tabel, form, dan badge status. Font Inter weight 400/500/600 dibundel lokal di `public/fonts`, dengan fallback system-ui. Tidak ada webfont eksternal. |
| Satu tabel `users` dengan kolom `role` | Autentikasi dan otorisasi cukup memakai role `student`, `operator`, `assessor`. Data khusus siswa ada di tabel `applications`, bukan di akun. Schema mendukung banyak operator dan banyak asesor; seeder demo hanya membuat satu akun masing-masing. |
| Satu siswa satu pengajuan | `applications.user_id` unik. Sesuai asumsi satu sekolah, satu program aktif, dan satu periode pengajuan. |
| NISN unik 10 digit | Mencegah data ganda dan memudahkan pencarian. NISN dan SKTM dipertahankan sebagai istilah resmi Indonesia. |
| Nama tabel, kolom, enum, class, route, dan folder teknis memakai English | Memudahkan konsistensi kode. Teks antarmuka untuk pengguna sekolah tetap Bahasa Indonesia. |
| Identitas teknis | Tabel `scoring_criteria`, `applications`, `documents`, `assessments`, dan `assessor_decisions`. |
| SKTM wajib tetapi bukan kriteria skor | Semua pengajuan yang lolos verifikasi pasti memiliki SKTM valid. Menjadikannya kriteria hanya menambah nilai konstan bagi semua pelamar dan tidak membantu ranking. Empat dokumen wajib: KK, SKTM, bukti penghasilan, rapor semester terakhir. |
| Bobot dan rubrik disimpan di `config/scoring.php` | Aturan penilaian deterministik, mudah diaudit, dan bisa diuji terpisah. Bobot aktif diatur operator lewat tabel `scoring_criteria`. |
| Snapshot bobot di setiap penilaian | Perubahan bobot berikutnya tidak mengubah skor pengajuan yang sudah diverifikasi. Yang tersimpan adalah skor tiap kriteria, bobot saat itu, dan kontribusinya. |
| Keputusan asesor final sekali | Menjaga jejak keputusan dan mencegah perubahan pasca-keputusan tanpa audit. Override tidak mengubah skor, hanya mencatat keputusan, alasan, asesor, dan waktu. |
| Dokumen disimpan privat di disk lokal | Berkas ada di `storage/app/private/documents/{application_id}/` dan hanya bisa diunduh lewat route yang memeriksa policy role dan kepemilikan. Validasi unggahan: PDF/JPG/PNG, maksimal 2 MB. |
| Data dan dokumen sepenuhnya sintetis | Tidak ada data pribadi nyata. Akun demo hanya untuk lokal. |
| Asumsi rubrik dan ambang belum berasal dari sekolah | Karena soal tidak memberi rubrik resmi, nilai default yang disetujui user dipakai dan dicatat di README. Operator bisa mengubah bobot tanpa mengubah kode. |
| `register` hanya membuat akun siswa | Operator dan asesor dibuat lewat seeder atau proses internal, bukan pendaftaran publik. |

### Catatan produk

- Skor pra-survei adalah rekomendasi awal, bukan keputusan akhir sekolah.
- Satu siswa tidak bisa mengubah pengajuan setelah dikirim; perubahan hanya dibuka saat operator meminta revisi.
- Jika operator mengubah data saat status `submitted`, skor yang dihitung saat verifikasi memakai data terbaru tersebut.
- Jika total bobot kriteria aktif tidak sama dengan 100, verifikasi ditolak dan halaman kriteria menampilkan kesalahan validasi.

## 4. Rancangan Penilaian

| Kode | Kriteria | Bobot | Rubrik skor 0-100 |
|---|---|---:|---|
| `income` | Penghasilan orang tua/wali per bulan | 40 | ≤ Rp1.000.000 = 100; ≤ Rp1.500.000 = 80; ≤ Rp2.000.000 = 60; ≤ Rp2.500.000 = 40; ≤ Rp3.000.000 = 20; > Rp3.000.000 = 0 |
| `dependents` | Jumlah tanggungan keluarga | 20 | ≥ 5 orang = 100; 4 = 80; 3 = 60; 2 = 40; 1 = 20; 0 = 0 |
| `housing` | Kondisi tempat tinggal | 20 | Menumpang keluarga = 100; kontrak/sewa = 80; milik sendiri tidak layak = 60; milik sendiri layak = 30 |
| `distance` | Jarak rumah ke sekolah | 10 | ≥ 10 km = 100; 5 sampai < 10 km = 75; 2 sampai < 5 km = 50; < 2 km = 25 |
| `report_average` | Rata-rata rapor | 10 | ≥ 90 = 100; 85 sampai < 90 = 80; 80 sampai < 85 = 60; 75 sampai < 80 = 30; < 75 = 0 |

Rumus:

```text
skor_akhir = Σ (skor_kriteria × bobot) / 100
```

Skor dibulatkan 2 desimal. Kontribusi tiap kriteria juga disimpan 2 desimal sehingga jumlah kontribusi selalu sama dengan skor akhir.

| Kategori | Rentang | Rekomendasi sistem |
|---|---|---|
| Prioritas | ≥ 75 | Direkomendasikan Lanjut Survei |
| Dipertimbangkan | 60 sampai < 75 | Direkomendasikan Lanjut Survei |
| Belum Layak | < 60 | Tidak Direkomendasikan |

Contoh: penghasilan Rp1.000.000 (100), tanggungan 4 orang (80), rumah milik sendiri tidak layak (60), jarak 10 km (100), rata-rata rapor 80 (60) menghasilkan `40 + 16 + 12 + 10 + 6 = 84,00`, kategori Prioritas.

Aturan override asesor:

- Asesor memilih `recommended` (Lanjut Survei) atau `not_recommended` (Tidak Lanjut Survei).
- Jika pilihan berbeda dari rekomendasi sistem, alasan override wajib diisi minimal 10 karakter.
- `is_override`, `override_reason`, `assessor_id`, dan `decided_at` dicatat. Skor dan breakdown tidak berubah.
- Keputusan final sekali; permintaan keputusan kedua ditolak.

## 5. Skema Database

Semua tabel teknis memakai nama English.

| Tabel | Kolom penting | Constraint dan relasi |
|---|---|---|
| `users` | `id`, `name`, `email`, `role`, `password`, `remember_token`, timestamps | `email` unik; `role` enum `student`, `operator`, `assessor`, default `student`, index. Satu user siswa punya maksimal satu pengajuan. |
| `scoring_criteria` | `id`, `code`, `name`, `weight`, `description`, `is_active`, timestamps | `code` unik; bobot integer 0-100; validasi total bobot aktif = 100 di aplikasi. |
| `applications` | `id`, `user_id`, `nisn`, `class_name`, `date_of_birth`, `address`, `phone_number`, `parent_name`, `parent_occupation`, `monthly_income`, `dependents_count`, `housing_condition`, `distance_km`, `report_average`, `status`, `operator_notes`, `submitted_at`, `verified_at`, timestamps | `user_id` unik FK `users` cascade; `nisn` unik 10 digit; `status` enum `submitted`, `revision`, `verified`, `recommended`, `not_recommended`, default `submitted`, index; index gabungan `status, submitted_at`. |
| `documents` | `id`, `application_id`, `type`, `original_name`, `path`, `mime_type`, `size`, `status`, `notes`, timestamps | FK `application_id` cascade; unik `(application_id, type)`; `type` enum `family_card`, `sktm`, `income_proof`, `report_card`; `status` enum `pending`, `valid`, `invalid`, default `pending`. |
| `assessments` | `id`, `application_id`, `final_score`, `category`, `system_recommendation`, `breakdown`, `calculated_by`, `calculated_at`, timestamps | `application_id` unik FK cascade; `category` enum `priority`, `considered`, `not_eligible`; `system_recommendation` enum `recommended`, `not_recommended`; `breakdown` JSON berisi skor tiap kriteria, label rubrik, bobot snapshot, kontribusi, total bobot, total kontribusi; `calculated_by` FK `users` nullable. |
| `assessor_decisions` | `id`, `application_id`, `assessor_id`, `decision`, `is_override`, `override_reason`, `decided_at`, timestamps | `application_id` unik FK cascade; `assessor_id` FK `users` nullable; `decision` enum `recommended`, `not_recommended`; `is_override` boolean default false. |

Relasi singkat:

```mermaid
erDiagram
    USERS ||--o| APPLICATIONS : "student submits"
    USERS ||--o{ ASSESSOR_DECISIONS : "assessor decides"
    USERS ||--o{ ASSESSMENTS : "operator calculates"
    APPLICATIONS ||--|{ DOCUMENTS : "has four"
    APPLICATIONS ||--o| ASSESSMENTS : "has one"
    APPLICATIONS ||--o| ASSESSOR_DECISIONS : "has one"
```

## 6. Akun Demo

Semua akun demo memakai password `password` (khusus lokal, jangan dipakai di produksi).

| Email | Role | Catatan |
|---|---|---|
| `student@demo.test` | Siswa | Sengaja belum punya pengajuan agar alur kirim pengajuan baru bisa didemokan. |
| `student.revision@demo.test` | Siswa | Punya satu pengajuan berstatus `revision`; dokumen SKTM ditandai tidak valid dengan catatan operator. |
| `operator@demo.test` | Operator sekolah | Mengelola verifikasi, revisi, koreksi data, kriteria, dan ekspor CSV. |
| `assessor@demo.test` | Asesor | Melihat ranking dan memberi keputusan akhir. |

Komposisi 60 pengajuan sintetis dari seeder:

| Status | Jumlah |
|---|---:|
| `submitted` | 15 |
| `revision` | 8 (termasuk akun `student.revision@demo.test`) |
| `verified` | 22 |
| `recommended` | 9 (1 di antaranya override dari rekomendasi sistem) |
| `not_recommended` | 6 (1 di antaranya override dari rekomendasi sistem) |

Total ada 240 dokumen dummy, 5 kriteria, 37 penilaian, dan 15 keputusan asesor. Seluruh skor pada data seeder dihitung memakai `ScoringService` yang sama dengan aplikasi, sehingga ranking dan breakdown konsisten. Dokumen dummy berupa PDF sederhana yang dibuat otomatis oleh seeder di storage lokal.

## 7. Cara Menjalankan

Prasyarat: PHP >= 8.2 dengan ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo`, `openssl`, `zip`; Composer 2; Node.js dan npm.

```bash
git clone https://github.com/andinawfal/bajau-take-home.git
cd bajau-take-home

composer install

# Windows PowerShell:
Copy-Item .env.example .env
# Linux/macOS:
# cp .env.example .env

php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"

npm install
npm run build

php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000` lalu login memakai akun demo di atas. `.env.example` memakai `APP_URL=http://localhost:8000` (default Laravel). Kalau mau memakai port lain, misalnya karena port 8000 sudah terpakai, jalankan `php artisan serve --port=8001` lalu sesuaikan `APP_URL` (contoh `http://localhost:8001`) agar URL aset dan redirect konsisten. `public/build` tidak ikut di-commit, jadi `npm run build` wajib dijalankan sekali setelah clone atau setelah mengubah CSS/JS.

Untuk mereset data demo dan dokumen dummy, jalankan lagi:

```bash
php artisan migrate:fresh --seed
```

Seeder menghapus dan membuat ulang folder `storage/app/private/documents` berisi dokumen dummy.

### Demo singkat

1. Login `student@demo.test`, buka **Pengajuan**, isi data, unggah 4 dokumen (PDF/JPG/PNG maksimal 2 MB), lalu klik **Kirim Pengajuan**.
2. Login `operator@demo.test`, buka **Pengajuan**, cari nama siswa atau NISN, buka detail, validasi keempat dokumen, lalu klik **Verifikasi & Hitung Skor**.
3. Login `student.revision@demo.test` untuk melihat catatan revisi dan alur perbaikan lalu kirim ulang.
4. Login `assessor@demo.test`, buka **Penilaian**, pilih pengajuan terverifikasi, lihat breakdown skor, pilih keputusan, lalu simpan.
5. Dari halaman operator atau asesor, klik **Unduh Rekap CSV**.

## 8. Testing

```bash
php artisan test
```

Test yang tersedia:

- **Unit `ScoringServiceTest`:** batas tiap rubrik (penghasilan, tanggungan, kondisi rumah, jarak, rapor), ambang kategori, contoh skor 84, konsistensi deterministik, jumlah kontribusi sama dengan skor akhir, total bobot bukan 100 ditolak, tidak ada kriteria aktif ditolak, kriteria nonaktif diabaikan saat total bobot aktif 100, dan penghasilan lebih rendah tidak mungkin mendapat skor lebih rendah.
- **Feature `AuthAndRoleTest`:** redirect guest, login tiga role ke dashboard masing-masing, login salah, registrasi siswa, dan proteksi route antar-role.
- **Feature `ApplicationWorkflowTest`:** submit siswa dengan empat dokumen, validasi dokumen kurang/tipe salah/terlalu besar, larangan submit ganda dan edit saat menunggu, alur revisi dan kirim ulang, verifikasi hanya setelah empat dokumen valid, validasi dokumen tidak valid wajib catatan, koreksi data operator memengaruhi skor, ranking skor tertinggi dengan tie-break waktu kirim paling awal, keputusan normal dan override, validasi alasan override, serta keputusan kedua ditolak.
- **Feature `ReportingAndProtectionTest`:** unduhan dokumen hanya untuk pemilik/operator/asesor yang berhak, bobot kriteria wajib total 100, snapshot penilaian lama tidak berubah setelah bobot diubah, ekspor CSV dengan BOM dan sanitasi formula, pembatasan akses ekspor, penggantian dokumen saat revisi menghapus berkas lama, dan siswa tidak bisa melihat skor atau halaman asesor.
- **Feature `DemoDataSeederTest`:** jumlah dan komposisi data seeder, 240 dokumen dummy tersimpan, 37 skor konsisten dengan `ScoringService`, 15 keputusan dengan 2 override, serta akun demo dan password bcrypt.

Total test saat ini: 33 test dengan 1.946 assertion. QA browser juga sudah dijalankan manual di Microsoft Edge dan Google Chrome untuk alur siswa, operator, dan asesor pada desktop 1440px dan mobile 375px, termasuk unggah dokumen nyata, validasi, verifikasi, keputusan, ekspor CSV, dan nol error console. Tidak ada test browser otomatis di dalam repo.

## 9. Struktur Folder dan Komponen

```text
app/
  Enums/
    UserRole.php, ApplicationStatus.php, DocumentType.php, DocumentStatus.php,
    HousingCondition.php, RecommendationCategory.php, AssessorDecision.php
  Http/
    Middleware/RoleMiddleware.php
    Controllers/
      Auth/ LoginController.php, RegisterController.php, DashboardController.php
      Student/ ApplicationController.php
      Operator/ ApplicationController.php, CriterionController.php, ReportController.php
      Assessor/ ApplicationController.php, ReportController.php
      DocumentController.php
  Models/
    User.php, ScoringCriterion.php, Application.php, Document.php,
    Assessment.php, AssessorDecision.php
  Policies/
    ApplicationPolicy.php, DocumentPolicy.php
  Services/
    ScoringService.php, ApplicationWorkflowService.php, ApplicationReportService.php
config/scoring.php
database/
  factories/UserFactory.php
  migrations/ (users + role, scoring_criteria, applications, documents, assessments, assessor_decisions)
  seeders/ DatabaseSeeder.php, ScoringCriterionSeeder.php, DemoDataSeeder.php
lang/id/validation.php
resources/
  css/app.css
  js/app.js
  views/
    layouts/app.blade.php
    auth/ login.blade.php, register.blade.php
    student/ dashboard.blade.php, application.blade.php, partials/documents.blade.php
    operator/ dashboard.blade.php, applications/index.blade.php, applications/show.blade.php, criteria/edit.blade.php
    assessor/ dashboard.blade.php, applications/index.blade.php, applications/show.blade.php
    partials/ flash, status-badge, document-status-badge, score-breakdown,
              decision-summary, application-fields, student-data, pagination
routes/web.php
tests/
  Unit/ScoringServiceTest.php
  Feature/ AuthAndRoleTest.php, ApplicationWorkflowTest.php,
           ReportingAndProtectionTest.php, DemoDataSeederTest.php
  Concerns/BuildsApplicationScenario.php
```

Catatan arsitektur:

- `ScoringService` murni menerima array data pengajuan dan koleksi `ScoringCriterion`, tanpa mengakses HTTP atau database. Ini yang membuatnya mudah diuji unit.
- `ApplicationWorkflowService` menangani transisi status `requestRevision`, `resubmitRevision`, `verify`, dan `decide` dalam transaksi database.
- `ApplicationReportService` menyusun CSV dari data tersimpan, menambahkan BOM UTF-8, dan menetralkan sel yang diawali `=`, `+`, `-`, atau `@`.
- Policy `ApplicationPolicy` dan `DocumentPolicy` mengatur akses siswa hanya ke data dan dokumen miliknya, operator ke semua pengajuan, dan asesor hanya ke pengajuan yang sudah terverifikasi atau diputuskan.
- Tampilan memakai komponen Blade dan kelas Tailwind lokal di `resources/css/app.css`. Token warna utama: latar `#f4f4f4`, kartu putih radius 12px, teks utama `#101010`, teks sekunder `#4b5563`, border `#e5e7eb`, dan aksen biru untuk fokus/tautan. Tidak ada permintaan jaringan eksternal saat aplikasi dijalankan.
- Di mobile 375px tabel daftar/dashboard berubah menjadi kartu dan breakdown skor ditumpuk tanpa scroll horizontal; di desktop 1440px tabel tetap tampil. Navbar menempatkan menu di kiri badge akun dengan jarak lega, menu aktif ditandai garis bawah sederhana, dan tombol Keluar muncul di bawah badge saat hover/fokus di desktop serta selalu terlihat di mobile.

## 10. Keterbatasan dan Potensi Pengembangan

Keterbatasan saat ini:

- Satu sekolah, satu program aktif, satu pengajuan per siswa. Belum ada multi-sekolah, multi-periode, atau riwayat pengajuan lintas tahun.
- Keputusan akhir setelah survei rumah belum dimodelkan. Aplikasi berhenti pada rekomendasi dan keputusan lanjut/tidak lanjut survei.
- Dokumen hanya divalidasi manual oleh operator. Tidak ada verifikasi eksternal, tanda tangan digital, atau OCR.
- Tidak ada notifikasi email, WhatsApp, atau push. Perubahan status dilihat saat pengguna membuka aplikasi.
- Tidak ada import otomatis dari spreadsheet lama atau integrasi Job Scout.
- Belum ada deployment publik atau URL demo online; aplikasi dijalankan lokal dengan SQLite dan `php artisan serve`. Akun demo memakai password yang sama untuk lokal, dan belum ada antrean background atau hardening produksi.
- Route detail pengajuan dan dokumen masih memakai ID angka auto-increment (tanpa UUID); akses tetap dibatasi policy role dan kepemilikan data.
- Tidak ada automated browser test di repo. Verifikasi browser dilakukan manual; test otomatis berupa unit dan feature test PHPUnit.
- Verifikasi browser sejauh ini baru di Chrome/Edge pada desktop 1440px dan mobile 375px (termasuk Playwright headless). Firefox, Safari, zoom 200%, screen reader nyata, dan perangkat HP fisik belum diuji.
- SQLite hanya cocok untuk demo lokal dan trafik rendah. Untuk produksi multi-pengguna, database bisa diganti ke MySQL/PostgreSQL melalui konfigurasi Laravel.

Potensi pengembangan:

- Import data dan pemetaan status dari spreadsheet atau Job Scout.
- Modul survei rumah dengan checklist lapangan, foto, dan hasil verifikasi.
- Verifikasi dokumen atau integrasi Dukcapil/instansi terkait, serta tanda tangan digital.
- Notifikasi email/WhatsApp dan riwayat audit perubahan data.
- Multi-sekolah, multi-periode, dan peran administrator/kepala sekolah.
- Ekspor Excel multi-sheet, analitik distribusi skor, dan simulator dampak perubahan bobot.
- Deployment ke server dengan HTTPS, manajemen rahasia, backup database, dan observability.
