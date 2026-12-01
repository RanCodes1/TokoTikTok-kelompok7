<?php
// produk/create_varian.php
$judul_halaman = 'Tambah Varian Baru - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

$id_produk = isset($_GET['id_produk']) ? (int)$_GET['id_produk'] : 0;
if (isset($_POST['id_produk'])) $id_produk = (int)$_POST['id_produk'];

$stmt_p = $conn->prepare("SELECT ID_Produk, Nama_Produk FROM PRODUK WHERE ID_Produk = ?");
$stmt_p->bind_param('i', $id_produk);
$stmt_p->execute();
$produk = $stmt_p->get_result()->fetch_assoc();

if (!$produk) {
    header('Location: index.php');
    exit;
}

// Cek awalan SKU dari varian yang sudah ada untuk produk ini
$stmt_sku = $conn->prepare("SELECT Kode_SKU FROM VARIAN_PRODUK WHERE ID_Produk = ? LIMIT 1");
$stmt_sku->bind_param('i', $id_produk);
$stmt_sku->execute();
$existing_sku = $stmt_sku->get_result()->fetch_assoc();

$prefix_sku = '';
if ($existing_sku && strpos($existing_sku['Kode_SKU'], '-') !== false) {
    $parts = explode('-', $existing_sku['Kode_SKU']);
    $prefix_sku = strtoupper($parts[0]);
} else {
    // Generate akronim dari nama produk (cth: "Kaos Oversize Polos" -> "KOP")
    $words = preg_split('/\s+/', $produk['Nama_Produk']);
    foreach ($words as $w) {
        $prefix_sku .= strtoupper(substr($w, 0, 1));
    }
}

