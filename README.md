# NusaStay — Hotel Booking System

Aplikasi booking hotel berbasis **Laravel 11** + **Livewire 3** untuk pasar Indonesia. Mencakup pencarian hotel, ketersediaan kamar real-time, checkout dengan hold 60 menit, pembayaran transfer/e-wallet/cash, invoice PDF, notifikasi WhatsApp, dan panel admin lengkap.

---

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Persyaratan](#persyaratan)
- [Instalasi](#instalasi)
- [Konfigurasi Tambahan](#konfigurasi-tambahan)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Kredensial Seeder](#kredensial-seeder)
- [Perintah Artisan](#perintah-artisan)
- [Struktur Direktori Penting](#struktur-direktori-penting)
- [Pengujian](#pengujian)
- [Keamanan](#keamanan)

---

## Fitur

### Sisi Customer

- **Pencarian hotel** berdasarkan kota, tanggal check-in/check-out, dan jumlah tamu.
- **Filter & urutkan** hotel berdasarkan harga, rating bintang, dan fasilitas.
- **Autocomplete kota** dengan pencarian langsung.
- **Detail hotel** dengan galeri gambar, fasilitas, dan daftar kamar.
- **Ketersediaan kamar real-time** — hanya kamar yang benar-benar kosong pada rentang tanggal yang tampil.
- **Kalender ketersediaan bulanan** di halaman hotel — klik tanggal langsung mengisi check-in/check-out, harga & kalender ikut diperbarui.
- **Checkout 3 langkah** dengan ringkasan harga transparan.
- **Hold kamar 60 menit** — booking kedaluwarsa otomatis jika belum dibayar.
- **Metode pembayaran:**
  - Transfer bank + upload bukti (JPG/PNG/PDF, maks. 2 MB).
  - E-wallet (simulasi).
  - Cash di front desk (dicatat admin).
- **Upload bukti pembayaran aman** — validasi MIME, magic bytes, dimensi gambar, scan EXIF, dan scan PDF berbahaya.
- **Invoice PDF** yang bisa diunduh setelah pembayaran diverifikasi.
- **Riwayat transaksi** — invoice/bukti transaksi tersimpan otomatis saat booking dibayar (nomor invoice, nominal, metode, tanggal bayar, file PDF), bisa diunduh ulang kapan saja.
- **Pembatalan booking** oleh customer.
- **Review & rating** setelah masa inap selesai (`completed`).
- **Notifikasi WhatsApp** otomatis (via Fonnte) untuk status booking.
- **Riwayat pesanan** dan halaman profil.
- **Timeline status booking** — visual alur `dibuat → pembayaran → inap → selesai` di halaman pesanan.
- **Badge pesanan aktif** di navigasi (jumlah booking `pending`/`draft`).
- **Form kontak** dengan proteksi anti-spam (honeypot + rate limit).
- **Halaman error kustom** untuk 403, 404, dan 500.
- **Show/hide password** pada login & register.

### Sisi Admin

- **Dashboard statistik**: total hotel, kamar, booking, pendapatan.
- **Grafik pendapatan** (Chart.js):
  - Bar chart: rentang 3/6/9/12 bulan.
  - Line chart: pendapatan harian per bulan.
  - Filter tahun dan bulan.
  - Export Excel (`.xlsx`) siap dibuka rapi: header berformat, number format ribuan, header dibekukan, baris total, dan judul periode.
- **CRUD hotel**, tipe kamar, kamar, fasilitas, dan galeri gambar.
- **Kelola booking**: ubah status (`pending` → `paid` → `completed` / `cancelled`), quick booking.
- **Verifikasi pembayaran**: approve/reject dengan alasan, preview bukti transfer.
- **Moderasi review**: sembunyikan/tampilkan review yang tampil di halaman hotel.
- **Log notifikasi WhatsApp**: riwayat pesan terkirim/gagal dengan filter status.
- **Kelola user** (customer & admin).
- **Kirim ulang notifikasi WhatsApp** manual.
- **Badge pending** di sidebar admin (booking, pembayaran, review).
- **Soft delete / arsip** data (`archived`) tanpa menghapus permanen, via global scope.

### Teknis

- Tabel berprefix `tbl_` (mis. `tbl_hotels`, `tbl_bookings`).
- Role-based access (`admin` / `customer`).
- Locale Indonesia (`id`) — nama bulan & tanggal memakai `translatedFormat`.
- Toast notification terpusat untuk feedback aksi.
- Layout mobile-first dengan navigasi overlay.
- Antarmuka berbahasa Indonesia dan responsif (mobile & desktop).
- Scheduler otomatis: expire booking, complete booking, reminder check-in.

---

## Teknologi

| Komponen | Versi / Paket |
|----------|----------------|
| Framework | Laravel 11 |
| Frontend interaktif | Livewire 3 + Volt |
| Autentikasi | Laravel Breeze (Livewire) |
| Styling | Tailwind CSS 3 |
| Build tool | Vite 5 |
| PDF | barryvdh/laravel-dompdf |
| Gambar | intervention/image 4 |
| Grafik | Chart.js 4 |
| Export Excel | OOXML `.xlsx` via `ZipArchive` (tanpa dependency tambahan) |
| WhatsApp | Fonnte API |
| Database | MySQL 8 |

---

## Persyaratan

- **PHP** >= 8.2 (disarankan 8.3+; proyek diuji di PHP 8.5)
  - Ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` atau `imagick`, `zip`, `curl`
- **Composer** 2.x
- **Node.js** >= 18 dan **npm**
- **MySQL** 8.x
- Web server lokal: **Laragon** (Windows), Valet, atau `php artisan serve`

---

## Instalasi

### 1. Clone repositori

```bash
git clone https://github.com/Adam-Jor/Hotel-Booking-System.git
cd Hotel-Booking-System
```

### 2. Install dependency PHP

```bash
composer install
```

### 3. Salin file environment

```bash
copy .env.example .env    # Windows
# atau
cp .env.example .env      # Linux/macOS
```

### 4. Generate application key

```bash
php artisan key:generate
```

### 5. Buat database MySQL

Lewat Laragon/phpMyAdmin/CLI:

```sql
CREATE DATABASE db_booking_hotel
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Sesuaikan `.env`:

```env
APP_NAME=NusaStay
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_booking_hotel
DB_USERNAME=root
DB_PASSWORD=
```

> Untuk Laragon, biasanya `DB_USERNAME=root` dan `DB_PASSWORD=` (kosong).

### 6. Migrasi & seed data contoh

```bash
php artisan migrate --seed
```

Perintah ini membuat semua tabel `tbl_*` sekaligus mengisi data demo (hotel, kamar, booking, user).

### 7. Buat symbolic link storage

Diperlukan agar bukti pembayaran dan file upload bisa diakses publik:

```bash
php artisan storage:link
```

### 8. Install & build asset frontend

```bash
npm install
npm run build
```

Untuk mode development (hot reload):

```bash
npm run dev
```

### 9. Jalankan server

```bash
php artisan serve
```

Buka **http://localhost:8000**.

> Jika memakai Laragon, arahkan document root ke folder `public/` atau akses lewat virtual host Laragon.

---

## Konfigurasi Tambahan

### WhatsApp (Fonnte) — opsional

Tanpa token, pesan WhatsApp hanya dicatat ke log (tidak dikirim). Untuk mengaktifkan pengiriman nyata:

1. Daftar di [fonnte.com](https://fonnte.com), hubungkan device.
2. Ambil token dari dashboard Fonnte.
3. Tambahkan ke `.env`:

```env
FONNTE_TOKEN=xxxxxxxxxxxxxxxxxxxx
```

4. Pastikan device WhatsApp berstatus **connected** di dashboard Fonnte.

### Email form kontak

Form kontak mengirim ke `MAIL_FROM_ADDRESS`. Default `.env.example` memakai `MAIL_MAILER=log`, jadi pesan tercatat di `storage/logs/laravel.log`. Untuk pengiriman nyata, set SMTP:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-reply@nusastay.id"
```

### Konfigurasi booking

Bisa diatur lewat `.env` (opsional):

```env
BOOKING_HOLD_MINUTES=60   # durasi hold kamar (menit)
BOOKING_MAX_NIGHTS=30     # maksimal malam per booking
BOOKING_TAX_PERCENT=0     # persentase pajak
```

### Queue

Default `.env.example` memakai `QUEUE_CONNECTION=database`. Untuk pengiriman WhatsApp via queue:

```bash
php artisan queue:work
```

Atau set `QUEUE_CONNECTION=sync` untuk eksekusi langsung (cocok untuk demo lokal).

### Scheduler

Perintah otomatis (expire booking, complete booking, reminder check-in) sudah terjadwal di `routes/console.php`:

| Perintah | Jadwal |
|----------|--------|
| `bookings:expire` | Setiap 5 menit |
| `bookings:complete` | Setiap hari 01:00 |
| `bookings:remind` | Setiap hari 09:00 |

Jalankan scheduler saat development:

```bash
php artisan schedule:work
```

Di production, tambahkan cron:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Kredensial Seeder

Semua akun hasil seeder memakai password: **`password`**

| Role | Nama | Username | Email | Password |
|------|------|----------|-------|----------|
| **Admin** | Admin Hotel | `admin` | `admin@hotel.test` | `password` |
| **Customer** | Rina Wijaya | `rina` | `customer@hotel.test` | `password` |
| **Customer** | Guest 1 | `guest1` | `guest1@hotel.test` | `password` |
| **Customer** | Guest 2 | `guest2` | `guest2@hotel.test` | `password` |
| **Customer** | Guest 3 | `guest3` | `guest3@hotel.test` | `password` |
| **Customer** | Guest 4 | `guest4` | `guest4@hotel.test` | `password` |
| **Customer** | Guest 5 | `guest5` | `guest5@hotel.test` | `password` |
| **Customer** | Guest 6 | `guest6` | `guest6@hotel.test` | `password` |

**Login admin:** buka `/login` → masuk dengan `admin@hotel.test` / `password` → otomatis diarahkan ke `/admin/dashboard`.

**Login customer:** buka `/login` → masuk dengan `customer@hotel.test` / `password` → diarahkan ke halaman utama.

> Data seed mencakup 12 hotel di berbagai kota (Bali, Jakarta, Bandung, Yogyakarta, Surabaya, Medan, Lombok, Labuan Bajo), 4 tipe kamar, 8 fasilitas, booking contoh dengan status `paid`/`completed`/`cancelled`/`pending`, dan review.

### Reset data demo

Untuk mengulang dari awal (hapus semua data + seed ulang):

```bash
php artisan migrate:fresh --seed
php artisan storage:link
```

---

## Perintah Artisan

| Perintah | Fungsi |
|----------|--------|
| `php artisan migrate --seed` | Migrasi tabel + isi data demo |
| `php artisan migrate:fresh --seed` | Reset total database + seed ulang |
| `php artisan storage:link` | Symlink `public/storage` → `storage/app/public` |
| `php artisan bookings:expire` | Batalkan booking `pending` yang kedaluwarsa |
| `php artisan bookings:complete` | Tandai booking `paid` yang sudah lewat check-out jadi `completed` |
| `php artisan bookings:remind` | Kirim pengingat WhatsApp H-1 check-in |
| `php artisan schedule:work` | Jalankan scheduler (development) |
| `php artisan queue:work` | Jalankan queue worker |
| `php artisan test` | Jalankan test suite |
| `npm run dev` | Vite dev server (hot reload) |
| `npm run build` | Build asset production |

---

## Struktur Direktori Penting

```
app/
├── Http/Controllers/
│   ├── Admin/               # Dashboard, hotel, kamar, booking, pembayaran, review, user
│   └── Front/               # Home, daftar hotel, checkout, my booking
├── Http/Middleware/         # Role, SecurityHeaders
├── Livewire/
│   ├── Admin/               # Tabel admin interaktif (hotel, kamar, review, whatsapp log)
│   ├── Front/               # Search, availability, checkout wizard, my booking, kontak
│   ├── Concerns/            # AuthorizesAdmin (guard role tiap request)
│   └── Forms/               # Form login
├── Mail/                    # ContactMessageMail
├── Models/                  # Hotel, Room, RoomType, Booking, Payment, Review, User
├── Services/
│   ├── AvailabilityService  # Cek ketersediaan kamar
│   ├── BookingService       # Transisi status booking
│   ├── PaymentService       # Approve/reject, e-wallet, cash
│   ├── ProofUploadService   # Validasi & simpan bukti pembayaran
│   ├── ImageService         # Kompresi & simpan gambar
│   └── WhatsappService      # Kirim pesan Fonnte
├── Jobs/                    # SendWhatsappNotification
└── Console/Commands/        # Expire, complete, reminder

database/
├── migrations/              # Skema tabel tbl_*
└── seeders/DatabaseSeeder.php

resources/views/
├── layouts/                 # front, guest, admin, app
├── front/                   # home, contact
├── livewire/                # komponen Livewire
└── components/              # icon, city-autocomplete, dll.
```

---

## Pengujian

```bash
php artisan test
```

Test berjalan di SQLite in-memory, jadi tidak mengganggu database MySQL lokal.

Suite mencakup fitur audit (timeline booking, moderasi review, kalender ketersediaan, form kontak), keamanan (XSS escaping, guard komponen admin, kepemilikan payment, rate limit, security headers), dan validitas export Excel.

---

## Keamanan

- **Upload bukti pembayaran** divalidasi berlapis:
  - Batas ukuran 2 MB.
  - Whitelist MIME: `image/jpeg`, `image/png`, `application/pdf`.
  - Verifikasi magic bytes (anti spoofing ekstensi).
  - Validasi dimensi gambar (anti decompression bomb) dan scan EXIF.
  - Scan PDF untuk `/JavaScript`, `/EmbeddedFile`, `/Launch`, dll., maksimal 50 halaman.
- File disimpan di `storage/app/public/` (di luar document root) dengan permission `0640`.
- **Guard komponen admin** — setiap komponen Livewire admin mengecek ulang role di `mount` dan `hydrate` (`AuthorizesAdmin`), sehingga snapshot customer tidak bisa memicu aksi admin meski middleware route sudah dilewati.
- **Checkout anti-tampering** — properti `room`/`booking`/`payment` dikunci (`#[Locked]`), jumlah tamu/tanggal/telepon divalidasi ulang saat membayar, dan payment diverifikasi milik user yang login (selain itu `403`).
- **Anti header injection** pada form kontak (menolak CRLF di nama/subjek) + rate limit 3 pesan/menit per IP.
- **Whitelist kolom sort** pada tabel admin — mencegah injeksi `orderBy`.
- **Security headers** global: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`.
- **XSS** — output di-escape otomatis oleh Blade; input pengguna tidak dirender mentah (`{!! !!}` tidak dipakai di view user).
- CSRF protection, password hashing (bcrypt via cast `hashed`), dan role middleware untuk area admin.
- Session regeneration setelah login.

> **Peringatan:** Jangan commit file `.env` atau token Fonnte ke repositori. Ganti kredensial seeder sebelum deploy ke production.

---

## Lisensi

Proyek ini dibuat untuk keperluan pembelajaran/demo. Silakan sesuaikan lisensi sesuai kebutuhan.
