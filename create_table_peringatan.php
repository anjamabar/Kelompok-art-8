<?php
// Koneksi database
$conn = new mysqli('localhost', 'root', '', 'sekolah');

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Query untuk membuat tabel peringatan
$sql = "CREATE TABLE IF NOT EXISTS `peringatan` (
  `id_peringatan` int NOT NULL AUTO_INCREMENT,
  `id_kelas` int NOT NULL,
  `id_siswa` int NOT NULL,
  `id_guru` int NOT NULL,
  `jenis_peringatan` varchar(100) NOT NULL,
  `deskripsi` text NOT NULL,
  `note` text NULL,
  `tingkat_keparahan` enum('ringan','sedang','berat') NOT NULL DEFAULT 'ringan',
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_peringatan`),
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;";

if ($conn->query($sql) === TRUE) {
    echo "Tabel peringatan berhasil dibuat atau sudah ada.<br>";
} else {
    echo "Error membuat tabel: " . $conn->error . "<br>";
}

// Cek struktur tabel
echo "<h3>Struktur Tabel Peringatan:</h3>";
$result = $conn->query("DESCRIBE peringatan");
if ($result) {
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Tabel peringatan tidak ditemukan.<br>";
}

$conn->close();
?>
