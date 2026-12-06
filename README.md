# OSISVote — Sistem Voting Ketua OSIS Berbasis Web

Project pembelajaran RPL menggunakan **HTML, CSS, JavaScript, PHP, dan MySQL**. Tampilan dibuat responsif untuk laptop dan HP. Kode diberi komentar dan dirapikan agar lebih mudah dipelajari serta dijelaskan dalam laporan.

## Fitur aplikasi

- Login untuk admin dan siswa.
- Dashboard admin dengan ringkasan data pemilih, kandidat, dan suara.
- Tambah, edit, dan hapus data kandidat.
- Tambah, edit, dan hapus data pemilih.
- Voting dengan pembatasan satu suara per siswa.
- Penyimpanan suara ke database MySQL.
- Halaman hasil yang meminta data terbaru setiap 3 detik menggunakan JavaScript `fetch()`.
- Desain responsif untuk HP dan laptop.

## Menjalankan di XAMPP

1. Ekstrak folder `osis-voting` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`.
4. Import file `database.sql`.
5. Buka `http://localhost/osis-voting/` di browser.
6. Jika nama folder diganti, sesuaikan variabel `$base` pada `config/config.php`.

## Akun demo lokal

- Admin: `admin` / `admin123`
- Siswa: `2026001` / `siswa123`
- Siswa: `2026002` / `siswa123`
- Siswa: `2026003` / `siswa123`

Akun di atas hanya untuk belajar dan uji coba lokal. **Jangan gunakan kata sandi demo ini untuk pemilihan sungguhan.** Buat akun baru, hapus akun demo, gunakan HTTPS, batasi akses admin, dan siapkan backup sebelum sistem digunakan.

## Urutan mempelajari kode

Buka `PANDUAN_KODE_BERTAHAP.md`. Dokumen itu menjelaskan urutan belajar, fungsi setiap file, potongan kode inti, dan contoh cara menjelaskannya di laporan/presentasi.

## Struktur folder utama

```text
osis-voting/
├── index.php                 # Pengarah ke halaman yang benar
├── login.php                 # Form login dan pemeriksaan akun
├── logout.php                # Mengakhiri session login
├── config/
│   ├── config.php            # Session, base URL, konfigurasi koneksi
│   └── database.php          # Koneksi MySQL melalui PDO
├── includes/
│   ├── auth.php              # Login, hak akses, dan token formulir
│   ├── helpers.php           # Fungsi bantuan seperti e() dan flash()
│   ├── header.php            # Header dan navigasi bersama
│   └── footer.php            # Footer dan pemanggilan JavaScript
├── student/
│   ├── dashboard.php         # Daftar kandidat dan status voting
│   ├── vote.php              # Validasi dan penyimpanan suara
│   └── result.php            # Tampilan hasil untuk siswa
├── admin/
│   ├── dashboard.php         # Ringkasan admin
│   ├── candidates.php        # Pengelolaan kandidat
│   ├── students.php          # Pengelolaan data pemilih
│   └── results.php           # Tampilan hasil untuk admin
├── api/results.php           # Data hasil berformat JSON
├── assets/
│   ├── css/style.css         # Seluruh desain dan responsivitas
│   └── js/app.js             # Pembaruan hasil melalui fetch()
├── uploads/candidates/       # Foto kandidat yang diunggah
├── database.sql              # Struktur tabel dan akun demo
└── PANDUAN_KODE_BERTAHAP.md  # Panduan belajar untuk laporan/presentasi
```

## Catatan cara kerja hasil “real-time”

Versi proyek ini menggunakan *polling*: halaman meminta data terbaru ke `api/results.php` setiap 3 detik. Jadi hasil diperbarui otomatis tanpa pengguna me-refresh halaman, tetapi mekanisme ini bukan WebSocket. Untuk pemilihan dengan banyak pengguna bersamaan, endpoint perlu diuji beban dan interval/kueri perlu dievaluasi.
