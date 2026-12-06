# Panduan Kode Bertahap — OSISVote

Panduan ini disusun supaya kode proyek bisa dipelajari dari bagian paling dasar sampai alur voting selesai. Saat menulis laporan, gunakan kode dari file proyek yang sebenarnya dan sertakan screenshot kode/halaman hasil uji, bukan hanya potongan yang tidak dipakai oleh aplikasi.

## Gambaran umum: teknologi dan tugasnya

| Teknologi | Tugas dalam proyek |
|---|---|
| HTML | Menyusun elemen halaman: judul, formulir, tombol, tabel, dan kartu kandidat. Pada aplikasi ini, HTML ditulis di dalam file PHP. |
| CSS | Membuat tampilan modern, warna, jarak, kartu, grafik, dan desain responsif. |
| JavaScript | Menangani interaksi pada browser, termasuk meminta hasil terbaru dengan `fetch()`. |
| PHP | Memproses login, memeriksa hak akses, menerima pilihan, dan berkomunikasi dengan MySQL. |
| MySQL | Menyimpan akun, siswa, kandidat, serta suara secara permanen. |

Alur sederhananya:

`Browser (HTML + CSS + JavaScript) → PHP di server → MySQL → PHP/JSON → Browser`

## Tahap 1 — Siapkan database

**File:** `database.sql`

Database menampung empat tabel utama:

- `users`: akun login, password hash, peran admin/siswa, dan status aktif.
- `students`: profil siswa, NIS, kelas, dan status voting.
- `candidates`: nomor urut, nama, foto, visi, dan misi kandidat.
- `votes`: catatan suara, siswa pemilih, kandidat pilihan, dan waktu voting.

Potongan SQL utama:

```sql
CREATE TABLE votes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL UNIQUE,
    candidate_id INT UNSIGNED NOT NULL,
    voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_votes_student
        FOREIGN KEY (student_id) REFERENCES students(id),
    CONSTRAINT fk_votes_candidate
        FOREIGN KEY (candidate_id) REFERENCES candidates(id)
);
```

**Cara menjelaskannya:** “Tabel `votes` menyimpan siapa yang memberikan suara, kandidat yang dipilih, dan waktu voting. Kolom `student_id` dibuat `UNIQUE`, sehingga database menolak lebih dari satu baris suara untuk siswa yang sama.”

Catatan: file proyek lengkap memiliki aturan foreign key tambahan untuk menjaga hubungan data saat ada perubahan.

## Tahap 2 — Atur sesi dan alamat aplikasi

**File:** `config/config.php`

```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function base_url($path = '')
{
    $base = '/osis-voting';
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
```

- `session_start()` membuka session untuk menyimpan status login.
- `base_url()` menyatukan awalan alamat agar link menuju folder yang benar.
- Nilai `/osis-voting` harus disesuaikan jika nama folder aplikasi berubah.

## Tahap 3 — Hubungkan PHP ke MySQL

**File:** `config/database.php`

```php
$pdo = new PDO(
    "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
    $dbUser,
    $dbPass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
```

`PDO` adalah penghubung PHP ke database. Variabel `$pdo` kemudian dipakai oleh halaman lain untuk menjalankan query. `try/catch` membantu menampilkan pesan jika koneksi gagal tanpa membocorkan rincian teknis koneksi.

## Tahap 4 — Buat fungsi bantuan dan kontrol akses

**File:** `includes/helpers.php` dan `includes/auth.php`

```php
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
```

Fungsi `e()` mengamankan teks sebelum dikeluarkan ke halaman HTML. Contohnya, nama kandidat yang berasal dari database perlu dicetak dengan `e($candidate['name'])`.

```php
function require_role($role)
{
    require_login();

    if ($_SESSION['user']['role'] !== $role) {
        header('Location: ' . base_url('index.php'));
        exit;
    }
}
```

Fungsi `require_role('student')` membatasi halaman khusus siswa. Sementara `require_role('admin')` membatasi halaman admin. File `auth.php` juga menyediakan token CSRF untuk memeriksa formulir POST.

## Tahap 5 — Buat formulir login

**File:** `login.php`

Bagian HTML formulir login:

