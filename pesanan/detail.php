<?php
// pesanan/detail.php
$judul_halaman = 'Detail Pesanan - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

$id_pesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_pesanan <= 0) {
    header('Location: index.php');
    exit;
}

// 1. Ambil data induk pesanan beserta identitas pembeli
$stmt = $conn->prepare(
    "SELECT p.ID_Pesanan, p.Tanggal_Pesan, p.Status_Pesanan, p.Alamat_Pengiriman,
            u.Nama AS Nama_Pembeli, u.Nomor_HP, b.Alamat_Lengkap
     FROM PESANAN p
     JOIN PEMBELI b ON b.ID_Pengguna = p.ID_Pengguna
     JOIN PENGGUNA u ON u.ID_Pengguna = b.ID_Pengguna
     WHERE p.ID_Pesanan = ?"
);
$stmt->bind_param('i', $id_pesanan);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header('Location: index.php');
    exit;
}

// 2. Ambil rincian barang dari DETAIL_PESANAN
$stmt_detail = $conn->prepare(
    "SELECT d.ID_Produk, d.Kode_Varian, d.Jumlah, d.Harga_Satuan,
            pr.Nama_Produk, k.Nama_Kategori, v.Warna, v.Ukuran, v.Kode_SKU,
            (d.Jumlah * d.Harga_Satuan) AS Subtotal
     FROM DETAIL_PESANAN d
     JOIN VARIAN_PRODUK v ON v.ID_Produk = d.ID_Produk AND v.Kode_Varian = d.Kode_Varian
     JOIN PRODUK pr ON pr.ID_Produk = v.ID_Produk
     JOIN KATEGORI k ON k.ID_Kategori = pr.ID_Kategori
     WHERE d.ID_Pesanan = ?
     ORDER BY pr.Nama_Produk, v.Kode_Varian"
);
$stmt_detail->bind_param('i', $id_pesanan);
$stmt_detail->execute();
$result_detail = $stmt_detail->get_result();

// 3. Ambil data pembayaran
$stmt_bayar = $conn->prepare("SELECT * FROM PEMBAYARAN WHERE ID_Pesanan = ?");
$stmt_bayar->bind_param('i', $id_pesanan);
$stmt_bayar->execute();
$pembayaran = $stmt_bayar->get_result()->fetch_assoc();

// 4. Ambil data pengiriman (jika ada)
$stmt_kirim = $conn->prepare("SELECT * FROM PENGIRIMAN WHERE ID_Pesanan = ?");
$stmt_kirim->bind_param('i', $id_pesanan);
$stmt_kirim->execute();
$pengiriman = $stmt_kirim->get_result()->fetch_assoc();

$daftar_status = ['Menunggu Pembayaran', 'Diproses', 'Dikemas', 'Dikirim', 'Selesai'];
$currentIndex  = array_search($pesanan['Status_Pesanan'], $daftar_status);
if ($currentIndex === false) $currentIndex = 0;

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

function getTagSolidClass($nama_kategori) {
    $low = strtolower($nama_kategori);
    if (strpos($low, 'kaos') !== false) return 'tag-kat-kaos';
    if (strpos($low, 'kemeja') !== false) return 'tag-kat-kemeja';
    if (strpos($low, 'celana') !== false) return 'tag-kat-celana';
    if (strpos($low, 'jaket') !== false) return 'tag-kat-jaket';
    if (strpos($low, 'dress') !== false) return 'tag-kat-dress';
    return 'tag-kat-lain';
}

include __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="display-title mb-1" style="font-size: 2.1rem;">
            Rincian Pesanan #<?= $pesanan['ID_Pesanan'] ?>
        </h1>
        <p class="display-sub mb-0">
            Waktu Transaksi: <strong><?= date('d F Y, H:i', strtotime($pesanan['Tanggal_Pesan'])) ?> WIB</strong> &bull; Pembeli: <strong><?= htmlspecialchars($pesanan['Nama_Pembeli']) ?></strong>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="update_status.php?id=<?= $pesanan['ID_Pesanan'] ?>" class="btn btn-navy px-3 py-2">
            Ubah Status Pesanan
        </a>
        <a href="index.php" class="btn btn-outline-secondary px-3 py-2" title="Kembali">&larr;</a>
    </div>
