# SIMANTIN-JTI

**Sistem Pemesanan & Ambil Menu Makanan Kantin JTI Polinema**

SIMANTIN-JTI adalah aplikasi web *pre-order* makanan berbasis PHP native dan PostgreSQL untuk Kantin Jurusan Teknik Informatika (JTI) Politeknik Negeri Malang. Aplikasi ini dirancang untuk mengurangi antrean fisik pada jam istirahat, memberi informasi ketersediaan menu dan jam layanan secara langsung, serta menggantikan pencatatan penjualan manual.

---

## Fitur Utama

### Pelanggan
- **Autentikasi & Akun**: pendaftaran, login, ubah profil, ganti password, serta pemulihan password menggunakan pertanyaan verifikasi (`auth/`, `pelanggan/profil.php`, `pelanggan/ganti-password.php`).
- **Katalog Menu & Pencarian**: menampilkan seluruh menu kantin dengan pencarian sisi klien; menu yang tidak tersedia tetap tampil di urutan bawah dalam keadaan redup dengan tombol tambah nonaktif (`index.php`).
- **Keranjang & Checkout Atomik**: keranjang berbasis session, catatan per item, batas maksimal 20 porsi per menu, pilihan jam ambil `10.00–14.00` (interval 30 menit, jeda minimal 15 menit dari waktu pesan), serta pembuatan pesanan atomik dengan transaksi PDO dan kode pesanan unik (`pelanggan/keranjang.php`, `includes/keranjang.php`).
- **Status & Riwayat Pesanan**: pembaruan status otomatis melalui polling AJAX setiap 3 detik (`pelanggan/pesanan-status.php`), riwayat transaksi lengkap (`pelanggan/riwayat.php`), pembatalan pesanan atau per item selama status masih `menunggu` (`pelanggan/pesanan-batal.php`), serta pembatalan otomatis bila melewati jam ambil + toleransi 30 menit.

### Admin / Pengelola Kantin
- **Login Admin Terpisah**: autentikasi khusus peran `admin` di `/admin/login.php` dengan verifikasi username/email, nomor HP, dan password ter-hash.
- **Dasbor Pesanan Masuk**: mengelompokkan pesanan berdasarkan status (`menunggu`, `diterima`, dan `selesai` dalam 24 jam terakhir), pencarian pesanan, aksi **Konfirmasi**, **Tolak**, dan **Sudah Bayar**, serta pembaruan otomatis tiap 5 detik (`admin/pesanan.php`).
- **Kelola Menu**: tambah menu, edit menu, hapus menu (menu yang sudah pernah dipesan dilindungi agar riwayat tetap utuh), unggah gambar (`JPG`, `PNG`, `WebP`, maks. 2 MB), serta saklar ketersediaan berbasis AJAX (`admin/menu.php`, `admin/menu-tambah.php`, `admin/menu-edit.php`).
- **Riwayat & Laporan PDF**: rekap porsi terjual, porsi batal, dan subtotal pendapatan per tanggal, jam ambil, dan menu dengan filter periode harian, mingguan, dan bulanan, serta cetak laporan PDF (`admin/riwayat.php`, `admin/laporan-pdf.php`).

---

## Teknologi

- **Backend**: PHP 8.2+ (native) dengan ekstensi `pdo` dan `pdo_pgsql` (`composer.json`)
- **Basis Data**: PostgreSQL (4 tabel utama, *foreign key*, *check/unique constraint*, dan 2 trigger di `Database/table simantin.sql`)
- **Frontend**: HTML5, CSS3 (`assets/css/style.css`), JavaScript ES6 murni (`assets/js/`)

---

## Struktur Direktori

```text
kantin-jti/
├── admin/                  # Halaman & proses admin (login, pesanan, menu, riwayat, laporan PDF)
├── assets/
│   ├── css/style.css       # Stylesheet utama aplikasi
│   ├── images/             # Foto menu paket
│   └── js/                 # Skrip pencarian, toggle password, polling status, & kelola menu
├── auth/                   # Pendaftaran, login, logout, dan lupa password
├── config/
│   └── koneksi.php         # Koneksi PDO PostgreSQL via environment variables
├── Database/
│   └── table simantin.sql  # Skema tabel, data awal menu, constraint, dan trigger PostgreSQL
├── includes/               # Fungsi umum, logika keranjang/checkout, header, footer, nav admin
├── pelanggan/              # Keranjang, status & pembatalan pesanan, riwayat, profil, ganti password
├── .env.example            # Template variabel lingkungan koneksi database
├── composer.json           # Deklarasi runtime PHP & ekstensi PDO PostgreSQL
└── index.php               # Halaman utama katalog menu
```

