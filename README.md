# QURMA 2027 – Backend API

Backend API untuk aplikasi Tabungan Qurban QURMA 2027 milik Yayasan Jalan Langit Foundation. Sistem ini dikembangkan menggunakan Laravel sebagai backend API dan Filament sebagai panel administrasi.

Backend bertugas mengelola data peserta, autentikasi, program tabungan, pembayaran, setoran, transaksi, serta proses persiapan dan pelaporan qurban.

## 1. Teknologi yang Digunakan

- **Framework:** Laravel 13
- **Bahasa Pemrograman:** PHP 8.3
- **Admin Panel:** Filament
- **Database:** MySQL
- **Authentication:** Laravel Sanctum
- **API Testing:** Postman
- **Frontend:** Aplikasi web QURMA

## 2. Fitur Backend

Beberapa fitur utama yang dikembangkan pada backend QURMA meliputi:

1. **Autentikasi Peserta**
   - Registrasi akun peserta.
   - Login dan logout.
   - Menampilkan informasi akun peserta.
   - Mengubah profil dan password.
   - Pengelolaan status akun peserta.

2. **Pengelolaan Program Tabungan**
   - Menampilkan informasi paket tabungan.
   - Mengatur harga dan ketentuan program.
   - Membuat tabungan peserta.
   - Menampilkan informasi tabungan aktif.

3. **Pengelolaan Pembayaran**
   - Pengiriman bukti pembayaran awal.
   - Pemilihan metode pembayaran.
   - Penyimpanan pengajuan pembayaran.
   - Proses verifikasi pembayaran melalui panel admin.
   - Pencatatan setoran setelah pembayaran diverifikasi.

4. **Pengelolaan Tabungan dan Transaksi**
   - Menampilkan jadwal dan riwayat setoran.
   - Menampilkan data transaksi peserta.
   - Menghitung perkembangan tabungan.
   - Menampilkan informasi dashboard peserta.

5. **Persiapan dan Pelaporan Qurban**
   - Menampilkan progres persiapan qurban.
   - Mengelola informasi pemenuhan hewan qurban.
   - Menampilkan laporan shohibul setelah dipublikasikan admin.

6. **Panel Administrasi**
   - Pengelolaan data melalui Filament.
   - Pengaturan program tabungan.
   - Pengelolaan peserta dan pembayaran.
   - Pengelolaan informasi persiapan dan laporan qurban.

## 3. Struktur Aplikasi

Struktur direktori utama backend:

```text
tabungan-qurban-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   └── Middleware/
│   ├── Models/
│   ├── Services/
│   └── Filament/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
├── routes/
│   └── api.php
├── storage/
├── tests/
├── .env.example
├── artisan
├── composer.json
└── README.md
```

## 4. Persyaratan Sistem

Sebelum menjalankan proyek, pastikan perangkat telah memiliki:

- PHP 8.3 atau versi yang kompatibel.
- Composer.
- MySQL atau database yang kompatibel.
- Web server lokal seperti Laragon.
- Git untuk mengambil repositori proyek.

## 5. Cara Menjalankan Proyek Secara Lokal

**Langkah 1. Clone Repository**

```bash
git clone https://github.com/Jalan-Langit-Foundation/qurma-backend.git
```

Masuk ke direktori proyek:

```bash
cd qurma-backend
```

**Langkah 2. Install Dependency**

```bash
composer install
```

**Langkah 3. Konfigurasi Environment**

Salin file `.env.example` menjadi `.env`.

```bash
cp .env.example .env
```

Sesuaikan konfigurasi database pada file `.env`, terutama:

- DB_DATABASE
- DB_USERNAME
- DB_PASSWORD

Sesuaikan juga konfigurasi aplikasi, URL frontend, dan pengaturan lain sesuai lingkungan yang digunakan.

**Langkah 4. Generate Application Key**

```bash
php artisan key:generate
```

**Langkah 5. Migrasi dan Seeder Database**

```bash
php artisan migrate --seed
```

**Langkah 6. Membuat Storage Link**

```bash
php artisan storage:link
```

**Langkah 7. Menjalankan Server**

```bash
php artisan serve
```

Secara default, aplikasi dapat diakses melalui:

```text
http://127.0.0.1:8000
```

Base URL API:

```text
http://127.0.0.1:8000/api
```

## 6. Panel Administrasi

Backend QURMA menggunakan Filament sebagai panel administrasi.

Panel admin dapat diakses melalui:

```text
http://127.0.0.1:8000/admin
```

Akses panel administrasi diberikan kepada akun yang memiliki hak akses administrator.

Panel ini digunakan untuk membantu pengelolaan program, peserta, pembayaran, dan informasi pelaksanaan qurban.

## 7. Pengujian API

Pengujian endpoint dilakukan menggunakan Postman dengan koleksi bernama **Qurma API (Sisi Penabung)**.

Sebelum melakukan pengujian endpoint yang membutuhkan autentikasi, pengguna perlu melakukan registrasi atau login untuk memperoleh token.

Token digunakan pada header:

```http
Authorization: Bearer <token>
Accept: application/json
```

Daftar endpoint dan contoh request tersedia pada Postman Collection serta dokumen API Contract QURMA.

## 8. Dokumentasi Pendukung

Dokumentasi yang digunakan dalam pengembangan backend QURMA meliputi:

1. API Contract QURMA sebagai pedoman komunikasi data antara backend dan frontend.
2. Postman Collection sebagai media pengujian endpoint API.
3. README.md sebagai panduan instalasi, konfigurasi, dan penggunaan proyek.

---

**QURMA 2027 Backend API**  
Yayasan Jalan Langit Foundation  
Divisi Funding – Web Developer
