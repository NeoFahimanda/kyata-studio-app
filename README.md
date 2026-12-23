# Kyata Art Studio — Custom Merch

Aplikasi manajemen order dan inventori merchandise berbasis Laravel 12. Struktur
MVC, autentikasi, CRUD master, API Resource, dashboard in-process, seeder,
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

| Role          | Email                  |
| ------------- | ---------------------- |
| Admin / owner | `admin@kyata.studio`   |
| Petugas       | `petugas@kyata.studio` |

Admin mengelola produk, kategori, dashboard, dan laporan. Petugas mengelola
pelanggan serta order, dapat melihat katalog produk untuk membuat order, tetapi
tidak dapat mengubah produk atau menghapus order.

## Menjalankan aplikasi

Dashboard dan laporan mengambil data langsung dari aplikasi Laravel. Jalankan
satu proses server:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`. File desain order disimpan pada disk `public`;
buat symlink storage setelah instalasi atau saat menyiapkan deployment:

```powershell
php artisan storage:link
```

## Fitur transaksi

- Pembuatan order berjalan dalam `DB::transaction`, mengunci baris produk,
  memvalidasi ketersediaan stok, mengurangi stok, menyimpan `harga_deal` saat
  transaksi, dan menghitung `total_harga`.
- Transisi produksi: `menunggu_dp` → `diproses` → `siap_diambil` → `dikirim` → `selesai`;
  dari `menunggu_dp`, order juga dapat dibatalkan. Status `selesai` hanya dapat
  dipilih saat `payment_status === 'lunas'` dan mengisi `tanggal_selesai`.
- Order hanya dapat dibatalkan ketika `menunggu_dp`; pembatalan mengembalikan
  stok item secara atomik.
- Kategori produk hanya dapat dikelola admin. Pelanggan mempunyai tier
  `reguler`/`komunitas`.
- Bahan baku dan mutasi stok hanya dapat dikelola admin. Penyesuaian stok
  mencatat stok akhir hasil hitung fisik dan selisihnya pada riwayat mutasi.
- File desain order tersimpan di `storage/app/public/designs/{order_id}`.
  File yang didukung maksimal 20 MB; penggantian menghapus file sebelumnya.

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

Di Web, `orders.create` dapat memilih PIC melalui dropdown `user_id`, dan
`orders.pic` dapat mengganti PIC order. API tidak menerima `user_id`;
`POST /api/orders` otomatis menetapkan akun yang sedang login sebagai PIC.

API mengembalikan HTTP 422 beserta nama produk jika stok tidak mencukupi.
Rincian payload dan respons tersedia di [API.md](./API.md).

## Deploy STB

Atur `.env` production:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://fahimanda.my.id
SESSION_DOMAIN=fahimanda.my.id
```

Jalankan setelah kode tersedia di STB:

```sh
php artisan migrate --force
php artisan storage:link
php artisan optimize:clear
```

## Web Push

Web Push membutuhkan HTTPS (localhost diperbolehkan) dan izin notifikasi dari
browser. Package `laravel-notification-channels/webpush` dan tabel subscription
sudah disiapkan. Config menerima `WEBPUSH_VAPID_PUBLIC_KEY`,
`WEBPUSH_VAPID_PRIVATE_KEY`, dan `WEBPUSH_VAPID_SUBJECT`; subject default:
`mailto:admin@fahimanda.my.id`.

```sh
php artisan webpush:vapid
php artisan migrate --force
```

Perintah package `webpush:vapid` mengisi nama variabel `VAPID_*` lama, yang
tetap didukung sebagai fallback. Public key dipakai halaman Profil untuk
mendaftarkan browser. Simpan private key hanya di `.env` server.

Profil menyediakan tombol **Aktifkan Notif HP** dan **Tes Notif**. Push order
baru dikirim ke admin dan PIC; perubahan status dikirim saat order siap diambil,
dikirim, atau selesai. Konfirmasi pembayaran lunas juga mengirim push. Perintah
`push:daily-digest` merangkum tagihan lewat jatuh tempo, invoice yang belum
dicetak, dan bahan menipis untuk admin serta petugas. Scheduler menjalankannya
setiap hari pukul 08:00 WIB, tanpa overlap.

Aktifkan Laravel Scheduler di STB dengan satu cron entry (sesuaikan direktori
aplikasi):

```cron
* * * * * cd /path/to/kyata-studio-app && php artisan schedule:run >> /dev/null 2>&1
```

Jalankan digest manual saat perlu:

```sh
php artisan push:daily-digest
```

## Pengujian

```powershell
php artisan test
```

Jangan gunakan `php artisan migrate:fresh --seed` pada database penting karena
perintah tersebut menghapus semua tabel dan data.
