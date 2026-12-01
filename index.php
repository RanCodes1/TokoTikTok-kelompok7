<?php
$judul_halaman = 'Beranda - TikTok Shop by Nenikartika';
require_once __DIR__ . '/config/db.php';
include __DIR__ . '/layout/header.php';
?>

<div class="row justify-content-center my-4">
  <div class="col-lg-11">
    
    <!-- Judul Bersih Minimalis -->
    <div class="mb-4">
      <h1 class="fw-bold mb-1" style="color: var(--navy-dark); font-size: 2rem; letter-spacing: -0.5px;">
        Sistem Pencatatan Transaksi
      </h1>
      <p class="text-muted" style="font-size: 1.05rem;">
        Pilih modul operasional untuk mengelola katalog pakaian, memproses transaksi pemesanan, atau memantau laporan pendapatan.
      </p>
    </div>

    <!-- Tiga Kotak Modul Utama -->
    <div class="row g-4 mb-4">
      
      <!-- KOTAK KIRI: MODUL PRODUK & VARIAN -->
      <div class="col-md-6">
        <div class="card h-100 p-4 p-md-5 bg-white border d-flex flex-column justify-content-between"
             style="border-color: #e5e7eb !important; border-top: 3px solid var(--navy-dark) !important;">
          <div>
            <div class="mb-3">
              <span class="text-uppercase fw-bold text-muted small" style="letter-spacing: 1px;">Katalog &amp; Stok</span>
            </div>
            
            <h2 class="fw-bold mb-3" style="color: var(--navy-dark); font-size: 1.75rem; letter-spacing: -0.3px;">
              Produk &amp; Varian
            </h2>
            
            <p class="text-secondary mb-4" style="font-size: 1.02rem; line-height: 1.6;">
              Pengelolaan lengkap data pakaian berdasarkan kategori (Kaos, Kemeja, Celana, Jaket, Dress), penetapan batas beli, persentase diskon promo, serta kombinasi warna, ukuran, dan stok fisik per varian dengan kode SKU unik.
            </p>
            
            <div class="py-3 border-top border-bottom mb-4">
              <div class="row g-2 text-muted small">
                <div class="col-6">&bull; Filter Kategori Katalog</div>
                <div class="col-6">&bull; Input Varian Bertingkat</div>
                <div class="col-6">&bull; Pemantauan Stok</div>
                <div class="col-6">&bull; Riwayat Pesanan</div>
              </div>
            </div>
          </div>

          <div class="d-flex gap-2 pt-2">
            <a href="/tiktok-shop/produk/" class="btn btn-navy flex-grow-1 py-2">
              Buka Katalog Produk
            </a>
            <a href="/tiktok-shop/produk/create.php" class="btn btn-outline-secondary px-3 py-2">
              + Produk Baru
            </a>
          </div>
        </div>
      </div>

      <!-- KOTAK KANAN: MODUL PESANAN -->
      <div class="col-md-6">
        <div class="card h-100 p-4 p-md-5 bg-white border d-flex flex-column justify-content-between"
             style="border-color: #e5e7eb !important; border-top: 3px solid var(--yellow-accent) !important;">
          <div>
            <div class="mb-3">
              <span class="text-uppercase fw-bold text-muted small" style="letter-spacing: 1px;">Siklus Transaksi</span>
            </div>
            
            <h2 class="fw-bold mb-3" style="color: var(--navy-dark); font-size: 1.75rem; letter-spacing: -0.3px;">
              Transaksi Pemesanan
            </h2>
            
            <p class="text-secondary mb-4" style="font-size: 1.02rem; line-height: 1.6;">
              Pencatatan pesanan baru dengan pemilihan produk bertingkat (Baju &rarr; Warna &rarr; Ukuran), opsi pembayaran Transfer Bank dan COD, penguncian harga satuan otomatis, serta pembaruan status terstruktur.
            </p>
            
            <div class="py-3 border-top border-bottom mb-4">
              <div class="row g-2 text-muted small">
                <div class="col-6">&bull; Form Order Multi-Item</div>
                <div class="col-6">&bull; Pembayaran Transfer / COD</div>
                <div class="col-6">&bull; Rincian Detail Transaksi</div>
                <div class="col-6">&bull; Pelacakan Status Pengiriman</div>
              </div>
            </div>
          </div>

          <div class="d-flex gap-2 pt-2">
            <a href="/tiktok-shop/pesanan/" class="btn btn-navy flex-grow-1 py-2">
              Daftar Semua Pesanan
            </a>
            <a href="/tiktok-shop/pesanan/create.php" class="btn btn-outline-dark px-3 py-2" style="border-color: #d1d5db;">
              + Buat Pesanan
            </a>
          </div>
        </div>
      </div>

    </div>

    <!-- BANNER MODUL LAPORAN & DASHBOARD PENERIMAAN -->
    <div class="card p-4 bg-white border" style="border-left: 4px solid var(--st-hijau) !important;">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
          <span class="text-uppercase fw-bold text-success small" style="letter-spacing: 1px;">Ringkasan Finansial</span>
          <h4 class="fw-bold mb-1" style="color: var(--navy-dark);">Laporan Pemasukan &amp; Dashboard Penjualan</h4>
          <p class="text-muted mb-0 small">Pantau total penerimaan per bulan, perbandingan order berhasil vs belum selesai, serta visualisasi grafik omset toko.</p>
        </div>
        <div>
          <a href="/tiktok-shop/laporan/" class="btn btn-navy px-4 py-2 text-nowrap">
            Buka Dashboard &amp; Grafik &rarr;
          </a>
        </div>
      </div>
    </div>

  </div>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
