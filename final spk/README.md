# SPK Pemilihan Asisten Laboratorium Komputer (Metode AHP)

Aplikasi Sistem Pendukung Keputusan (SPK) Pemilihan Asisten Laboratorium Komputer menggunakan metode **Analytical Hierarchy Process (AHP)**. Lima PK menilai di luar sistem; Admin menginput satu matriks kriteria dan nilai rata-rata tiap kandidat. Dibangun menggunakan PHP Native, MySQL (PDO Prepared Statements), HTML5, CSS, dan JavaScript.

---

## Akun Admin Pengujian

Sistem hanya memiliki satu jenis akun login (**Admin**). Kelima Pengambil Keputusan tidak memiliki akun login terpisah. Nilai kandidat yang dimasukkan Admin adalah rata-rata hasil penilaian kelima PK.

- **Username:** `admin.labti`
- **Password:** `admin123`

---

## Panduan Instalasi di XAMPP

1. **Siapkan Folder Proyek**
   - Pastikan folder proyek berada di direktori `htdocs` XAMPP: `C:\xampp\htdocs\final spk`
2. **Jalankan Apache & MySQL**
   - Buka **XAMPP Control Panel**.
   - Klik **Start** pada modul **Apache** dan **MySQL**.
3. **Impor Database MySQL**
   - Buka browser dan akses `http://localhost/phpmyadmin`.
   - Klik tab **Import**, pilih file `database/spk_asisten_lab.sql`, lalu klik **Go / Import**.
   - Database `spk_asisten_lab` beserta 7 tabel dan data awal akan otomatis dibuat.
   - Untuk database lama, pilih database `spk_asisten_lab` di phpMyAdmin lalu impor `database/migration_20261212_single_admin_input.sql`. Migration membuat tabel input baru dan mempertahankan tabel/data input lama sebagai arsip.
   - Matriks dan nilai contoh lama tidak disalin otomatis ke tabel input baru. Masukkan matriks Admin dan nilai rata-rata pada halaman aplikasi setelah migration.
   - *(Opsional)* Jika konfigurasi MySQL Anda menggunakan password selain kosong, sesuaikan `DB_USER` / `DB_PASS` pada `config/database.php`.
4. **Akses Aplikasi melalui Browser**
   - Buka browser dan kunjungi: `http://localhost/final%20spk/`
   - Anda akan diarahkan ke `login.php`. Masuk menggunakan akun Admin di atas.

---

## Struktur Proyek

- `assets/` — CSS (`app.css`) & JavaScript (`app.js`)
- `config/` — Koneksi PDO (`database.php`) & Session/Auth/CSRF (`auth.php`)
- `helpers/` — Engine AHP (`ahp.php`), Flash & Formatter (`flash.php`), Generator PDF (`simple_pdf.php`)
- `includes/` — Header, Sidebar & Navbar, Footer (`header.php`, `sidebar.php`, `footer.php`)
- `pages/` — Nilai rata-rata kandidat diinput langsung pada form tambah/edit kandidat (`kandidat.php`); halaman lama `penilaian_kandidat.php` mengarah ke Data Kandidat.
- `process/` — Handler POST (`auth_login.php`, `kriteria_action.php`, `kandidat_action.php`, `pk_action.php`, `perbandingan_action.php`, `penilaian_action.php`, `hitung_ahp.php`)
- `database/spk_asisten_lab.sql` — Skema database dan data awal
- `database/migration_20261212_single_admin_input.sql` — Pembaruan aman untuk database lama
- `index.php`, `login.php`, `logout.php`
