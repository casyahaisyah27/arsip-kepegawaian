-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 07 Des 2026 pada 03.42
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
-- Database: `arsip_kepegawaian_binamarga`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `klasifikasi`
--

CREATE TABLE `klasifikasi` (
  `id` int(11) NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama_klasifikasi` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `klasifikasi`
--

INSERT INTO `klasifikasi` (`id`, `kode`, `nama_klasifikasi`) VALUES
(1, '000', 'Umum dan Tata Usaha'),
(2, '000.1', 'Ketatausahaan'),
(3, '000.2', 'Kepegawaian'),
(4, '005', 'Perencanaan dan Program'),
(5, '600', 'Pekerjaan Umum dan Infrastruktur'),
(6, '620', 'Jalan dan Jembatan'),
(7, '621', 'Pembangunan dan Pemeliharaan Jalan'),
(8, '622', 'Pembangunan dan Pemeliharaan Jembatan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `surat_keluar`
--

CREATE TABLE `surat_keluar` (
  `id` int(11) NOT NULL,
  `nomor_surat` varchar(100) NOT NULL,
  `klasifikasi` varchar(20) NOT NULL,
  `tujuan_surat` varchar(200) NOT NULL,
  `perihal` text NOT NULL,
  `tanggal_surat` date NOT NULL,
  `tanggal_arsip` date NOT NULL,
  `nomor_arsip` varchar(100) DEFAULT NULL,
  `nomor_berkas` varchar(100) DEFAULT NULL,
  `file_surat` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `surat_keluar`
--

INSERT INTO `surat_keluar` (`id`, `nomor_surat`, `klasifikasi`, `tujuan_surat`, `perihal`, `tanggal_surat`, `tanggal_arsip`, `nomor_arsip`, `nomor_berkas`, `file_surat`) VALUES
(9, '56', '000.1', 'r', 'r', '0002-02-22', '0002-02-22', NULL, NULL, ''),
(10, '809', '620', 'M', 'c', '2026-08-03', '2026-08-06', 'nsajnj', 'hdnknsd', '1787278081_SPS___002_-_Daihatsu_Terios_BK-1960-ADV___RR_Faskes.pdf');

-- --------------------------------------------------------

--
-- Struktur dari tabel `surat_masuk`
--

CREATE TABLE `surat_masuk` (
  `id` int(11) NOT NULL,
  `klasifikasi` varchar(20) NOT NULL,
  `nomor_surat` varchar(100) NOT NULL,
  `tanggal_surat` date NOT NULL,
  `asal_surat` varchar(200) NOT NULL,
  `perihal` text NOT NULL,
  `tanggal_arsip` date NOT NULL,
  `nomor_arsip` varchar(100) DEFAULT NULL,
  `nomor_berkas` varchar(100) DEFAULT NULL,
  `file_surat` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `surat_masuk`
--

INSERT INTO `surat_masuk` (`id`, `klasifikasi`, `nomor_surat`, `tanggal_surat`, `asal_surat`, `perihal`, `tanggal_arsip`, `nomor_arsip`, `nomor_berkas`, `file_surat`) VALUES
(9, '000', '56', '0005-04-04', '5', '5', '0005-05-05', NULL, NULL, NULL),
(10, '000', 'dknskdn', '2026-08-06', 'c', 'ajjsjs', '2026-08-05', 'nsajnj', 'hdnknsd', '1787277777_POE-4600005729-CDR.pdf'),
(11, '600', '3', '0003-02-02', '23', 'w4', '2026-08-19', '4', '44', '1787278174_POE-4600005729-CDR.pdf'),
(12, '000.2', 'rr55e', '2026-08-26', 'c', 't', '2026-08-31', 'iir', '44', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pegawai') NOT NULL DEFAULT 'pegawai',
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `username`, `password`, `role`, `status`, `created_at`) VALUES
(2, 'Administrator', 'admin', '$2y$10$Qse7LEsqc6xQMbB0UTLmE.Pp3Kq6z98Q53ZGtuK7tNsbtPcafeWle', 'admin', 'aktif', '2026-08-20 08:13:07'),
(3, 'caca', 'caca', '$2y$10$EqBjm1gKwc4IEQEeaIAOJeQ/ICHihApFTTr8aPB1knGGkANDch4vq', 'pegawai', 'aktif', '2026-08-20 09:02:11');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `klasifikasi`
--
ALTER TABLE `klasifikasi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `surat_keluar`
--
ALTER TABLE `surat_keluar`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `surat_masuk`
--
ALTER TABLE `surat_masuk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `klasifikasi`
--
ALTER TABLE `klasifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `surat_keluar`
--
ALTER TABLE `surat_keluar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `surat_masuk`
--
ALTER TABLE `surat_masuk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
