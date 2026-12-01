<?php
// produk/index.php
$judul_halaman = 'Katalog Produk & Varian - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

$pesan_sukses = '';
$pesan_error  = '';

// Proses penambahan kategori baru langsung dari halaman filter
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_kategori') {
    $nama_kategori_baru = trim($_POST['nama_kategori_baru'] ?? '');
    if ($nama_kategori_baru === '') {
        $pesan_error = 'Nama kategori baru tidak boleh kosong.';
    } else {
        $stmt_kat = $conn->prepare("INSERT INTO KATEGORI (Nama_Kategori) VALUES (?)");
        $stmt_kat->bind_param('s', $nama_kategori_baru);
        if ($stmt_kat->execute()) {
            header('Location: index.php?sukses=kategori_ditambah');
            exit;
        } else {
            if ($conn->errno === 1062) {
                $pesan_error = 'Kategori "' . htmlspecialchars($nama_kategori_baru) . '" sudah ada di database.';
            } else {
                $pesan_error = 'Gagal menambahkan kategori: ' . htmlspecialchars($conn->error);
            }
        }
    }
}

if (isset($_GET['sukses'])) {
    $map = [
        'produk_ditambah'   => 'Produk baru berhasil ditambahkan.',
        'produk_diubah'     => 'Data produk berhasil diperbarui.',
        'varian_ditambah'   => 'Varian baru berhasil ditambahkan.',
        'varian_diubah'     => 'Data varian berhasil diperbarui.',
        'varian_dihapus'    => 'Varian berhasil dihapus.',
        'kategori_ditambah' => 'Kategori baru berhasil ditambahkan ke dalam filter dan katalog.',
    ];
    $pesan_sukses = $map[$_GET['sukses']] ?? '';
}
if (isset($_GET['error'])) {
    $map_err = [
        'varian_dipakai' => 'Varian tidak dapat dihapus karena sudah pernah digunakan dalam transaksi pesanan (Foreign Key RESTRICT).',
    ];
    $pesan_error = $map_err[$_GET['error']] ?? htmlspecialchars($_GET['error']);
}

$kategori_filter = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

$kategori_list = [];
$res_kat = $conn->query("SELECT ID_Kategori, Nama_Kategori FROM KATEGORI ORDER BY ID_Kategori");
while ($k = $res_kat->fetch_assoc()) {
    $kategori_list[] = $k;
}

$where_clause = "";
if ($kategori_filter > 0) {
    $where_clause = "WHERE p.ID_Kategori = " . $kategori_filter;
}

$sql = "SELECT p.ID_Produk, p.Nama_Produk, p.ID_Kategori, k.Nama_Kategori,
               p.Persentase_Diskon, p.Batas_Beli_Min, p.Batas_Beli_Maks,
               COUNT(v.Kode_Varian) AS Jumlah_Varian,
               GROUP_CONCAT(CONCAT(v.Warna, ' [', v.Ukuran, ']') SEPARATOR ', ') AS Rincian_Varian_Singkat
        FROM PRODUK p
        JOIN KATEGORI k ON k.ID_Kategori = p.ID_Kategori
        LEFT JOIN VARIAN_PRODUK v ON v.ID_Produk = p.ID_Produk
        $where_clause
        GROUP BY p.ID_Produk, p.ID_Kategori, k.Nama_Kategori, p.Persentase_Diskon, p.Batas_Beli_Min, p.Batas_Beli_Maks
        ORDER BY p.ID_Produk ASC";
$result = $conn->query($sql);

$id_produk_aktif = isset($_GET['id_produk']) ? (int)$_GET['id_produk'] : 0;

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

<?php if ($pesan_sukses): ?>
<div class="alert alert-success alert-dismissible fade show border-0" role="alert" style="border-radius: 4px; background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important;">
    <strong>Berhasil:</strong> <?= $pesan_sukses ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($pesan_error): ?>
<div class="alert alert-danger alert-dismissible fade show border-0" role="alert" style="border-radius: 4px; background-color: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important;">
    <strong>Peringatan:</strong> <?= $pesan_error ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="display-title mb-1" style="font-size: 2rem;">Katalog Produk &amp; Varian</h1>
        <p class="display-sub mb-0">Kelola master pakaian, diskon promo, dan ketersediaan stok fisik per varian.</p>
    </div>
    <div>
        <a href="create.php" class="btn btn-navy px-3 py-2">+ Tambah Produk</a>
    </div>
</div>

