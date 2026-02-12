-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 08, 2026 at 12:23 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sewa_kostum`
--

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `created_at`) VALUES
(1, 'Superhero', 'Kostum superhero terkenal', '2026-02-01 01:25:59'),
(2, 'Karakter Film', 'Kostum karakter dari film', '2026-02-01 01:25:59'),
(3, 'Profesi', 'Kostum berbagai profesi', '2026-02-01 01:25:59'),
(4, 'Fantasy', 'Kostum fantasi dan dongeng', '2026-02-01 01:25:59'),
(5, 'Animals', 'Kostum hewan', '2026-02-01 01:25:59');

-- --------------------------------------------------------

--
-- Table structure for table `keranjang`
--

CREATE TABLE `keranjang` (
  `id_keranjang` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kostum` int(11) NOT NULL,
  `qty` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kostum`
--

CREATE TABLE `kostum` (
  `id_kostum` int(11) NOT NULL,
  `nama_kostum` varchar(150) NOT NULL,
  `id_kategori` int(11) DEFAULT NULL,
  `ukuran` varchar(20) DEFAULT NULL,
  `harga_sewa` decimal(10,2) NOT NULL,
  `stok` int(11) DEFAULT 0,
  `foto` varchar(255) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kostum`
--

INSERT INTO `kostum` (`id_kostum`, `nama_kostum`, `id_kategori`, `ukuran`, `harga_sewa`, `stok`, `foto`, `deskripsi`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Batman Suit', 1, 'L', 150000.00, 2, 'batman.jpg', 'Kostum Batman lengkap dengan masker dan jubah', 'active', '2026-02-01 01:25:59', '2026-02-08 10:55:18'),
(2, 'Spiderman Suit', 1, 'M', 120000.00, 3, 'spiderman.jpg', 'Kostum Spiderman dengan detail jaring', 'active', '2026-02-01 01:25:59', '2026-02-08 10:07:38'),
(3, 'Iron Man Suit', 1, 'XL', 200000.00, 0, 'ironman.jpg', 'Kostum Iron Man dengan armor lengkap', 'active', '2026-02-01 01:25:59', '2026-02-08 09:27:14'),
(4, 'Doctor Costume', 3, 'XL', 100000.00, 3, 'doctor.jpg', 'Kostum dokter lengkap dengan stetoskop', 'active', '2026-02-01 01:25:59', '2026-02-08 10:43:41'),
(5, 'Nurse Costume', 3, 'M', 90000.00, 6, 'nurse.jpg', 'Kostum perawat profesional', 'active', '2026-02-01 01:25:59', '2026-02-01 01:25:59'),
(6, 'Princess Dress', 4, 'S', 200000.00, 2, 'princess.jpg', 'Gaun putri dengan mahkota dan sepatu', 'active', '2026-02-01 01:25:59', '2026-02-01 01:25:59'),
(7, 'Fairy Costume', 4, 'M', 180000.00, 3, 'fairy.jpg', 'Kostum peri dengan sayap dan tongkat', 'active', '2026-02-01 01:25:59', '2026-02-02 07:10:15'),
(8, 'Lion Costume', 5, 'L', 130000.00, 3, 'lion.jpg', 'Kostum singa lucu dan nyaman', 'active', '2026-02-01 01:25:59', '2026-02-01 13:11:03'),
(9, 'Dinosaur Costume', 5, 'XL', 160000.00, 2, 'dinosaur.jpg', 'Kostum dinosaurus untuk anak-anak', 'active', '2026-02-01 01:25:59', '2026-02-01 01:25:59'),
(10, 'Police Costume', 3, 'L', 110000.00, 5, 'police.jpg', 'Kostum polisi lengkap dengan topi', 'active', '2026-02-01 01:25:59', '2026-02-01 01:25:59'),
(11, 'Badut', 3, 'L', 100000.00, 3, 'kostum_1769952177_badut.jpg', 'Badut paling lucu', 'active', '2026-02-01 13:22:57', '2026-02-08 09:54:42'),
(12, 'Serigala', 5, 'L', 130000.00, 3, 'kostum_1769953158_serigala.jpg', 'auuuuuuu', 'active', '2026-02-01 13:39:18', '2026-02-08 10:44:41');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_sewa` int(11) NOT NULL,
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `jumlah_bayar` decimal(10,2) DEFAULT NULL,
  `status_bayar` enum('pending','confirmed','rejected') DEFAULT 'pending',
  `tanggal_bayar` timestamp NOT NULL DEFAULT current_timestamp(),
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_sewa`, `bukti_bayar`, `jumlah_bayar`, `status_bayar`, `tanggal_bayar`, `catatan`) VALUES
(5, 6, 'bayar_6_1769964823.png', 260000.00, 'confirmed', '2026-02-01 16:53:43', NULL),
(6, 7, 'bayar_7_1769966425.png', 200000.00, 'rejected', '2026-02-01 17:20:25', NULL),
(7, 8, 'bayar_8_1769967436.png', 100000.00, 'confirmed', '2026-02-01 17:37:16', NULL),
(8, 9, 'bayar_9_1769967761.png', 750000.00, 'confirmed', '2026-02-01 17:42:41', NULL),
(9, 10, 'bayar_10_1770013997.png', NULL, 'confirmed', '2026-02-02 06:33:17', NULL),
(10, 11, 'bayar_11_1770018133.png', NULL, 'confirmed', '2026-02-02 07:42:13', NULL),
(11, 12, 'bayar_12_1770020121.png', NULL, 'confirmed', '2026-02-02 08:15:21', NULL),
(17, 18, 'bayar_18_1770546739.png', NULL, 'confirmed', '2026-02-08 10:32:19', NULL),
(18, 19, 'bayar_19_1770546988.png', NULL, 'confirmed', '2026-02-08 10:36:28', NULL),
(19, 20, 'bayar_20_1770547457.png', NULL, 'confirmed', '2026-02-08 10:44:17', NULL),
(20, 21, 'bayar_21_1770548100.png', NULL, 'confirmed', '2026-02-08 10:55:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sewa`
--

CREATE TABLE `sewa` (
  `id_sewa` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `tanggal_sewa` date NOT NULL,
  `tanggal_kembali` date NOT NULL,
  `total_item` int(11) DEFAULT 0,
  `total_harga` decimal(10,2) NOT NULL,
  `denda` decimal(10,2) DEFAULT 0.00,
  `keterangan_denda` text DEFAULT NULL,
  `status` enum('pending','terbayar','siap_diambil','sedang_disewa','returned','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sewa`
--

INSERT INTO `sewa` (`id_sewa`, `id_user`, `tanggal_sewa`, `tanggal_kembali`, `total_item`, `total_harga`, `denda`, `keterangan_denda`, `status`, `created_at`, `updated_at`) VALUES
(6, 2, '2026-02-03', '2026-02-04', 2, 260000.00, 0.00, NULL, 'returned', '2026-02-01 16:41:42', '2026-02-01 16:54:53'),
(7, 2, '2026-02-05', '2026-02-06', 2, 200000.00, 0.00, NULL, 'cancelled', '2026-02-01 17:20:10', '2026-02-01 17:21:23'),
(8, 2, '2026-02-02', '2026-02-03', 1, 100000.00, 0.00, NULL, 'returned', '2026-02-01 17:37:08', '2026-02-01 18:04:47'),
(9, 2, '2026-02-02', '2026-02-04', 2, 700000.00, 50000.00, NULL, 'returned', '2026-02-01 17:42:25', '2026-02-01 17:59:30'),
(10, 2, '2026-02-02', '2026-02-03', 4, 570000.00, 100000.00, 'kerusakan baju', 'returned', '2026-02-02 06:32:54', '2026-02-02 07:10:15'),
(11, 5, '2026-02-04', '2026-02-05', 2, 230000.00, 0.00, '', 'returned', '2026-02-02 07:40:58', '2026-02-02 08:07:15'),
(12, 5, '2026-02-02', '2026-02-03', 1, 130000.00, 0.00, '', 'returned', '2026-02-02 08:15:10', '2026-02-02 08:19:49'),
(18, 4, '2026-02-08', '2026-02-09', 1, 150000.00, 0.00, NULL, 'returned', '2026-02-08 10:32:11', '2026-02-08 10:33:46'),
(19, 4, '2026-02-08', '2026-02-09', 1, 100000.00, 0.00, NULL, 'returned', '2026-02-08 10:36:22', '2026-02-08 10:43:41'),
(20, 5, '2026-02-08', '2026-02-09', 1, 130000.00, 0.00, NULL, 'returned', '2026-02-08 10:44:11', '2026-02-08 10:44:41'),
(21, 4, '2026-02-08', '2026-02-09', 1, 150000.00, 0.00, NULL, 'sedang_disewa', '2026-02-08 10:54:51', '2026-02-08 10:56:09');

-- --------------------------------------------------------

--
-- Table structure for table `sewa_detail`
--

CREATE TABLE `sewa_detail` (
  `id_detail` int(11) NOT NULL,
  `id_sewa` int(11) NOT NULL,
  `id_kostum` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `harga_satuan` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sewa_detail`
--

INSERT INTO `sewa_detail` (`id_detail`, `id_sewa`, `id_kostum`, `qty`, `harga_satuan`, `subtotal`) VALUES
(1, 6, 12, 2, 130000.00, 260000.00),
(2, 7, 11, 2, 100000.00, 200000.00),
(3, 8, 4, 1, 100000.00, 100000.00),
(4, 9, 1, 1, 150000.00, 300000.00),
(5, 9, 3, 1, 200000.00, 400000.00),
(6, 10, 12, 3, 130000.00, 390000.00),
(7, 10, 7, 1, 180000.00, 180000.00),
(8, 11, 11, 1, 100000.00, 100000.00),
(9, 11, 12, 1, 130000.00, 130000.00),
(10, 12, 12, 1, 130000.00, 130000.00),
(17, 18, 1, 1, 150000.00, 150000.00),
(18, 19, 4, 1, 100000.00, 100000.00),
(19, 20, 12, 1, 130000.00, 130000.00),
(20, 21, 1, 1, 150000.00, 150000.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `alamat` text DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `foto_ktp` varchar(255) DEFAULT NULL,
  `status_verifikasi` enum('belum','pending','verified','ditolak') DEFAULT 'belum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `password`, `role`, `alamat`, `no_hp`, `created_at`, `updated_at`, `foto_ktp`, `status_verifikasi`) VALUES
(1, 'Admin', 'admin@gmail.com', '$2a$12$Ra8VkHULA3OZ6i0CqGSvHOIcOlKQRFnl4SQ6ehbkmALLcTtW3b.xe', 'admin', NULL, NULL, '2026-02-01 01:25:59', '2026-02-01 01:25:59', NULL, 'belum'),
(2, 'Fauzan', 'fauzan@gmail.com', '$2a$12$.kUUM87LW.RRLqxvWKEPm.iGAVx6KpaSKBE/P8rn.FieyYhs6pLV6', 'user', 'Cirebon', '234567891', '2026-02-01 01:25:59', '2026-02-01 16:40:31', 'ktp_2_1769964005.png', 'verified'),
(3, 'Rizky', 'Rizky@gmail.com', '$2y$10$6NKa1eCcAUlv.jD3iRFXIefxV9t0gxCcGgK.0nX4OXLBPW4G0QgeW', 'user', 'Cirebon', '1234567890', '2026-02-01 06:10:07', '2026-02-01 15:11:56', 'ktp_3_1769958690.jpg', 'verified'),
(4, 'Faiz', 'faiz@gmail.com', '$2y$10$GN7Uw2qQG8REJOrpFSniWOc1UpBZxiPtuIEOIj1C11KDl/lSzAeYW', 'user', 'Palimanan', '4567890123', '2026-02-01 14:30:18', '2026-02-08 09:32:45', 'ktp_4_1769958246.jpg', 'verified'),
(5, 'indra', 'indra@gmail.com', '$2y$10$J6xVhc5AvmULgYKmdUwt0OswO4ZLBtEO.lZFQnkdqFHu2uhH8CQA.', 'user', 'gebang', '0812345678', '2026-02-02 07:36:47', '2026-02-08 11:00:46', 'ktp_5_1770017867.jpg', 'ditolak');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_kostum` (`id_kostum`);

--
-- Indexes for table `kostum`
--
ALTER TABLE `kostum`
  ADD PRIMARY KEY (`id_kostum`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_sewa` (`id_sewa`);

--
-- Indexes for table `sewa`
--
ALTER TABLE `sewa`
  ADD PRIMARY KEY (`id_sewa`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `sewa_detail`
--
ALTER TABLE `sewa_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_sewa` (`id_sewa`),
  ADD KEY `fk_detail_kostum` (`id_kostum`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id_keranjang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `kostum`
--
ALTER TABLE `kostum`
  MODIFY `id_kostum` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `sewa`
--
ALTER TABLE `sewa`
  MODIFY `id_sewa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `sewa_detail`
--
ALTER TABLE `sewa_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD CONSTRAINT `keranjang_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `keranjang_ibfk_2` FOREIGN KEY (`id_kostum`) REFERENCES `kostum` (`id_kostum`);

--
-- Constraints for table `kostum`
--
ALTER TABLE `kostum`
  ADD CONSTRAINT `kostum_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE SET NULL;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`) ON DELETE CASCADE;

--
-- Constraints for table `sewa`
--
ALTER TABLE `sewa`
  ADD CONSTRAINT `sewa_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `sewa_detail`
--
ALTER TABLE `sewa_detail`
  ADD CONSTRAINT `fk_detail_kostum` FOREIGN KEY (`id_kostum`) REFERENCES `kostum` (`id_kostum`),
  ADD CONSTRAINT `fk_detail_sewa` FOREIGN KEY (`id_sewa`) REFERENCES `sewa` (`id_sewa`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