</div>

<!-- TIMELINE STEPPER -->
<div class="card p-4 mb-4 bg-white border">
    <p class="section-label mb-0">Progres Operasional Pesanan:</p>

    <div class="stepper-container">
        <?php 
            $pct = $currentIndex > 0 ? ($currentIndex / (count($daftar_status) - 1)) * 100 : 0;
        ?>
        <div class="stepper-line-active" style="width: calc(<?= $pct ?>% - 20px);"></div>

        <?php foreach ($daftar_status as $idx => $st): ?>
            <?php 
                $isCompleted = ($idx < $currentIndex);
                $isActive    = ($idx === $currentIndex);
                $stateClass  = $isCompleted ? 'completed' : ($isActive ? 'active' : 'pending');
            ?>
            <div class="step-item step-color-<?= $idx ?> <?= $stateClass ?>">
                <div class="step-circle">
                    <?php if ($isCompleted): ?>
                        ✓
                    <?php else: ?>
                        <?= $idx + 1 ?>
                    <?php endif; ?>
                </div>
                <div class="step-label">
                    <?= $st ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Informasi Pelanggan, Pembayaran & Logistik -->
<div class="row g-4 mb-4">
    <!-- 1. Pembeli -->
    <div class="col-md-4">
        <div class="card h-100 p-4 bg-white border" style="border-top: 3px solid var(--navy-dark);">
            <p class="section-label">1. Informasi Pembeli</p>
            <div class="mb-3">
                <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Nama Lengkap</small>
                <strong style="color: var(--navy-dark); font-size: 1.05rem;"><?= htmlspecialchars($pesanan['Nama_Pembeli']) ?></strong>
            </div>
            <div class="mb-3">
                <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Nomor Telepon / WhatsApp</small>
                <span class="fw-bold text-dark"><?= htmlspecialchars($pesanan['Nomor_HP']) ?></span>
            </div>
            <div>
                <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Alamat Tujuan Pengiriman</small>
                <span class="text-dark fw-semibold" style="font-size:0.95rem;"><?= nl2br(htmlspecialchars($pesanan['Alamat_Pengiriman'])) ?></span>
            </div>
        </div>
    </div>

    <!-- 2. Pembayaran -->
    <div class="col-md-4">
        <div class="card h-100 p-4 bg-white border" style="border-top: 3px solid var(--navy-dark);">
            <p class="section-label">2. Status Pembayaran</p>
            <div class="mb-3">
                <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Metode Pembayaran</small>
                <strong style="font-size: 1.05rem; color: var(--navy-dark);">
                    <?= $pembayaran ? htmlspecialchars($pembayaran['Metode_Bayar']) : '-' ?>
                </strong>
            </div>
            <div class="mb-3">
                <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Status Pembayaran</small>
                <?php if ($pembayaran): ?>
                    <?php if ($pembayaran['Status_Bayar'] === 'Dibayar'): ?>
                        <span class="badge-st-selesai">Lunas</span>
                        <?php if ($pembayaran['Tanggal_Bayar']): ?>
                            <small class="text-dark d-block mt-2 fw-semibold">Waktu: <?= date('d M Y H:i', strtotime($pembayaran['Tanggal_Bayar'])) ?></small>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge-st-menunggu">Menunggu Pembayaran</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-muted">Belum ada data</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 3. Logistik Kurir -->
    <div class="col-md-4">
        <div class="card h-100 p-4 bg-white border" style="border-top: 3px solid var(--navy-dark);">
            <p class="section-label">3. Logistik &amp; Kurir</p>
            <?php if ($pengiriman): ?>
                <div class="mb-3">
                    <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Jasa Ekspedisi</small>
                    <strong style="font-size: 1.05rem; color: var(--navy-dark);"><?= htmlspecialchars($pengiriman['Nama_Ekspedisi'] ?? 'Belum ditentukan') ?></strong>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Nomor Resi</small>
                    <code class="fw-bold" style="font-size: 0.95rem; color: var(--navy-dark);"><?= htmlspecialchars($pengiriman['Nomor_Resi'] ?? '(menunggu resi)') ?></code>
                </div>
                <div>
                    <small class="text-muted d-block fw-semibold" style="font-size:0.8rem;">Status Paket</small>
                    <?php
                    $clsPaket = 'badge-st-diproses';
                    if ($pengiriman['Status_Paket'] === 'Dikirim') $clsPaket = 'badge-st-dikirim';
                    if ($pengiriman['Status_Paket'] === 'Diterima') $clsPaket = 'badge-st-selesai';
                    if ($pengiriman['Status_Paket'] === 'Gagal Kirim') $clsPaket = 'badge-st-batal';
                    ?>
                    <span class="<?= $clsPaket ?>"><?= htmlspecialchars($pengiriman['Status_Paket']) ?></span>
                </div>
            <?php else: ?>
                <p class="text-dark fw-semibold mb-0 mt-2" style="font-size:0.9rem;">
                    <em>Paket dalam persiapan gudang. Data ekspedisi dapat dimasukkan saat mengubah status ke "Dikemas" atau "Dikirim".</em>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabel Rincian Barang Dipesan -->
