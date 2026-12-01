<?php
// pesanan/create.php
$judul_halaman = 'Buat Pesanan Baru - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

$errors = [];
$id_pengguna       = '';
$alamat_pengiriman = '';
$metode_bayar      = 'Transfer';

// Mode: pilih pembeli terdaftar atau input manual
$mode_pembeli = $_POST['mode_pembeli'] ?? 'pilih';

// Ambil seluruh data pembeli terdaftar
$sql_pembeli = "SELECT b.ID_Pengguna, u.Nama, u.Nomor_HP, b.Alamat_Lengkap
                FROM PEMBELI b
                JOIN PENGGUNA u ON u.ID_Pengguna = b.ID_Pengguna
                ORDER BY u.Nama";
$res_pembeli = $conn->query($sql_pembeli);
$daftar_pembeli = [];
while ($p = $res_pembeli->fetch_assoc()) {
    $daftar_pembeli[] = $p;
}

// Ambil data varian produk beserta diskon produk
$sql_varian = "SELECT v.ID_Produk, v.Kode_Varian, p.Nama_Produk, k.Nama_Kategori,
                      v.Warna, v.Ukuran, v.Harga, v.Stok, v.Kode_SKU,
                      p.Batas_Beli_Min, p.Batas_Beli_Maks, p.Persentase_Diskon
               FROM VARIAN_PRODUK v
               JOIN PRODUK p ON p.ID_Produk = v.ID_Produk
               JOIN KATEGORI k ON k.ID_Kategori = p.ID_Kategori
               WHERE v.Stok > 0
               ORDER BY k.Nama_Kategori, p.Nama_Produk, v.Warna, v.Ukuran";
$res_varian = $conn->query($sql_varian);
$daftar_varian = [];
while ($v = $res_varian->fetch_assoc()) {
    $daftar_varian[] = $v;
}

