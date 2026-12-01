<?php
// laporan/index.php
$judul_halaman = 'Laporan Pemasukan Penjualan - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

// Ambil filter bulan
$bulan_pilih = trim($_GET['bulan'] ?? '');

// Ambil daftar bulan unik yang ada di transaksi
$res_bln = $conn->query("SELECT DISTINCT DATE_FORMAT(Tanggal_Pesan, '%Y-%m') AS kode_bln, 
                                          DATE_FORMAT(Tanggal_Pesan, '%M %Y') AS nama_bln 
                         FROM PESANAN ORDER BY kode_bln DESC");
$daftar_bulan = [];
while ($b = $res_bln->fetch_assoc()) {
    $daftar_bulan[] = $b;
}

// Kondisi WHERE untuk periode yang dipilih
$where_periode = "";
if ($bulan_pilih !== '') {
    $escaped_bln = $conn->real_escape_string($bulan_pilih);
    $where_periode = "WHERE DATE_FORMAT(p.Tanggal_Pesan, '%Y-%m') = '$escaped_bln'";
}

// 1. Akumulasi Pemasukan Keseluruhan (All-time)
$sql_all_time = "SELECT COALESCE(SUM(d.Jumlah * d.Harga_Satuan), 0) AS omset_total,
                        COUNT(DISTINCT p.ID_Pesanan) AS total_pesanan
                 FROM PESANAN p
                 JOIN DETAIL_PESANAN d ON d.ID_Pesanan = p.ID_Pesanan";
$row_all_time = $conn->query($sql_all_time)->fetch_assoc();
$omset_all_time = (float)$row_all_time['omset_total'];

// 2. Akumulasi Periode Terpilih
$sql_periode = "SELECT COALESCE(SUM(d.Jumlah * d.Harga_Satuan), 0) AS omset_periode,
                       COUNT(DISTINCT p.ID_Pesanan) AS total_pesanan_periode
                FROM PESANAN p
                JOIN DETAIL_PESANAN d ON d.ID_Pesanan = p.ID_Pesanan
                $where_periode";
$row_periode = $conn->query($sql_periode)->fetch_assoc();
$omset_periode = (float)$row_periode['omset_periode'];
$total_pesanan_periode = (int)$row_periode['total_pesanan_periode'];

// 3. Breakdown Status Order pada Periode Terpilih
$sql_status = "SELECT p.Status_Pesanan, COUNT(p.ID_Pesanan) AS jumlah
               FROM PESANAN p
               $where_periode
               GROUP BY p.Status_Pesanan";
$res_status = $conn->query($sql_status);
$count_status = [
    'Menunggu Pembayaran' => 0,
    'Diproses'            => 0,
    'Dikemas'             => 0,
    'Dikirim'             => 0,
    'Selesai'             => 0,
];
$total_order_semua = 0;
while ($st = $res_status->fetch_assoc()) {
    $count_status[$st['Status_Pesanan']] = (int)$st['jumlah'];
    $total_order_semua += (int)$st['jumlah'];
}

$order_berhasil = $count_status['Selesai'];
$order_berjalan = $count_status['Diproses'] + $count_status['Dikemas'] + $count_status['Dikirim'];
$order_menunggu = $count_status['Menunggu Pembayaran'];

// Cek paket dengan status Gagal Kirim
$sql_gagal = "SELECT COUNT(*) AS total_gagal
              FROM PENGIRIMAN g
              JOIN PESANAN p ON p.ID_Pesanan = g.ID_Pesanan
              $where_periode AND g.Status_Paket = 'Gagal Kirim'";
$row_gagal = $conn->query($sql_gagal)->fetch_assoc();
$order_gagal = (int)($row_gagal['total_gagal'] ?? 0);

// Hitung rasio keberhasilan
$persen_sukses = ($total_order_semua > 0) ? round(($order_berhasil / $total_order_semua) * 100, 1) : 0;

// Daftar rincian pesanan aktif untuk tooltip / hover / direct view
$where_aktif = $where_periode ? "$where_periode AND p.Status_Pesanan IN ('Diproses','Dikemas','Dikirim')" : "WHERE p.Status_Pesanan IN ('Diproses','Dikemas','Dikirim')";
$sql_aktif_list = "SELECT p.ID_Pesanan, p.Status_Pesanan, u.Nama AS Nama_Pembeli, p.Tanggal_Pesan
                   FROM PESANAN p
                   JOIN PEMBELI b ON b.ID_Pengguna = p.ID_Pengguna
                   JOIN PENGGUNA u ON u.ID_Pengguna = b.ID_Pengguna
                   $where_aktif
                   ORDER BY p.ID_Pesanan DESC";
$res_aktif_list = $conn->query($sql_aktif_list);
$daftar_pesanan_aktif = [];
while ($act = $res_aktif_list->fetch_assoc()) {
    $daftar_pesanan_aktif[] = $act;
}

// 4. Data untuk Grafik Tren Bulanan
$sql_grafik_bln = "SELECT DATE_FORMAT(p.Tanggal_Pesan, '%Y-%m') AS bln,
                          DATE_FORMAT(p.Tanggal_Pesan, '%b %Y') AS bln_label,
                          COALESCE(SUM(d.Jumlah * d.Harga_Satuan), 0) AS omset,
                          COUNT(DISTINCT p.ID_Pesanan) AS jml_order
                   FROM PESANAN p
                   JOIN DETAIL_PESANAN d ON d.ID_Pesanan = p.ID_Pesanan
                   GROUP BY bln, bln_label
                   ORDER BY bln ASC";
$res_grafik_bln = $conn->query($sql_grafik_bln);
$labels_tren = [];
$data_omset  = [];
while ($gb = $res_grafik_bln->fetch_assoc()) {
    $labels_tren[] = $gb['bln_label'];
    $data_omset[]  = (float)$gb['omset'];
}

// 5. Daftar Transaksi Rinci pada Periode Terpilih
$sql_tabel = "SELECT p.ID_Pesanan, p.Tanggal_Pesan, p.Status_Pesanan,
                     u.Nama AS Nama_Pembeli, b_bayar.Metode_Bayar, b_bayar.Status_Bayar,
                     COALESCE(SUM(d.Jumlah * d.Harga_Satuan), 0) AS Total_Nilai,
                     COUNT(d.Kode_Varian) AS Total_Item,
                     GROUP_CONCAT(CONCAT(pr.Nama_Produk, ' (', d.Jumlah, 'x)') SEPARATOR ', ') AS Rincian_Ringkas
              FROM PESANAN p
              JOIN PEMBELI b ON b.ID_Pengguna = p.ID_Pengguna
              JOIN PENGGUNA u ON u.ID_Pengguna = b.ID_Pengguna
              LEFT JOIN DETAIL_PESANAN d ON d.ID_Pesanan = p.ID_Pesanan
              LEFT JOIN PRODUK pr ON pr.ID_Produk = d.ID_Produk
              LEFT JOIN PEMBAYARAN b_bayar ON b_bayar.ID_Pesanan = p.ID_Pesanan
              $where_periode
              GROUP BY p.ID_Pesanan, p.Tanggal_Pesan, p.Status_Pesanan, u.Nama, b_bayar.Metode_Bayar, b_bayar.Status_Bayar
              ORDER BY p.ID_Pesanan DESC";
$res_tabel = $conn->query($sql_tabel);

function getBadgeStatusClass($status) {
    switch ($status) {
        case 'Menunggu Pembayaran': return 'badge-st-menunggu';
        case 'Diproses':            return 'badge-st-diproses';
        case 'Dikemas':             return 'badge-st-dikemas';
        case 'Dikirim':             return 'badge-st-dikirim';
        case 'Selesai':             return 'badge-st-selesai';
        default:                    return 'badge-st-batal';
    }
}

$nama_periode_aktif = "Semua Bulan (Akumulasi)";
foreach ($daftar_bulan as $b) {
    if ($b['kode_bln'] === $bulan_pilih) {
        $nama_periode_aktif = $b['nama_bln'];
        break;
    }
}

include __DIR__ . '/../layout/header.php';
?>

<style>
/* Hover popover untuk pesanan aktif */
.hover-aktif-container {
    position: relative;
}
.hover-aktif-popover {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    z-index: 1050;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    min-width: 310px;
    max-height: 350px;
    overflow-y: auto;
    padding: 12px;
}
.hover-aktif-container:hover .hover-aktif-popover {
    display: block;
}
</style>

<!-- Header Laporan: Hanya judul tanpa penjelas -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="display-title mb-0" style="font-size: 2rem;">Laporan Pemasukan Penjualan</h1>
    </div>
    
    <!-- Filter Periode Bulan -->
    <div class="d-flex align-items-center gap-2">
        <form method="get" action="index.php" class="d-flex align-items-center gap-2 m-0">
            <label for="bulan" class="fw-bold small text-muted text-nowrap">Periode:</label>
            <select name="bulan" id="bulan" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 170px;">
                <option value="">Semua Bulan (Akumulasi)</option>
                <?php foreach ($daftar_bulan as $b): ?>
                <option value="<?= $b['kode_bln'] ?>" <?= ($b['kode_bln'] === $bulan_pilih) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($b['nama_bln']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>
        <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" onclick="window.print()">
            Cetak
        </button>
    </div>
</div>

<!-- Periode Badge Info tanpa emoji -->
<div class="alert alert-light border d-flex justify-content-between align-items-center py-2 px-3 mb-4" style="border-radius: 4px;">
    <span class="small fw-bold text-dark">
        Periode Laporan: <span class="badge bg-navy text-white px-2 py-1"><?= htmlspecialchars($nama_periode_aktif) ?></span>
    </span>
    <?php if ($bulan_pilih !== ''): ?>
    <a href="index.php" class="btn btn-sm btn-link text-decoration-none py-0 text-muted small">&times; Reset ke Semua Bulan</a>
    <?php endif; ?>
</div>

<!-- 4 Kartu KPI Ringkasan Finansial & Operasional -->
<div class="row g-3 mb-4">
    <!-- 1. Total Pemasukan Periode Ini -->
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 p-3 bg-white border" style="border-top: 3px solid var(--st-hijau) !important;">
            <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.5px;">Penerimaan Periode Ini</span>
            <h3 class="fw-bold my-2 font-monospace" style="color: var(--st-hijau); font-size: 1.55rem;">
                Rp <?= number_format($omset_periode, 0, ',', '.') ?>
            </h3>
            <small class="text-muted fw-semibold" style="font-size: 0.78rem;">
                Akumulasi: Rp <?= number_format($omset_all_time, 0, ',', '.') ?>
            </small>
        </div>
    </div>

    <!-- 2. Order Berhasil (Selesai) -->
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 p-3 bg-white border" style="border-top: 3px solid var(--st-biru) !important;">
            <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.5px;">Order Berhasil (Selesai)</span>
            <div class="d-flex align-items-baseline gap-2 my-2">
                <h3 class="fw-bold mb-0" style="color: var(--st-biru); font-size: 1.6rem;">
                    <?= $order_berhasil ?>
                </h3>
                <span class="text-muted small">dari <?= $total_order_semua ?> pesanan</span>
            </div>
            <small class="fw-bold" style="color: var(--st-hijau); font-size: 0.8rem;">
                Tingkat Sukses: <?= $persen_sukses ?>%
            </small>
        </div>
    </div>

    <!-- 3. Order Berjalan (Operasional) dengan Direct Link & Hover Detail -->
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 p-3 bg-white border hover-aktif-container" style="border-top: 3px solid var(--st-oranye) !important;">
            <div class="d-flex justify-content-between align-items-center">
                <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.5px;">Order Berjalan</span>
                <a href="../pesanan/" class="badge bg-light text-dark border text-decoration-none" style="border-radius: 4px; font-size: 0.7rem;">
                    Buka Pesanan &rarr;
                </a>
            </div>
            
            <a href="../pesanan/" class="text-decoration-none d-block my-2" title="Klik untuk membuka daftar pesanan">
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-bold mb-0" style="color: var(--st-oranye); font-size: 1.6rem;">
                        <?= $order_berjalan ?>
                    </h3>
                    <span class="text-primary text-decoration-underline small fw-semibold">pesanan aktif</span>
                </div>
            </a>
            
            <small class="text-muted d-block" style="font-size: 0.78rem;">
                Diproses: <?= $count_status['Diproses'] ?> &bull; Dikemas: <?= $count_status['Dikemas'] ?> &bull; Dikirim: <?= $count_status['Dikirim'] ?>
            </small>

            <!-- Popover Detail yang muncul saat kursor diarahkan ke kartu -->
            <div class="hover-aktif-popover">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                    <span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                        Rincian Pesanan Aktif (<?= count($daftar_pesanan_aktif) ?>)
                    </span>
                    <a href="../pesanan/" class="text-muted small text-decoration-none">Lihat Semua</a>
                </div>
                
                <div class="d-flex gap-1 mb-2">
                    <span class="badge badge-st-diproses" style="font-size: 0.68rem;">Diproses: <?= $count_status['Diproses'] ?></span>
                    <span class="badge badge-st-dikemas" style="font-size: 0.68rem;">Dikemas: <?= $count_status['Dikemas'] ?></span>
                    <span class="badge badge-st-dikirim" style="font-size: 0.68rem;">Dikirim: <?= $count_status['Dikirim'] ?></span>
                </div>

                <?php if (empty($daftar_pesanan_aktif)): ?>
                    <small class="text-muted">Tidak ada pesanan aktif pada periode ini.</small>
                <?php else: ?>
                    <div class="list-group list-group-flush small">
                    <?php foreach ($daftar_pesanan_aktif as $p_act): ?>
                        <a href="../pesanan/detail.php?id=<?= $p_act['ID_Pesanan'] ?>" class="list-group-item list-group-item-action px-1 py-1 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold text-dark">#<?= $p_act['ID_Pesanan'] ?></span>
                                <span class="text-muted d-block" style="font-size: 0.75rem;"><?= htmlspecialchars($p_act['Nama_Pembeli']) ?></span>
                            </div>
                            <span class="<?= getBadgeStatusClass($p_act['Status_Pesanan']) ?>" style="font-size: 0.7rem; padding: 0.2rem 0.5rem;">
                                <?= htmlspecialchars($p_act['Status_Pesanan']) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="mt-2 pt-2 border-top text-center">
                    <a href="../pesanan/" class="btn btn-navy btn-sm w-100 py-1" style="font-size: 0.76rem;">
                        Buka di Daftar Pesanan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Order Belum Bayar / Gagal -->
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 p-3 bg-white border" style="border-top: 3px solid var(--st-kuning) !important;">
            <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.5px;">Menunggu / Perlu Tindakan</span>
            <div class="d-flex align-items-baseline gap-2 my-2">
                <h3 class="fw-bold mb-0" style="color: var(--st-kuning); font-size: 1.6rem;">
                    <?= $order_menunggu ?>
                </h3>
                <span class="text-muted small">belum bayar</span>
            </div>
            <small class="text-danger fw-semibold" style="font-size: 0.78rem;">
                Gagal Kirim: <?= $order_gagal ?> paket
            </small>
        </div>
    </div>
</div>

<!-- Bagian Grafik Visualisasi tanpa emoji -->
<div class="row g-4 mb-4">
    <!-- Grafik 1: Tren Pemasukan Bulanan (Bar Chart) -->
    <div class="col-lg-8">
        <div class="card p-4 bg-white border h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="text-uppercase fw-bold text-dark small mb-0" style="letter-spacing: 0.6px;">
                    Tren Penerimaan Pemasukan Per Bulan (Rp)
                </h6>
                <span class="badge bg-light text-muted border">Riwayat Bulanan</span>
            </div>
            <div style="position: relative; height: 280px;">
                <canvas id="chartTrenOmset"></canvas>
            </div>
        </div>
    </div>

    <!-- Grafik 2: Komposisi Status Pesanan (Doughnut Chart) -->
    <div class="col-lg-4">
        <div class="card p-4 bg-white border h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="text-uppercase fw-bold text-dark small mb-0" style="letter-spacing: 0.6px;">
                    Distribusi Status Pesanan
                </h6>
                <span class="badge bg-light text-muted border"><?= htmlspecialchars($nama_periode_aktif) ?></span>
            </div>
            <div style="position: relative; height: 250px;">
                <canvas id="chartStatusOrder"></canvas>
            </div>
            <div class="text-center mt-2 small text-muted">
                Total: <strong><?= $total_order_semua ?></strong> Transaksi
            </div>
        </div>
    </div>
</div>

<!-- Tabel Rincian Transaksi Laporan Pemasukan -->
<div class="card border mb-5 bg-white overflow-hidden">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold" style="color: var(--navy-dark); font-size: 1.15rem;">
            Rincian Transaksi Pemasukan (<?= htmlspecialchars($nama_periode_aktif) ?>)
        </h5>
        <span class="text-muted small">Total: <strong><?= $res_tabel->num_rows ?></strong> Transaksi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th class="text-center" style="width: 70px;">ID</th>
                <th>Waktu Transaksi</th>
                <th>Pembeli</th>
                <th class="text-center">Metode Bayar</th>
                <th class="text-center">Status Pesanan</th>
                <th>Rincian Barang</th>
                <th class="text-end">Total Belanja</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$res_tabel || $res_tabel->num_rows === 0): ?>
            <tr>
                <td colspan="7" class="text-center text-muted py-5">
                    <em>Tidak ada transaksi pesanan pada periode yang dipilih.</em>
                </td>
            </tr>
            <?php else: ?>
            <?php 
            $grand_omset_tabel = 0;
            while ($r = $res_tabel->fetch_assoc()): 
                $grand_omset_tabel += (float)$r['Total_Nilai'];
            ?>
            <tr>
                <td class="text-center fw-bold" style="color: var(--navy-dark);">#<?= $r['ID_Pesanan'] ?></td>
                <td>
                    <span class="small fw-semibold text-dark"><?= date('d M Y, H:i', strtotime($r['Tanggal_Pesan'])) ?></span>
                </td>
                <td>
                    <strong style="color: var(--navy-dark); font-size: 0.92rem;"><?= htmlspecialchars($r['Nama_Pembeli']) ?></strong>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border" style="border-radius: 4px; font-weight: 700; font-size: 0.8rem;">
                        <?= htmlspecialchars($r['Metode_Bayar'] ?? '-') ?>
                    </span>
                </td>
                <td class="text-center">
                    <span class="<?= getBadgeStatusClass($r['Status_Pesanan']) ?>">
                        <?= htmlspecialchars($r['Status_Pesanan']) ?>
                    </span>
                </td>
                <td>
                    <small class="text-muted fw-semibold text-truncate d-inline-block" style="max-width: 250px; font-size: 0.85rem;" title="<?= htmlspecialchars($r['Rincian_Ringkas']) ?>">
                        <?= htmlspecialchars($r['Rincian_Ringkas'] ?? '-') ?>
                    </small>
                </td>
                <td class="text-end font-monospace fw-bold" style="color: var(--navy-dark); font-size: 0.95rem;">
                    Rp <?= number_format($r['Total_Nilai'], 0, ',', '.') ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
            <tfoot>
            <tr class="table-light">
                <th colspan="6" class="text-end py-3 fw-bold text-dark" style="font-size: 1rem;">
                    Total Pemasukan Periode Ini:
                </th>
                <th class="text-end py-3 font-monospace fw-bold" style="color: var(--navy-dark); font-size: 1.2rem;">
                    Rp <?= number_format($grand_omset_tabel ?? 0, 0, ',', '.') ?>
                </th>
            </tr>
            </tfoot>
        </table>
    </div>
</div>

<script>
// 1. Inisialisasi Grafik Tren Pemasukan Bulanan
const ctxTren = document.getElementById('chartTrenOmset');
if (ctxTren) {
    new Chart(ctxTren, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels_tren) ?>,
            datasets: [{
                label: 'Penerimaan (Rp)',
                data: <?= json_encode($data_omset) ?>,
                backgroundColor: 'rgba(10, 17, 40, 0.85)',
                borderColor: '#0a1128',
                borderWidth: 1,
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + Number(context.raw).toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value / 1000).toLocaleString('id-ID') + 'k';
                        }
                    }
                }
            }
        }
    });
}

// 2. Inisialisasi Grafik Status Order (Doughnut Chart)
const ctxStatus = document.getElementById('chartStatusOrder');
if (ctxStatus) {
    new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: ['Menunggu Pembayaran', 'Diproses', 'Dikemas', 'Dikirim', 'Selesai'],
            datasets: [{
                data: [
                    <?= (int)$count_status['Menunggu Pembayaran'] ?>,
                    <?= (int)$count_status['Diproses'] ?>,
                    <?= (int)$count_status['Dikemas'] ?>,
                    <?= (int)$count_status['Dikirim'] ?>,
                    <?= (int)$count_status['Selesai'] ?>
                ],
                backgroundColor: [
                    '#f59e0b', // Menunggu (Kuning)
                    '#0284c7', // Diproses (Biru)
                    '#ea580c', // Dikemas (Oranye)
                    '#4338ca', // Dikirim (Indigo)
                    '#15803d'  // Selesai (Hijau)
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        font: { size: 11, family: 'Source Sans 3' }
                    }
                }
            }
        }
    });
}
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
