-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 04:27 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sipeka`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_peminjaman`
--

CREATE TABLE `detail_peminjaman` (
  `detail_id` int(11) NOT NULL,
  `peminjaman_id` int(11) NOT NULL,
  `peralatan_id` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `kondisi_kembali` varchar(100) DEFAULT 'Baik'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_peminjaman`
--

INSERT INTO `detail_peminjaman` (`detail_id`, `peminjaman_id`, `peralatan_id`, `jumlah`, `kondisi_kembali`) VALUES
(1, 1, 1, 1, 'Baik'),
(2, 1, 4, 15, 'Baik'),
(3, 2, 1, 1, 'Baik'),
(4, 2, 2, 1, 'Baik'),
(5, 2, 3, 1, 'Baik'),
(6, 2, 4, 8, 'Baik'),
(7, 2, 5, 2, 'Baik'),
(8, 3, 1, 1, 'Baik'),
(9, 3, 2, 3, 'Baik'),
(10, 3, 3, 2, 'Baik'),
(11, 3, 4, 15, 'Baik'),
(12, 3, 5, 2, 'Baik'),
(13, 4, 1, 1, 'Baik'),
(14, 4, 4, 15, 'Baik'),
(15, 5, 2, 2, 'Baik'),
(16, 6, 2, 1, 'Baik');

-- --------------------------------------------------------

--
-- Table structure for table `login_gagal`
--

CREATE TABLE `login_gagal` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `username` varchar(50) NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `notifikasi_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `peminjaman_id` int(11) DEFAULT NULL,
  `pesan` text NOT NULL,
  `status` enum('belum_dibaca','sudah_dibaca') NOT NULL DEFAULT 'belum_dibaca',
  `suara` tinyint(1) NOT NULL DEFAULT 0,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`notifikasi_id`, `user_id`, `peminjaman_id`, `pesan`, `status`, `suara`, `tanggal`) VALUES
(1, 1, 2, 'Pengajuan peminjaman baru (PJM-20261128-877) dari Hima Bisnis Digital untuk acara seminar canva.', 'belum_dibaca', 1, '2026-11-28 15:06:24'),
(2, 5, 2, 'Pengajuan peminjaman baru (PJM-20261128-877) dari Hima Bisnis Digital untuk acara seminar canva.', 'belum_dibaca', 1, '2026-11-28 15:06:24'),
(3, 1, 3, 'Pengajuan peminjaman baru (PJM-20261128-722) dari Hima Bisnis Digital untuk acara seminar bisdi.', 'belum_dibaca', 1, '2026-11-28 15:17:14'),
(4, 5, 3, 'Pengajuan peminjaman baru (PJM-20261128-722) dari Hima Bisnis Digital untuk acara seminar bisdi.', 'belum_dibaca', 1, '2026-11-28 15:17:14'),
(5, 1, 4, 'Pengajuan peminjaman baru (PJM-20261128-955) dari Hima Sistem Informasi untuk acara seminar ui/ux.', 'belum_dibaca', 1, '2026-11-28 15:52:06'),
(6, 5, 4, 'Pengajuan peminjaman baru (PJM-20261128-955) dari Hima Sistem Informasi untuk acara seminar ui/ux.', 'belum_dibaca', 1, '2026-11-28 15:52:06'),
(7, 1, 5, 'Pengajuan peminjaman baru (PJM-20261129-889) dari Hima Bisnis Digital untuk acara seminar bisdi.', 'belum_dibaca', 1, '2026-11-29 13:01:57'),
(8, 5, 5, 'Pengajuan peminjaman baru (PJM-20261129-889) dari Hima Bisnis Digital untuk acara seminar bisdi.', 'belum_dibaca', 1, '2026-11-29 13:01:57'),
(9, 1, 6, 'Pengajuan peminjaman baru (PJM-20261129-334) dari Hima Sistem Informasi untuk acara seminar.', 'belum_dibaca', 1, '2026-11-29 19:47:36'),
(10, 5, 6, 'Pengajuan peminjaman baru (PJM-20261129-334) dari Hima Sistem Informasi untuk acara seminar.', 'belum_dibaca', 1, '2026-11-29 19:47:36'),
(11, 2, NULL, 'Pengajuan peminjaman untuk \'seminar\' telah disetujui oleh Admin Sarpras.', '', 0, '2026-11-29 19:48:04'),
(12, 2, NULL, 'Pengajuan \'seminar ui/ux\' ditolak. Alasan: libur', '', 0, '2026-11-29 21:01:18');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `peminjaman_id` int(11) NOT NULL,
  `kode_pinjam` varchar(30) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pj` varchar(100) NOT NULL,
  `no_hp_pj` varchar(20) NOT NULL,
  `nama_event` varchar(150) NOT NULL,
  `tempat_event` varchar(100) NOT NULL,
  `tgl_pinjam` datetime NOT NULL,
  `tgl_kembali` datetime NOT NULL,
  `tgl_dikembalikan` datetime DEFAULT NULL,
  `keperluan` text NOT NULL,
  `surat_peminjaman` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','diterima','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan_admin` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `kondisi_kembali` varchar(50) DEFAULT NULL,
  `catatan_kembali` text DEFAULT NULL,
  `bukti_kembali` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`peminjaman_id`, `kode_pinjam`, `user_id`, `pj`, `no_hp_pj`, `nama_event`, `tempat_event`, `tgl_pinjam`, `tgl_kembali`, `tgl_dikembalikan`, `keperluan`, `surat_peminjaman`, `status`, `catatan_admin`, `created_at`, `kondisi_kembali`, `catatan_kembali`, `bukti_kembali`) VALUES