// Proses submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode_pembeli      = trim($_POST['mode_pembeli'] ?? 'pilih');
    $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $metode_bayar_ui   = trim($_POST['metode_bayar'] ?? 'Transfer');
    $item_keys         = $_POST['item_key'] ?? [];
    $item_qtys         = $_POST['item_qty'] ?? [];

    // Validasi metode bayar (hanya Transfer Bank dan COD)
    if (!in_array($metode_bayar_ui, ['Transfer', 'COD'])) {
        $errors[] = 'Metode pembayaran tidak valid.';
        $metode_bayar_ui = 'Transfer';
    }
    $metode_bayar_db = $metode_bayar_ui;
    $metode_bayar     = $metode_bayar_ui;

    if ($mode_pembeli === 'manual') {
        // Input pembeli baru secara manual
        $nama_baru  = trim($_POST['nama_baru'] ?? '');
        $hp_baru    = trim($_POST['hp_baru'] ?? '');
        $alamat_baru = trim($_POST['alamat_baru_pembeli'] ?? '');

        if ($nama_baru === '') $errors[] = 'Nama pembeli wajib diisi.';
        if (!preg_match('/^[0-9]{10,15}$/', $hp_baru)) $errors[] = 'Nomor HP harus 10–15 digit angka.';
        if ($alamat_baru === '') $errors[] = 'Alamat lengkap pembeli wajib diisi.';
        if ($alamat_pengiriman === '') $errors[] = 'Alamat pengiriman wajib diisi.';

        if (empty($errors)) {
            // Insert PENGGUNA lalu PEMBELI baru
            $stmt_pgn = $conn->prepare("INSERT INTO PENGGUNA (Nama, Nomor_HP) VALUES (?, ?)");
            $stmt_pgn->bind_param('ss', $nama_baru, $hp_baru);
            if ($stmt_pgn->execute()) {
                $id_pengguna = $conn->insert_id;
                $stmt_pbl = $conn->prepare("INSERT INTO PEMBELI (ID_Pengguna, Alamat_Lengkap) VALUES (?, ?)");
                $stmt_pbl->bind_param('is', $id_pengguna, $alamat_baru);
                if (!$stmt_pbl->execute()) {
                    $errors[] = 'Gagal menyimpan data pembeli: ' . $stmt_pbl->error;
                    $id_pengguna = 0;
                }
            } else {
                $errors[] = 'Gagal menyimpan data pengguna: ' . $stmt_pgn->error;
                $id_pengguna = 0;
            }
        }
    } else {
        $id_pengguna = (int)($_POST['id_pengguna'] ?? 0);
        if ($id_pengguna <= 0) $errors[] = 'Silakan pilih Pembeli.';
        if ($alamat_pengiriman === '') $errors[] = 'Alamat pengiriman wajib diisi.';
    }

    // Keranjang barang
    $keranjang_transaksi = [];
    for ($i = 0; $i < count($item_keys); $i++) {
        $key = trim($item_keys[$i] ?? '');
        $qty = (int)($item_qtys[$i] ?? 0);
        if ($key === '' || $qty <= 0) continue;
        $keranjang_transaksi[$key] = ($keranjang_transaksi[$key] ?? 0) + $qty;
    }

    if (empty($keranjang_transaksi)) {
        $errors[] = 'Pesanan harus memuat minimal 1 (satu) barang belanja yang dipilih lengkap.';
    }

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            // 1. Simpan PESANAN
            $stmt_pesanan = $conn->prepare(
                "INSERT INTO PESANAN (ID_Pengguna, Tanggal_Pesan, Status_Pesanan, Alamat_Pengiriman)
                 VALUES (?, NOW(), 'Menunggu Pembayaran', ?)"
            );
            $stmt_pesanan->bind_param('is', $id_pengguna, $alamat_pengiriman);
            if (!$stmt_pesanan->execute()) {
                throw new Exception('Gagal membuat pesanan: ' . $stmt_pesanan->error);
            }
            $id_pesanan_baru = $conn->insert_id;

            // 2. Rincian barang — diskon otomatis jika qty ≤ batas_beli_maks, tanpa diskon jika qty > batas
            $stmt_cek_stok = $conn->prepare(
                "SELECT v.Harga, v.Stok, p.Nama_Produk, v.Warna, v.Ukuran,
                        p.Batas_Beli_Min, p.Batas_Beli_Maks, p.Persentase_Diskon
                 FROM VARIAN_PRODUK v
                 JOIN PRODUK p ON p.ID_Produk = v.ID_Produk
                 WHERE v.ID_Produk = ? AND v.Kode_Varian = ?"
            );

            $stmt_detail = $conn->prepare(
                "INSERT INTO DETAIL_PESANAN (ID_Pesanan, ID_Produk, Kode_Varian, Jumlah, Harga_Satuan)
                 VALUES (?, ?, ?, ?, ?)"
            );

            foreach ($keranjang_transaksi as $key => $jumlah_beli) {
                $pecah = explode('|', $key);
                if (count($pecah) !== 2) {
                    throw new Exception('Format data varian tidak valid.');
                }
                $id_prod = (int)$pecah[0];
                $kd_var  = $pecah[1];

                $stmt_cek_stok->bind_param('is', $id_prod, $kd_var);
                $stmt_cek_stok->execute();
                $data_varian = $stmt_cek_stok->get_result()->fetch_assoc();

                if (!$data_varian) {
                    throw new Exception("Varian $kd_var tidak ditemukan.");
                }

                $nama_barang = $data_varian['Nama_Produk'] . ' (' . $data_varian['Warna'] . ', ' . $data_varian['Ukuran'] . ')';

                // Stok wajib cukup
                if ($jumlah_beli > $data_varian['Stok']) {
                    throw new Exception("Stok untuk $nama_barang tidak mencukupi (tersedia: {$data_varian['Stok']} unit).");
                }
                // Min beli wajib terpenuhi
                if ($jumlah_beli < $data_varian['Batas_Beli_Min']) {
                    throw new Exception("Jumlah beli untuk $nama_barang minimal {$data_varian['Batas_Beli_Min']} unit.");
                }

                // Harga: jika qty > batas beli maks → tanpa diskon (harga normal)
                // jika qty ≤ batas beli maks → terapkan diskon produk
                $harga_dasar = (float)$data_varian['Harga'];
                $diskon_pct  = (float)$data_varian['Persentase_Diskon'];

                if ($jumlah_beli <= $data_varian['Batas_Beli_Maks'] && $diskon_pct > 0) {
                    // Dalam batas → diskon berlaku
                    $harga_terkunci = $harga_dasar * (1 - $diskon_pct / 100);
                } else {
                    // Melebihi batas → harga normal tanpa diskon
                    $harga_terkunci = $harga_dasar;
                }

                $stmt_detail->bind_param('iisid', $id_pesanan_baru, $id_prod, $kd_var, $jumlah_beli, $harga_terkunci);
                if (!$stmt_detail->execute()) {
                    throw new Exception('Gagal menyimpan rincian barang: ' . $stmt_detail->error);
                }
            }

            // 3. Data awal PEMBAYARAN
            $stmt_bayar = $conn->prepare(
                "INSERT INTO PEMBAYARAN (ID_Pesanan, Metode_Bayar, Status_Bayar, Tanggal_Bayar)
                 VALUES (?, ?, 'Menunggu Pembayaran', NULL)"
            );
            $stmt_bayar->bind_param('is', $id_pesanan_baru, $metode_bayar_db);
            if (!$stmt_bayar->execute()) {
                throw new Exception('Gagal membuat data pembayaran: ' . $stmt_bayar->error);
            }

            $conn->commit();
            header("Location: detail.php?id=$id_pesanan_baru&sukses=pesanan_dibuat");
            exit;

        } catch (Exception $ex) {
            $conn->rollback();
            $errors[] = $ex->getMessage();
        }
    }
}

