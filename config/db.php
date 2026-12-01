<?php
// config/db.php
// Koneksi ke database TokoTikTok menggunakan mysqli

$host     = 'localhost';
$username = 'root';
$password = '';           // sesuaikan jika XAMPP/Laragon Anda menggunakan password
$database = 'TokoTikTok';

$conn = new mysqli($host, $username, $password, $database);

// Periksa koneksi
if ($conn->connect_error) {
    die('<div style="padding:20px;font-family:sans-serif;color:#721c24;background:#f8d7da;border:1px solid #f5c6cb;border-radius:5px;margin:20px;">'
      . '<strong>Koneksi database gagal:</strong> ' . htmlspecialchars($conn->connect_error)
      . '<br><br>Pastikan MySQL sudah berjalan dan database <code>TokoTikTok</code> sudah diimpor.'
      . '</div>');
}

// Set charset ke utf8mb4 agar konsisten dengan skema database
$conn->set_charset('utf8mb4');
