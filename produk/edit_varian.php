<?php
// produk/edit_varian.php
$judul_halaman = 'Edit Varian Produk - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

$id_produk   = isset($_GET['id_produk']) ? (int)$_GET['id_produk'] : 0;
$kode_varian = trim($_GET['kode_varian'] ?? '');
if (isset($_POST['id_produk']))   $id_produk   = (int)$_POST['id_produk'];
if (isset($_POST['kode_varian'])) $kode_varian = trim($_POST['kode_varian']);

$stmt = $conn->prepare(
    "SELECT v.*, p.Nama_Produk
     FROM VARIAN_PRODUK v
     JOIN PRODUK p ON p.ID_Produk = v.ID_Produk
     WHERE v.ID_Produk = ? AND v.Kode_Varian = ?"
);
$stmt->bind_param('is', $id_produk, $kode_varian);
$stmt->execute();
$varian = $stmt->get_result()->fetch_assoc();

if (!$varian) {
    header('Location: index.php');
    exit;
}

$warna       = $varian['Warna'];
$ukuran      = $varian['Ukuran'];
$harga       = $varian['Harga'];
$stok        = $varian['Stok'];
$berat_paket = $varian['Berat_Paket'];
$kode_sku    = $varian['Kode_SKU'];
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $warna       = trim($_POST['warna'] ?? '');
    $ukuran      = trim($_POST['ukuran'] ?? '');
    $harga       = trim($_POST['harga'] ?? '');
    $stok        = trim($_POST['stok'] ?? '0');
    $berat_paket = trim($_POST['berat_paket'] ?? '');
    $kode_sku    = trim($_POST['kode_sku'] ?? '');

    if ($warna === '')  $errors[] = 'Warna wajib diisi.';
    if ($ukuran === '') $errors[] = 'Ukuran wajib diisi.';
    if (!is_numeric($harga) || (float)$harga <= 0) {
        $errors[] = 'Harga harus berupa angka lebih dari 0.';
    }
    if (!is_numeric($stok) || (int)$stok < 0) {
        $errors[] = 'Stok tidak boleh bernilai negatif.';
    }
    if (!is_numeric($berat_paket) || (int)$berat_paket <= 0) {
        $errors[] = 'Berat Paket harus lebih dari 0 gram.';
    }
    if ($kode_sku === '') $errors[] = 'Kode SKU wajib diisi.';

    if (empty($errors)) {
        $stmt_cek = $conn->prepare(
            "SELECT COUNT(*) AS ada FROM VARIAN_PRODUK
             WHERE Kode_SKU = ? AND NOT (ID_Produk = ? AND Kode_Varian = ?)"
        );
        $stmt_cek->bind_param('sis', $kode_sku, $id_produk, $kode_varian);
        $stmt_cek->execute();
        if ($stmt_cek->get_result()->fetch_assoc()['ada'] > 0) {
            $errors[] = 'Kode SKU "' . htmlspecialchars($kode_sku) . '" sudah digunakan oleh varian lain.';
        }
    }

    if (empty($errors)) {
        $harga_dbl = (float)$harga;
        $stok_int  = (int)$stok;
        $berat_int = (int)$berat_paket;

        $stmt_upd = $conn->prepare(
            "UPDATE VARIAN_PRODUK SET
                Warna = ?, Ukuran = ?, Harga = ?, Stok = ?,
                Berat_Paket = ?, Kode_SKU = ?
             WHERE ID_Produk = ? AND Kode_Varian = ?"
        );
        $stmt_upd->bind_param('ssdiisis',
            $warna, $ukuran, $harga_dbl, $stok_int,
            $berat_int, $kode_sku, $id_produk, $kode_varian
        );

        if ($stmt_upd->execute()) {
            header("Location: index.php?id_produk=$id_produk&sukses=varian_diubah#area-varian");
            exit;
        } else {
            $errno = $conn->errno;
            $errmsg = $conn->error;
            if ($errno === 1062) {
                $errors[] = 'Kode SKU sudah digunakan oleh varian lain.';
            } elseif ($errno === 3819) {
                if (strpos($errmsg, 'chk_varian_harga') !== false) {
                    $errors[] = 'Harga harus lebih dari 0.';
                } elseif (strpos($errmsg, 'chk_varian_stok') !== false) {
                    $errors[] = 'Stok tidak boleh bernilai negatif.';
                } elseif (strpos($errmsg, 'chk_varian_berat') !== false) {
                    $errors[] = 'Berat paket harus lebih dari 0 gram.';
                } else {
                    $errors[] = 'Data tidak memenuhi aturan validasi database.';
                }
            } else {
                $errors[] = 'Gagal memperbarui data varian: ' . htmlspecialchars($errmsg);
            }
        }
    }
}

include __DIR__ . '/../layout/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-8">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1" style="color: var(--navy-dark);">Edit Varian: <code><?= htmlspecialchars($varian['Kode_Varian']) ?></code></h2>
            <small class="text-muted">Produk Induk: <strong><?= htmlspecialchars($varian['Nama_Produk']) ?></strong></small>
        </div>
        <a href="index.php?id_produk=<?= $id_produk ?>#area-varian" class="btn btn-outline-secondary btn-sm" title="Kembali">&larr;</a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
        <strong>Terjadi kesalahan:</strong>
        <ul class="mb-0 mt-1">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="post" class="card p-4 p-md-5 border-0 shadow-sm bg-white mb-5" style="border-top: 4px solid var(--yellow-line) !important;">
        <input type="hidden" name="id_produk" value="<?= $id_produk ?>">
        <input type="hidden" name="kode_varian" value="<?= htmlspecialchars($kode_varian) ?>">

        <div class="mb-3">
            <label class="form-label text-muted fw-semibold">Kode Varian (Bagian Kunci Utama)</label>
            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($kode_varian) ?>" disabled>
            <div class="form-text">Kode Varian tidak dapat diubah karena merupakan bagian dari kunci utama fisik.</div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="warna" class="form-label fw-semibold">Warna <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="warna" name="warna"
                       value="<?= htmlspecialchars($warna) ?>" required maxlength="30">
            </div>
            <div class="col-md-6">
                <label for="ukuran" class="form-label fw-semibold">Ukuran <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="ukuran" name="ukuran"
                       value="<?= htmlspecialchars($ukuran) ?>" required maxlength="10">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="harga" class="form-label fw-semibold">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="harga" name="harga"
                       value="<?= htmlspecialchars($harga) ?>" required min="1" step="0.01">
            </div>
            <div class="col-md-4">
                <label for="stok" class="form-label fw-semibold">Stok Fisik <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="stok" name="stok"
                       value="<?= htmlspecialchars($stok) ?>" required min="0">
            </div>
            <div class="col-md-4">
                <label for="berat_paket" class="form-label fw-semibold">Berat Paket (gram) <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="berat_paket" name="berat_paket"
                       value="<?= htmlspecialchars($berat_paket) ?>" required min="1">
            </div>
        </div>

        <div class="mb-4">
            <label for="kode_sku" class="form-label fw-semibold">Kode SKU <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="kode_sku" name="kode_sku"
                   value="<?= htmlspecialchars($kode_sku) ?>" required maxlength="30">
            <div class="form-text">Kode SKU harus unik di seluruh varian produk.</div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-navy px-4 py-2 shadow-sm">Simpan Perubahan</button>
            <a href="index.php?id_produk=<?= $id_produk ?>#area-varian" class="btn btn-outline-secondary px-3 py-2">Batal</a>
        </div>
    </form>
</div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
