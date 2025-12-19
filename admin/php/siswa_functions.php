<?php
class SiswaHandler {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Create
    public function tambahSiswa($data) {
        // Start transaction
        $this->conn->begin_transaction();
        
        try {
            // First, create the user
            $password = $data['password'];
            $username = strtolower(str_replace(' ', '', $data['username']));
            
            // Insert into users table
            $userQuery = "INSERT INTO users (username, password, role) VALUES (?, ?, 'siswa')";
            $userStmt = $this->conn->prepare($userQuery);
            $userStmt->bind_param("ss", $username, $password);
            
            if (!$userStmt->execute()) {
                throw new Exception("Gagal membuat user baru");
            }
            
            $user_id = $this->conn->insert_id;
            
            // Then, create the student
            $query = "INSERT INTO siswa (id_user, nama_siswa, id_kelas, alamat, no_hp_ortu) 
                     VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("isiss", 
                $user_id,
                $data['nama_siswa'],
                $data['id_kelas'],
                $data['alamat'],
                $data['no_hp_ortu']
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Gagal menambahkan data siswa");
            }
            
            // Commit transaction
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $this->conn->rollback();
            error_log("Error in tambahSiswa: " . $e->getMessage());
            return false;
        }
    }

    // Read
    public function getSiswa($id = null) {
        if ($id) {
            $query = "SELECT s.*, k.nama_kelas, u.username 
                     FROM siswa s 
                     LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                     LEFT JOIN users u ON s.id_user = u.id_user
                     WHERE s.id_siswa = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc();
        } else {
            $query = "SELECT s.*, k.nama_kelas, u.username 
                     FROM siswa s 
                     LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                     LEFT JOIN users u ON s.id_user = u.id_user
                     ORDER BY s.nama_siswa";
            return $this->conn->query($query)->fetch_all(MYSQLI_ASSOC);
        }
    }

    // Update
    public function updateSiswa($id, $data) {
        $query = "UPDATE siswa SET 
                 id_user = ?,
                 nama_siswa = ?, 
                 id_kelas = ?,
                 alamat = ?, 
                 no_hp_ortu = ?
                 WHERE id_siswa = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isissi", 
            $data['id_user'],
            $data['nama_siswa'],
            $data['id_kelas'],
            $data['alamat'],
            $data['no_hp_ortu'],
            $id
        );
        return $stmt->execute();
    }

    // Delete
    public function hapusSiswa($id) {
        // Hapus user terkait terlebih dahulu
        $query = "DELETE u FROM users u 
                 JOIN siswa s ON u.id_user = s.id_user 
                 WHERE s.id_siswa = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // Kemudian hapus siswa
        $query = "DELETE FROM siswa WHERE id_siswa = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Get Kelas untuk dropdown
    public function getDaftarKelas() {
        $query = "SELECT * FROM kelas ORDER BY nama_kelas";
        return $this->conn->query($query)->fetch_all(MYSQLI_ASSOC);
    }

    // Get available users (yang belum terdaftar sebagai siswa)
    public function getAvailableUsers() {
        $query = "SELECT u.* FROM users u 
                 LEFT JOIN siswa s ON u.id_user = s.id_user 
                 WHERE s.id_siswa IS NULL AND u.role = 'siswa'";
        return $this->conn->query($query)->fetch_all(MYSQLI_ASSOC);
    }
    
    // Check if username already exists
    public function isUsernameExists($username) {
        $query = "SELECT COUNT(*) as count FROM users WHERE username = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['count'] > 0;
    }
}