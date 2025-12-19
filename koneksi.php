<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "sekolah";

// Membuat koneksi
$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

echo "<h2>Koneksi Berhasil ke Database '$dbname'</h2>";

// Fungsi untuk menampilkan isi tabel
function displayTable($conn, $tableName) {
    echo "<h3>Tabel: $tableName</h3>";
    
    // Dapatkan nama kolom
    $columns = $conn->query("SHOW COLUMNS FROM $tableName");
    
    if ($columns->num_rows > 0) {
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; margin-bottom: 20px;'>";
        echo "<tr style='background-color: #f2f2f2;'>";
        
        // Tampilkan header kolom
        while ($col = $columns->fetch_assoc()) {
            echo "<th>" . htmlspecialchars($col['Field']) . "</th>";
        }
        echo "</tr>";
        
        // Dapatkan data
        $result = $conn->query("SELECT * FROM $tableName");
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                foreach ($row as $value) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='100%' style='text-align:center;'>Tidak ada data</td></tr>";
        }
        
        echo "</table>";
    } else {
        echo "Tidak ada kolom di tabel ini.<br>";
    }
    
    echo "<hr>";
}

// Dapatkan daftar tabel
$tables = $conn->query("SHOW TABLES");

if ($tables->num_rows > 0) {
    echo "<h3>Daftar Tabel di Database:</h3>";
    echo "<ul>";
    
    while ($table = $tables->fetch_array()) {
        $tableName = $table[0];
        echo "<li><a href='?table=$tableName'>$tableName</a></li>";
    }
    
    echo "</ul>";
    
    // Tampilkan isi tabel yang dipilih
    if (isset($_GET['table'])) {
        $selectedTable = $_GET['table'];
        displayTable($conn, $selectedTable);
    } else {
        // Tampilkan semua tabel
        $tables->data_seek(0); // Reset pointer result
        while ($table = $tables->fetch_array()) {
            displayTable($conn, $table[0]);
        }
    }
} else {
    echo "Tidak ada tabel di database.";
}

$conn->close();
?>
