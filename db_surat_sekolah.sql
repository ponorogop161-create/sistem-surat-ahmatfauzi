-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 10 Des 2026 pada 08.03
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_surat_sekolah`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_surat`
--

CREATE TABLE `jenis_surat` (
  `id` int(11) NOT NULL,
  `nama_surat` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `persyaratan` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `jenis_surat`
--

INSERT INTO `jenis_surat` (`id`, `nama_surat`, `deskripsi`, `persyaratan`, `status`, `created_at`) VALUES
(1, 'Surat Pernyataan', 'dhoiewhdoi', 'KTP, KK, SIM, SNTK, BPKB', 'aktif', '2026-12-10 01:53:26'),
(2, 'Surat Keterangan Aktif Sekolah', 'Surat keterangan yang menyatakan bahwa siswa masih aktif mengikuti kegiatan pendidikan di sekolah.', 'Kartu Pelajar, Kartu Keluarga', 'aktif', '2026-12-10 03:27:08'),
(3, 'Surat Keterangan Kelakuan Baik', 'Surat keterangan yang menerangkan bahwa siswa memiliki perilaku baik selama menjadi peserta didik.', 'Kartu Pelajar, Kartu Keluarga', 'aktif', '2026-12-10 03:27:08'),
(4, 'Surat Keterangan Tidak Mampu', 'Surat keterangan yang menerangkan kondisi ekonomi siswa atau keluarga.', 'Kartu Keluarga, KTP Orang Tua, Surat Pengantar RT/RW', 'aktif', '2026-12-10 03:27:08'),
(5, 'Surat Keterangan Lulus', 'Surat keterangan yang menyatakan bahwa siswa telah menyelesaikan pendidikan.', 'Kartu Pelajar, Bukti Kelulusan', 'aktif', '2026-12-10 03:27:08'),
(6, 'Surat Keterangan Pengganti Kartu Pelajar', 'Surat keterangan sementara sebagai pengganti kartu pelajar yang hilang atau rusak.', 'Kartu Keluarga, Surat Kehilangan (jika hilang)', 'aktif', '2026-12-10 03:27:08'),
(7, 'Surat Izin Penelitian', 'Surat pengantar izin untuk melaksanakan kegiatan penelitian di lingkungan sekolah atau instansi lain.', 'Identitas Pemohon, Proposal Penelitian', 'aktif', '2026-12-10 03:27:08');

-- --------------------------------------------------------

--
-- Struktur dari tabel `nomor_surat`
--

CREATE TABLE `nomor_surat` (
  `id` int(11) NOT NULL,
  `tahun` year(4) NOT NULL,
  `nomor_urut` int(11) NOT NULL,
  `nomor_lengkap` varchar(100) NOT NULL,
  `pengajuan_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_surat`
--

CREATE TABLE `pengajuan_surat` (
  `id` int(11) NOT NULL,
  `kode_registrasi` varchar(30) NOT NULL,
  `user_id` int(11) NOT NULL,
  `jenis_surat` varchar(100) NOT NULL,
  `keperluan` text NOT NULL,
  `lampiran` varchar(255) DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'Menunggu Verifikasi TU',
  `catatan_tu` text DEFAULT NULL,
  `catatan_pejabat` text DEFAULT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengajuan_surat`
--

INSERT INTO `pengajuan_surat` (`id`, `kode_registrasi`, `user_id`, `jenis_surat`, `keperluan`, `lampiran`, `status`, `catatan_tu`, `catatan_pejabat`, `tanggal_pengajuan`, `updated_at`) VALUES
(1, 'REG-20261210-0B871D', 5, 'Surat Pernyataan', 'jggjyu', '46c0df11f82136053fb3a2da66efb40a.png', 'Disetujui', '', '', '2026-12-10 08:54:09', '2026-12-10 02:23:36'),
(2, 'REG-20261210-877481', 5, 'Surat Pernyataan', 'bkjjjjjjjjjjjjjjjjjjjfffffffffffffffffffffffffffffffffffffffffffffffffffffffffyyyyyyyyyyyyyyyyyyyyyyyyyyyyyy', '6bde86ab562607edcc085f930dfecc30.png', 'Perlu Perbaikan', 'ktp', NULL, '2026-12-10 09:26:23', '2026-12-10 03:13:06'),
(3, 'REG-20261210-390D0E', 5, 'Surat Pernyataan', 'ssqsqs', NULL, 'Ditolak', 'swq', NULL, '2026-12-10 10:16:51', '2026-12-10 03:28:24'),
(4, 'REG-20261210-CBD875', 5, 'Surat Pernyataan', 'asssqq', 'c736b0bf0e1bcba6cf4fa1b2062ffa12.jpg', 'Perlu Perbaikan', 's', NULL, '2026-12-10 10:17:17', '2026-12-10 03:28:33'),
(5, 'REG-20261210-4818CB', 6, 'Surat Pernyataan', 'sazzwsw', '1f01c3c2643daff7249c1db8fd462918.png', 'Menunggu Persetujuan', '', NULL, '2026-12-10 10:26:12', '2026-12-10 03:28:40'),
(6, 'REG-20261210-B68172', 6, 'Surat Izin Penelitian', 'dwwwwdwdw', '1749e3e9c32c9bc83ef6a020d10a9d1c.png', 'Disetujui', '', '', '2026-12-10 10:27:42', '2026-12-10 03:29:15'),
(7, 'REG-20261210-D93BD5', 6, 'Surat Keterangan Lulus', 'Mengajukan Surat', NULL, 'Disetujui', '', '', '2026-12-10 12:41:54', '2026-12-10 05:42:56'),
(8, 'REG-20261210-AF4722', 6, 'Surat Keterangan Aktif Sekolah', 'xa', NULL, 'Menunggu Verifikasi TU', NULL, NULL, '2026-12-10 12:55:42', '2026-12-10 05:55:42');

-- --------------------------------------------------------

--
-- Struktur dari tabel `riwayat_pengajuan`
--

CREATE TABLE `riwayat_pengajuan` (
  `id` int(11) NOT NULL,
  `pengajuan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status_sebelumnya` varchar(40) DEFAULT NULL,
  `status_baru` varchar(40) NOT NULL,
  `catatan` text DEFAULT NULL,
  `waktu` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id` int(11) NOT NULL,
  `nis` varchar(30) NOT NULL,
  `nisn` varchar(20) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `kelas` varchar(30) NOT NULL,
  `jurusan` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `status` enum('aktif','lulus','pindah') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id`, `nis`, `nisn`, `nama`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `kelas`, `jurusan`, `alamat`, `no_hp`, `status`, `created_at`) VALUES
(1, '2323122321', '323322', 'Ahmat Fauzi', 'L', 'Ponorogo', '2026-12-21', 'XI RPL 2', 'Rekayasa Perangkat Lunak', 'Jl. Agung, Karangmojo, Balong', '082257013571', 'aktif', '2026-12-10 01:43:17'),
(2, '3243432', '332232', 'Ahmat Sahroni', 'P', 'Ponorogo', '2026-12-10', 'XII TKR 4', 'TKJ', 'Jl. Agung, Karangmojo, Balong', '343243432', 'aktif', '2026-12-10 03:25:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rfid_uid` varchar(100) DEFAULT NULL,
  `role` enum('siswa','tu','pejabat') NOT NULL,
  `siswa_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `rfid_uid`, `role`, `siswa_id`, `created_at`) VALUES
(3, 'Administrator TU', 'admin', '$2y$10$oNPeCXWqz/sZxK4ZNYrPvuV2/gR4KusCKxs4sCn.ZRGE.XhCeSQk2', NULL, 'tu', NULL, '2026-12-10 01:30:06'),
(4, 'Kepala Sekolah', 'kepala', '$2y$10$51C2M6B3KwKpbr1KCRpAo.g7LPe6TqCAzuCpy9.E9SUIJQOgPdnLe', NULL, 'pejabat', NULL, '2026-12-10 01:30:06'),
(5, 'Ahmat Fauzi', '2323122321', '$2y$10$ZImaFMUep.55foMjTsrPPe4H7N6zj0LsT9IGRY29HUF21.wIvhezu', NULL, 'siswa', 1, '2026-12-10 01:45:22'),
(6, 'Ahmat Sahroni', 'siswa', '$2y$10$kWhza4uMkNMdFNsV9PVAT.wTrKtqhA8K.nDBX4bzxu1enejejI0L2', NULL, 'siswa', 2, '2026-12-10 03:25:20');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `jenis_surat`
--
ALTER TABLE `jenis_surat`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `nomor_surat`
--
ALTER TABLE `nomor_surat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pengajuan_id` (`pengajuan_id`),
  ADD UNIQUE KEY `uq_nomor_lengkap` (`nomor_lengkap`),
  ADD UNIQUE KEY `uq_tahun_nomor` (`tahun`,`nomor_urut`);

--
-- Indeks untuk tabel `pengajuan_surat`
--
ALTER TABLE `pengajuan_surat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_registrasi` (`kode_registrasi`),
  ADD KEY `idx_pengajuan_user` (`user_id`),
  ADD KEY `idx_pengajuan_status` (`status`),
  ADD KEY `idx_pengajuan_tanggal` (`tanggal_pengajuan`),
  ADD KEY `idx_pengajuan_jenis` (`jenis_surat`);

--
-- Indeks untuk tabel `riwayat_pengajuan`
--
ALTER TABLE `riwayat_pengajuan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_riwayat_pengajuan` (`pengajuan_id`),
  ADD KEY `idx_riwayat_user` (`user_id`),
  ADD KEY `idx_riwayat_waktu` (`waktu`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `siswa_id` (`siswa_id`),
  ADD UNIQUE KEY `rfid_uid` (`rfid_uid`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `jenis_surat`
--
ALTER TABLE `jenis_surat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `nomor_surat`
--
ALTER TABLE `nomor_surat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pengajuan_surat`
--
ALTER TABLE `pengajuan_surat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `riwayat_pengajuan`
--
ALTER TABLE `riwayat_pengajuan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `nomor_surat`
--
ALTER TABLE `nomor_surat`
  ADD CONSTRAINT `fk_nomor_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan_surat` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengajuan_surat`
--
ALTER TABLE `pengajuan_surat`
  ADD CONSTRAINT `fk_pengajuan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `riwayat_pengajuan`
--
ALTER TABLE `riwayat_pengajuan`
  ADD CONSTRAINT `fk_riwayat_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan_surat` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
