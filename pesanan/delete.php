<?php
// pesanan/delete.php
require_once __DIR__ . '/../config/db.php';

// Tolak jika bukan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_pesanan = (int)($_POST['id_pesanan'] ?? 0);

if ($id_pesanan <= 0) {
    header('Location: index.php');
    exit;
}

// 1. Cek status pesanan saat ini
$stmt_cek = $conn->prepare("SELECT Status_Pesanan FROM PESANAN WHERE ID_Pesanan = ?");
$stmt_cek->bind_param('i', $id_pesanan);
$stmt_cek->execute();
$pesanan = $stmt_cek->get_result()->fetch_assoc();

if (!$pesanan) {
    header('Location: index.php');
    exit;
}

// Sesuai aturan bisnis: pesanan hanya boleh dibatalkan/dihapus jika masih "Menunggu Pembayaran"
if ($pesanan['Status_Pesanan'] !== 'Menunggu Pembayaran') {
    header('Location: index.php?error=bukan_menunggu');
    exit;
}

// 2. Cek apakah ada data di tabel PENGIRIMAN
// Mengingat fk_pengiriman_pesanan bertipe ON DELETE RESTRICT
$stmt_kirim = $conn->prepare("SELECT COUNT(*) AS total FROM PENGIRIMAN WHERE ID_Pesanan = ?");
$stmt_kirim->bind_param('i', $id_pesanan);
$stmt_kirim->execute();
$cek_kirim = $stmt_kirim->get_result()->fetch_assoc();

if ($cek_kirim['total'] > 0) {
    header('Location: index.php?error=ada_pengiriman');
    exit;
}

// 3. Hapus data pesanan dari tabel PESANAN
// Detail pesanan dan pembayaran akan otomatis terhapus berkat aturan ON DELETE CASCADE
$stmt_del = $conn->prepare("DELETE FROM PESANAN WHERE ID_Pesanan = ?");
$stmt_del->bind_param('i', $id_pesanan);

if ($stmt_del->execute()) {
    header('Location: index.php?sukses=pesanan_dihapus');
} else {
    $pesan = urlencode('Gagal menghapus pesanan: ' . $conn->error);
    header("Location: index.php?error=$pesan");
}
exit;
