-- Database: TokoTikTok

CREATE DATABASE IF NOT EXISTS `TokoTikTok` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `TokoTikTok`;

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- tabel: admin
DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
  `ID_Pengguna` int NOT NULL,
  `Shift_Kerja` varchar(10) NOT NULL,
  PRIMARY KEY (`ID_Pengguna`),
  CONSTRAINT `fk_admin_pengguna` FOREIGN KEY (`ID_Pengguna`) REFERENCES `pengguna` (`ID_Pengguna`) ON DELETE CASCADE,
  CONSTRAINT `chk_admin_shift` CHECK ((`Shift_Kerja` in (_utf8mb4'Pagi',_utf8mb4'Siang',_utf8mb4'Malam')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: admin
INSERT INTO `admin` (`ID_Pengguna`, `Shift_Kerja`) VALUES
('1', 'Pagi'),
('2', 'Pagi'),
('3', 'Siang'),
('4', 'Siang'),
('5', 'Malam');

-- tabel: detail_pesanan
DROP TABLE IF EXISTS `detail_pesanan`;
CREATE TABLE `detail_pesanan` (
  `ID_Pesanan` int NOT NULL,
  `ID_Produk` int NOT NULL,
  `Kode_Varian` varchar(10) NOT NULL,
  `Jumlah` int NOT NULL,
  `Harga_Satuan` decimal(12,2) NOT NULL,
  PRIMARY KEY (`ID_Pesanan`,`ID_Produk`,`Kode_Varian`),
  KEY `fk_detail_varian` (`ID_Produk`,`Kode_Varian`),
  CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`ID_Pesanan`) REFERENCES `pesanan` (`ID_Pesanan`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_varian` FOREIGN KEY (`ID_Produk`, `Kode_Varian`) REFERENCES `varian_produk` (`ID_Produk`, `Kode_Varian`) ON DELETE RESTRICT,
  CONSTRAINT `chk_detail_harga` CHECK ((`Harga_Satuan` > 0)),
  CONSTRAINT `chk_detail_jumlah` CHECK ((`Jumlah` >= 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: detail_pesanan
INSERT INTO `detail_pesanan` (`ID_Pesanan`, `ID_Produk`, `Kode_Varian`, `Jumlah`, `Harga_Satuan`) VALUES
('1', '1', 'M-HTM', '2', '85000.00'),
('1', '2', 'M-MRH', '1', '135000.00'),
('2', '1', 'L-PTH', '1', '80000.00'),
('2', '3', '30-HTM', '1', '210000.00'),
('3', '5', 'S-PNK', '1', '160000.00'),
('4', '4', 'L-ABU', '1', '175000.00'),
('4', '6', 'M-NVY', '2', '95000.00'),
('5', '7', '32-BRU', '1', '250000.00'),
('6', '2', 'L-MRH', '2', '135000.00'),
('7', '1', 'M-PTH', '1', '85000.00'),
('7', '6', 'L-NVY', '1', '95000.00'),
('8', '3', '32-KHK', '1', '220000.00'),
('9', '5', 'M-PNK', '2', '160000.00'),
('10', '1', 'M-HTM', '1', '85000.00'),
('10', '4', 'L-NVY', '1', '185000.00'),
('11', '6', 'M-PTH', '3', '95000.00'),
('12', '7', '30-BRU', '1', '250000.00'),
('13', '4', 'L-NVY', '2', '185000.00'),
('13', '5', 'M-HJU', '1', '160000.00'),
('14', '1', 'M-BRU', '6', '100000.00'),
('15', '5', 'M-HJU', '5', '160000.00'),
('16', '9', 'M-BRU', '5', '90000.00');

-- tabel: isi_keranjang
DROP TABLE IF EXISTS `isi_keranjang`;
CREATE TABLE `isi_keranjang` (
  `ID_Keranjang` int NOT NULL,
  `ID_Produk` int NOT NULL,
  `Kode_Varian` varchar(10) NOT NULL,
  `Jumlah` int NOT NULL,
  PRIMARY KEY (`ID_Keranjang`,`ID_Produk`,`Kode_Varian`),
  KEY `fk_isi_varian` (`ID_Produk`,`Kode_Varian`),
  CONSTRAINT `fk_isi_keranjang` FOREIGN KEY (`ID_Keranjang`) REFERENCES `keranjang` (`ID_Keranjang`) ON DELETE CASCADE,
  CONSTRAINT `fk_isi_varian` FOREIGN KEY (`ID_Produk`, `Kode_Varian`) REFERENCES `varian_produk` (`ID_Produk`, `Kode_Varian`) ON DELETE CASCADE,
  CONSTRAINT `chk_isi_jumlah` CHECK ((`Jumlah` >= 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: isi_keranjang
INSERT INTO `isi_keranjang` (`ID_Keranjang`, `ID_Produk`, `Kode_Varian`, `Jumlah`) VALUES
('1', '1', 'M-HTM', '2'),
('1', '3', '30-HTM', '1'),
('2', '5', 'S-PNK', '1'),
('3', '4', 'L-ABU', '1'),
('3', '6', 'M-NVY', '2'),
('4', '2', 'M-MRH', '1'),
('5', '7', '32-BRU', '1'),
('6', '1', 'L-PTH', '3'),
('6', '6', 'M-PTH', '1');

-- tabel: kategori
DROP TABLE IF EXISTS `kategori`;
CREATE TABLE `kategori` (
  `ID_Kategori` int NOT NULL AUTO_INCREMENT,
  `Nama_Kategori` varchar(50) NOT NULL,
  PRIMARY KEY (`ID_Kategori`),
  UNIQUE KEY `uq_kategori_nama` (`Nama_Kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: kategori
INSERT INTO `kategori` (`ID_Kategori`, `Nama_Kategori`) VALUES
('3', 'Celana'),
('5', 'Dress'),
('4', 'Jaket'),
('1', 'Kaos'),
('2', 'Kemeja');

-- tabel: keranjang
DROP TABLE IF EXISTS `keranjang`;
CREATE TABLE `keranjang` (
  `ID_Keranjang` int NOT NULL AUTO_INCREMENT,
  `ID_Pengguna` int NOT NULL,
  `Status_Keranjang` varchar(15) NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (`ID_Keranjang`),
  UNIQUE KEY `uq_keranjang_pembeli` (`ID_Pengguna`),
  CONSTRAINT `fk_keranjang_pembeli` FOREIGN KEY (`ID_Pengguna`) REFERENCES `pembeli` (`ID_Pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `chk_keranjang_status` CHECK ((`Status_Keranjang` in (_utf8mb4'Aktif',_utf8mb4'Checkout')))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: keranjang
INSERT INTO `keranjang` (`ID_Keranjang`, `ID_Pengguna`, `Status_Keranjang`) VALUES
('1', '6', 'Aktif'),
('2', '7', 'Aktif'),
('3', '8', 'Aktif'),
('4', '9', 'Checkout'),
('5', '10', 'Aktif'),
('6', '11', 'Aktif');

-- tabel: pembayaran
DROP TABLE IF EXISTS `pembayaran`;
CREATE TABLE `pembayaran` (
  `ID_Pesanan` int NOT NULL,
  `Metode_Bayar` varchar(10) NOT NULL,
  `Status_Bayar` varchar(20) NOT NULL DEFAULT 'Menunggu Pembayaran',
  `Tanggal_Bayar` datetime DEFAULT NULL,
  PRIMARY KEY (`ID_Pesanan`),
  KEY `idx_bayar_metode_status` (`Metode_Bayar`,`Status_Bayar`),
  CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`ID_Pesanan`) REFERENCES `pesanan` (`ID_Pesanan`) ON DELETE CASCADE,
  CONSTRAINT `chk_bayar_metode` CHECK ((`Metode_Bayar` in (_utf8mb4'COD',_utf8mb4'Transfer'))),
  CONSTRAINT `chk_bayar_status` CHECK ((`Status_Bayar` in (_utf8mb4'Menunggu Pembayaran',_utf8mb4'Dibayar')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: pembayaran
INSERT INTO `pembayaran` (`ID_Pesanan`, `Metode_Bayar`, `Status_Bayar`, `Tanggal_Bayar`) VALUES
('1', 'Transfer', 'Dibayar', '2026-10-01 10:30:00'),
('2', 'COD', 'Dibayar', '2026-10-08 09:20:00'),
('3', 'Transfer', 'Dibayar', '2026-10-05 21:20:00'),
('4', 'Transfer', 'Dibayar', '2026-10-08 20:45:00'),
('5', 'COD', 'Dibayar', '2026-10-17 10:05:00'),
('6', 'Transfer', 'Dibayar', '2026-10-20 10:05:00'),
('7', 'COD', 'Dibayar', '2026-11-08 12:00:00'),
('8', 'COD', 'Menunggu Pembayaran', NULL),
('9', 'COD', 'Menunggu Pembayaran', NULL),
('10', 'Transfer', 'Dibayar', '2026-11-12 11:45:00'),
('11', 'Transfer', 'Menunggu Pembayaran', NULL),
('12', 'COD', 'Menunggu Pembayaran', NULL),
('13', 'Transfer', 'Menunggu Pembayaran', NULL),
('14', 'COD', 'Menunggu Pembayaran', NULL),
('15', 'COD', 'Menunggu Pembayaran', NULL),
('16', 'Transfer', 'Menunggu Pembayaran', NULL);

-- tabel: pembeli
DROP TABLE IF EXISTS `pembeli`;
CREATE TABLE `pembeli` (
  `ID_Pengguna` int NOT NULL,
  `Alamat_Lengkap` varchar(255) NOT NULL,
  PRIMARY KEY (`ID_Pengguna`),
  CONSTRAINT `fk_pembeli_pengguna` FOREIGN KEY (`ID_Pengguna`) REFERENCES `pengguna` (`ID_Pengguna`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: pembeli
INSERT INTO `pembeli` (`ID_Pengguna`, `Alamat_Lengkap`) VALUES
('6', 'Jl. Raya Dramaga No. 12, Dramaga, Bogor, Jawa Barat 16680'),
('7', 'Jl. Margonda Raya No. 45, Pancoran Mas, Depok, Jawa Barat 16431'),
('8', 'Jl. Pajajaran No. 8, Bogor Tengah, Kota Bogor, Jawa Barat 16143'),
('9', 'Jl. Ciampea Udik No. 3, Ciampea, Kabupaten Bogor, Jawa Barat 16620'),
('10', 'Jl. Dewi Sartika No. 27, Cibinong, Kabupaten Bogor, Jawa Barat 16911'),
('11', 'Jl. Kebon Jeruk Raya No. 19, Kebon Jeruk, Jakarta Barat 11530'),
('12', 'Jl. Ahmad Yani No. 101, Bekasi Timur, Kota Bekasi, Jawa Barat 17113'),
('13', 'Jl. Cihampelas No. 66, Coblong, Kota Bandung, Jawa Barat 40131'),
('14', 'Anjayyani');

-- tabel: pengguna
DROP TABLE IF EXISTS `pengguna`;
CREATE TABLE `pengguna` (
  `ID_Pengguna` int NOT NULL AUTO_INCREMENT,
  `Nama` varchar(100) NOT NULL,
  `Nomor_HP` varchar(15) NOT NULL,
  PRIMARY KEY (`ID_Pengguna`),
  CONSTRAINT `chk_pengguna_hp` CHECK (regexp_like(`Nomor_HP`,_utf8mb4'^[0-9]{10,15}$'))
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: pengguna
INSERT INTO `pengguna` (`ID_Pengguna`, `Nama`, `Nomor_HP`) VALUES
('1', 'Ayu Wulandari', '081234560001'),
('2', 'Hendra Saputra', '081234560002'),
('3', 'Salsabila Nurhaliza', '081234560003'),
('4', 'Bagas Pratama', '081234560004'),
('5', 'Citra Maharani', '081234560005'),
('6', 'Siti Aisyah', '085712340006'),
('7', 'Rani Oktaviani', '085712340007'),
('8', 'Dimas Aditya', '085712340008'),
('9', 'Putri Ayu Lestari', '085712340009'),
('10', 'Fauzan Hakim', '085712340010'),
('11', 'Laras Ningsih', '085712340011'),
('12', 'Rizky Maulana', '085712340012'),
('13', 'Kevin Anggara', '085712340013'),
('14', 'Maman Racing', '085846610434');

-- tabel: pengiriman
DROP TABLE IF EXISTS `pengiriman`;
CREATE TABLE `pengiriman` (
  `ID_Pengiriman` int NOT NULL AUTO_INCREMENT,
  `ID_Pesanan` int NOT NULL,
  `Nomor_Resi` varchar(30) DEFAULT NULL,
  `Nama_Ekspedisi` varchar(30) DEFAULT NULL,
  `Status_Paket` varchar(25) NOT NULL DEFAULT 'Menunggu Pengiriman',
  `Tanggal_Kirim` datetime DEFAULT NULL,
  `Tanggal_Diterima` datetime DEFAULT NULL,
  PRIMARY KEY (`ID_Pengiriman`),
  UNIQUE KEY `uq_pengiriman_pesanan` (`ID_Pesanan`),
  UNIQUE KEY `uq_pengiriman_resi` (`Nomor_Resi`),
  KEY `idx_kirim_status_ekspedisi` (`Status_Paket`,`Nama_Ekspedisi`),
  CONSTRAINT `fk_pengiriman_pesanan` FOREIGN KEY (`ID_Pesanan`) REFERENCES `pesanan` (`ID_Pesanan`) ON DELETE RESTRICT,
  CONSTRAINT `chk_paket_resi` CHECK (((`Status_Paket` = _utf8mb4'Menunggu Pengiriman') or (`Nomor_Resi` is not null))),
  CONSTRAINT `chk_paket_status` CHECK ((`Status_Paket` in (_utf8mb4'Menunggu Pengiriman',_utf8mb4'Dikirim',_utf8mb4'Diterima',_utf8mb4'Gagal Kirim'))),
  CONSTRAINT `chk_paket_tanggal` CHECK (((`Tanggal_Diterima` is null) or (`Tanggal_Kirim` is null) or (`Tanggal_Diterima` >= `Tanggal_Kirim`)))
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: pengiriman
INSERT INTO `pengiriman` (`ID_Pengiriman`, `ID_Pesanan`, `Nomor_Resi`, `Nama_Ekspedisi`, `Status_Paket`, `Tanggal_Kirim`, `Tanggal_Diterima`) VALUES
('1', '1', 'JNE0012345601', 'JNE', 'Diterima', '2026-10-03 14:00:00', '2026-10-06 11:30:00'),
('2', '2', 'JT20260005502', 'J&T Express', 'Diterima', '2026-10-05 15:10:00', '2026-10-08 09:20:00'),
('3', '3', 'SCP00098765403', 'SiCepat', 'Diterima', '2026-10-07 13:45:00', '2026-10-10 16:45:00'),
('4', '4', 'AA11223344504', 'AnterAja', 'Diterima', '2026-10-10 10:30:00', '2026-10-13 13:10:00'),
('5', '5', 'JNE0012345605', 'JNE', 'Diterima', '2026-10-14 14:20:00', '2026-10-17 10:05:00'),
('6', '6', 'NNJ77001206', 'Ninja Xpress', 'Diterima', '2026-10-22 11:00:00', '2026-10-25 15:30:00'),
('7', '7', 'JT20260005507', 'J&T Express', 'Diterima', '2026-11-03 09:40:00', '2026-11-08 12:00:00'),
('8', '8', 'SCP00098765408', 'SiCepat', 'Dikirim', '2026-11-10 13:15:00', NULL),
('9', '9', NULL, NULL, 'Menunggu Pengiriman', NULL, NULL),
('10', '10', NULL, NULL, 'Menunggu Pengiriman', NULL, NULL),
('11', '11', NULL, NULL, 'Menunggu Pengiriman', NULL, NULL),
('12', '12', 'JNE0012345612', 'JNE', 'Gagal Kirim', '2026-11-08 10:00:00', NULL),
('13', '13', 'JT3006125', 'J&T Express', 'Dikirim', '2026-11-21 07:59:04', NULL),
('14', '15', 'JT32452464', 'J&T Express', 'Diterima', '2026-11-21 08:37:45', '2026-11-21 08:37:49'),
('15', '16', 'JT10290128390123', 'J&T Express', 'Diterima', '2026-11-21 10:25:03', '2026-11-21 10:25:10');

-- tabel: pesanan
DROP TABLE IF EXISTS `pesanan`;
CREATE TABLE `pesanan` (
  `ID_Pesanan` int NOT NULL AUTO_INCREMENT,
  `ID_Pengguna` int NOT NULL,
  `Tanggal_Pesan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Status_Pesanan` varchar(20) NOT NULL DEFAULT 'Menunggu Pembayaran',
  `Alamat_Pengiriman` varchar(255) NOT NULL,
  PRIMARY KEY (`ID_Pesanan`),
  KEY `fk_pesanan_pembeli` (`ID_Pengguna`),
  KEY `idx_pesanan_status` (`Status_Pesanan`),
  KEY `idx_pesanan_tanggal` (`Tanggal_Pesan`),
  CONSTRAINT `fk_pesanan_pembeli` FOREIGN KEY (`ID_Pengguna`) REFERENCES `pembeli` (`ID_Pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `chk_pesanan_status` CHECK ((`Status_Pesanan` in (_utf8mb4'Menunggu Pembayaran',_utf8mb4'Diproses',_utf8mb4'Dikemas',_utf8mb4'Dikirim',_utf8mb4'Selesai')))
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: pesanan
INSERT INTO `pesanan` (`ID_Pesanan`, `ID_Pengguna`, `Tanggal_Pesan`, `Status_Pesanan`, `Alamat_Pengiriman`) VALUES
('1', '6', '2026-10-01 10:15:00', 'Selesai', 'Jl. Raya Dramaga No. 12, Dramaga, Bogor, Jawa Barat 16680'),
('2', '7', '2026-10-03 19:40:00', 'Selesai', 'Jl. Margonda Raya No. 45, Pancoran Mas, Depok, Jawa Barat 16431'),
('3', '8', '2026-10-05 21:05:00', 'Selesai', 'Jl. Pajajaran No. 8, Bogor Tengah, Kota Bogor, Jawa Barat 16143'),
('4', '9', '2026-10-08 20:30:00', 'Selesai', 'Jl. Ciampea Udik No. 3, Ciampea, Kabupaten Bogor, Jawa Barat 16620'),
('5', '10', '2026-10-12 13:20:00', 'Selesai', 'Jl. Dewi Sartika No. 27, Cibinong, Kabupaten Bogor, Jawa Barat 16911'),
('6', '11', '2026-10-20 09:50:00', 'Selesai', 'Jl. Kebon Jeruk Raya No. 19, Kebon Jeruk, Jakarta Barat 11530'),
('7', '6', '2026-11-01 20:10:00', 'Selesai', 'Jl. Raya Dramaga No. 12, Dramaga, Bogor, Jawa Barat 16680'),
('8', '12', '2026-11-07 18:25:00', 'Dikirim', 'Jl. Ahmad Yani No. 101, Bekasi Timur, Kota Bekasi, Jawa Barat 17113'),
('9', '13', '2026-11-10 20:45:00', 'Selesai', 'Jl. Cihampelas No. 66, Coblong, Kota Bandung, Jawa Barat 40131'),
('10', '7', '2026-11-12 11:30:00', 'Diproses', 'Jl. Margonda Raya No. 45, Pancoran Mas, Depok, Jawa Barat 16431'),
('11', '8', '2026-11-13 08:15:00', 'Dikemas', 'Jl. Pajajaran No. 8, Bogor Tengah, Kota Bogor, Jawa Barat 16143'),
('12', '9', '2026-11-06 21:35:00', 'Dikirim', 'Jl. Ciampea Udik No. 3, Ciampea, Kabupaten Bogor, Jawa Barat 16620'),
('13', '8', '2026-11-21 13:58:30', 'Dikirim', 'Jl. Pajajaran No. 8, Bogor Tengah, Kota Bogor, Jawa Barat 16143'),
('14', '10', '2026-11-21 14:16:49', 'Diproses', 'Jl. Dewi Sartika No. 27, Cibinong, Kabupaten Bogor, Jawa Barat 16911'),
('15', '14', '2026-11-21 14:36:51', 'Selesai', 'Mamah aku takut'),
('16', '14', '2026-11-21 14:40:38', 'Selesai', 'Anjayyani');

-- tabel: produk
DROP TABLE IF EXISTS `produk`;
CREATE TABLE `produk` (
  `ID_Produk` int NOT NULL AUTO_INCREMENT,
  `Nama_Produk` varchar(100) NOT NULL,
  `Deskripsi` text,
  `Persentase_Diskon` decimal(5,2) NOT NULL DEFAULT '0.00',
  `Masa_Berlaku_Diskon` date DEFAULT NULL,
  `Batas_Beli_Min` int NOT NULL DEFAULT '1',
  `Batas_Beli_Maks` int NOT NULL DEFAULT '10',
  `ID_Kategori` int NOT NULL,
  PRIMARY KEY (`ID_Produk`),
  KEY `fk_produk_kategori` (`ID_Kategori`),
  KEY `idx_produk_nama` (`Nama_Produk`),
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`ID_Kategori`) REFERENCES `kategori` (`ID_Kategori`) ON DELETE RESTRICT,
  CONSTRAINT `chk_produk_batas` CHECK ((`Batas_Beli_Min` <= `Batas_Beli_Maks`)),
  CONSTRAINT `chk_produk_batas_min` CHECK ((`Batas_Beli_Min` >= 1)),
  CONSTRAINT `chk_produk_diskon` CHECK ((`Persentase_Diskon` between 0 and 100))
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: produk
INSERT INTO `produk` (`ID_Produk`, `Nama_Produk`, `Deskripsi`, `Persentase_Diskon`, `Masa_Berlaku_Diskon`, `Batas_Beli_Min`, `Batas_Beli_Maks`, `ID_Kategori`) VALUES
('1', 'Kaos Oversize Polos', 'Kaos katun combed 30s, potongan oversize, nyaman dipakai harian', '13.00', '2026-12-31', '1', '5', '1'),
('2', 'Kemeja Flanel Kotak', 'Kemeja flanel lengan panjang motif kotak, bahan tebal dan lembut', '0.00', NULL, '1', '3', '2'),
('3', 'Celana Cargo Panjang', 'Celana cargo enam saku, bahan twill tidak mudah kusut', '15.00', '2026-11-30', '1', '4', '3'),
('4', 'Jaket Hoodie Zipper', 'Hoodie berritsleting, bahan fleece tebal dengan dua saku depan', '20.00', '2026-11-20', '1', '2', '4'),
('5', 'Dress Floral Midi', 'Dress panjang selutut motif bunga, bahan rayon adem', '0.00', NULL, '1', '3', '5'),
('6', 'Kaos Polo Basic', 'Kaos polo bahan lacoste, kerah rapi untuk santai maupun kerja', '5.00', '2026-12-15', '1', '5', '1'),
('7', 'Celana Jeans Slim', 'Celana jeans potongan slim fit, bahan denim stretch', '0.00', NULL, '1', '3', '3'),
('8', 'Batik', 'Batik bagus dari China', '50.00', '2026-11-30', '1', '5', '5'),
('9', 'Buaya Darat', 'COmbad 25s', '0.00', NULL, '1', '10', '1');

-- tabel: retur
DROP TABLE IF EXISTS `retur`;
CREATE TABLE `retur` (
  `ID_Retur` int NOT NULL AUTO_INCREMENT,
  `ID_Pesanan` int NOT NULL,
  `ID_Admin` int DEFAULT NULL,
  `Alasan_Retur` varchar(255) NOT NULL,
  `Status_Retur` varchar(15) NOT NULL DEFAULT 'Diajukan',
  `Tanggal_Diajukan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Tanggal_Respons` datetime DEFAULT NULL,
  PRIMARY KEY (`ID_Retur`),
  UNIQUE KEY `uq_retur_pesanan` (`ID_Pesanan`),
  KEY `fk_retur_admin` (`ID_Admin`),
  KEY `idx_retur_status` (`Status_Retur`,`Tanggal_Diajukan`),
  CONSTRAINT `fk_retur_admin` FOREIGN KEY (`ID_Admin`) REFERENCES `admin` (`ID_Pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `fk_retur_pesanan` FOREIGN KEY (`ID_Pesanan`) REFERENCES `pesanan` (`ID_Pesanan`) ON DELETE RESTRICT,
  CONSTRAINT `chk_retur_respons` CHECK (((`ID_Admin` is null) = (`Tanggal_Respons` is null))),
  CONSTRAINT `chk_retur_status` CHECK ((`Status_Retur` in (_utf8mb4'Diajukan',_utf8mb4'Disetujui',_utf8mb4'Ditolak',_utf8mb4'Banding'))),
  CONSTRAINT `chk_retur_urutan` CHECK (((`Tanggal_Respons` is null) or (`Tanggal_Respons` >= `Tanggal_Diajukan`)))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: retur
INSERT INTO `retur` (`ID_Retur`, `ID_Pesanan`, `ID_Admin`, `Alasan_Retur`, `Status_Retur`, `Tanggal_Diajukan`, `Tanggal_Respons`) VALUES
('1', '1', '1', 'Salah ukuran, kemeja terlalu sempit', 'Disetujui', '2026-10-08 10:00:00', '2026-10-09 09:00:00'),
('2', '2', '2', 'Produk cacat, jahitan celana lepas', 'Disetujui', '2026-10-12 14:00:00', '2026-10-13 16:00:00'),
('3', '3', '1', 'Warna dress tidak sesuai dengan foto', 'Ditolak', '2026-10-15 08:30:00', '2026-10-16 20:00:00'),
('4', '4', '3', 'Ukuran hoodie terlalu kecil', 'Banding', '2026-10-18 19:00:00', '2026-10-20 18:00:00'),
('5', '5', NULL, 'Kancing celana jeans lepas saat pertama pakai', 'Diajukan', '2026-10-21 09:00:00', NULL),
('6', '7', NULL, 'Salah ukuran, kaos polo kebesaran', 'Diajukan', '2026-11-10 15:00:00', NULL);

-- tabel: varian_produk
DROP TABLE IF EXISTS `varian_produk`;
CREATE TABLE `varian_produk` (
  `ID_Produk` int NOT NULL,
  `Kode_Varian` varchar(10) NOT NULL,
  `Warna` varchar(30) NOT NULL,
  `Ukuran` varchar(10) NOT NULL,
  `Harga` decimal(12,2) NOT NULL,
  `Stok` int NOT NULL DEFAULT '0',
  `Berat_Paket` int NOT NULL,
  `Kode_SKU` varchar(30) NOT NULL,
  PRIMARY KEY (`ID_Produk`,`Kode_Varian`),
  UNIQUE KEY `uq_varian_sku` (`Kode_SKU`),
  KEY `idx_varian_stok` (`Stok`),
  KEY `idx_varian_warna_ukuran` (`Warna`,`Ukuran`),
  CONSTRAINT `fk_varian_produk` FOREIGN KEY (`ID_Produk`) REFERENCES `produk` (`ID_Produk`) ON DELETE CASCADE,
  CONSTRAINT `chk_varian_berat` CHECK ((`Berat_Paket` > 0)),
  CONSTRAINT `chk_varian_harga` CHECK ((`Harga` > 0)),
  CONSTRAINT `chk_varian_stok` CHECK ((`Stok` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- data: varian_produk
INSERT INTO `varian_produk` (`ID_Produk`, `Kode_Varian`, `Warna`, `Ukuran`, `Harga`, `Stok`, `Berat_Paket`, `Kode_SKU`) VALUES
('1', 'L-HTM', 'Hitam', 'L', '85000.00', '35', '270', 'KOP-L-HTM'),
('1', 'L-PTH', 'Putih', 'L', '85000.00', '22', '270', 'KOP-L-PTH'),
('1', 'M-BRU', 'Biru', 'M', '100000.00', '35', '100', 'KOP-M-BRU'),
('1', 'M-HTM', 'Hitam', 'M', '85000.00', '40', '250', 'KOP-M-HTM'),
('1', 'M-PTH', 'Putih', 'M', '85000.00', '28', '250', 'KOP-M-PTH'),
('2', 'L-MRH', 'Merah', 'L', '135000.00', '12', '420', 'KFL-L-MRH'),
('2', 'M-BIR', 'Biru', 'M', '135000.00', '8', '400', 'KFL-M-BIR'),
('2', 'M-MRH', 'Merah', 'M', '135000.00', '15', '400', 'KFL-M-MRH'),
('3', '30-HTM', 'Hitam', '30', '220000.00', '18', '600', 'CCG-30-BRU'),
('3', '30-KHK', 'Khaki', '30', '220000.00', '11', '600', 'CCG-30-KHK'),
('3', '32-HTM', 'Hitam', '32', '220000.00', '14', '620', 'CCG-32-HTM'),
('3', '32-KHK', 'Khaki', '32', '220000.00', '4', '620', 'CCG-32-KHK'),
('4', 'L-ABU', 'Abu-abu', 'L', '175000.00', '16', '720', 'JHZ-L-ABU'),
('4', 'L-NVY', 'Navy', 'L', '185000.00', '6', '720', 'JHZ-L-NVY'),
('4', 'M-ABU', 'Abu-abu', 'M', '175000.00', '20', '700', 'JHZ-M-ABU'),
('5', 'M-HJU', 'Hijau', 'M', '160000.00', '13', '370', 'DFM-M-HJU'),
('5', 'M-PNK', 'Pink', 'M', '160000.00', '9', '370', 'DFM-M-PNK'),
('5', 'S-PNK', 'Pink', 'S', '160000.00', '3', '350', 'DFM-S-PNK'),
('6', 'L-NVY', 'Navy', 'L', '95000.00', '19', '300', 'KPB-L-NVY'),
('6', 'M-NVY', 'Navy', 'M', '95000.00', '25', '280', 'KPB-M-NVY'),
('6', 'M-PTH', 'Putih', 'M', '95000.00', '17', '280', 'KPB-M-PTH'),
('7', '30-BRU', 'Biru', '30', '250000.00', '10', '650', 'CJS-30-BRU'),
('7', '32-BRU', 'Biru', '32', '250000.00', '7', '670', 'CJS-32-BRU'),
('8', 'M-HJU', 'Hijau', 'M', '90000.00', '30', '200', 'B-M-HJU'),
('9', 'M-BRU', 'Biru', 'M', '90000.00', '10', '200', 'BD-M-BRU');

-- triggers
DELIMITER $$

-- trigger: trg_admin_disjoint
DROP TRIGGER IF EXISTS `trg_admin_disjoint`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_admin_disjoint` BEFORE INSERT ON `admin` FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM PEMBELI WHERE ID_Pengguna = NEW.ID_Pengguna) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Pengguna sudah terdaftar sebagai Pembeli, tidak boleh menjadi Admin';
  END IF;
END$$

-- trigger: trg_pembeli_disjoint
DROP TRIGGER IF EXISTS `trg_pembeli_disjoint`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_pembeli_disjoint` BEFORE INSERT ON `pembeli` FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM ADMIN WHERE ID_Pengguna = NEW.ID_Pengguna) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Pengguna sudah terdaftar sebagai Admin, tidak boleh menjadi Pembeli';
  END IF;
END$$

-- trigger: trg_pesanan_urutan_status
DROP TRIGGER IF EXISTS `trg_pesanan_urutan_status`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_pesanan_urutan_status` BEFORE UPDATE ON `pesanan` FOR EACH ROW BEGIN
  IF NEW.Status_Pesanan <> OLD.Status_Pesanan THEN
    IF FIELD(NEW.Status_Pesanan, 'Menunggu Pembayaran','Diproses','Dikemas','Dikirim','Selesai')
       <> FIELD(OLD.Status_Pesanan, 'Menunggu Pembayaran','Diproses','Dikemas','Dikirim','Selesai') + 1 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Status pesanan harus berurutan: Menunggu Pembayaran, Diproses, Dikemas, Dikirim, Selesai';
    END IF;
  END IF;
END$$

-- trigger: trg_retur_batas_6hari_ins
DROP TRIGGER IF EXISTS `trg_retur_batas_6hari_ins`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_retur_batas_6hari_ins` BEFORE INSERT ON `retur` FOR EACH ROW BEGIN
  DECLARE v_diterima DATETIME;
  SELECT Tanggal_Diterima INTO v_diterima
    FROM PENGIRIMAN WHERE ID_Pesanan = NEW.ID_Pesanan;
  IF v_diterima IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Retur ditolak: barang pada pesanan ini belum tercatat diterima';
  ELSEIF NEW.Tanggal_Diajukan < v_diterima
      OR NEW.Tanggal_Diajukan > DATE_ADD(v_diterima, INTERVAL 6 DAY) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Retur ditolak: pengajuan melebihi 6 hari sejak barang diterima';
  END IF;
END$$

-- trigger: trg_retur_respons_48jam_ins
DROP TRIGGER IF EXISTS `trg_retur_respons_48jam_ins`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_retur_respons_48jam_ins` BEFORE INSERT ON `retur` FOR EACH ROW BEGIN
  IF NEW.Tanggal_Respons IS NOT NULL
     AND NEW.Tanggal_Respons > DATE_ADD(NEW.Tanggal_Diajukan, INTERVAL 48 HOUR) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Respons retur melebihi batas 48 jam sejak pengajuan';
  END IF;
END$$

-- trigger: trg_retur_batas_6hari_upd
DROP TRIGGER IF EXISTS `trg_retur_batas_6hari_upd`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_retur_batas_6hari_upd` BEFORE UPDATE ON `retur` FOR EACH ROW BEGIN
  DECLARE v_diterima DATETIME;
  IF NEW.Tanggal_Diajukan <> OLD.Tanggal_Diajukan OR NEW.ID_Pesanan <> OLD.ID_Pesanan THEN
    SELECT Tanggal_Diterima INTO v_diterima
      FROM PENGIRIMAN WHERE ID_Pesanan = NEW.ID_Pesanan;
    IF v_diterima IS NULL
       OR NEW.Tanggal_Diajukan < v_diterima
       OR NEW.Tanggal_Diajukan > DATE_ADD(v_diterima, INTERVAL 6 DAY) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Retur ditolak: pengajuan melebihi 6 hari sejak barang diterima';
    END IF;
  END IF;
END$$

-- trigger: trg_retur_respons_48jam_upd
DROP TRIGGER IF EXISTS `trg_retur_respons_48jam_upd`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_retur_respons_48jam_upd` BEFORE UPDATE ON `retur` FOR EACH ROW BEGIN
  IF NEW.Tanggal_Respons IS NOT NULL
     AND NEW.Tanggal_Respons > DATE_ADD(NEW.Tanggal_Diajukan, INTERVAL 48 HOUR) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Respons retur melebihi batas 48 jam sejak pengajuan';
  END IF;
END$$

DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;