---

## Cara Menjalankan secara Lokal

1. **Prasyarat**
   - PHP `>= 8.2` dengan ekstensi `pdo_pgsql` aktif (misalnya melalui Laragon).
   - PostgreSQL aktif secara lokal atau menggunakan instans PostgreSQL jarak jauh.

2. **Clone Repositori**
   ```bash
   git clone https://github.com/SakamaRey/kantin-jti.git
   cd kantin-jti
   ```

3. **Siapkan Basis Data**
   - Buat basis data PostgreSQL (misalnya `kantin_jti`), lalu jalankan seluruh isi berkas `Database/table simantin.sql`.
   - Jika menambahkan akun `admin` secara manual ke tabel `users`, pastikan kolom `password` dan `security_answer` disimpan dalam bentuk hash bcrypt (`password_hash()`), serta kolom `no_hp` hanya berisi angka.

4. **Konfigurasi Koneksi Database**
   Salin `.env.example` menjadi `.env` (file `.env` otomatis diabaikan oleh `.gitignore` dan dibaca otomatis oleh `config/koneksi.php`), atau atur variabel lingkungan berikut di server/hosting Anda:
   - `DB_HOST`
   - `DB_PORT` (default `5432`)
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - `DB_SSLMODE` (default `prefer`)

5. **Jalankan Aplikasi**
   - Melalui **Laragon** / Apache di folder `www`, atau dengan PHP built-in server:
     ```bash
     php -S localhost:8000
     ```
   - Akses halaman pelanggan di `http://localhost:8000/` dan login admin di `http://localhost:8000/admin/login.php`.

---

## Panduan Deploy (EthioDeploy + Supabase)

- **Alamat Aplikasi Live**: https://kantin-jti.ethiodeploy.app

1. **Inisialisasi Basis Data di Supabase**
   - Buat proyek PostgreSQL baru di dasbor **Supabase**.
   - Jalankan seluruh skrip DDL/DML pada `Database/table simantin.sql` melalui menu **SQL Editor**.
   - Ambil parameter koneksi PostgreSQL dari menu **Project Settings → Database** (*Connection Pooler* / *Direct Connection* dengan SSL).
2. **Deploy Aplikasi di EthioDeploy**
   - Hubungkan repositori GitHub (`main`) ke proyek **EthioDeploy** (`composer.json` otomatis menyiapkan runtime PHP `^8.2` dan ekstensi `pdo_pgsql`).
   - Masukkan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, dan `DB_SSLMODE` (lihat `.env.example`) pada menu **Environment Variables** di dasbor EthioDeploy.
   - Setiap *push* baru ke cabang `main` akan memicu *auto-deploy* ke domain produksi.

---

## Akun Uji

Demi keamanan, kata sandi akun produksi tidak dicantumkan di repositori publik. Untuk menguji kedua peran aplikasi:

| Peran | Halaman Masuk | Cara Pengujian |
| :--- | :--- | :--- |
| **Pelanggan (Mahasiswa)** | `/auth/login.php` | Buat akun baru langsung melalui tombol **Sign Up** (`/auth/daftar.php`), lalu masuk dengan username/email dan kata sandi yang baru dibuat. |
| **Admin (Pengelola Kantin)** | `/admin/login.php` | Pada server live, gunakan akun uji `admin` (`admin@kantin.jti`); kata sandi uji diberikan terpisah kepada dosen penguji. Untuk pengujian lokal, masukkan akun dengan `role = 'admin'` ke tabel `users` (gunakan `password_hash()` untuk kolom `password` dan `security_answer`, serta `no_hp` berisi angka saja). |

---

## Tim Pengembang

Proyek PBL Semester 3 · Kelas TI-2H · D4 Teknik Informatika · Politeknik Negeri Malang

- Andreas Immanuel Wicaksono
- Maulana Al Jabbar Z
- Nahzul Balaghoh
- Resya Fajar Putra Pratama
- Saumi Yahya Suryadi
