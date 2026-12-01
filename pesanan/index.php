<?php
// pesanan/index.php
$judul_halaman = 'Daftar Pesanan - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

$pesan_sukses = '';
$pesan_error  = '';
if (isset($_GET['sukses'])) {
    $map = [
        'pesanan_dibuat'    => 'Pesanan baru berhasil dibuat dan tercatat.',
        'status_diperbarui' => 'Status transaksi pesanan berhasil diperbarui.',
        'pesanan_dihapus'   => 'Pesanan berhasil dibatalkan dan dihapus.',
    ];
    $pesan_sukses = $map[$_GET['sukses']] ?? '';
}
if (isset($_GET['error'])) {
    $map_err = [
        'bukan_menunggu' => 'Pesanan tidak dapat dihapus karena statusnya bukan "Menunggu Pembayaran".',
        'ada_pengiriman' => 'Pesanan tidak dapat dihapus karena sudah tercatat dalam data pengiriman (Foreign Key RESTRICT).',
    ];
    $pesan_error = $map_err[$_GET['error']] ?? htmlspecialchars($_GET['error']);
}

// Filter aktif
$status_filter = trim($_GET['status'] ?? '');
$bulan_filter  = trim($_GET['bulan'] ?? '');
$metode_filter = trim($_GET['metode'] ?? '');

