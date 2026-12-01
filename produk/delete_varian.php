<?php
// delete_varian.php — Proses hapus varian (hanya menerima POST)
require_once __DIR__ . '/../config/db.php';

// Tolak akses selain POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_produk   = (int)($_POST['id_produk'] ?? 0);
$kode_varian = trim($_POST['kode_varian'] ?? '');

if ($id_produk <= 0 || $kode_varian === '') {
    header('Location: index.php');
    exit;
}

// --- Cek apakah varian sudah pernah digunakan dalam DETAIL_PESANAN ---
// FK dari DETAIL_PESANAN ke VARIAN_PRODUK menggunakan ON DELETE RESTRICT,
// sehingga MySQL akan menolak penghapusan jika ada baris terkait.
// Kita cek terlebih dahulu di PHP agar bisa menampilkan pesan yang ramah.
$stmt_cek = $conn->prepare(
    "SELECT COUNT(*) AS jumlah FROM DETAIL_PESANAN WHERE ID_Produk = ? AND Kode_Varian = ?"
);
$stmt_cek->bind_param('is', $id_produk, $kode_varian);
$stmt_cek->execute();
$result = $stmt_cek->get_result()->fetch_assoc();

if ($result['jumlah'] > 0) {
    // Varian sudah digunakan dalam pesanan, tidak boleh dihapus
    header("Location: index.php?id_produk=$id_produk&error=varian_dipakai");
    exit;
}

// --- Aman untuk dihapus ---
$stmt_del = $conn->prepare(
    "DELETE FROM VARIAN_PRODUK WHERE ID_Produk = ? AND Kode_Varian = ?"
);
$stmt_del->bind_param('is', $id_produk, $kode_varian);

if ($stmt_del->execute()) {
    header("Location: index.php?id_produk=$id_produk&sukses=varian_dihapus");
} else {
    // Tangkap error tak terduga (misalnya FK lain yang belum diketahui)
    $pesan = urlencode('Gagal menghapus varian: ' . $conn->error);
    header("Location: index.php?id_produk=$id_produk&error=$pesan");
}
exit;