```html
<form method="post" class="form-grid">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <label>
        Username
        <input type="text" name="username" required>
    </label>

    <label>
        Password
        <input type="password" name="password" required>
    </label>

    <button class="btn btn-primary btn-lg" type="submit">
        Masuk ke Sistem
    </button>
</form>
```

Formulir mengirim data dengan metode `POST`. PHP mencari akun berdasarkan username, memeriksa password menggunakan `password_verify()`, lalu menyimpan pengguna yang berhasil login ke dalam session. Password tidak disimpan langsung sebagai teks biasa di database.

## Tahap 6 — Pisahkan layout agar tidak menulis ulang

**File:** `includes/header.php`, `includes/footer.php`, dan `assets/css/style.css`

Halaman dashboard menggunakan:

```php
include __DIR__ . '/../includes/header.php';
// Isi utama halaman berada di sini.
include __DIR__ . '/../includes/footer.php';
```

Header berisi identitas OSISVote dan navigasi. Footer menutup struktur HTML dan memanggil `assets/js/app.js`. Karena layout dibuat sekali, halaman lain dapat menggunakan bagian yang sama. File CSS mengatur warna, kartu, tombol, formulir, grafik suara, dan tampilan layar HP.

## Tahap 7 — Tampilkan kandidat untuk siswa

**File:** `student/dashboard.php`

```php
$candidates = $pdo->query(
    'SELECT * FROM candidates ORDER BY number'
)->fetchAll();
```

Query di atas mengambil semua kandidat dan mengurutkannya berdasarkan nomor. Setelah itu, `foreach` digunakan untuk membuat satu kartu HTML bagi setiap kandidat:

```php
<?php foreach ($candidates as $candidate): ?>
    <article class="candidate-card selectable">
        <h3><?= e($candidate['name']) ?></h3>
        <p><b>Visi:</b> <?= e($candidate['vision']) ?></p>
        <p><b>Misi:</b> <?= e($candidate['mission']) ?></p>
    </article>
<?php endforeach; ?>
```

Poin yang bisa dijelaskan: data berasal dari database, `foreach` mengulang kartu untuk setiap kandidat, dan class CSS membuat tampilannya konsisten. Halaman juga membaca `voting_status`; jika siswa sudah memilih, formulir pilihan tidak ditampilkan lagi.

## Tahap 8 — Proses satu suara

**File:** `student/vote.php`

Alur proses voting:

1. Memastikan pengguna sudah login sebagai siswa.
2. Memastikan permintaan dikirim dengan metode `POST` dan token CSRF yang valid.
3. Membuka transaksi database dan mengunci baris siswa selama proses.
4. Memeriksa status siswa dan memastikan kandidat yang dipilih tersedia.
5. Menyimpan suara ke tabel `votes`.
6. Mengubah status siswa menjadi `Sudah Memilih`.
7. Menyimpan transaksi dengan `commit`; jika gagal, membatalkan transaksi dengan `rollBack`.

Potongan kode:

```php
$pdo->beginTransaction();

$stmt = $pdo->prepare(
    'SELECT id, voting_status FROM students WHERE user_id = ? FOR UPDATE'
);
$stmt->execute([$_SESSION['user']['id']]);
$student = $stmt->fetch();
```

Transaksi membantu memastikan penyimpanan suara dan perubahan status menjadi satu rangkaian. `UNIQUE(student_id)` pada tabel `votes` menjadi perlindungan tambahan di tingkat database. Jangan menjelaskan bahwa keamanan satu-suara hanya bergantung pada tombol yang disembunyikan; validasi utama harus berlangsung di server/database.

## Tahap 9 — Ambil data hasil dalam format JSON

**File:** `api/results.php`

```php
header('Content-Type: application/json; charset=utf-8');

$results = $pdo->query(
    'SELECT c.id, c.number, c.name, COUNT(v.id) AS votes
     FROM candidates c
     LEFT JOIN votes v ON v.candidate_id = c.id
     GROUP BY c.id
     ORDER BY votes DESC, c.number ASC'
)->fetchAll();
```

Query menghitung jumlah suara tiap kandidat. `LEFT JOIN` membuat kandidat tetap muncul meskipun belum mendapat suara, sementara `COUNT(v.id)` menghitung suara yang tercatat. Endpoint lalu membungkus ringkasan hasil menjadi JSON agar dapat dibaca oleh JavaScript.

