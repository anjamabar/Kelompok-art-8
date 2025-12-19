-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 16 Des 2025 pada 17.32
-- Versi server: 8.0.30
-- Versi PHP: 8.2.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sekolah`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `absensi`
--

CREATE TABLE `absensi` (
  `id_absen` int NOT NULL,
  `id_siswa` int DEFAULT NULL,
  `id_mapel` int DEFAULT NULL,
  `id_kelas` int DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `status` enum('hadir','izin','sakit','alpa') DEFAULT NULL,
  `alasan` text,
  `bukti` varchar(255) DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `verifikasi_guru` enum('menunggu','disetujui','ditolak') DEFAULT 'menunggu',
  `catatan_guru` text,
  `bukti_lokasi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `absensi`
--

INSERT INTO `absensi` (`id_absen`, `id_siswa`, `id_mapel`, `id_kelas`, `tanggal`, `jam`, `status`, `alasan`, `bukti`, `lokasi`, `verifikasi_guru`, `catatan_guru`, `bukti_lokasi`) VALUES
(173, 3, 62, 2, '2025-12-03', '10:06:23', 'sakit', 'grer', '1764727583_2a7c355c3dd34ea69d449cec0d71f889~tplv-jj85edgx6n-image-medium.jpeg', '-4.378788,121.553168 (52m)', 'disetujui', 'bakso kontol', '1764727583_1fd793bc4b584c3ba709ba8f25cbd02a~tplv-jj85edgx6n-image-medium.jpeg'),
(174, 3, 69, 2, '2025-12-03', '11:16:41', 'alpa', 'biji gua lari', '1764731733_1fd793bc4b584c3ba709ba8f25cbd02a~tplv-jj85edgx6n-image-medium.jpeg', '-4.378788,121.553168 (52m)', 'disetujui', 'biji kau lah', '1764731733_2a7c355c3dd34ea69d449cec0d71f889~tplv-jj85edgx6n-image-medium.jpeg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id_admin` int NOT NULL,
  `id_user` int NOT NULL,
  `nama_admin` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `admin`
--

INSERT INTO `admin` (`id_admin`, `id_user`, `nama_admin`, `no_hp`, `alamat`) VALUES
(2, 59, 'admin lebah', '4534735737', 'keppo');

-- --------------------------------------------------------

--
-- Struktur dari tabel `guru`
--

CREATE TABLE `guru` (
  `id_guru` int NOT NULL,
  `id_user` int NOT NULL,
  `nama_guru` varchar(100) DEFAULT NULL,
  `nip` varchar(20) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `agama` varchar(50) DEFAULT NULL,
  `kewarganegaraan` varchar(50) DEFAULT 'WNI',
  `pendidikan_terakhir` varchar(50) DEFAULT NULL,
  `tahun_mulai_kerja` year DEFAULT NULL,
  `status_kepegawaian` enum('PNS','GTY','PTY','Honor') DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `guru`
--

INSERT INTO `guru` (`id_guru`, `id_user`, `nama_guru`, `nip`, `foto_profil`, `email`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `agama`, `kewarganegaraan`, `pendidikan_terakhir`, `tahun_mulai_kerja`, `status_kepegawaian`, `no_hp`, `alamat`) VALUES
(18, 42, 'IMNAWAN MELY MUSLAN, S.SI', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441210', 'Jl. Mekar Indah No.12, Kolaka'),
(19, 43, 'NURJAMIL P, S.Pd.I', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441211', 'Jl. Pemuda No.33, Kolaka'),
(20, 44, 'INSAWATI, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441212', 'Jl. Cempaka No.7, Kolaka'),
(21, 45, 'YUSNIATI, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441213', 'Jl. Ahmad Yani No.55, Kolaka'),
(22, 46, 'HASRAWARI, S.Com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441214', 'Jl. Belibis No.18, Kolaka'),
(23, 47, 'SUCIATI, S.Pd', '23134234', '', '12@kujuy.mom', 'koliki', '2025-12-25', 'P', 'konghuchu', 'WNI', 'tk', '2019', 'PNS', '082293441215', 'Jl. Mangga No.9, Kolaka'),
(24, 48, 'RISNA D. PITRA NATASYAH, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441216', 'Jl. H. Lelan No.25, Kolaka'),
(25, 49, 'Mustika, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441217', 'Jl. Kenanga No.4, Kolaka'),
(26, 50, 'RATNO KARDJONO, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441218', 'Jl. Pelangi No.29, Kolaka'),
(27, 51, 'NUR RAHMAT H.', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441219', 'Jl. SMA 1 No.10, Kolaka'),
(28, 52, 'NURFADILAH, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441220', 'Jl. Pasar Lama No.44, Kolaka'),
(29, 53, 'ZAINAL ASIS, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441221', 'Jl. Pendidikan No.11, Kolaka'),
(30, 54, 'ABDUL AZIZ, S.Ag', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441222', 'Jl. Religi No.15, Kolaka'),
(31, 55, 'JUMARDIN, S.Com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441223', 'Jl. Jaringan No.22, Kolaka'),
(32, 56, 'HAIDIL ANWAR, S.Com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441224', 'Jl. Wirausaha No.18, Kolaka'),
(33, 57, 'AHDI RAHMAT RAMADANI, S.Pd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441225', 'Jl. Olahraga No.33, Kolaka'),
(34, 58, 'ASRUN DILLA, S.Com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', NULL, NULL, NULL, '082293441226', 'Jl. Keamanan No.27, Kolaka');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal`
--

CREATE TABLE `jadwal` (
  `id_jadwal` int NOT NULL,
  `id_kelas` int DEFAULT NULL,
  `id_mapel` int DEFAULT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kelas`
--

CREATE TABLE `kelas` (
  `id_kelas` int NOT NULL,
  `nama_kelas` varchar(50) DEFAULT NULL,
  `id_wali` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `kelas`
--

INSERT INTO `kelas` (`id_kelas`, `nama_kelas`, `id_wali`) VALUES
(1, 'X TKJ', 21),
(2, 'XI TJKT', 23);

-- --------------------------------------------------------

--
-- Struktur dari tabel `mapel`
--

CREATE TABLE `mapel` (
  `id_mapel` int NOT NULL,
  `nama_mapel` varchar(100) DEFAULT NULL,
  `id_guru` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `mapel`
--

INSERT INTO `mapel` (`id_mapel`, `nama_mapel`, `id_guru`) VALUES
(56, 'Project Ilmu Pengetahuan Alam dan Sosial', 18),
(57, 'Pendidikan Agama dan Budi Pekerti', 19),
(58, 'Pendidikan Pancasila', 20),
(59, 'Bahasa Inggris', 21),
(60, 'Sistem Operasi', 22),
(61, 'Informatika', 23),
(62, 'Sejarah Indonesia', 24),
(63, 'Bahasa Indonesia', 25),
(64, 'Seni Budaya', 26),
(65, 'Muatan Lokal', 27),
(66, 'Matematika', 28),
(67, 'Penjas', 26),
(68, 'Perakitan Komputer', 22),
(69, 'Komputer dan Jaringan Dasar', 22),
(73, 'testing-2', 23),
(74, 'testing-1', 23),
(75, 'Pemasangan Dan Konfigurasi Perangkat Jaringan', 22),
(76, 'Administrasi Sistem jaringan', 31),
(77, 'Teknologi Jaringan nirkabel', 22),
(78, 'Projek Kreatif Kewirausahaan', 32),
(79, 'Keamanan Jaringan', 34);

-- --------------------------------------------------------

--
-- Struktur dari tabel `peringatan_wali_kelas`
--

CREATE TABLE `peringatan_wali_kelas` (
  `id_peringatan` int NOT NULL,
  `id_kelas` int NOT NULL,
  `id_siswa` int NOT NULL,
  `id_guru` int NOT NULL,
  `jenis_peringatan` varchar(100) NOT NULL COMMENT 'Jenis peringatan: Keterlambatan, Tidak Hadir, Pelanggaran, dll',
  `deskripsi` text NOT NULL COMMENT 'Deskripsi detail peringatan',
  `tingkat_keparahan` enum('ringan','sedang','berat') NOT NULL DEFAULT 'ringan' COMMENT 'Tingkat keparahan peringatan',
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu peringatan dibuat',
  `status` enum('aktif','selesai') NOT NULL DEFAULT 'aktif' COMMENT 'Status peringatan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Tabel untuk mencatat peringatan wali kelas';

--
-- Dumping data untuk tabel `peringatan_wali_kelas`
--

INSERT INTO `peringatan_wali_kelas` (`id_peringatan`, `id_kelas`, `id_siswa`, `id_guru`, `jenis_peringatan`, `deskripsi`, `tingkat_keparahan`, `tanggal`, `status`) VALUES
(6, 2, 13, 23, 'Lainnya', 'kang bakso', 'berat', '2025-12-17 00:52:14', 'aktif');

-- --------------------------------------------------------

--
-- Struktur dari tabel `profile_settings`
--

CREATE TABLE `profile_settings` (
  `id_setting` int NOT NULL,
  `id_user` int NOT NULL,
  `setting_name` varchar(50) NOT NULL,
  `setting_value` text,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `rekap_absensi_individu`
--

CREATE TABLE `rekap_absensi_individu` (
  `id_rekap` int NOT NULL,
  `id_kelas` int DEFAULT NULL,
  `id_siswa` int DEFAULT NULL,
  `bulan` int DEFAULT NULL,
  `tahun` year DEFAULT NULL,
  `jumlah_hadir` int DEFAULT '0',
  `jumlah_izin` int DEFAULT '0',
  `jumlah_sakit` int DEFAULT '0',
  `jumlah_alpa` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `rekap_absensi_semua`
--

CREATE TABLE `rekap_absensi_semua` (
  `id_rekap` int NOT NULL,
  `id_kelas` int DEFAULT NULL,
  `bulan` int DEFAULT NULL,
  `tahun` year DEFAULT NULL,
  `jumlah_hadir` int DEFAULT '0',
  `jumlah_izin` int DEFAULT '0',
  `jumlah_sakit` int DEFAULT '0',
  `jumlah_alpa` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id_siswa` int NOT NULL,
  `id_user` int NOT NULL,
  `nama_siswa` varchar(100) DEFAULT NULL,
  `nis` varchar(20) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `alamat_lengkap` text,
  `nama_ortu` varchar(100) DEFAULT NULL,
  `agama` varchar(50) DEFAULT NULL,
  `kewarganegaraan` varchar(50) DEFAULT 'WNI',
  `id_kelas` int DEFAULT NULL,
  `alamat` text,
  `no_hp_ortu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id_siswa`, `id_user`, `nama_siswa`, `nis`, `foto_profil`, `email`, `no_hp`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `alamat_lengkap`, `nama_ortu`, `agama`, `kewarganegaraan`, `id_kelas`, `alamat`, `no_hp_ortu`) VALUES
(1, 1, 'Adit yansah', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Pemuda No.21, Kolaka', '08229344'),
(2, 2, 'Delsa Nur Imani', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Sabilambo No.12, Kolaka', '08229347'),
(3, 3, 'Fira P', '23425345234', 'siswa_3_1765900800.jpeg', 'kako@6htt.cim', '20984728093475', 'kaluku', '2025-12-12', 'L', 'Jl. Lapulu No.5, Kolaka', 'kal', 'hayyuk', 'WNI', 2, 'Jl. Lapulu No.5, Kolaka', '08229218'),
(4, 4, 'Fitrah Ramadhan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Cendrawasih, Kolaka', '08134122'),
(5, 5, 'Haerul Rahman', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Gunung Jati, Kolaka', '08229217'),
(6, 6, 'Nanda Fajrin Anda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Pramuka, Kolaka', '08134128'),
(7, 7, 'Nirdawati', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Mekongga No.9, Kolaka', '08229311'),
(8, 8, 'Nur Asyifa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Pahlawan No.15, Kolaka', '08229299'),
(9, 9, 'Sherly', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Pemuda No.23, Kolaka', '08229415'),
(10, 10, 'Athaya', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Cempaka, Kolaka', '08229377'),
(11, 11, 'Francisko', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Kolaka Indah, Kolaka', '08134155'),
(12, 12, 'Mirnawati', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Mangga Dua, Kolaka', '08229266'),
(13, 13, 'Nabil', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Watuliandu, Kolaka', '08229451'),
(14, 14, 'Najla', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Dermaga, Kolaka', '08229312'),
(15, 15, 'Safwan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Katambung No.8, Kolaka', '08134177'),
(16, 16, 'Salma', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Kenanga, Kolaka', '08229301'),
(17, 17, 'Suradin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Wolter Monginsidi, Kolaka', '08229231'),
(18, 18, 'Zeni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Bakti, Kolaka', '08229271'),
(19, 19, 'Jaroki Babbul Muttaqin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 2, 'Jl. Hombis Raya, Kolaka', '08134198'),
(20, 20, 'Ade Adita', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Sabilambo No.10, Kolaka', '0867534475634'),
(21, 21, 'Adelia', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Pemuda No.7, Kolaka', '08229388'),
(22, 22, 'Adhiatma', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Mekongga, Kolaka', '08229261'),
(23, 23, 'Ari Adriyanti', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Lapulu No.4, Kolaka', '08134143'),
(24, 24, 'Aulia Nanda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Gunung Sari, Kolaka', '08229364'),
(25, 25, 'Azhari Afif', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Kelapa Dua, Kolaka', '08229421'),
(26, 26, 'David', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Mangga Dua, Kolaka', '08229301'),
(27, 27, 'Dhiyaul', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Pramuka No.88, Kolaka', '08134112'),
(28, 28, 'Fahriansyah', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Pahlawan, Kolaka', '08229345'),
(29, 29, 'Fisa Khairunni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Dermaga, Kolaka', '08229211'),
(30, 30, 'Fauzan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Veteran, Kolaka', '08229215'),
(31, 31, 'Givano', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Katambung, Kolaka', '08229277'),
(32, 32, 'Izzatur Rizka Yuliana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Cendrawasih, Kolaka', '08134129'),
(33, 33, 'Muhammad Ihsan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Merdeka Barat, Kolaka', '08229388'),
(34, 34, 'Muhammad Iqbal Faturrahman', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Bakti Raya, Kolaka', '08229319'),
(35, 35, 'Nailah', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Kolaka Indah, Kolaka', '08229412'),
(36, 36, 'Rafly', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Ahmad Yani, Kolaka', '08229218'),
(37, 37, 'Rilla', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Pemuda No.32, Kolaka', '08134166'),
(38, 38, 'Siti', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Hombis Raya, Kolaka', '08229410'),
(39, 39, 'Syafira', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Gunung Jati, Kolaka', '08229377'),
(40, 40, 'Tasya', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Kolaka Permai, Kolaka', '08229252'),
(41, 41, 'Vela', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'WNI', 1, 'Jl. Mekongga No.19, Kolaka', '08229365');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` enum('admin','guru','siswa') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `role`) VALUES
(1, 'adityansah', 'adityansah', 'siswa'),
(2, 'delsanurimani', 'delsanurimani', 'siswa'),
(3, 'firap', 'firap', 'siswa'),
(4, 'fitrahramadhan', 'fitrahramadhan', 'siswa'),
(5, 'miskah', 'miskah', 'siswa'),
(6, 'nandafajrinanda', 'nandafajrinanda', 'siswa'),
(7, 'nirdawati', 'nirdawati', 'siswa'),
(8, 'nurasyifa', 'nurasyifa', 'siswa'),
(9, 'sherly', 'sherly', 'siswa'),
(10, 'athaya', 'athaya', 'siswa'),
(11, 'francisko', 'francisko', 'siswa'),
(12, 'mirnawati', 'mirnawati', 'siswa'),
(13, 'nabil', 'nabil', 'siswa'),
(14, 'najla', 'najla', 'siswa'),
(15, 'safwan', 'safwan', 'siswa'),
(16, 'salma', 'salma', 'siswa'),
(17, 'suradin', 'suradin', 'siswa'),
(18, 'zeni', 'zeni', 'siswa'),
(19, 'jarokibabbulmuttaqin', 'jarokibabbulmuttaqin', 'siswa'),
(20, 'adeardita', 'adeardita', 'siswa'),
(21, 'adelia', 'adelia', 'siswa'),
(22, 'adhiatma', 'adhiatma', 'siswa'),
(23, 'ariadriyanti', 'ariadriyanti', 'siswa'),
(24, 'auliananda', 'auliananda', 'siswa'),
(25, 'azhariafif', 'azhariafif', 'siswa'),
(26, 'david', 'david', 'siswa'),
(27, 'dhiyaul', 'dhiyaul', 'siswa'),
(28, 'fahriansyah', 'fahriansyah', 'siswa'),
(29, 'fisakhairunni', 'fisakhairunni', 'siswa'),
(30, 'fauzan', 'fauzan', 'siswa'),
(31, 'givano', 'givano', 'siswa'),
(32, 'izzaturrizkayuliana', 'izzaturrizkayuliana', 'siswa'),
(33, 'muhammadihsan', 'muhammadihsan', 'siswa'),
(34, 'muhammadiqbalfaturrahman', 'muhammadiqbalfaturrahman', 'siswa'),
(35, 'nailah', 'nailah', 'siswa'),
(36, 'rafly', 'rafly', 'siswa'),
(37, 'rilla', 'rilla', 'siswa'),
(38, 'siti', 'siti', 'siswa'),
(39, 'syafira', 'syafira', 'siswa'),
(40, 'tasya', 'tasya', 'siswa'),
(41, 'vela', 'vela', 'siswa'),
(42, 'imnawanmelumuslan', 'imnawanmelumuslan', 'guru'),
(43, 'nurjamilp', 'nurjamilp', 'guru'),
(44, 'insawati', 'insawati', 'guru'),
(45, 'yusniati', 'yusniati', 'guru'),
(46, 'hasrawari', 'hasrawari', 'guru'),
(47, 'suciati', 'suciati', 'guru'),
(48, 'risnadpitranatasyah', 'risnadpitranatasyah', 'guru'),
(49, 'mustika', 'mustika', 'guru'),
(50, 'ratnokardjono', 'ratnokardjono', 'guru'),
(51, 'nurrahmath', 'nurrahmath', 'guru'),
(52, 'nurfadilah', 'nurfadilah', 'guru'),
(53, 'zainalasis', 'zainalasis', 'guru'),
(54, 'abdulaziz', 'abdulaziz', 'guru'),
(55, 'jumardin', 'jumardin', 'guru'),
(56, 'haidilanwar', 'haidilanwar', 'guru'),
(57, 'ahdirahmatramadani', 'ahdirahmatramadani', 'guru'),
(58, 'asrundilla', 'asrundilla', 'guru'),
(59, 'admin', 'admin#1234', 'admin');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id_absen`),
  ADD KEY `fk_absen_siswa` (`id_siswa`),
  ADD KEY `fk_absen_mapel` (`id_mapel`),
  ADD KEY `fk_absen_kelas` (`id_kelas`);

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id_guru`),
  ADD UNIQUE KEY `idx_nip` (`nip`),
  ADD KEY `fk_guru_user` (`id_user`),
  ADD KEY `idx_email` (`email`);

--
-- Indeks untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `id_kelas` (`id_kelas`),
  ADD KEY `id_mapel` (`id_mapel`);

--
-- Indeks untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id_kelas`),
  ADD KEY `id_wali` (`id_wali`);

--
-- Indeks untuk tabel `mapel`
--
ALTER TABLE `mapel`
  ADD PRIMARY KEY (`id_mapel`),
  ADD KEY `fk_mapel_guru` (`id_guru`);

--
-- Indeks untuk tabel `peringatan_wali_kelas`
--
ALTER TABLE `peringatan_wali_kelas`
  ADD PRIMARY KEY (`id_peringatan`),
  ADD KEY `idx_kelas` (`id_kelas`),
  ADD KEY `idx_siswa` (`id_siswa`),
  ADD KEY `idx_guru` (`id_guru`),
  ADD KEY `idx_tanggal` (`tanggal`),
  ADD KEY `idx_keparahan` (`tingkat_keparahan`);

--
-- Indeks untuk tabel `profile_settings`
--
ALTER TABLE `profile_settings`
  ADD PRIMARY KEY (`id_setting`),
  ADD UNIQUE KEY `unique_user_setting` (`id_user`,`setting_name`);

--
-- Indeks untuk tabel `rekap_absensi_individu`
--
ALTER TABLE `rekap_absensi_individu`
  ADD PRIMARY KEY (`id_rekap`),
  ADD KEY `fk_rekap_ind_kelas` (`id_kelas`),
  ADD KEY `fk_rekap_ind_siswa` (`id_siswa`);

--
-- Indeks untuk tabel `rekap_absensi_semua`
--
ALTER TABLE `rekap_absensi_semua`
  ADD PRIMARY KEY (`id_rekap`),
  ADD KEY `fk_rekap_semua_kelas` (`id_kelas`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id_siswa`),
  ADD UNIQUE KEY `idx_nis` (`nis`),
  ADD KEY `fk_siswa_user` (`id_user`),
  ADD KEY `fk_siswa_kelas` (`id_kelas`),
  ADD KEY `idx_email` (`email`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id_absen` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `guru`
--
ALTER TABLE `guru`
  MODIFY `id_guru` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  MODIFY `id_jadwal` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id_kelas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `mapel`
--
ALTER TABLE `mapel`
  MODIFY `id_mapel` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT untuk tabel `peringatan_wali_kelas`
--
ALTER TABLE `peringatan_wali_kelas`
  MODIFY `id_peringatan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `profile_settings`
--
ALTER TABLE `profile_settings`
  MODIFY `id_setting` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `rekap_absensi_individu`
--
ALTER TABLE `rekap_absensi_individu`
  MODIFY `id_rekap` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `rekap_absensi_semua`
--
ALTER TABLE `rekap_absensi_semua`
  MODIFY `id_rekap` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id_siswa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `absensi`
--
ALTER TABLE `absensi`
  ADD CONSTRAINT `fk_absen_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_absen_mapel` FOREIGN KEY (`id_mapel`) REFERENCES `mapel` (`id_mapel`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_absen_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Ketidakleluasaan untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD CONSTRAINT `fk_guru_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  ADD CONSTRAINT `jadwal_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `jadwal_ibfk_2` FOREIGN KEY (`id_mapel`) REFERENCES `mapel` (`id_mapel`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`id_wali`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `mapel`
--
ALTER TABLE `mapel`
  ADD CONSTRAINT `fk_mapel_guru` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peringatan_wali_kelas`
--
ALTER TABLE `peringatan_wali_kelas`
  ADD CONSTRAINT `peringatan_wali_kelas_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `peringatan_wali_kelas_ibfk_2` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `peringatan_wali_kelas_ibfk_3` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `profile_settings`
--
ALTER TABLE `profile_settings`
  ADD CONSTRAINT `profile_settings_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `rekap_absensi_individu`
--
ALTER TABLE `rekap_absensi_individu`
  ADD CONSTRAINT `fk_rekap_ind_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rekap_ind_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `rekap_absensi_semua`
--
ALTER TABLE `rekap_absensi_semua`
  ADD CONSTRAINT `fk_rekap_semua_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `fk_siswa_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_siswa_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
