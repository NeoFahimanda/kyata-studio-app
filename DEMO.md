# Skenario Demo Kyata Art Studio

1. Login sebagai `admin@kyata.studio` atau `petugas@kyata.studio` (password
   `password`).
2. Tampilkan dashboard: total produk, pelanggan, order aktif, dan omzet bulan
   ini yang diterima melalui `GET /api/stats`.
3. Sebagai admin, tambah kategori produk. Sebagai petugas, tunjukkan kategori
   dikelola admin saja.
4. Tambah produk dengan SKU, varian, harga satuan, dan stok bahan.
5. Tambah pelanggan, termasuk instansi/komunitas dan tier.
6. Buat order berisi beberapa produk, jumlah, deadline, dan catatan desain.
   Tunjukkan harga snapshot, total order, serta stok yang langsung berkurang.
7. Coba buat order dengan jumlah melebihi stok; validasi menyebut nama produk
   dan transaksi tidak tersimpan.
8. Ubah status `menunggu_dp` ke `dibatalkan` dan tunjukkan stok kembali.
   Buat order lain lalu proses hingga `selesai` untuk menunjukkan
   `tanggal_selesai`.
9. Buka laporan produksi dan omzet; data dipaginasi dari `GET /api/orders`.
10. Di Postman, tunjukkan `GET /api/stats`, `POST /api/orders`, dan
    `PUT /api/orders/{id}/status`.

Dashboard dan laporan memakai API internal. Jalankan server web pada port 8000
dan server internal pada port 8011 dalam terminal terpisah.