<!-- Filter Kategori dengan Fitur Tambah Kategori Baru -->
<div class="card p-3 mb-4 bg-white border">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-bold text-dark me-1" style="font-size: 0.9rem;">Filter Kategori:</span>
            
            <a href="index.php" class="btn btn-sm <?= ($kategori_filter === 0) ? 'btn-navy' : 'btn-outline-secondary' ?> px-3" 
               style="border-radius: 4px;">
                Semua Produk
            </a>
            
            <?php foreach ($kategori_list as $kat): ?>
                <?php $isActive = ($kategori_filter === (int)$kat['ID_Kategori']); ?>
                <a href="index.php?kategori=<?= $kat['ID_Kategori'] ?>" 
                   class="btn btn-sm <?= $isActive ? 'btn-navy' : 'btn-outline-secondary' ?> px-3"
                   style="border-radius: 4px;">
                    <?= htmlspecialchars($kat['Nama_Kategori']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div>
            <!-- Tombol Tambah Kategori -->
            <button type="button" class="btn btn-sm btn-outline-dark px-3" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
                + Kategori
            </button>
        </div>
    </div>
</div>

<!-- Modal Tambah Kategori Baru -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-labelledby="modalTambahKategoriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 4px;">
            <form method="post" action="index.php">
                <input type="hidden" name="action" value="tambah_kategori">
                <div class="modal-header py-3">
                    <h5 class="modal-title fw-bold" id="modalTambahKategoriLabel" style="color: var(--navy-dark); font-size: 1.15rem;">
                        Tambah Kategori Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-4">
                    <label for="nama_kategori_baru" class="form-label fw-semibold text-dark">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nama_kategori_baru" name="nama_kategori_baru" 
                           placeholder="cth: Batik, Sepatu, Gamis, Aksesoris" required maxlength="50">
                    <div class="form-text mt-2 text-muted">Kategori baru akan langsung muncul di bar filter dan formulir input produk.</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy btn-sm px-3">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tabel Daftar Produk -->
<div class="card border mb-4 bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-white" style="background-color: var(--navy-dark); border-bottom: 2px solid var(--yellow-line);">
            <tr>
                <th class="text-center py-3" style="width: 50px;">No</th>
                <th class="py-3">Nama Produk</th>
                <th class="py-3">Kategori</th>
                <th class="text-center py-3" style="width: 120px;">Diskon</th>
                <th class="text-center py-3" style="width: 130px;">Batas Beli</th>
                <th class="py-3">Varian Tersedia</th>
                <th class="text-center py-3" style="width: 200px;">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$result || $result->num_rows === 0): ?>
            <tr>
                <td colspan="7" class="text-center text-muted py-5">
                    <em>Tidak ada produk dalam kategori yang dipilih.</em>
                </td>
            </tr>
            <?php else: ?>
            <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
            <?php 
                $diskon_persen = (int)$row['Persentase_Diskon'];
                $isAktif = ($row['ID_Produk'] == $id_produk_aktif);
            ?>
            <tr class="<?= $isAktif ? 'table-light' : '' ?>" style="<?= $isAktif ? 'border-left: 4px solid var(--yellow-line);' : '' ?>">
                <td class="text-center fw-bold" style="color: #475569;"><?= $no++ ?></td>
                <td>
                    <strong style="color: var(--navy-dark); font-size: 0.92rem;"><?= htmlspecialchars($row['Nama_Produk']) ?></strong>
                </td>
                <td>
                    <span class="tag-kat-solid <?= getTagSolidClass($row['Nama_Kategori']) ?>">
                        <?= htmlspecialchars($row['Nama_Kategori']) ?>
                    </span>
                </td>
                <td class="text-center">
                    <?php if ($diskon_persen > 0): ?>
                        <span class="badge-diskon"><?= $diskon_persen ?>%</span>
                    <?php else: ?>
                        <span class="text-muted fw-bold">-</span>
                    <?php endif; ?>
                </td>
                <!-- Langsung jumlah unit saja tanpa kata Maks. -->
                <td class="text-center fw-bold text-dark" style="font-size: 0.92rem;">
                    <?= $row['Batas_Beli_Maks'] ?> unit
                </td>
                <td>
                    <?php if ($row['Jumlah_Varian'] > 0): ?>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-light text-dark border" style="border-radius: 4px; font-weight: 700; font-size:0.78rem;">
                                <?= $row['Jumlah_Varian'] ?> Varian
                            </span>
                            <span class="text-truncate fw-semibold" style="color: #334155; max-width: 280px; font-size:0.9rem;" title="<?= htmlspecialchars($row['Rincian_Varian_Singkat']) ?>">
                                <?= htmlspecialchars($row['Rincian_Varian_Singkat']) ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark" style="border-radius: 4px; font-size:0.78rem;">Belum ada varian</span>
                    <?php endif; ?>
                </td>
                <td class="text-center" style="white-space:nowrap">
                    <a href="edit.php?id=<?= $row['ID_Produk'] ?>" class="btn btn-sm btn-outline-secondary me-1">Edit</a>
                    <a href="index.php?id_produk=<?= $row['ID_Produk'] ?><?= $kategori_filter ? '&kategori='.$kategori_filter : '' ?>#area-varian" 
                       class="btn btn-sm <?= $isAktif ? 'btn-navy' : 'btn-outline-dark' ?>">
                       <?= $isAktif ? 'Tutup' : 'Rincian Varian' ?>
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// ===================== DETAIL VARIAN =====================
if ($id_produk_aktif > 0):
    $stmt_nama = $conn->prepare("SELECT p.*, k.Nama_Kategori FROM PRODUK p JOIN KATEGORI k ON k.ID_Kategori = p.ID_Kategori WHERE p.ID_Produk = ?");
    $stmt_nama->bind_param('i', $id_produk_aktif);
    $stmt_nama->execute();
    $data_produk = $stmt_nama->get_result()->fetch_assoc();

    if ($data_produk):
        $stmt_v = $conn->prepare("SELECT * FROM VARIAN_PRODUK WHERE ID_Produk = ? ORDER BY Warna, Ukuran");
        $stmt_v->bind_param('i', $id_produk_aktif);
        $stmt_v->execute();
        $result_varian = $stmt_v->get_result();
