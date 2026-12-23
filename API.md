# Dokumentasi API Kyata Studio

Semua endpoint memakai prefix `/api`. Endpoint berikut ditujukan untuk API
internal aplikasi dan demo melalui Postman.

Semua endpoint memerlukan sesi login aplikasi. Di Postman, ambil token CSRF
dari form `GET /login`, kirim `POST /login`, lalu pertahankan session cookie.
Untuk request yang mengubah data, sertakan token tersebut melalui field
`_token` atau header `X-CSRF-TOKEN`. Petugas dapat membuat order dan mengubah
statusnya; hanya admin yang dapat membaca statistik/laporan dan mengelola
produk.

## Statistik

`GET /api/stats`

```json
{
  "total_produk": 4,
  "total_pelanggan": 15,
  "order_aktif": 3,
  "total_omzet": 350000,
  "omzet_bulan_ini": 125000
}
```

`total_omzet` menjumlahkan order selain `dibatalkan`; `omzet_bulan_ini`
menambahkan filter tanggal order bulan berjalan.

## Order dan laporan

`GET /api/orders` (alias `GET /api/orders/report`) mengembalikan API Resource
terpaginasi berisi pelanggan, petugas, item, snapshot harga, total, dan status.
Endpoint laporan tersebut hanya dapat diakses admin.

`POST /api/orders` menerima:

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

Petugas order diambil otomatis dari akun yang sedang login; `user_id` tidak
perlu dikirim.

Pada alur Web, form `orders.create` dapat memilih PIC melalui `user_id`, dan
`PUT /orders/{id}/pic` mengubah PIC order yang sudah ada. Perilaku ini berbeda
dari API: `POST /api/orders` tidak menerima `user_id` dan selalu memakai akun
yang sedang login.

`harga_deal` disalin dari `products.harga_satuan`. Server menghitung `total_harga`
dan mengurangi `stok_bahan` dalam satu transaksi database. Jika stok kurang,
server mengembalikan `422 Unprocessable Entity` dan rollback seluruh perubahan.

`PUT /api/orders/{id}/status` menerima:

```json
{ "status": "diproses" }
```

Transisi yang diizinkan:

- `menunggu_dp` → `diproses` atau `dibatalkan`
- `diproses` → `siap_diambil`
- `siap_diambil` → `dikirim` atau `selesai`
- `dikirim` → `selesai`

Status `selesai` hanya diizinkan saat `payment_status === 'lunas'`; saat
berhasil, `tanggal_selesai` diisi tanggal hari ini. Pembatalan hanya
diperbolehkan dari `menunggu_dp` dan mengembalikan stok semua item. Transisi
tidak valid atau penyelesaian sebelum lunas menghasilkan 422.

## Produk

- `GET /api/products?nama_produk=pin&category_id=1`
- `GET /api/products/{id}`
- `POST /api/products`
- `PUT /api/products/{id}`
- `DELETE /api/products/{id}`

Payload produk menggunakan `kode_sku`, `nama_produk`, `varian`, `harga_satuan`,
`stok_bahan`, `category_id`, dan `foto_produk` (opsional). Produk yang sudah
dipakai pada order tidak dapat dihapus.

## Pelanggan

- `GET /api/customers`
- `GET /api/customers/{id}`

Resource pelanggan menyediakan `nama`, `instansi_komunitas`, `email`,
`nomor_telepon`, `alamat`, `tier`, dan `status`.

## Checklist deploy STB

Atur `.env` production sebelum deploy:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://fahimanda.my.id
SESSION_DOMAIN=fahimanda.my.id
```

Setelah kode dan konfigurasi tersedia di STB, jalankan:

```sh
php artisan migrate --force
php artisan storage:link
php artisan optimize:clear
```
