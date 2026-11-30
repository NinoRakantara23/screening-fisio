# FootScreen Pro — Sistem Screening Fisioterapi Sepak Bola

Aplikasi web untuk mencatat dan memantau kondisi atlet sepak bola: hasil tes fisik oleh
fisioterapis, penilaian mental dan taktik oleh pelatih, serta portal baca-saja untuk pemain.

Dibangun dengan **Laravel 12** (PHP 8.2), **MySQL/MariaDB**, **Tailwind CSS 4** (di-build lewat Vite),
dan **dompdf** untuk laporan PDF.

## Fitur per peran

| Peran | Yang bisa dilakukan |
|---|---|
| **Admin** | Semua fitur di bawah. |
| **Fisio** | Kelola data atlet; input 10 tes fisik (Yo-Yo, sprint 50 m, kelincahan, kekuatan, daya ledak, akurasi, reaksi, koordinasi, kelenturan, keseimbangan Y) dengan rating dihitung otomatis di server; laporan dengan filter posisi/tanggal, ekspor PDF & Excel; reset kata sandi akun pemain. |
| **Pelatih** | Assessment mental (6 aspek) dan taktik (8 aspek) skala 1–5; laporan assessment PDF/CSV. |
| **Pemain** | Dashboard pribadi (grade & progres), hasil fisioterapi, riwayat assessment, unduh laporan PDF, ubah kontak & data fisik. Hanya melihat data miliknya sendiri. |

Akun pemain dibuat otomatis saat fisio menambahkan atlet dengan nomor HP. Pemain login memakai
nomor HP; kata sandi awal sama dengan nomor HP dan **wajib diganti saat login pertama**.
Semua pengguna dapat mengganti kata sandinya lewat ikon 🔑 di samping nama pengguna.

## Menjalankan di komputer lokal (XAMPP)

Prasyarat: XAMPP (PHP 8.2+, MySQL/MariaDB), [Composer](https://getcomposer.org), dan
[Node.js](https://nodejs.org) 20+.

1. Jalankan **MySQL** dari XAMPP Control Panel, lalu buat database `ScreeningFisio` di phpMyAdmin.
2. Dari folder proyek:

   ```bash
   composer install
   copy .env.example .env         # lalu set DB_DATABASE=ScreeningFisio
   php artisan key:generate
   php artisan migrate --seed     # tabel + akun demo + 5 atlet contoh
   php artisan storage:link
   npm install
   npm run build                  # wajib: membangun CSS Tailwind
   php artisan serve
   ```

3. Buka <http://127.0.0.1:8000>.

Setelah setup pertama, cukup jalankan MySQL di XAMPP lalu `php artisan serve`.
Jika mengubah tampilan (file Blade/CSS), jalankan `npm run build` lagi, atau `npm run dev`
selama mengembangkan.

### Akun demo (dari seeder)

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@footscreen.com` | `password123` |
| Fisio | `fisio@footscreen.com` | `password123` |
| Pelatih | `pelatih@footscreen.com` | `password123` |
| Pemain | `pemain@footscreen.com` | `password123` |

Saat `APP_ENV=local`, halaman login menampilkan pilihan *Quick Login* untuk akun-akun ini.

### Data demo

Untuk presentasi, cukup klik dua kali **`demo-reset.bat`** (isi ulang data demo) lalu **`demo-mulai.bat`**
(menyalakan aplikasi dan membuka browser). Naskah urutan demo ada di [DEMO.md](DEMO.md).

Saat `APP_ENV=local`, `php artisan migrate --seed` juga mengisi data demo lewat `DemoSeeder`:
10 atlet (8 putra, 2 putri) dengan 3 sesi screening masing-masing (10 tes per sesi, total 300 hasil tes)
dan 2 assessment mental + 2 assessment taktik per atlet. Rating dihitung dengan rumus yang sama
seperti form tes, dan hasilnya membaik dari sesi ke sesi supaya grafik progres terlihat.

- **Mengembalikan data demo ke kondisi awal** (misalnya sebelum presentasi):
  `php artisan migrate:fresh --seed`. Perintah ini **menghapus semua data** lalu mengisinya ulang.
- **Akun pemain demo lain:** 6 atlet punya nomor HP `081200000102`, `…103`, `…104`, `…105`, `…106`,
  dan `…109`. Login dengan nomor HP tersebut, kata sandi awal sama dengan nomor HP, lalu diminta
  membuat kata sandi baru.
- Assessment mental/taktik dibuat atas nama `pelatih@footscreen.com`, jadi tampil saat login sebagai pelatih.
- Data demo tidak pernah dibuat di production (`APP_ENV=production`).

## Pengujian

```bash
php artisan test
```

Tes memakai database SQLite di memori, jadi data di MySQL tidak tersentuh.
Panduan uji manual ada di [TESTING_CHECKLIST.md](TESTING_CHECKLIST.md), dan suite uji
end-to-end Playwright beserta laporan auditnya ada di [e2e-audit/](e2e-audit/README.md).

## Memasang di server (production)

Sebelum aplikasi dibuka untuk umum:

- Di `.env`: `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai domain.
  `APP_DEBUG=false` mencegah detail error (path file, query, konfigurasi) tampil ke pengunjung.
  `APP_ENV=production` juga menyembunyikan *Quick Login* di halaman login.
- Ganti kata sandi semua akun demo, atau hapus akun yang tidak dipakai.
- Jalankan:

  ```bash
  composer install --no-dev --optimize-autoloader
  npm ci && npm run build
  php artisan migrate --force
  php artisan storage:link
  php artisan config:cache && php artisan route:cache && php artisan view:cache
  ```

- Pastikan folder `storage/`, `bootstrap/cache/`, dan `public/uploads/` bisa ditulis oleh web server,
  dan *document root* mengarah ke folder `public/`.

## Struktur singkat

| Lokasi | Isi |
|---|---|
| `app/Http/Controllers/` | `TestController` (10 tes fisik + perhitungan rating), `AthleteController`, `ReportController` (laporan fisio), `MentalController`/`TaktikController`/`ReportsController` (pelatih), `PlayerController` (portal pemain), `Auth/` (login & ganti kata sandi). |
| `app/Models/TestResult.php` | Skala rating per jenis tes → skor 1–5, dipakai halaman fisio dan grade pemain. |
| `app/Models/Athlete.php` | `constrainRecords()` — aturan data mana yang milik seorang atlet. |
| `app/Http/Middleware/` | `CheckRole` (akses per peran), `EnsurePasswordChanged` (wajib ganti kata sandi awal). |
| `routes/web.php` | Semua route beserta peran yang boleh mengaksesnya. |
| `resources/views/` | Tampilan Blade; `forms/` untuk 10 form tes, `player/` untuk portal pemain. |
| `ROLE_BASED_ACCESS.md` | Rincian hak akses tiap peran. |