include __DIR__ . '/../layout/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-11">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1" style="color: var(--navy-dark); font-size: 1.85rem; letter-spacing: -0.4px;">
                Buat Pesanan Baru
            </h2>
            <small class="text-muted">Data pembeli, metode pembayaran, dan pemilihan barang belanja bertingkat.</small>
        </div>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr;</a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0" style="border-radius: 8px; background-color: #fef2f2; color: #991b1b;">
        <strong>Perhatian:</strong>
        <ul class="mb-0 mt-1">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="post" id="formPesanan" class="card p-4 p-md-5 bg-white border mb-5">
        
        <!-- BAGIAN 1: PEMBELI -->
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
            <h5 class="mb-0 fw-bold" style="color: var(--navy-dark);">1. Pelanggan &amp; Pengiriman</h5>
            <!-- Toggle mode: pilih terdaftar / input manual -->
            <div class="d-flex gap-2">
                <input type="hidden" name="mode_pembeli" id="mode_pembeli_input" value="<?= htmlspecialchars($mode_pembeli) ?>">
                <button type="button" class="btn btn-sm <?= $mode_pembeli === 'pilih' ? 'btn-navy' : 'btn-outline-secondary' ?>" onclick="setModePembeli('pilih')" id="btn-mode-pilih">
                    Pembeli Terdaftar
                </button>
                <button type="button" class="btn btn-sm <?= $mode_pembeli === 'manual' ? 'btn-navy' : 'btn-outline-secondary' ?>" onclick="setModePembeli('manual')" id="btn-mode-manual">
                    + Pembeli Baru
                </button>
            </div>
        </div>

        <!-- Mode: Pilih Pembeli Terdaftar -->
        <div id="area-pilih-pembeli" style="<?= $mode_pembeli === 'manual' ? 'display:none;' : '' ?>">
            <div class="row g-3 mb-3">
                <div class="col-md-12">
                    <label for="pilih_pembeli" class="form-label fw-semibold">Pilih Akun Pembeli <span class="text-danger">*</span></label>
                    <select class="form-select" id="pilih_pembeli" name="id_pengguna" onchange="onPembeliChanged(this)">
                        <option value="">-- Pilih Pembeli Terdaftar --</option>
                        <?php foreach ($daftar_pembeli as $pb): ?>
                        <option value="<?= $pb['ID_Pengguna'] ?>"
                                data-nama="<?= htmlspecialchars($pb['Nama']) ?>"
                                data-hp="<?= htmlspecialchars($pb['Nomor_HP']) ?>"
                                data-alamat="<?= htmlspecialchars($pb['Alamat_Lengkap']) ?>"
                                <?= ($id_pengguna == $pb['ID_Pengguna']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($pb['Nama']) ?> &mdash; HP: <?= htmlspecialchars($pb['Nomor_HP']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-muted small">Nama Lengkap Pembeli</label>
                    <input type="text" class="form-control bg-light" id="field_nama_pembeli" readonly placeholder="Otomatis terisi setelah memilih akun">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-muted small">Nomor WhatsApp / HP</label>
                    <input type="text" class="form-control bg-light" id="field_nomor_hp" readonly placeholder="Otomatis terisi">
                </div>
            </div>
        </div>

        <!-- Mode: Input Pembeli Baru Manual -->
        <div id="area-manual-pembeli" class="border rounded p-3 mb-3 bg-light" style="<?= $mode_pembeli !== 'manual' ? 'display:none;' : '' ?>">
            <p class="section-label mb-2">Data Pembeli Baru (akan disimpan ke database)</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nama_baru" id="nama_baru"
                           value="<?= htmlspecialchars($_POST['nama_baru'] ?? '') ?>"
                           placeholder="cth: Budi Santoso">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                    <input type="text" class="form-control font-monospace" name="hp_baru" id="hp_baru"
                           value="<?= htmlspecialchars($_POST['hp_baru'] ?? '') ?>"
                           placeholder="cth: 08123456789" maxlength="15">
                    <small class="text-muted">10–15 digit angka.</small>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-semibold small">Alamat Lengkap Pembeli <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="alamat_baru_pembeli" rows="2"
                              placeholder="Alamat domisili pembeli..."><?= htmlspecialchars($_POST['alamat_baru_pembeli'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Alamat Pengiriman & Metode Bayar -->
        <div class="row g-3 mb-4">
            <div class="col-md-7">
                <label for="alamat_pengiriman" class="form-label fw-semibold">Alamat Tujuan Pengiriman <span class="text-danger">*</span></label>
                <textarea class="form-control" id="alamat_pengiriman" name="alamat_pengiriman" rows="2"
                          required placeholder="Alamat lengkap penerima..."><?= htmlspecialchars($alamat_pengiriman) ?></textarea>
            </div>
            <div class="col-md-5">
                <label for="metode_bayar" class="form-label fw-semibold">Metode Pembayaran <span class="text-danger">*</span></label>
                <select class="form-select" id="metode_bayar" name="metode_bayar" required>
                    <option value="Transfer" <?= ($metode_bayar === 'Transfer') ? 'selected' : '' ?>>
                        Transfer Bank
                    </option>
                    <option value="COD" <?= ($metode_bayar === 'COD') ? 'selected' : '' ?>>
                        Bayar di Tempat (COD)
                    </option>
                </select>
                <small class="text-muted mt-1 d-block">Pilihan pembayaran pelanggan saat transaksi.</small>
            </div>
        </div>

        <!-- BAGIAN 2: RINCIAN BARANG BERTINGKAT -->
        <div class="d-flex justify-content-between align-items-center mb-3 pt-3 border-top">
            <div>
                <h5 class="mb-0 fw-bold" style="color: var(--navy-dark);">2. Rincian Barang yang Dipesan</h5>
                <small class="text-muted">Pilih produk, warna, dan ukuran secara runtut. Diskon otomatis untuk pembelian dalam batas; harga normal jika melebihi batas beli.</small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-dark px-3" onclick="tambahBarisKategorik()">
                + Tambah Barang
            </button>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle bg-white mb-0" id="tabelBarang">
                <thead class="table-light">
                <tr>
                    <th style="min-width: 240px;">Produk / Pakaian</th>
                    <th style="width: 160px;">Warna</th>
                    <th style="width: 120px;">Ukuran</th>
                    <th class="text-center" style="width: 90px;">Stok</th>
                    <th class="text-end" style="width: 150px;">Harga Satuan</th>
                    <th class="text-center" style="width: 90px;">Jumlah</th>
                    <th class="text-end" style="width: 160px;">Subtotal</th>
                    <th class="text-center" style="width: 46px;"></th>
                </tr>
                </thead>
                <tbody id="barisContainer">
                    <!-- Baris via JS -->
                </tbody>
                <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="6" class="text-end py-3">Total Belanja:</td>
                    <td class="text-end py-3 font-monospace h5 mb-0" style="color: var(--navy-dark);" id="tampilanTotal">Rp 0</td>
                    <td></td>
                </tr>
                </tfoot>
            </table>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-navy px-4 py-2">
                Simpan &amp; Proses Pesanan
            </button>
            <a href="index.php" class="btn btn-outline-secondary px-3 py-2">Batal</a>
        </div>
    </form>
</div>
</div>

<script>
// Data master varian (dari PHP) — termasuk Persentase_Diskon
const masterVarian = <?= json_encode($daftar_varian) ?>;

const produkMap = {};
masterVarian.forEach(item => {
    if (!produkMap[item.ID_Produk]) {
        produkMap[item.ID_Produk] = {
            id_produk: item.ID_Produk,
            nama_produk: item.Nama_Produk,
            kategori: item.Nama_Kategori,
            varian_list: []
        };
    }
    produkMap[item.ID_Produk].varian_list.push(item);
});

// Mode pembeli: pilih / manual
function setModePembeli(mode) {
    document.getElementById('mode_pembeli_input').value = mode;
    if (mode === 'pilih') {
        document.getElementById('area-pilih-pembeli').style.display = '';
        document.getElementById('area-manual-pembeli').style.display = 'none';
        document.getElementById('btn-mode-pilih').classList.replace('btn-outline-secondary','btn-navy');
        document.getElementById('btn-mode-manual').classList.replace('btn-navy','btn-outline-secondary');
        // Hapus required dari field manual
        ['nama_baru','hp_baru'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.required = false;
        });
        // Set required untuk pilih_pembeli
        document.getElementById('pilih_pembeli').required = true;
    } else {
        document.getElementById('area-pilih-pembeli').style.display = 'none';
        document.getElementById('area-manual-pembeli').style.display = '';
        document.getElementById('btn-mode-manual').classList.replace('btn-outline-secondary','btn-navy');
        document.getElementById('btn-mode-pilih').classList.replace('btn-navy','btn-outline-secondary');
        ['nama_baru','hp_baru'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.required = true;
        });
        document.getElementById('pilih_pembeli').required = false;
    }
}

function onPembeliChanged(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('field_nama_pembeli').value = opt.getAttribute('data-nama') || '';
    document.getElementById('field_nomor_hp').value     = opt.getAttribute('data-hp') || '';
    const alamat = opt.getAttribute('data-alamat') || '';
    if (alamat) document.getElementById('alamat_pengiriman').value = alamat;
}

function tambahBarisKategorik() {
    const tbody = document.getElementById('barisContainer');
    const tr = document.createElement('tr');

    let optProduk = '<option value="">-- Pilih Produk --</option>';
    const kategoriGroups = {};
    Object.values(produkMap).forEach(prod => {
        if (!kategoriGroups[prod.kategori]) kategoriGroups[prod.kategori] = [];
        kategoriGroups[prod.kategori].push(prod);
    });

    for (const [kat, prods] of Object.entries(kategoriGroups)) {
        optProduk += `<optgroup label="${kat}">`;
        prods.forEach(p => {
            optProduk += `<option value="${p.id_produk}">${p.nama_produk}</option>`;
        });
        optProduk += `</optgroup>`;
    }

    tr.innerHTML = `
        <td>
            <select class="form-select form-select-sm select-produk" required onchange="onProdukPilih(this)">
                ${optProduk}
            </select>
            <input type="hidden" name="item_key[]" class="input-hidden-key" value="">
        </td>
        <td>
            <select class="form-select form-select-sm select-warna" disabled required onchange="onWarnaPilih(this)">
                <option value="">-- Warna --</option>
            </select>
        </td>
        <td>
            <select class="form-select form-select-sm select-ukuran" disabled required onchange="onUkuranPilih(this)">
                <option value="">-- Ukuran --</option>
            </select>
        </td>
        <td class="text-center kolom-stok text-muted small">-</td>
        <td class="text-end font-monospace kolom-harga text-muted small">-</td>
        <td>
            <input type="number" name="item_qty[]" class="form-control form-control-sm text-center input-qty" value="1" min="1" disabled required oninput="hitungSubtotalBaris(this)">
        </td>
        <td class="text-end font-monospace fw-bold kolom-subtotal text-dark">Rp 0</td>
        <td class="text-center">
            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="hapusBaris(this)">&times;</button>
        </td>
    `;
    tbody.appendChild(tr);
}

function onProdukPilih(selectProd) {
    const tr = selectProd.closest('tr');
    const idProd = parseInt(selectProd.value) || 0;
    const selectWarna  = tr.querySelector('.select-warna');
    const selectUkuran = tr.querySelector('.select-ukuran');
    const inputKey     = tr.querySelector('.input-hidden-key');
    const inputQty     = tr.querySelector('.input-qty');

    selectWarna.innerHTML = '<option value="">-- Pilih Warna --</option>';
    selectUkuran.innerHTML = '<option value="">-- Pilih Ukuran --</option>';
    selectUkuran.disabled = true;
    inputKey.value = '';
    inputQty.disabled = true;
    tr.querySelector('.kolom-stok').innerText = '-';
    tr.querySelector('.kolom-harga').innerText = '-';
    tr.querySelector('.kolom-subtotal').innerText = 'Rp 0';

    if (!idProd || !produkMap[idProd]) {
        selectWarna.disabled = true;
        hitungTotalBelanja();
        return;
    }

    const varianList = produkMap[idProd].varian_list;
    const warnaUnik = [...new Set(varianList.map(v => v.Warna))];

    warnaUnik.forEach(w => {
        const opt = document.createElement('option');
        opt.value = w;
        opt.textContent = w;
        selectWarna.appendChild(opt);
    });

    selectWarna.disabled = false;
    hitungTotalBelanja();
}

function onWarnaPilih(selectWarna) {
    const tr = selectWarna.closest('tr');
    const selectProd   = tr.querySelector('.select-produk');
    const idProd       = parseInt(selectProd.value) || 0;
    const warnaDipilih = selectWarna.value;
    const selectUkuran = tr.querySelector('.select-ukuran');
    const inputKey     = tr.querySelector('.input-hidden-key');
    const inputQty     = tr.querySelector('.input-qty');

    selectUkuran.innerHTML = '<option value="">-- Pilih Ukuran --</option>';
    inputKey.value = '';
    inputQty.disabled = true;
    tr.querySelector('.kolom-stok').innerText = '-';
    tr.querySelector('.kolom-harga').innerText = '-';
    tr.querySelector('.kolom-subtotal').innerText = 'Rp 0';

    if (!warnaDipilih || !idProd) {
        selectUkuran.disabled = true;
        hitungTotalBelanja();
        return;
    }

    const varianList = produkMap[idProd].varian_list.filter(v => v.Warna === warnaDipilih);
    varianList.forEach(v => {
        const opt = document.createElement('option');
        opt.value = v.Kode_Varian;
        opt.textContent = v.Ukuran;
        opt.setAttribute('data-harga', v.Harga);
        opt.setAttribute('data-stok', v.Stok);
        opt.setAttribute('data-min', v.Batas_Beli_Min);
        opt.setAttribute('data-maks', v.Batas_Beli_Maks);
        opt.setAttribute('data-diskon', v.Persentase_Diskon);
        selectUkuran.appendChild(opt);
    });

    selectUkuran.disabled = false;
    hitungTotalBelanja();
}

function onUkuranPilih(selectUkuran) {
    const tr = selectUkuran.closest('tr');
    const selectProd = tr.querySelector('.select-produk');
    const idProd     = parseInt(selectProd.value) || 0;
    const kodeVarian = selectUkuran.value;
    const inputKey   = tr.querySelector('.input-hidden-key');
    const inputQty   = tr.querySelector('.input-qty');

    if (!kodeVarian) {
        inputKey.value = '';
        inputQty.disabled = true;
        tr.querySelector('.kolom-stok').innerText = '-';
        tr.querySelector('.kolom-harga').innerText = '-';
        tr.querySelector('.kolom-subtotal').innerText = 'Rp 0';
        hitungTotalBelanja();
        return;
    }

    const opt = selectUkuran.options[selectUkuran.selectedIndex];
    const harga  = parseFloat(opt.getAttribute('data-harga')) || 0;
    const stok   = parseInt(opt.getAttribute('data-stok')) || 0;
    const min    = parseInt(opt.getAttribute('data-min')) || 1;
    const maks   = parseInt(opt.getAttribute('data-maks')) || 10;
    const diskon = parseFloat(opt.getAttribute('data-diskon')) || 0;

    inputKey.value = idProd + '|' + kodeVarian;
    inputQty.disabled = false;
    inputQty.min = min;
    // Tidak lagi membatasi max ke batas_maks — boleh > maks, tapi harga tanpa diskon
    inputQty.max = stok;
    if (parseInt(inputQty.value) < min) inputQty.value = min;

    tr.querySelector('.kolom-stok').innerText = stok + ' unit';

    // Tampilkan harga efektif sesuai qty saat ini
    hitungSubtotalBaris(inputQty);
}

function hitungHargaEfektif(harga, diskon, qty, maks) {
    // Jika qty dalam batas beli maksimal → harga dengan diskon
    // Jika qty melebihi batas beli maksimal → harga normal (tanpa diskon)
    if (qty <= maks && diskon > 0) {
        return harga * (1 - diskon / 100);
    }
    return harga;
}

function hitungSubtotalBaris(inputQty) {
    const tr = inputQty.closest('tr');
    const selectUkuran = tr.querySelector('.select-ukuran');
    if (!selectUkuran || selectUkuran.selectedIndex <= 0) return;

    const opt    = selectUkuran.options[selectUkuran.selectedIndex];
    const harga  = parseFloat(opt.getAttribute('data-harga')) || 0;
    const diskon = parseFloat(opt.getAttribute('data-diskon')) || 0;
    const maks   = parseInt(opt.getAttribute('data-maks')) || 9999;
    const qty    = parseInt(inputQty.value) || 0;

    const hargaEfektif = hitungHargaEfektif(harga, diskon, qty, maks);

    // Tampilkan harga satuan efektif
    let labelHarga = 'Rp ' + hargaEfektif.toLocaleString('id-ID');
    if (qty > maks && diskon > 0) {
        labelHarga += ' <span style="color:#94a3b8;font-size:0.75rem;">(normal)</span>';
    } else if (diskon > 0) {
        labelHarga += ` <span style="color:#15803d;font-size:0.75rem;">-${diskon}%</span>`;
    }
    tr.querySelector('.kolom-harga').innerHTML = labelHarga;

    const subtotal = hargaEfektif * qty;
    tr.querySelector('.kolom-subtotal').innerText = 'Rp ' + subtotal.toLocaleString('id-ID');

    hitungTotalBelanja();
}

function hitungTotalBelanja() {
    let grandTotal = 0;
    document.querySelectorAll('#barisContainer tr').forEach(tr => {
        const inputKey     = tr.querySelector('.input-hidden-key');
        const selectUkuran = tr.querySelector('.select-ukuran');
        const inputQty     = tr.querySelector('.input-qty');

        if (inputKey && inputKey.value !== '' && selectUkuran && selectUkuran.selectedIndex > 0) {
            const opt    = selectUkuran.options[selectUkuran.selectedIndex];
            const harga  = parseFloat(opt.getAttribute('data-harga')) || 0;
            const diskon = parseFloat(opt.getAttribute('data-diskon')) || 0;
            const maks   = parseInt(opt.getAttribute('data-maks')) || 9999;
            const qty    = parseInt(inputQty.value) || 0;
            const hargaEfektif = hitungHargaEfektif(harga, diskon, qty, maks);
            grandTotal += hargaEfektif * qty;
        }
    });
    document.getElementById('tampilanTotal').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
}

function hapusBaris(btn) {
    const tbody = document.getElementById('barisContainer');
    if (tbody.children.length > 1) {
        btn.closest('tr').remove();
        hitungTotalBelanja();
    } else {
        alert('Minimal harus ada 1 baris barang belanja.');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    tambahBarisKategorik();
    // Inisialisasi mode pembeli
    setModePembeli('<?= $mode_pembeli ?>');
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