$kode_varian = '';
$warna       = '';
$ukuran      = '';
$harga       = '';
$stok        = '0';
$berat_paket = '';
$kode_sku    = '';
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_varian = trim($_POST['kode_varian'] ?? '');
    $warna       = trim($_POST['warna'] ?? '');
    $ukuran      = trim($_POST['ukuran'] ?? '');
    $harga       = trim($_POST['harga'] ?? '');
    $stok        = trim($_POST['stok'] ?? '0');
    $berat_paket = trim($_POST['berat_paket'] ?? '');
    $kode_sku    = trim($_POST['kode_sku'] ?? '');

    if ($kode_varian === '') $errors[] = 'Kode Varian wajib diisi.';
    if (strlen($kode_varian) > 10) $errors[] = 'Kode Varian maksimal 10 karakter.';
    if ($warna === '')       $errors[] = 'Warna wajib diisi.';
    if ($ukuran === '')      $errors[] = 'Ukuran wajib diisi.';
    if (!is_numeric($harga) || (float)$harga <= 0) {
        $errors[] = 'Harga harus berupa angka lebih dari 0.';
    }
    if (!is_numeric($stok) || (int)$stok < 0) {
        $errors[] = 'Stok tidak boleh bernilai negatif.';
    }
    if (!is_numeric($berat_paket) || (int)$berat_paket <= 0) {
        $errors[] = 'Berat Paket harus berupa angka lebih dari 0 (dalam satuan gram).';
    }
    if ($kode_sku === '')    $errors[] = 'Kode SKU wajib diisi.';
    if (strlen($kode_sku) > 30) $errors[] = 'Kode SKU maksimal 30 karakter.';

    if (empty($errors)) {
        $stmt_cek = $conn->prepare("SELECT COUNT(*) AS ada FROM VARIAN_PRODUK WHERE Kode_SKU = ?");
        $stmt_cek->bind_param('s', $kode_sku);
        $stmt_cek->execute();
        if ($stmt_cek->get_result()->fetch_assoc()['ada'] > 0) {
            $errors[] = 'Kode SKU "' . htmlspecialchars($kode_sku) . '" sudah digunakan oleh varian lain. Silakan gunakan SKU yang unik.';
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO VARIAN_PRODUK
                (ID_Produk, Kode_Varian, Warna, Ukuran, Harga, Stok, Berat_Paket, Kode_SKU)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $harga_dbl = (float)$harga;
        $stok_int  = (int)$stok;
        $berat_int = (int)$berat_paket;

        $stmt->bind_param('isssdiis',
            $id_produk, $kode_varian, $warna, $ukuran,
            $harga_dbl, $stok_int, $berat_int, $kode_sku
        );

        if ($stmt->execute()) {
            header("Location: index.php?id_produk=$id_produk&sukses=varian_ditambah#area-varian");
            exit;
        } else {
            $errno = $conn->errno;
            $errmsg = $conn->error;
            if ($errno === 1062) {
                if (strpos($errmsg, 'PRIMARY') !== false) {
                    $errors[] = 'Kode Varian "' . htmlspecialchars($kode_varian) . '" sudah ada untuk produk ini.';
                } else {
                    $errors[] = 'Duplikasi data terdeteksi pada database.';
                }
            } else {
                $errors[] = 'Gagal menyimpan varian: ' . htmlspecialchars($errmsg);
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
            <h1 class="display-title mb-1" style="font-size: 2rem;">Tambah Varian Baru</h1>
            <p class="display-sub mb-0">Untuk Produk: <strong><?= htmlspecialchars($produk['Nama_Produk']) ?></strong> (ID: #<?= $id_produk ?>)</p>
        </div>
        <a href="index.php?id_produk=<?= $id_produk ?>#area-varian" class="btn btn-outline-secondary btn-sm" title="Kembali">&larr;</a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" style="border-left: 4px solid #ef4444 !important;">
        <strong>Terjadi kesalahan input:</strong>
        <ul class="mb-0 mt-1">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="post" class="card p-4 p-md-5 border-0 shadow-sm bg-white mb-5" style="border-top: 4px solid var(--yellow-line) !important; border-radius: 6px;">
        <input type="hidden" name="id_produk" value="<?= $id_produk ?>">

        <div class="alert alert-light border d-flex align-items-center justify-content-between mb-4 py-2" style="border-radius: 6px;">
            <span class="small fw-semibold text-dark">
                💡 <strong>Fitur Otomatis:</strong> Ketik <em>Warna</em> dan <em>Ukuran</em>, sistem akan membuat saran <strong>Kode Varian</strong> dan <strong>Kode SKU</strong> secara otomatis.
            </span>
            <span class="badge bg-navy text-white px-2 py-1">Prefix SKU: <?= htmlspecialchars($prefix_sku) ?></span>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="warna" class="form-label fw-bold" style="color: var(--navy-dark);">Warna <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="warna" name="warna"
                       value="<?= htmlspecialchars($warna) ?>" required maxlength="30"
                       placeholder="cth: Hitam, Biru, Merah" oninput="autoGenerateKode()">
            </div>
            <div class="col-md-4">
                <label for="ukuran" class="form-label fw-bold" style="color: var(--navy-dark);">Ukuran <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="ukuran" name="ukuran"
                       value="<?= htmlspecialchars($ukuran) ?>" required maxlength="10"
                       placeholder="cth: M, L, XL, 30, 32" oninput="autoGenerateKode()">
            </div>
            <div class="col-md-4">
                <label for="kode_varian" class="form-label fw-bold" style="color: var(--navy-dark);">Kode Varian <span class="text-danger">*</span></label>
                <input type="text" class="form-control font-monospace" id="kode_varian" name="kode_varian"
                       value="<?= htmlspecialchars($kode_varian) ?>" required maxlength="10"
                       placeholder="cth: M-HTM">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="harga" class="form-label fw-bold" style="color: var(--navy-dark);">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                <input type="number" class="form-control font-monospace" id="harga" name="harga"
                       value="<?= htmlspecialchars($harga) ?>" required min="1" step="0.01" placeholder="85000">
            </div>
            <div class="col-md-4">
                <label for="stok" class="form-label fw-bold" style="color: var(--navy-dark);">Stok Awal Fisik <span class="text-danger">*</span></label>
                <input type="number" class="form-control font-monospace" id="stok" name="stok"
                       value="<?= htmlspecialchars($stok) ?>" required min="0" placeholder="20">
            </div>
            <div class="col-md-4">
                <label for="berat_paket" class="form-label fw-bold" style="color: var(--navy-dark);">Berat Paket (gram) <span class="text-danger">*</span></label>
                <input type="number" class="form-control font-monospace" id="berat_paket" name="berat_paket"
                       value="<?= htmlspecialchars($berat_paket) ?>" required min="1" placeholder="250">
            </div>
        </div>

        <div class="mb-4">
            <label for="kode_sku" class="form-label fw-bold" style="color: var(--navy-dark);">Kode SKU Unik <span class="text-danger">*</span></label>
            <input type="text" class="form-control font-monospace" id="kode_sku" name="kode_sku"
                   value="<?= htmlspecialchars($kode_sku) ?>" required maxlength="30"
                   placeholder="cth: KOP-M-HTM">
            <div class="form-text text-muted">Kode SKU harus bersifat unik di seluruh katalog toko.</div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-navy px-4 py-2">Simpan Varian</button>
            <a href="index.php?id_produk=<?= $id_produk ?>#area-varian" class="btn btn-outline-secondary px-3 py-2">Batal</a>
        </div>
    </form>
</div>
</div>

<script>
const prefixSKU = <?= json_encode($prefix_sku) ?>;

// Peta singkatan warna baku
const kamusWarna = {
    'hitam': 'HTM',
    'putih': 'PTH',
    'merah': 'MRH',
    'biru': 'BRU',
    'navy': 'NVY',
    'abu': 'ABU',
    'abu-abu': 'ABU',
    'khaki': 'KHK',
    'pink': 'PNK',
    'merah muda': 'PNK',
    'hijau': 'HJU',
    'kuning': 'KNG',
    'cokelat': 'CKL',
    'coklat': 'CKL'
};

function autoGenerateKode() {
    const warnaVal  = document.getElementById('warna').value.trim();
    const ukuranVal = document.getElementById('ukuran').value.trim().toUpperCase();
    
    if (!warnaVal && !ukuranVal) return;

    let kodeWarna = '';
    const lowWarna = warnaVal.toLowerCase();

    if (kamusWarna[lowWarna]) {
        kodeWarna = kamusWarna[lowWarna];
    } else if (warnaVal.length >= 3) {
        // Ambil 3 karakter pertama huruf besar
        kodeWarna = warnaVal.substring(0, 3).toUpperCase();
    } else {
        kodeWarna = warnaVal.toUpperCase();
    }

    if (ukuranVal && kodeWarna) {
        const generatedVarian = ukuranVal + '-' + kodeWarna;
        const generatedSKU    = prefixSKU + '-' + ukuranVal + '-' + kodeWarna;

        document.getElementById('kode_varian').value = generatedVarian;
        document.getElementById('kode_sku').value    = generatedSKU;
    }
}
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
