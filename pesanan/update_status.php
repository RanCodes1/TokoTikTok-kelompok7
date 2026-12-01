<?php
// pesanan/update_status.php
$judul_halaman = 'Ubah Status Pesanan - TikTok Shop by Nenikartika';
require_once __DIR__ . '/../config/db.php';

$id_pesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (isset($_POST['id_pesanan'])) $id_pesanan = (int)$_POST['id_pesanan'];

if ($id_pesanan <= 0) {
    header('Location: index.php');
    exit;
}

$urutan_status = [
    'Menunggu Pembayaran',
    'Diproses',
    'Dikemas',
    'Dikirim',
    'Selesai'
];

$stmt = $conn->prepare(
    "SELECT p.ID_Pesanan, p.Tanggal_Pesan, p.Status_Pesanan, u.Nama AS Nama_Pembeli,
            g.Nama_Ekspedisi, g.Nomor_Resi, g.Status_Paket
     FROM PESANAN p
     JOIN PEMBELI b ON b.ID_Pengguna = p.ID_Pengguna
     JOIN PENGGUNA u ON u.ID_Pengguna = b.ID_Pengguna
     LEFT JOIN PENGIRIMAN g ON g.ID_Pesanan = p.ID_Pesanan
     WHERE p.ID_Pesanan = ?"
);
$stmt->bind_param('i', $id_pesanan);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header('Location: index.php');
    exit;
}

$status_sekarang   = $pesanan['Status_Pesanan'];
$index_sekarang    = array_search($status_sekarang, $urutan_status);
$status_berikutnya = ($index_sekarang !== false && $index_sekarang < count($urutan_status) - 1)
                    ? $urutan_status[$index_sekarang + 1]
                    : null;

