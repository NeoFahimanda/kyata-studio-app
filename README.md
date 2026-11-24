# Kyata Art Studio — Custom Merch

Aplikasi manajemen order dan inventori merchandise berbasis Laravel 12. Struktur
MVC, autentikasi, CRUD master, API Resource, dashboard HTTP internal, seeder,
dan laporan mengikuti pola `app-perpustakaan`; domain transaksi mengelola
pelanggan, produk, jumlah pesanan, snapshot harga, stok, dan status produksi.

## Persyaratan dan instalasi

- PHP 8.2 atau lebih baru, Composer, serta ekstensi Laravel yang diperlukan
- SQLite (default) atau MySQL

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

`.env.example` menggunakan SQLite. Buat `database/database.sqlite` bila belum
ada, lalu jalankan:

```powershell
php artisan migrate --seed
```

Akun demo memakai password `password`:

| Role | Email |
|---|---|
| Admin / owner (Yuki / Neo) | `admin@kyata.studio` |
| Petugas (Aila) | `petugas@kyata.studio` |

## Menjalankan aplikasi

Dashboard dan laporan mengonsumsi API internal lewat HTTP. Jalankan dua server
Laravel pada terminal terpisah:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
php artisan serve --host=127.0.0.1 --port=8011
```

Buka `http://127.0.0.1:8000`. Port API dapat diubah melalui `INTERNAL_API_URL`
di `.env` (nilai default `http://127.0.0.1:8011`).

## Fitur transaksi

- Pembuatan order berjalan dalam `DB::transaction`, mengunci baris produk,
  memvalidasi ketersediaan stok, mengurangi stok, menyimpan `harga_deal` saat
  transaksi, dan menghitung `total_harga`.
- Transisi produksi: `menunggu_dp` → `diproses` → `siap_diambil` → `selesai`.
  Penyelesaian mengisi `tanggal_selesai`.
- Order hanya dapat dibatalkan ketika `menunggu_dp`; pembatalan mengembalikan
  stok item secara atomik.
- Kategori produk hanya dapat dikelola admin. Pelanggan mempunyai tier
  `reguler`/`komunitas`.

## REST API

Endpoint API memakai prefix `/api`:

- `GET /api/stats` — total produk, pelanggan, order aktif, omzet keseluruhan
  order non-batal, dan omzet bulan ini
- `GET /api/orders` dan `GET /api/orders/report` — laporan order terpaginasi
- `POST /api/orders` — membuat order, memvalidasi stok, dan mengurangi stok
- `PUT /api/orders/{id}/status` — transisi status dan restock saat pembatalan
- `GET /api/products`, `GET /api/products/{id}`, `POST /api/products`,
  `PUT /api/products/{id}`, `DELETE /api/products/{id}`
- `GET /api/customers` dan `GET /api/customers/{id}`

Contoh body order:

```json
{
  "customer_id": 1,
  "user_id": 2,
  "tanggal_order": "2026-11-24",
  "deadline_produksi": "2026-12-01",
  "items": [
    {
      "product_id": 1,
      "jumlah": 10,
      "catatan_desain": "File desain A"
    }
  ]
}
```

API mengembalikan HTTP 422 beserta nama produk jika stok tidak mencukupi.
Rincian payload dan respons tersedia di [API.md](./API.md).

## Pengujian

```powershell
php artisan test
```

Jangan gunakan `php artisan migrate:fresh --seed` pada database penting karena
perintah tersebut menghapus semua tabel dan data.