?>
<div id="area-varian" class="card border mb-5 bg-white overflow-hidden" style="border-top: 4px solid var(--yellow-line);">
    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 border-bottom">
        <div>
            <span class="tag-kat-solid <?= getTagSolidClass($data_produk['Nama_Kategori']) ?> mb-2 d-inline-block">
                <?= htmlspecialchars($data_produk['Nama_Kategori']) ?>
            </span>
            <h3 class="mb-0 fw-bold" style="color: var(--navy-dark); font-size: 1.35rem;">
                Rincian Varian: <?= htmlspecialchars($data_produk['Nama_Produk']) ?>
            </h3>
        </div>
        <div class="d-flex gap-2">
            <a href="create_varian.php?id_produk=<?= $id_produk_aktif ?>" class="btn btn-sm btn-navy">
                + Tambah Varian Baru
            </a>
            <a href="index.php<?= $kategori_filter ? '?kategori='.$kategori_filter : '' ?>" class="btn btn-sm btn-outline-secondary">
                Tutup
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th class="text-center" style="width: 120px;">Kode Varian</th>
                <th>Warna</th>
                <th class="text-center" style="width: 90px;">Ukuran</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-center" style="width: 110px;">Stok Fisik</th>
                <th class="text-end">Berat Paket</th>
                <th>Kode SKU</th>
                <th class="text-center" style="width: 150px;">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($result_varian->num_rows === 0): ?>
            <tr>
                <td colspan="8" class="text-center text-muted py-4">
                    Belum ada varian untuk produk ini.
                </td>
            </tr>
            <?php else: ?>
            <?php while ($v = $result_varian->fetch_assoc()): ?>
            <tr>
                <td class="text-center"><code style="font-size:0.85rem;"><?= htmlspecialchars($v['Kode_Varian']) ?></code></td>
                <td><strong class="text-dark"><?= htmlspecialchars($v['Warna']) ?></strong></td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border px-2 py-1" style="border-radius: 4px; font-weight: 700; font-size:0.8rem;">
                        <?= htmlspecialchars($v['Ukuran']) ?>
                    </span>
                </td>
                <td class="text-end font-monospace fw-bold text-dark">Rp <?= number_format($v['Harga'], 0, ',', '.') ?></td>
                <td class="text-center">
                    <?php if ($v['Stok'] <= 10): ?>
                        <span class="fw-bold" style="color: var(--st-merah); font-size:0.95rem;"><?= $v['Stok'] ?></span>
                    <?php else: ?>
                        <span class="fw-bold text-dark" style="font-size:0.95rem;"><?= $v['Stok'] ?></span>
                    <?php endif; ?>
                </td>
                <td class="text-end text-muted small fw-semibold"><?= number_format($v['Berat_Paket'], 0, ',', '.') ?> g</td>
                <td><code style="font-size:0.85rem;"><?= htmlspecialchars($v['Kode_SKU']) ?></code></td>
                <td class="text-center" style="white-space:nowrap">
                    <a href="edit_varian.php?id_produk=<?= $v['ID_Produk'] ?>&kode_varian=<?= urlencode($v['Kode_Varian']) ?>"
                       class="btn btn-outline-secondary btn-sm me-1">Edit</a>
                    <form action="delete_varian.php" method="post" class="d-inline"
                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus varian <?= htmlspecialchars(addslashes($v['Kode_Varian'])) ?>?')">
                        <input type="hidden" name="id_produk" value="<?= $v['ID_Produk'] ?>">
                        <input type="hidden" name="kode_varian" value="<?= htmlspecialchars($v['Kode_Varian']) ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
    endif;
endif;
?>

<?php include __DIR__ . '/../layout/footer.php'; ?>