## Tahap 10 — Perbarui hasil tanpa memuat ulang halaman

**File:** `assets/js/app.js`

```javascript
const response = await fetch(resultsUrl, { cache: 'no-store' });
const data = await response.json();
```

`fetch()` meminta data dari `api/results.php`; `response.json()` mengubah respons JSON menjadi objek JavaScript. Script mengubah angka suara, persentase, dan panjang grafik di halaman.

```javascript
refreshResults();
setInterval(refreshResults, 3000);
```

Baris pertama meminta hasil saat halaman dibuka. Baris kedua meminta pembaruan setiap 3.000 milidetik atau 3 detik. Jelaskan dengan tepat: proyek menggunakan *polling berkala*, bukan teknologi WebSocket.

## Tahap 11 — Halaman admin

File admin yang paling penting untuk ditunjukkan:

- `admin/dashboard.php`: membaca ringkasan jumlah pemilih, siswa yang sudah memilih, kandidat, serta suara masuk.
- `admin/candidates.php`: mengelola nomor urut, nama, foto, visi, dan misi kandidat.
- `admin/students.php`: mengelola NIS, nama, kelas, username, dan password pemilih.
- `admin/results.php`: menyajikan hasil dengan tampilan yang diperbarui otomatis.

Istilah CRUD berarti **Create** (menambah), **Read** (membaca), **Update** (mengubah), dan **Delete** (menghapus) data. Ketika menjelaskan file admin, tunjukkan satu proses terlebih dahulu, misalnya menambah kandidat, lalu jelaskan validasi, query database, dan tampilan daftarnya.

## Tahap 12 — Cara menguji aplikasi

Lakukan uji coba di XAMPP dan catat hasil nyata:

| No. | Skenario | Hasil yang diharapkan |
|---:|---|---|
| 1 | Login dengan akun valid | Masuk ke dashboard sesuai peran. |
| 2 | Login dengan password salah | Pesan kesalahan muncul; halaman terlindungi tidak terbuka. |
| 3 | Admin menambah kandidat | Kandidat muncul pada daftar dan database. |
| 4 | Siswa membuka dashboard | Daftar kandidat dan status voting ditampilkan. |
| 5 | Siswa memilih kandidat | Suara tersimpan dan status berubah menjadi `Sudah Memilih`. |
| 6 | Siswa mencoba memilih lagi | Server menolak suara kedua. |
| 7 | Halaman hasil terbuka | Jumlah suara dan persentase terlihat. |
| 8 | Ada suara baru | Halaman hasil memperbarui angka otomatis dalam polling berikutnya. |

Jangan mengisi kolom hasil pengujian dengan “Berhasil” sebelum skenario benar-benar dicoba. Sertakan screenshot halaman dan bukti yang sesuai.

## Urutan screenshot kode untuk laporan

Agar penjelasan mudah diikuti, ambil screenshot editor kode dengan urutan berikut:

1. `database.sql` — tabel `users`, `students`, `candidates`, dan `votes`.
2. `config/database.php` — koneksi PHP ke MySQL.
3. `login.php` — struktur formulir serta pemeriksaan akun.
4. `student/dashboard.php` — pengambilan dan penampilan kartu kandidat.
5. `student/vote.php` — validasi dan penyimpanan suara.
6. `api/results.php` — perhitungan jumlah suara.
7. `assets/js/app.js` — permintaan `fetch()` dan pembaruan tampilan.
8. `admin/candidates.php` dan `admin/students.php` — pengelolaan data.
9. `assets/css/style.css` — desain utama dan media query responsif.

Gunakan pembesaran editor agar teks terbaca. Beri keterangan gambar seperti “Gambar 4.x Potongan kode proses penyimpanan suara pada file `student/vote.php`”. Nomor gambar menyesuaikan urutan dan aturan pada laporanmu.

## Catatan sebelum digunakan sungguhan

Versi ini untuk proyek pembelajaran dan demonstrasi. Sebelum pemilihan resmi, hapus akun demo dan kredensial yang dicetak di halaman login, buat akun unik, gunakan HTTPS, lakukan backup, batasi akses admin, uji beban, dan tinjau keamanan upload foto serta konfigurasi server. Jangan menganggap aplikasi telah siap untuk pemilihan resmi hanya karena berjalan pada komputer lokal.