(1, 'PJM-20261128-001', 2, 'Aminudin', '085712345678', 'Malam Puncak HIMASI', 'Gedung Graha BTH', '2026-11-28 08:00:00', '2026-11-29 17:00:00', '2026-11-28 15:40:49', 'Kebutuhan audio dan kursi tamu acara malam puncak', NULL, 'dikembalikan', NULL, '2026-11-28 04:19:14', NULL, NULL, NULL),
(2, 'PJM-20261128-877', 4, 'andin', '087674532', 'seminar canva', 'Graha BTH', '2026-11-29 08:00:00', '2026-11-29 17:00:00', NULL, 'acara seminar', NULL, 'menunggu', NULL, '2026-11-28 08:06:23', NULL, NULL, NULL),
(3, 'PJM-20261128-722', 4, 'maryam', '08434652328', 'seminar bisdi', 'aula rektorat', '2026-11-28 08:00:00', '2026-11-28 17:00:00', NULL, 'acara munggahan', NULL, 'menunggu', NULL, '2026-11-28 08:17:14', NULL, NULL, NULL),
(4, 'PJM-20261128-955', 2, 'syifa', '08852767257', 'seminar ui/ux', 'Aula Rektorat', '2026-11-28 08:00:00', '2026-11-28 17:00:00', NULL, 'seminar SI', NULL, 'ditolak', 'libur', '2026-11-28 08:52:06', NULL, NULL, NULL),
(5, 'PJM-20261129-889', 4, 'syifa', '084354267632', 'seminar bisdi', 'Graha BTH', '2026-11-29 08:00:00', '2026-11-30 17:00:00', NULL, 'dokumentasi acara', NULL, 'menunggu', NULL, '2026-11-29 06:01:57', NULL, NULL, NULL),
(6, 'PJM-20261129-334', 2, 'aji', '0823426232', 'seminar', 'BCH', '2026-12-09 08:00:00', '2026-12-09 17:00:00', '2026-11-29 19:55:10', 'ada aja', NULL, 'dikembalikan', NULL, '2026-11-29 12:47:36', 'Baik', '', 'bukti_6_1795956910.png');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan_sistem`
--

CREATE TABLE `pengaturan_sistem` (
  `id` int(11) NOT NULL DEFAULT 1,
  `status_layanan` varchar(20) NOT NULL DEFAULT 'buka',
  `pesan_tutup` text DEFAULT NULL,
  `maks_hari_pinjam` int(11) NOT NULL DEFAULT 3,
  `min_hari_sebelum` int(11) NOT NULL DEFAULT 1,
  `maks_unit_per_alat` int(11) NOT NULL DEFAULT 10,
  `wa_admin` varchar(30) DEFAULT NULL,
  `jam_operasional` varchar(100) DEFAULT 'Senin - Jumat, 08.00 - 16.00 WIB',
  `tata_tertib` text DEFAULT NULL,
  `nama_admin` varchar(150) DEFAULT NULL,
  `nip_admin` varchar(60) DEFAULT NULL,
  `jabatan_admin` varchar(150) DEFAULT NULL,
  `email_admin` varchar(150) DEFAULT NULL,
  `wa_pribadi_admin` varchar(40) DEFAULT NULL,
  `foto_admin` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengaturan_sistem`
--