<div class="card border mb-4 bg-white overflow-hidden" style="border-top: 3px solid var(--yellow-line);">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold" style="color: var(--navy-dark); font-size: 1.15rem;">Daftar Barang Belanja</h5>
        <span class="text-muted" style="font-size:0.78rem; font-weight:600;">Harga Satuan Terkunci saat Transaksi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th class="text-center" style="width: 50px;">No</th>
                <th>Nama Produk &amp; Varian</th>
                <th>Kategori</th>
                <th class="text-center">Ukuran</th>
                <th class="text-center">Jumlah</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-end">Subtotal</th>
            </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            $grand_total = 0;
            while ($item = $result_detail->fetch_assoc()):
                $grand_total += $item['Subtotal'];
            ?>
            <tr>
                <td class="text-center fw-bold" style="color: #64748b;"><?= $no++ ?></td>
                <td>
                    <strong style="color: var(--navy-dark); font-size: 0.92rem;"><?= htmlspecialchars($item['Nama_Produk']) ?></strong><br>
                    <small class="fw-semibold text-muted">Warna: <?= htmlspecialchars($item['Warna']) ?></small>
                </td>
                <td>
                    <span class="tag-kat-solid <?= getTagSolidClass($item['Nama_Kategori']) ?>">
                        <?= htmlspecialchars($item['Nama_Kategori']) ?>
                    </span>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border px-2 py-1" style="border-radius: 4px; font-weight: 700; font-size:0.82rem;">
                        <?= htmlspecialchars($item['Ukuran']) ?>
                    </span>
                </td>
                <td class="text-center fw-bold text-dark"><?= $item['Jumlah'] ?> unit</td>
                <td class="text-end font-monospace">Rp <?= number_format($item['Harga_Satuan'], 0, ',', '.') ?></td>
                <td class="text-end font-monospace fw-bold" style="color: var(--navy-dark);">Rp <?= number_format($item['Subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
            <tfoot>
            <tr class="table-light">
                <th colspan="6" class="text-end py-3 fw-bold text-dark" style="font-size:1rem;">Total Nilai Transaksi:</th>
                <th class="text-end py-3 font-monospace fw-bold" style="color: var(--navy-dark); font-size:1.15rem;">Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
            </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Batalkan Pesanan (hanya saat Menunggu Pembayaran) -->
<?php if ($pesanan['Status_Pesanan'] === 'Menunggu Pembayaran'): ?>
<div class="card p-3 border d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mb-4 bg-white" style="border-left: 4px solid var(--st-kuning);">
    <div class="text-dark fw-semibold">
        <strong>Batalkan Pesanan:</strong> Pesanan ini masih berstatus <em>Menunggu Pembayaran</em> dan belum diserahkan ke jasa ekspedisi.
    </div>
    <form action="delete.php" method="post" class="m-0"
          onsubmit="return confirm('Apakah Anda yakin ingin membatalkan dan menghapus pesanan #<?= $pesanan['ID_Pesanan'] ?>?')">
        <input type="hidden" name="id_pesanan" value="<?= $pesanan['ID_Pesanan'] ?>">
        <button type="submit" class="btn btn-outline-danger btn-sm px-3">Batalkan &amp; Hapus Pesanan</button>
    </form>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../layout/footer.php'; ?>