$error_pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status_baru    = trim($_POST['status_baru'] ?? '');
    $nama_ekspedisi = trim($_POST['nama_ekspedisi'] ?? '');
    $nomor_resi     = trim($_POST['nomor_resi'] ?? '');

    if (!in_array($status_baru, $urutan_status)) {
        $error_pesan = 'Status yang dipilih tidak valid.';
    } elseif ($status_baru === $status_sekarang) {
        $error_pesan = 'Status pesanan tidak mengalami perubahan.';
    } else {
        if ($status_baru === 'Dikirim' && empty($nomor_resi)) {
            $error_pesan = 'Nomor Resi wajib diisi saat mengubah status pesanan menjadi "Dikirim" sesuai aturan pelacakan kurir.';
        }

        if (empty($error_pesan)) {
            $conn->begin_transaction();
            try {
                $stmt_upd = $conn->prepare("UPDATE PESANAN SET Status_Pesanan = ? WHERE ID_Pesanan = ?");
                $stmt_upd->bind_param('si', $status_baru, $id_pesanan);

                if (!$stmt_upd->execute()) {
                    $err_sql = $conn->error;
                    if (strpos($err_sql, 'Status pesanan harus berurutan') !== false || $conn->sqlstate === '45000') {
                        throw new Exception('Perubahan status ditolak oleh database. Status pesanan wajib bergerak maju satu tahap sesuai urutan: '
                                     . '<strong>Menunggu Pembayaran &rarr; Diproses &rarr; Dikemas &rarr; Dikirim &rarr; Selesai</strong>.');
                    } else {
                        throw new Exception('Gagal memperbarui status: ' . $err_sql);
                    }
                }

                if ($status_baru === 'Dikemas' || $status_baru === 'Dikirim') {
                    $status_paket  = ($status_baru === 'Dikirim') ? 'Dikirim' : 'Menunggu Pengiriman';
                    $ekspedisi_val = ($nama_ekspedisi !== '') ? $nama_ekspedisi : ($pesanan['Nama_Ekspedisi'] ?? 'J&T Express');
                    $resi_val      = ($nomor_resi !== '') ? $nomor_resi : ($pesanan['Nomor_Resi'] ?? null);
                    $tgl_kirim     = ($status_baru === 'Dikirim') ? date('Y-m-d H:i:s') : null;

                    $stmt_cek_kirim = $conn->prepare("SELECT ID_Pengiriman FROM PENGIRIMAN WHERE ID_Pesanan = ?");
                    $stmt_cek_kirim->bind_param('i', $id_pesanan);
                    $stmt_cek_kirim->execute();
                    $ada_kirim = $stmt_cek_kirim->get_result()->fetch_assoc();

                    if ($ada_kirim) {
                        $stmt_upd_kirim = $conn->prepare(
                            "UPDATE PENGIRIMAN SET
                                Nama_Ekspedisi = ?, Nomor_Resi = ?, Status_Paket = ?,
                                Tanggal_Kirim = COALESCE(Tanggal_Kirim, ?)
                             WHERE ID_Pesanan = ?"
                        );
                        $stmt_upd_kirim->bind_param('ssssi', $ekspedisi_val, $resi_val, $status_paket, $tgl_kirim, $id_pesanan);
                        if (!$stmt_upd_kirim->execute()) {
                            throw new Exception('Gagal memperbarui data ekspedisi: ' . $stmt_upd_kirim->error);
                        }
                    } else {
                        $stmt_ins_kirim = $conn->prepare(
                            "INSERT INTO PENGIRIMAN (ID_Pesanan, Nama_Ekspedisi, Nomor_Resi, Status_Paket, Tanggal_Kirim)
                             VALUES (?, ?, ?, ?, ?)"
                        );
                        $stmt_ins_kirim->bind_param('issss', $id_pesanan, $ekspedisi_val, $resi_val, $status_paket, $tgl_kirim);
                        if (!$stmt_ins_kirim->execute()) {
                            throw new Exception('Gagal mencatat data pengiriman: ' . $stmt_ins_kirim->error);
                        }
                    }
                } elseif ($status_baru === 'Selesai') {
                    $tgl_terima = date('Y-m-d H:i:s');
                    $conn->query("UPDATE PENGIRIMAN SET Status_Paket = 'Diterima', Tanggal_Diterima = '$tgl_terima' WHERE ID_Pesanan = $id_pesanan");
                }

                $conn->commit();
                header("Location: detail.php?id=$id_pesanan&sukses=status_diperbarui");
                exit;

            } catch (Exception $ex) {
                $conn->rollback();
                $error_pesan = $ex->getMessage();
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
            <h1 class="display-title mb-1" style="font-size: 2rem;">Perbarui Status Pesanan</h1>
            <p class="display-sub mb-0">Pesanan: <strong>#<?= $pesanan['ID_Pesanan'] ?></strong> &bull; Pembeli: <strong><?= htmlspecialchars($pesanan['Nama_Pembeli']) ?></strong></p>
        </div>
        <a href="detail.php?id=<?= $id_pesanan ?>" class="btn btn-outline-secondary btn-sm" title="Kembali">&larr;</a>
    </div>

    <!-- Stepper -->
    <div class="card p-4 mb-4 bg-white border">
        <p class="section-label mb-0">Alur Progres Tahapan:</p>
        <div class="stepper-container">
            <?php 
                $pct = $index_sekarang > 0 ? ($index_sekarang / (count($urutan_status) - 1)) * 100 : 0;
            ?>
            <div class="stepper-line-active" style="width: calc(<?= $pct ?>% - 20px);"></div>

            <?php foreach ($urutan_status as $idx => $st): ?>
                <?php 
                    $isCompleted = ($idx < $index_sekarang);
                    $isActive    = ($idx === $index_sekarang);
                    $stateClass  = $isCompleted ? 'completed' : ($isActive ? 'active' : 'pending');
                ?>
                <div class="step-item step-color-<?= $idx ?> <?= $stateClass ?>">
                    <div class="step-circle">
                        <?php if ($isCompleted): ?>✓<?php else: ?><?= $idx + 1 ?><?php endif; ?>
                    </div>
                    <div class="step-label"><?= $st ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($error_pesan): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0" role="alert" style="border-radius: 4px; background-color: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important;">
        <strong>Peringatan Validasi:</strong><br>
        <?= $error_pesan ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="post" class="card p-4 p-md-5 bg-white border mb-5">
        <input type="hidden" name="id_pesanan" value="<?= $id_pesanan ?>">

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label text-dark fw-bold small">ID Transaksi Pesanan</label>
                <input type="text" class="form-control bg-light font-monospace fw-bold" value="#<?= $pesanan['ID_Pesanan'] ?>" readonly>
            </div>
            <div class="col-md-6">
                <label class="form-label text-dark fw-bold small">Nama Pembeli</label>
                <input type="text" class="form-control bg-light fw-bold" value="<?= htmlspecialchars($pesanan['Nama_Pembeli']) ?>" readonly>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label text-dark fw-bold small">Status Saat Ini</label>
            <div>
                <?php
                $clsCurrent = 'badge-st-menunggu';
                if ($status_sekarang === 'Diproses') $clsCurrent = 'badge-st-diproses';
                if ($status_sekarang === 'Dikemas') $clsCurrent = 'badge-st-dikemas';
                if ($status_sekarang === 'Dikirim') $clsCurrent = 'badge-st-dikirim';
                if ($status_sekarang === 'Selesai') $clsCurrent = 'badge-st-selesai';
                ?>
                <span class="<?= $clsCurrent ?>" style="font-size: 0.93rem;">
                    <?= htmlspecialchars($status_sekarang) ?>
                </span>
            </div>
        </div>

        <?php if ($status_sekarang === 'Selesai'): ?>
        <div class="alert alert-success border-0 mb-0" style="border-radius: 4px; background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important;">
            <strong>Pesanan Telah Tuntas:</strong> Pesanan ini telah mencapai status akhir <strong>Selesai</strong> dan seluruh tahapan operasional telah terpenuhi.
        </div>
        <div class="mt-3">
            <a href="detail.php?id=<?= $id_pesanan ?>" class="btn btn-outline-secondary">Kembali</a>
        </div>
        <?php else: ?>
        
        <div class="mb-4">
            <label for="status_baru" class="form-label fw-bold" style="color: var(--navy-dark); font-size: 1.05rem;">
                Pilih Tahapan Status Baru <span class="text-danger">*</span>
            </label>
            <select class="form-select form-select-lg" id="status_baru" name="status_baru" required onchange="toggleEkspedisi(this)">
                <option value="">-- Pilih Status --</option>
                <?php foreach ($urutan_status as $st): ?>
                <option value="<?= $st ?>" <?= ($st === $status_berikutnya) ? 'selected' : '' ?>>
                    <?= $st ?><?= ($st === $status_berikutnya) ? ' >' : '' ?>
                </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text mt-2 text-dark small fw-semibold">
                Database memiliki trigger <code>trg_pesanan_urutan_status</code> yang hanya mengizinkan transisi maju satu tingkat sesuai alur operasional.
            </div>
        </div>

        <!-- Opsi Ekspedisi & Resi -->
        <div id="box-ekspedisi" class="p-3 mb-4 border bg-light" style="border-radius: 4px; border-left: 4px solid var(--navy-dark) !important; display: none;">
            <h6 class="fw-bold mb-2 text-dark">Pengaturan Jasa Ekspedisi &amp; Resi Pengiriman:</h6>
            <small class="text-muted d-block mb-3">Lengkapi informasi ekspedisi saat paket mulai dikemas atau diserahkan ke kurir.</small>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama_ekspedisi" class="form-label fw-bold small">Pilih Jasa Ekspedisi</label>
                    <select class="form-select" id="nama_ekspedisi" name="nama_ekspedisi">
                        <?php 
                        $eksp_list = ['J&T Express', 'JNE', 'SiCepat', 'AnterAja', 'Ninja Xpress', 'SPX Express'];
                        $curEksp = $pesanan['Nama_Ekspedisi'] ?? 'J&T Express';
                        ?>
                        <?php foreach ($eksp_list as $ek): ?>
                        <option value="<?= $ek ?>" <?= ($curEksp === $ek) ? 'selected' : '' ?>><?= $ek ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="nomor_resi" class="form-label fw-bold small">
                        Nomor Resi Pengiriman <span id="resi-bintang" class="text-danger" style="display: none;">*</span>
                    </label>
                    <input type="text" class="form-control font-monospace" id="nomor_resi" name="nomor_resi"
                           value="<?= htmlspecialchars($pesanan['Nomor_Resi'] ?? '') ?>"
                           placeholder="cth: JT20260005502">
                    <small class="text-muted" id="resi-note">Opsional saat Dikemas, wajib diisi saat Dikirim.</small>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-navy px-4 py-2">
                Simpan Perubahan Status
            </button>
            <a href="detail.php?id=<?= $id_pesanan ?>" class="btn btn-outline-secondary px-3 py-2">Batal</a>
        </div>
        <?php endif; ?>
    </form>
</div>
</div>

<script>
function toggleEkspedisi(sel) {
    const val = sel.value;
    const box = document.getElementById('box-ekspedisi');
    const bintang = document.getElementById('resi-bintang');
    const inputResi = document.getElementById('nomor_resi');

    if (val === 'Dikemas' || val === 'Dikirim') {
        box.style.display = 'block';
        if (val === 'Dikirim') {
            bintang.style.display = 'inline';
            inputResi.required = true;
        } else {
            bintang.style.display = 'none';
            inputResi.required = false;
        }
    } else {
        box.style.display = 'none';
        inputResi.required = false;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('status_baru');
    if (sel) toggleEkspedisi(sel);
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
