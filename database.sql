-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 31, 2026 at 05:00 AM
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
-- Database: `webdailyjournal`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_logs`
--

CREATE TABLE `ai_logs` (
  `id` int(11) NOT NULL,
  `target_type` enum('article','gallery','other') NOT NULL DEFAULT 'article',
  `target_id` int(11) DEFAULT NULL,
  `fitur` varchar(30) NOT NULL,
  `provider` varchar(30) NOT NULL DEFAULT 'gemini',
  `status` varchar(30) NOT NULL,
  `http_code` int(11) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ai_logs`
--

INSERT INTO `ai_logs` (`id`, `target_type`, `target_id`, `fitur`, `provider`, `status`, `http_code`, `error_message`, `created_at`) VALUES
(1, 'article', 6, 'image_mod', 'gemini', 'disabled', NULL, 'Fitur AI dinonaktifkan atau API key kosong.', '2026-12-26 14:35:47'),
(2, 'gallery', 1, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-26 15:04:28'),
(3, 'gallery', 1, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-26 15:07:32'),
(4, 'article', 11, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-28 20:53:51'),
(5, 'article', 10, 'image_mod', 'gemini', 'invalid_image', NULL, 'Format gambar asli tidak didukung atau file rusak.', '2026-12-28 20:54:08'),
(6, 'article', 9, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-28 20:54:42'),
(7, 'article', 8, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-28 20:54:49'),
(8, 'article', 7, 'image_mod', 'gemini', 'curl_error', NULL, 'Operation timed out after 60004 milliseconds with 0 bytes received', '2026-12-28 20:55:59'),
(9, 'article', 10, 'image_mod', 'gemini', 'invalid_image', NULL, 'Format gambar asli tidak didukung atau file rusak.', '2026-12-28 20:56:28'),
(10, 'article', 10, 'image_mod', 'gemini', 'invalid_image', NULL, 'Format gambar asli tidak didukung atau file rusak.', '2026-12-31 10:54:28'),
(11, 'gallery', 5, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-31 10:54:42'),
(12, 'gallery', 7, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-31 10:55:20'),
(13, 'article', 12, 'image_mod', 'gemini', 'success', 200, NULL, '2026-12-31 10:56:28');

-- --------------------------------------------------------

--
-- Table structure for table `article`
--

CREATE TABLE `article` (
  `id` int(11) NOT NULL,
  `judul` text DEFAULT NULL,
  `isi` text DEFAULT NULL,
  `gambar` text DEFAULT NULL,
  `gambar_status` enum('tanpa_gambar','terbit','review_manual','tolak') NOT NULL DEFAULT 'tanpa_gambar',
  `gambar_ai_label` varchar(100) DEFAULT NULL,
  `gambar_ai_score` decimal(4,2) DEFAULT NULL,
  `gambar_ai_note` text DEFAULT NULL,
  `gambar_checked_at` datetime DEFAULT NULL,
  `tanggal` datetime DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `article`
--

INSERT INTO `article` (`id`, `judul`, `isi`, `gambar`, `gambar_status`, `gambar_ai_label`, `gambar_ai_score`, `gambar_ai_note`, `gambar_checked_at`, `tanggal`, `username`) VALUES
(7, 'Drum Set milik Echa Soemantri', 'Dokumentasi foto drum set milik Echa Soemantri. Disimpan di jurnal sebagai arsip referensi set drum.', 'echa_drum_set.jpeg', 'review_manual', NULL, NULL, NULL, NULL, '2026-12-28 19:10:00', 'admin'),
(8, 'Gedung H Kampus UDINUS', 'Potret Gedung H di kawasan kampus UDINUS tempat kegiatan perkuliahan berlangsung.', 'gedung_g_udinus.jpeg', 'terbit', 'aman', 1.00, 'Gambar menampilkan gedung perkantoran atau pendidikan dengan desain modern.', '2026-12-28 20:54:49', '2026-12-28 19:20:00', 'admin'),
(9, 'Pemandangan Gunung', 'Foto pemandangan alam pegunungan untuk melengkapi catatan dan arsip visual di jurnal harian.', 'gunung.jpg', 'terbit', 'aman', 0.99, 'Gambar menunjukkan pemandangan alam pegunungan yang indah dan tidak mengandung konten berbahaya.', '2026-12-28 20:54:42', '2026-12-28 19:30:00', 'admin'),
(10, 'RedBull RB22 F1 Car', 'Dokumentasi foto mobil balap F1 RedBull RB22 sebagai bagian dari koleksi catatan di jurnal harian.', 'rb22.jpg', 'review_manual', NULL, NULL, NULL, NULL, '2026-12-28 19:40:00', 'admin'),
(11, 'Kebun Teh', 'Potret hamparan hijau kebun teh yang disimpan sebagai arsip suasana alam di jurnal harian.', 'kebun_teh.jpeg', 'terbit', 'aman', 1.00, 'Gambar merupakan pemandangan kebun teh yang indah dan sangat pantas untuk dipublikasikan.', '2026-12-28 20:53:51', '2026-12-28 19:50:00', 'admin'),
(12, 'Seseorang baru saja berbahagia', 'Seseorang telah mendapatkan kabar yang bahagia. Ia pun ikut bahagia.', '20261231105626_b952b110.jpeg', 'terbit', 'aman', 1.00, 'Gambar menampilkan seorang pria yang sedang antusias dengan ponselnya dan tidak mengandung konten berbahaya.', '2026-12-31 10:56:26', '2026-12-31 10:56:26', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `article_tags`
--

CREATE TABLE `article_tags` (
  `article_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL,
  `source` enum('ai','manual') NOT NULL DEFAULT 'manual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `article_tags`
--

INSERT INTO `article_tags` (`article_id`, `tag_id`, `source`) VALUES
(8, 1, 'ai'),
(8, 17, 'ai'),
(8, 18, 'ai'),
(9, 9, 'ai'),
(9, 10, 'ai'),
(9, 13, 'ai'),
(9, 15, 'ai'),
(11, 9, 'ai'),
(11, 10, 'ai'),
(11, 11, 'ai'),
(12, 19, 'ai'),
(12, 20, 'ai'),
(12, 21, 'ai'),
(12, 22, 'ai');

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) DEFAULT NULL,
  `gambar` text NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `username` varchar(50) DEFAULT NULL,
  `status` enum('terbit','review_manual','tolak') NOT NULL DEFAULT 'terbit',
  `ai_label` varchar(100) DEFAULT NULL,
  `ai_score` decimal(4,2) DEFAULT NULL,
  `ai_note` text DEFAULT NULL,
  `ai_tags` text DEFAULT NULL,
  `ai_checked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `judul`, `gambar`, `tanggal`, `username`, `status`, `ai_label`, `ai_score`, `ai_note`, `ai_tags`, `ai_checked_at`) VALUES
(1, 'Error Pop Up', '20261226150423.jpg', '2026-12-26 15:04:23', 'admin', 'terbit', 'aman', 0.98, 'Gambar merupakan tangkapan layar pesan galat sistem komputer yang tidak melanggar kebijakan konten.', 'teknologi, komputer, kesalahan sistem', '2026-12-26 15:07:32'),
(2, 'Drum Set milik Echa Soemantri', 'echa_drum_set.jpeg', '2026-12-28 19:10:00', 'admin', 'review_manual', NULL, NULL, NULL, NULL, NULL),
(3, 'Kebun Teh', 'kebun_teh.jpeg', '2026-12-28 19:20:00', 'admin', 'review_manual', NULL, NULL, NULL, NULL, NULL),
(4, 'Pemandangan Gunung', 'gunung.jpg', '2026-12-28 19:30:00', 'admin', 'review_manual', NULL, NULL, NULL, NULL, NULL),
(5, 'Gedung H Kampus UDINUS', 'gedung_g_udinus.jpeg', '2026-12-28 19:40:00', 'admin', 'terbit', 'aman', 0.99, 'Gambar menampilkan gedung universitas yang bersih dan tidak mengandung konten terlarang.', 'arsitektur, pendidikan, gedung, perkotaan', '2026-12-31 10:54:42'),
(6, 'RedBull RB22 F1 Car', 'rb22.jpg', '2026-12-31 10:40:42', 'admin', 'review_manual', NULL, NULL, NULL, NULL, NULL),
(7, 'Mahasiswa Belajar', '20261231105516_7a1dfe7d.png', '2026-12-31 10:55:35', 'admin', 'terbit', 'aman', 0.99, 'Gambar menampilkan sekelompok mahasiswa yang sedang belajar bersama menggunakan perangkat teknologi.', 'mahasiswa, pendidikan, teknologi, belajar', '2026-12-31 10:55:16');

-- --------------------------------------------------------

--
-- Table structure for table `tags`
--

CREATE TABLE `tags` (
  `id` int(11) NOT NULL,
  `nama` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tags`
--

INSERT INTO `tags` (`id`, `nama`) VALUES
(10, 'alam'),
(1, 'arsitektur'),
(3, 'bangunan umum'),
(20, 'ekspresi ceria'),
(17, 'gedung'),
(8, 'kakek'),
(4, 'keharmonisan'),
(5, 'masa tua'),
(7, 'nenek'),
(6, 'pasangan'),
(13, 'pegunungan'),
(9, 'pemandangan'),
(18, 'pendidikan'),
(22, 'penggunaan ponsel'),
(11, 'perkebunan'),
(19, 'pria'),
(21, 'teknologi'),
(2, 'tempat ibadah'),
(15, 'wisata');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `password`, `foto`) VALUES
(1, 'admin', '$2y$10$JprPhM/0pOVsHSC/i8nKVO9YbOkz179fSqnJIpKox92rXnb7kbuqm', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_logs`
--
ALTER TABLE `ai_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `article`
--
ALTER TABLE `article`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `article_tags`
--
ALTER TABLE `article_tags`
  ADD PRIMARY KEY (`article_id`,`tag_id`),
  ADD KEY `fk_at_tag` (`tag_id`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tags_nama` (`nama`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_logs`
--
ALTER TABLE `ai_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `article`
--
ALTER TABLE `article`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `article_tags`
--
ALTER TABLE `article_tags`
  ADD CONSTRAINT `fk_at_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_at_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