INSERT INTO `pengaturan_sistem` (`id`, `status_layanan`, `pesan_tutup`, `maks_hari_pinjam`, `min_hari_sebelum`, `maks_unit_per_alat`, `wa_admin`, `jam_operasional`, `tata_tertib`, `nama_admin`, `nip_admin`, `jabatan_admin`, `email_admin`, `wa_pribadi_admin`, `foto_admin`) VALUES
(1, 'buka', 'Layanan peminjaman sarpras sedang ditutup sementara untuk inventarisasi.', 2, 1, 10, '085871659232', 'Senin - Jumat, 08.00 - 16.00 WIB', '1. Pengambilan dan pengembalian alat dilakukan sesuai jam operasional Bagian Sarpras.\r\n2. Peminjam wajib menjaga keutuhan dan kebersihan peralatan selama kegiatan berlangsung.\r\n3. Kerusakan atau kehilangan alat akibat kelalaian menjadi tanggung jawab organisasi peminjam.', 'Dede Syifa Maspupah', '', '', '', '', 'admin_1_1795963308.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `peralatan`
--

CREATE TABLE `peralatan` (
  `peralatan_id` int(11) NOT NULL,
  `kode` varchar(20) NOT NULL,
  `gambar` varchar(255) DEFAULT 'default.png',
  `nama_alat` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT 'Umum',
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` varchar(50) NOT NULL DEFAULT 'Baik',
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `peralatan`
--

INSERT INTO `peralatan` (`peralatan_id`, `kode`, `gambar`, `nama_alat`, `kategori`, `stok`, `kondisi`, `keterangan`) VALUES
(1, 'ALT-001', 'soundsystem.PNG', 'Sound System', 'Audio', 2, 'Baik', '1 Set Speaker Aktif + 2 Mic Wireless'),
(2, 'ALT-002', 'kamera.PNG', 'Kamera DSLR', 'Dokumentasi', 3, 'Baik', 'Termasuk lensa kit & baterai'),
(3, 'ALT-003', 'panggung.PNG', 'Panggung Portable', 'Perlengkapan', 2, 'Baik', 'Ukuran 4x6 meter modular'),
(4, 'ALT-004', 'kursi.PNG', 'Kursi Tamu', 'Perlengkapan', 29, 'Baik', 'Kursi futura acara kampus'),
(5, 'ALT-005', 'proyektor.PNG', 'Proyektor LCD', 'Visual', 2, 'Rusak Ringan', 'Termasuk kabel HDMI & VGA');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `gambar` varchar(255) DEFAULT 'default.png',
  `username` varchar(50) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `tlp` varchar(20) DEFAULT NULL,
  `gmail` varchar(100) NOT NULL,
  `role` enum('admin','pengguna') NOT NULL DEFAULT 'pengguna',
  `status` enum('belum_aktif','aktif','nonaktif') NOT NULL DEFAULT 'belum_aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `nip` varchar(50) DEFAULT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `no_hp` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `nama`, `gambar`, `username`, `password`, `tlp`, `gmail`, `role`, `status`, `created_at`, `nip`, `jabatan`, `email`, `no_hp`) VALUES
(1, 'Dede Syifa Maspupah', 'default.png', 'syifa', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081427213000', 'syifa@gmail.com', 'admin', 'aktif', '2026-11-28 04:19:14', NULL, NULL, NULL, ''),
(2, 'Hima Sistem Informasi', 'org_2_1795963632.png', 'himasi', '$2y$10$c7j31JsHjmB5IioFIdLBNu9n7lfETvyRcMf8FZQQ/TbbOdpy256Qy', '087533230000', 'himasi@gmail.com', 'pengguna', 'aktif', '2026-11-28 04:19:14', NULL, NULL, 'himasi@gmail.com', ''),
(3, 'Hima Farmasi', 'default.png', 'himafar', NULL, NULL, 'himafar@gmail.com', 'pengguna', 'belum_aktif', '2026-11-28 04:19:14', NULL, NULL, NULL, NULL),
(4, 'Hima Bisnis Digital', 'default.png', 'himabisdi', '$2y$10$nP527D0BXS85cTRlTr9fj.eCeQHJfIbFnD4wyT78nSwQnjkdzP5GC', '085249623265', 'himabisdi@gmail.com', 'pengguna', 'aktif', '2026-11-28 04:19:14', NULL, NULL, NULL, NULL),
(5, 'admin', 'default.png', 'admin', 'admin@ubth', '0324237', 'admin@ubth.com', 'admin', 'aktif', '2026-11-28 04:48:46', NULL, NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `idx_peminjaman` (`peminjaman_id`),
  ADD KEY `idx_peralatan` (`peralatan_id`);

--
-- Indexes for table `login_gagal`
--
ALTER TABLE `login_gagal`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`notifikasi_id`),
  ADD KEY `idx_notif_user` (`user_id`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`peminjaman_id`),
  ADD UNIQUE KEY `kode_pinjam` (`kode_pinjam`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `pengaturan_sistem`
--
ALTER TABLE `pengaturan_sistem`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `peralatan`
--
ALTER TABLE `peralatan`
  ADD PRIMARY KEY (`peralatan_id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `gmail` (`gmail`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `login_gagal`
--
ALTER TABLE `login_gagal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `notifikasi_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `peminjaman_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `peralatan`
--
ALTER TABLE `peralatan`
  MODIFY `peralatan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD CONSTRAINT `fk_detail_peminjaman` FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`peminjaman_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_detail_peralatan` FOREIGN KEY (`peralatan_id`) REFERENCES `peralatan` (`peralatan_id`);

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
