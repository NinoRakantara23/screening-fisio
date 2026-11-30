# Panduan Demo — FootScreen Pro

Panduan untuk mempresentasikan aplikasi dari laptop sendiri. Durasi alur utama sekitar **15 menit**.

## Persiapan

### Sehari sebelumnya
- [ ] Jalankan **`demo-reset.bat`** (klik dua kali, ketik `YA`) agar data demo bersih dan tanggalnya
      mengikuti hari ini. Data demo dibuat relatif terhadap tanggal reset: sesi tes terakhir 3 hari sebelumnya.
- [ ] Jalankan **`demo-mulai.bat`** dan coba seluruh alur di bawah sekali.
- [ ] Jalankan `demo-reset.bat` lagi setelah latihan, karena latihan mengubah data
      (tes baru, kata sandi Budi).

### 30 menit sebelum presentasi
1. Colokkan charger dan matikan mode hemat daya/sleep.
2. Buka **XAMPP Control Panel**, klik **Start** pada MySQL **satu kali saja**, tunggu sampai hijau.
3. Klik dua kali **`demo-mulai.bat`**. Browser terbuka otomatis di <http://127.0.0.1:8000>.
   Jangan tutup jendela hitam (server) selama demo.
4. Perbesar tampilan browser untuk proyektor (Ctrl + `+`, sekitar 110–125%) dan tutup tab lain.
5. Buka halaman login dan biarkan di sana.

Aplikasi tidak butuh internet, kecuali untuk font. Tanpa internet, huruf judul tampil dengan font cadangan,
fungsinya tetap normal.

## Akun

| Peran | Login | Kata sandi |
|---|---|---|
| Fisioterapis | `fisio@footscreen.com` | `password123` |
| Pelatih | `pelatih@footscreen.com` | `password123` |
| Pemain (Ahmad Rizki) | `pemain@footscreen.com` | `password123` |
| Pemain (Budi Santoso) | `081200000102` | `081200000102` → wajib diganti |
| Admin | `admin@footscreen.com` | `password123` |

Di halaman login, menu **"Pilih Role"** mengisi email dan kata sandi secara otomatis. Gunakan untuk
berpindah akun dengan cepat.

## Alur demo

### 1. Pembuka (1 menit)
Halaman login. Jelaskan masalahnya: data screening atlet biasanya tercatat di kertas/Excel terpisah antara
fisioterapis dan pelatih, dan atlet tidak bisa melihat perkembangannya sendiri. FootScreen menyatukan
ketiganya dengan hak akses berbeda.

### 2. Fisioterapis (6 menit)
Login sebagai **Fisioterapis**.

1. **Semua Tes** (halaman awal fisio): ada 10 jenis tes fisik dalam dua kelompok.
2. **Input tes langsung.** Buka **Lari Sprint 50 Meter**:
   - Pilih atlet **Fajar Nugroho**. Nama, usia, jenis kelamin, posisi, tinggi, dan berat terisi otomatis.
   - Isi waktu tempuh **7.2** detik.
   - Tunjukkan **penilaian muncul otomatis** ("Baik", skor 4/5). Rating dihitung sistem dari norma,
     bukan dipilih manual, dan dihitung ulang di server sehingga tidak bisa diakali.
   - Klik **Simpan Data**.
3. **Dashboard**: "Tes hari ini" kini 1. Tunjukkan rata-rata Yo-Yo, grafik tren, dan tabel status tes per atlet.
4. **Data Atlet → Lihat** pada **Eko Prasetyo** (atlet terbaik, skor rata-rata 4,9):
   - **Radar performa** 10 aspek skala 1–5.
   - Riwayat tes dari 3 sesi screening; hasil membaik tiap sesi.
   - Bandingkan sekilas dengan **Hendra Wijaya** (skor 2,7) untuk menunjukkan radar yang jauh berbeda.
5. **Laporan Fisioterapi**: filter posisi **Bek**, lalu **Export PDF** dan **Export Excel**.
   Buka PDF-nya sebentar.

### 3. Pelatih (3 menit)
Logout (ikon ↩ di kiri bawah), login sebagai **Pelatih**.

1. **Mental Assessment**: daftar penilaian per atlet. Klik **Detail** salah satu: 6 aspek mental skala 1–5
   beserta catatan dan rekomendasi.
2. **+ Mental**: tunjukkan form penilaian (tidak perlu disimpan).
3. **Laporan Assessment**: rekap mental & taktik, bisa diekspor PDF/CSV.

### 4. Pemain (4 menit)
Logout, login sebagai **Pemain** (`pemain@footscreen.com`, atlet Ahmad Rizki).

1. **Dashboard Saya**: grade keseluruhan (A), hasil terbaik, progres fisik, skor mental & taktik.
2. **Hasil Fisioterapi** dan **Assessment Mental**: pemain hanya melihat data miliknya sendiri,
   tanpa tombol edit/hapus.
3. Di halaman **Hasil Fisioterapi**, klik **📄 Download PDF**: laporan pribadi siap cetak.

Lalu peragakan **akun pemain dari nomor HP**:

4. Logout, login dengan nomor HP **`081200000102`** dan kata sandi **`081200000102`**.
5. Sistem langsung meminta **ganti kata sandi**; menu lain terkunci sampai diganti.
   Jelaskan: akun pemain dibuat otomatis saat fisio menambah atlet dengan nomor HP.
6. Isi kata sandi saat ini `081200000102`, kata sandi baru misalnya `Budi2026demo` (dua kali), simpan.

### 5. Penutup (1 menit)
Ringkas: satu sistem untuk fisio, pelatih, dan pemain; rating otomatis berbasis norma; laporan siap cetak;
setiap peran hanya melihat yang menjadi haknya.

## Jika ada masalah saat demo

| Gejala | Penyebab & solusi |
|---|---|
| Halaman terus memuat / tidak bisa dibuka | MySQL macet. XAMPP Control Panel → **Stop** MySQL, tunggu, **Start** lagi. Muat ulang halaman. |
| `demo-mulai.bat` berkata "MySQL belum menyala" | Start MySQL dari XAMPP Control Panel, lalu jalankan `demo-mulai.bat` lagi. |
| Halaman "429 Too Many Requests" saat login | Batas keamanan 5 percobaan login per menit. Tunggu 1 menit, lalu buka lagi halaman login. |
| Tampilan berantakan tanpa warna | File tampilan belum di-build. Tutup server, jalankan `npm run build`, lalu `demo-mulai.bat`. |
| Jendela hitam tertutup tidak sengaja | Klik dua kali `demo-mulai.bat` lagi. |
| Data berantakan setelah latihan | Tutup server, jalankan `demo-reset.bat`, lalu `demo-mulai.bat`. |

## Setelah demo
Tutup jendela server, lalu **Stop** MySQL di XAMPP Control Panel sebelum mematikan laptop.
Mematikan laptop saat MySQL masih menyala bisa membuat MySQL macet di kesempatan berikutnya.