// Ambil daftar bulan unik dari data pesanan untuk dropdown filter kolom
$res_bln = $conn->query("SELECT DISTINCT DATE_FORMAT(Tanggal_Pesan, '%Y-%m') AS kode_bln, 
                                          DATE_FORMAT(Tanggal_Pesan, '%M %Y') AS nama_bln 
                         FROM PESANAN ORDER BY kode_bln DESC");
$daftar_bulan = [];
while ($b = $res_bln->fetch_assoc()) {
    $daftar_bulan[] = $b;
}

// Susun kondisi WHERE dinamis
$where_clauses = [];
if ($status_filter !== '') {
    $escaped_status = $conn->real_escape_string($status_filter);
    $where_clauses[] = "p.Status_Pesanan = '$escaped_status'";
}
if ($bulan_filter !== '') {
    $escaped_bulan = $conn->real_escape_string($bulan_filter);
    $where_clauses[] = "DATE_FORMAT(p.Tanggal_Pesan, '%Y-%m') = '$escaped_bulan'";
}
if ($metode_filter !== '') {
    $escaped_metode = $conn->real_escape_string($metode_filter);
    $where_clauses[] = "b_bayar.Metode_Bayar = '$escaped_metode'";
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Fungsi bantu membuat URL filter dengan mempertahankan filter lain
function buildUrl($override = []) {
    global $status_filter, $bulan_filter, $metode_filter;
    $params = [
        'status' => $status_filter,
        'bulan'  => $bulan_filter,
        'metode' => $metode_filter,
    ];
    foreach ($override as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    // Hapus parameter kosong
    $filtered = array_filter($params, function($val) { return $val !== ''; });
    if (empty($filtered)) return 'index.php';
    return 'index.php?' . http_build_query($filtered);
}

$sql = "SELECT p.ID_Pesanan, p.Tanggal_Pesan, p.Status_Pesanan, p.Alamat_Pengiriman,
               u.Nama AS Nama_Pembeli, u.Nomor_HP,
               COALESCE(SUM(d.Jumlah * d.Harga_Satuan), 0) AS Total_Harga,
               COUNT(d.Kode_Varian) AS Total_Item,
               b_bayar.Metode_Bayar
        FROM PESANAN p
        JOIN PEMBELI b ON b.ID_Pengguna = p.ID_Pengguna
        JOIN PENGGUNA u ON u.ID_Pengguna = b.ID_Pengguna
        LEFT JOIN DETAIL_PESANAN d ON d.ID_Pesanan = p.ID_Pesanan
        LEFT JOIN PEMBAYARAN b_bayar ON b_bayar.ID_Pesanan = p.ID_Pesanan
        $where_sql
        GROUP BY p.ID_Pesanan, p.Tanggal_Pesan, p.Status_Pesanan, p.Alamat_Pengiriman, u.Nama, u.Nomor_HP, b_bayar.Metode_Bayar
        ORDER BY p.ID_Pesanan DESC";
$result = $conn->query($sql);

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

// Ambil label bulan aktif jika ada
$label_bulan_aktif = '';
foreach ($daftar_bulan as $b) {
    if ($b['kode_bln'] === $bulan_filter) {
        $label_bulan_aktif = $b['nama_bln'];
        break;
    }
}

include __DIR__ . '/../layout/header.php';
?>

<?php if ($pesan_sukses): ?>
<div class="alert alert-success alert-dismissible fade show border-0" role="alert" style="border-radius: 4px; background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important;">
    <strong>Berhasil:</strong> <?= $pesan_sukses ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($pesan_error): ?>
<div class="alert alert-danger alert-dismissible fade show border-0" role="alert" style="border-radius: 4px; background-color: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important;">
    <strong>Perhatian:</strong> <?= $pesan_error ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="display-title mb-1" style="font-size: 2rem;">Daftar Transaksi Pesanan</h1>
        <p class="display-sub mb-0">Pelacakan alur pesanan dari status Menunggu Pembayaran hingga Selesai.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="create.php" class="btn btn-navy px-3 py-2">+ Buat Pesanan Baru</a>
    </div>
</div>

<!-- Filter Status Utama -->
<div class="card p-3 mb-4 bg-white border">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-bold text-dark me-1" style="font-size: 0.9rem;">Filter Status:</span>
            <a href="<?= buildUrl(['status' => '']) ?>" class="btn btn-sm <?= ($status_filter === '') ? 'btn-navy' : 'btn-outline-secondary' ?> px-3" style="border-radius: 4px;">
                Semua
            </a>
            <a href="<?= buildUrl(['status' => 'Menunggu Pembayaran']) ?>" class="btn btn-sm <?= ($status_filter === 'Menunggu Pembayaran') ? 'btn-navy' : 'btn-outline-secondary' ?> px-3" style="border-radius: 4px;">
                Menunggu Pembayaran
            </a>
            <a href="<?= buildUrl(['status' => 'Diproses']) ?>" class="btn btn-sm <?= ($status_filter === 'Diproses') ? 'btn-navy' : 'btn-outline-secondary' ?> px-3" style="border-radius: 4px;">
                Diproses
            </a>
            <a href="<?= buildUrl(['status' => 'Dikemas']) ?>" class="btn btn-sm <?= ($status_filter === 'Dikemas') ? 'btn-navy' : 'btn-outline-secondary' ?> px-3" style="border-radius: 4px;">
                Dikemas
            </a>
            <a href="<?= buildUrl(['status' => 'Dikirim']) ?>" class="btn btn-sm <?= ($status_filter === 'Dikirim') ? 'btn-navy' : 'btn-outline-secondary' ?> px-3" style="border-radius: 4px;">
                Dikirim
            </a>
            <a href="<?= buildUrl(['status' => 'Selesai']) ?>" class="btn btn-sm <?= ($status_filter === 'Selesai') ? 'btn-navy' : 'btn-outline-secondary' ?> px-3" style="border-radius: 4px;">
                Selesai
            </a>
        </div>

        <?php if ($status_filter !== '' || $bulan_filter !== '' || $metode_filter !== ''): ?>
        <div>
            <a href="index.php" class="btn btn-sm btn-outline-danger px-3">
                &times; Reset Semua Filter
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border mb-4 bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-white" style="background-color: var(--navy-dark); border-bottom: 2px solid var(--yellow-line);">
            <tr>
                <th class="text-center py-3" style="width: 75px;">ID</th>

                <!-- Kolom Waktu Pesan dengan Dropdown Filter Bulan -->
                <th class="py-3" style="min-width: 175px;">
                    <div class="dropdown">
                        <button class="btn btn-sm text-white dropdown-toggle p-0 fw-bold border-0 d-flex align-items-center gap-1"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false" style="color:#ffffff !important;">
                            <span>Waktu Pesan</span>
                            <?php if ($bulan_filter !== ''): ?>
                                <span class="badge bg-warning text-dark py-0 px-1" style="font-size:0.7rem;"><?= htmlspecialchars($label_bulan_aktif) ?></span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu shadow">
                            <li><h6 class="dropdown-header">Filter Bulan Penjualan</h6></li>
                            <li>
                                <a class="dropdown-item <?= ($bulan_filter === '') ? 'active' : '' ?>" href="<?= buildUrl(['bulan' => '']) ?>">
                                    Semua Bulan
                                </a>
                            </li>
                            <?php foreach ($daftar_bulan as $b): ?>
                            <li>
                                <a class="dropdown-item <?= ($bulan_filter === $b['kode_bln']) ? 'active' : '' ?>" 
                                   href="<?= buildUrl(['bulan' => $b['kode_bln']]) ?>">
                                    <?= htmlspecialchars($b['nama_bln']) ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </th>

                <th class="py-3">Pembeli</th>
                <th class="text-center py-3">Status Transaksi</th>

                <!-- Kolom Metode Bayar dengan Dropdown Filter Metode -->
                <th class="text-center py-3" style="min-width: 150px;">
                    <div class="dropdown d-inline-block">
                        <button class="btn btn-sm text-white dropdown-toggle p-0 fw-bold border-0 d-flex align-items-center gap-1 mx-auto"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false" style="color:#ffffff !important;">
                            <span>Metode Bayar</span>
                            <?php if ($metode_filter !== ''): ?>
                                <span class="badge bg-warning text-dark py-0 px-1" style="font-size:0.7rem;"><?= htmlspecialchars($metode_filter) ?></span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu shadow">
                            <li><h6 class="dropdown-header">Filter Metode Pembayaran</h6></li>
                            <li>
                                <a class="dropdown-item <?= ($metode_filter === '') ? 'active' : '' ?>" href="<?= buildUrl(['metode' => '']) ?>">
                                    Semua Metode
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= ($metode_filter === 'Transfer') ? 'active' : '' ?>" href="<?= buildUrl(['metode' => 'Transfer']) ?>">
                                    Transfer
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= ($metode_filter === 'COD') ? 'active' : '' ?>" href="<?= buildUrl(['metode' => 'COD']) ?>">
                                    COD (Bayar di Tempat)
                                </a>
                            </li>
                        </ul>
                    </div>
                </th>

                <th class="text-center py-3">Item</th>
                <th class="text-end py-3">Total Belanja</th>
                <th class="text-center py-3" style="width: 190px;">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$result || $result->num_rows === 0): ?>
            <tr>
                <td colspan="8" class="text-center text-muted py-5">
                    <em>Belum ada transaksi pesanan yang sesuai dengan filter yang dipilih.</em>
                </td>
            </tr>
            <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td class="text-center fw-bold" style="color: var(--navy-dark); font-size: 1rem;">#<?= $row['ID_Pesanan'] ?></td>
                <td>
                    <span class="small fw-semibold text-dark"><?= date('d M Y, H:i', strtotime($row['Tanggal_Pesan'])) ?></span>
                </td>
                <td>
                    <strong style="color: var(--navy-dark); font-size: 1rem;"><?= htmlspecialchars($row['Nama_Pembeli']) ?></strong><br>
                    <small class="text-dark fw-semibold"><?= htmlspecialchars($row['Nomor_HP']) ?></small>
                </td>
                <td class="text-center">
                    <span class="<?= getBadgeStatusClass($row['Status_Pesanan']) ?>">
                        <?= htmlspecialchars($row['Status_Pesanan']) ?>
                    </span>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border" style="border-radius: 4px; font-weight: 700; font-size: 0.8rem;">
                        <?= htmlspecialchars($row['Metode_Bayar'] ?? '-') ?>
                    </span>
                </td>
                <td class="text-center fw-bold text-dark small"><?= $row['Total_Item'] ?> varian</td>
                <td class="text-end font-monospace fw-bold" style="color: var(--navy-dark); font-size: 1rem;">
                    Rp <?= number_format($row['Total_Harga'], 0, ',', '.') ?>
                </td>
                <td class="text-center" style="white-space:nowrap">
                    <a href="detail.php?id=<?= $row['ID_Pesanan'] ?>" class="btn btn-sm btn-outline-secondary me-1">Detail</a>
                    <a href="update_status.php?id=<?= $row['ID_Pesanan'] ?>" class="btn btn-sm btn-outline-dark me-1">Status</a>
                    
                    <?php if ($row['Status_Pesanan'] === 'Menunggu Pembayaran'): ?>
                    <form action="delete.php" method="post" class="d-inline"
                          onsubmit="return confirm('Apakah Anda yakin ingin membatalkan dan menghapus pesanan #<?= $row['ID_Pesanan'] ?>?')">
                        <input type="hidden" name="id_pesanan" value="<?= $row['ID_Pesanan'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
