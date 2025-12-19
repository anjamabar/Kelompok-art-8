<?php
class GuruHandler {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Create
    public function tambahGuru($data) {
        // Start transaction
        $this->conn->begin_transaction();
        
        try {
            // First, create the user
            $password = $data['password'];
            $username = strtolower(str_replace(' ', '', $data['username']));
            
            // Insert into users table
            $userQuery = "INSERT INTO users (username, password, role) VALUES (?, ?, 'guru')";
            $userStmt = $this->conn->prepare($userQuery);
            $userStmt->bind_param("ss", $username, $password);
            
            if (!$userStmt->execute()) {
                throw new Exception("Gagal membuat user baru");
            }
            
            $user_id = $this->conn->insert_id;
            
            // Then, create the teacher
            $query = "INSERT INTO guru (id_user, nama_guru, alamat, no_hp) 
                     VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("isss", 
                $user_id,
                $data['nama_guru'],
                $data['alamat'],
                $data['no_hp']
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Gagal menambahkan data guru");
            }
            
            // Commit transaction
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $this->conn->rollback();
            error_log("Error in tambahGuru: " . $e->getMessage());
            return false;
        }
    }

    // Read
    public function getGuru($id = null) {
        if ($id) {
            $query = "SELECT g.*, u.username 
                     FROM guru g 
                     LEFT JOIN users u ON g.id_user = u.id_user 
                     WHERE g.id_guru = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc();
        } else {
            $query = "SELECT g.*, u.username 
                     FROM guru g 
                     LEFT JOIN users u ON g.id_user = u.id_user 
                     ORDER BY g.nama_guru";
            return $this->conn->query($query)->fetch_all(MYSQLI_ASSOC);
        }
    }

    // Update
    public function updateGuru($id, $data) {
        // Start transaction
        $this->conn->begin_transaction();
        
        try {
            // First, update the user
            $userQuery = "UPDATE users SET username = ?";
            $params = [$data['username']];
            $types = "s";
            
            // If password is provided, update it
            if (!empty($data['password'])) {
                $userQuery .= ", password = ?";
                $params[] = $data['password'];
                $types .= "s";
            }
            
            $userQuery .= " WHERE id_user = ?";
            $params[] = $data['id_user'];
            $types .= "i";
            
            $userStmt = $this->conn->prepare($userQuery);
            $userStmt->bind_param($types, ...$params);
            
            if (!$userStmt->execute()) {
                throw new Exception("Gagal memperbarui data user");
            }
            
            // Then, update the teacher
            $query = "UPDATE guru SET 
                     nama_guru = ?,
                     alamat = ?,
                     no_hp = ?
                     WHERE id_guru = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssi", 
                $data['nama_guru'],
                $data['alamat'],
                $data['no_hp'],
                $id
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Gagal memperbarui data guru");
            }
            
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log($e->getMessage());
            return false;
        }
    }

    // Delete
    public function hapusGuru($id) {
        // Start transaction
        $this->conn->begin_transaction();
        
        try {
            // Get user ID first
            $guru = $this->getGuru($id);
            if (!$guru) {
                throw new Exception("Data guru tidak ditemukan");
            }
            
            $user_id = $guru['id_user'];
            
            // Delete from guru table
            $query = "DELETE FROM guru WHERE id_guru = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $id);
            
            if (!$stmt->execute()) {
                throw new Exception("Gagal menghapus data guru");
            }
            
            // Delete from users table
            $query = "DELETE FROM users WHERE id_user = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Gagal menghapus data user");
            }
            
            // Commit transaction
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $this->conn->rollback();
            error_log("Error in hapusGuru: " . $e->getMessage());
            return false;
        }
    }
    
    // Check if username already exists
    public function isUsernameExists($username, $excludeUserId = null) {
        $query = "SELECT COUNT(*) as count FROM users WHERE username = ?";
        $params = array($username);
        $types = "s";
        
        if ($excludeUserId) {
            $query .= " AND id_user != ?";
            $params[] = $excludeUserId;
            $types .= "i";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['count'] > 0;
    }
}
