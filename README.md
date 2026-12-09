# Niskala

**Niskala** adalah platform pemantauan bencana real-time dan penggalangan donasi kemanusiaan berbasis **Laravel 13**, **Tailwind CSS**, **Mapbox GL JS (3D Globe)**, dan **Midtrans Snap**.

---

## Fitur Utama

- **Pantauan Bencana 7 Hari Terakhir (`/bencana`)**
  - Agregasi otomatis data bencana nasional dari **PetaBencana.id** (GeoJSON) dan internasional dari **GDACS** (GeoRSS XML) melalui command `php artisan disaster:fetch`.
  - Visualisasi **Mapbox 3D Globe** interaktif, filter dinamis via RESTful API (`Semua`, `Nasional`, `Internasional`), serta modal detail kejadian bencana.
- **Campaign Donasi & Guest Checkout (`/campaign`, `/donate`)**
  - Donasi cepat tanpa perlu login menggunakan **Midtrans Snap** dan verifikasi otomatis melalui webhook (`/midtrans/webhook`).
  - Pembuatan nomor kuitansi unik berformat `DDMMYY-XXXX` (**NanoID**) beserta halaman bukti donasi publik (`/donasi/bukti/{receipt_token}`) dan pengiriman email konfirmasi/kuitansi.
- **Panel Administrator (`/admin`)**
  - Dashboard analitik pemasukan & statistik donasi.
  - Manajemen campaign (CRUD, ubah status), manajemen data bencana & sinkronisasi API, verifikasi manual donasi (`Tandai Paid`), serta ekspor laporan ke Excel.
- **RESTful API dengan Laravel Sanctum (`/api`)**
  - Autentikasi token admin menggunakan `Laravel\Sanctum\HasApiTokens` serta endpoint publik dan terproteksi.

---

## Daftar Endpoint RESTful API

### Autentikasi Admin (Sanctum)

| Method | Endpoint | Middleware | Deskripsi |
| --- | --- | --- | --- |
| `POST` | `/api/login` | — | Login admin (`email`, `password`) dan mengembalikan Bearer token (`200` / `401`) |
| `POST` | `/api/logout` | `auth:sanctum` | Menghapus token akses aktif saat ini |
| `GET` | `/api/user` | `auth:sanctum` | Mengembalikan data admin yang sedang login |

### Endpoint Publik (Tanpa Token)

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| `GET` | `/api/campaigns` | Daftar campaign donasi publik |
| `GET` | `/api/campaigns/{id}` | Detail campaign berdasarkan ID (`200` / `404`) |
| `GET` | `/api/disasters` | Data bencana 7 hari terakhir (opsional `?source=petabencana` atau `?source=gdacs`) |

### Endpoint Admin Terproteksi (`auth:sanctum` + `admin`)

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| `POST` | `/api/campaigns` | Membuat campaign baru (`201` / `422`) |
| `PUT` | `/api/campaigns/{id}` | Memperbarui data campaign (`200` / `404` / `422`) |
| `DELETE` | `/api/campaigns/{id}` | Menghapus campaign (`200` / `404`) |
| `GET` | `/api/admin/donations` | Daftar transaksi donasi terbaru dalam format JSON |

---

## Cara Instalasi Lokal / Server

### Prasyarat
- PHP `^8.3` & Composer
- Node.js & NPM
- Database (PostgreSQL / MySQL / SQLite)

### Langkah Instalasi

1. **Clone repository & masuk ke direktori proyek**
   ```bash
   git clone <repository-url> niskala
   cd niskala
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_*`), **Mapbox** (`MAPBOX_ACCESS_TOKEN`), **Midtrans** (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`), dan **SMTP Mail** (`MAIL_*`) di dalam file `.env`.

4. **Jalankan migrasi & seeder**
   ```bash
   php artisan migrate --seed
   ```

5. **Sinkronisasi data bencana awal**
   ```bash
   php artisan disaster:fetch
   ```

6. **Jalankan server lokal & queue worker**
   ```bash
   php artisan serve
   php artisan queue:work
   ```

### Menjalankan Pengujian Otomatis

```bash
php artisan test
```

> Suite pengujian menggunakan `sqlite` `:memory:` sesuai konfigurasi `phpunit.xml` sehingga tidak memengaruhi database utama.
