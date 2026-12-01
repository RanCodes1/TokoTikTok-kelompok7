# TikTok Shop by Nenikartika — Sistem Pencatatan Transaksi (Proyek Fase 4)

Aplikasi web pencatatan transaksi penjualan dan manajemen katalog produk pakaian multi-varian berbasis **PHP Native (MySQLi Prepared Statements)**, **MySQL**, dan **Bootstrap 5**.

## Proses Bisnis Utama
1. **Manajemen Katalog & Varian Produk:** Pengelolaan master produk pakaian berdasarkan kategori, penetapan diskon promo dan batas beli, serta entitas varian (warna, ukuran, harga, stok fisik, dan kode SKU otomatis).
2. **Siklus Transaksi Pemesanan:** Pencatatan pesanan baru multi-item, pendaftaran pembeli baru atau akun terdaftar, pilihan metode bayar (`COD` / `Transfer`), penguncian harga satuan saat transaksi, serta pembaruan status pesanan secara linear beserta logistik pengiriman.
3. **Laporan & Dashboard Pemasukan:** Rekapitulasi total omset selesai, rasio pesanan berhasil vs berjalan, filter periode bulanan, grafik tren omset (Chart.js), dan fitur cetak laporan.

## Fitur CRUD yang Diimplementasikan
- **Produk & Varian (`produk/`)**
  - **Create:** Tambah produk baru, kategori dinamis, dan varian pakaian dengan SKU otomatis.
  - **Read:** Daftar katalog, filter kategori, pemantauan stok, dan rincian varian.
  - **Update:** Ubah data produk, diskon, batas beli, harga jual, dan stok varian.
  - **Delete:** Hapus varian dengan proteksi relasi `ON DELETE RESTRICT`.
- **Transaksi Pesanan (`pesanan/`)**
  - **Create:** Form pesanan multi-item bertingkat, input pembeli baru/terdaftar, metode bayar `COD`/`Transfer`, dan penguncian harga beli.
  - **Read:** Daftar transaksi dengan filter bulan dan metode bayar, serta rincian pesanan dengan stepper progres dan info ekspedisi.
  - **Update:** Pembaruan status pesanan berurutan (dikawal trigger `trg_pesanan_urutan_status`) dan input kurir/resi pengiriman.
  - **Delete:** Hapus pesanan yang masih berstatus `Menunggu Pembayaran`.
- **Beranda & Laporan (`index.php`, `laporan/`)**
  - Ringkasan metrik katalog, varian, total transaksi, pesanan berjalan, dan dashboard laporan pendapatan bulanan.

## Cara Menjalankan Aplikasi
1. Nyalakan **Apache** dan **MySQL** di **XAMPP Control Panel** (PHP 8+ dan MySQL 8.0.16+).
2. Buka `http://localhost/phpmyadmin`, masuk ke tab **Import**, lalu pilih file `tiktok_shop.sql` (database `TokoTikTok`, tabel, data contoh, constraint, dan trigger dibuat otomatis).
3. Pastikan konfigurasi di `config/db.php` sesuai:
   - Host: `localhost`
   - Username: `root`
   - Password: `""` (kosong)
   - Database: `TokoTikTok`
4. Letakkan folder proyek ini ke `C:\xampp\htdocs\tiktok-shop\`, lalu akses `http://localhost/tiktok-shop/` di browser.
