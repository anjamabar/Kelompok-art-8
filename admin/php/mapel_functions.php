<?php

class MapelHandler {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllMapel() {
        $sql = "SELECT m.*, g.nama_guru 
                FROM mapel m
                LEFT JOIN guru g ON m.id_guru = g.id_guru
                ORDER BY m.nama_mapel";

        $result = $this->conn->query($sql);
        if (!$result) {
            error_log('getAllMapel error: ' . $this->conn->error);
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getDaftarGuru() {
        $sql = "SELECT id_guru, nama_guru FROM guru ORDER BY nama_guru";
        $result = $this->conn->query($sql);

        if (!$result) {
            error_log('getDaftarGuru error: ' . $this->conn->error);
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getMapelById($idMapel) {
        $sql = "SELECT m.*, g.nama_guru 
                FROM mapel m
                LEFT JOIN guru g ON m.id_guru = g.id_guru
                WHERE m.id_mapel = ?";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log('getMapelById prepare error: ' . $this->conn->error);
            return null;
        }

        $stmt->bind_param("i", $idMapel);
        $stmt->execute();

        $result = $stmt->get_result();
        return $result ? $result->fetch_assoc() : null;
    }

    public function tambahMapel($namaMapel, $idGuru = null) {
        $sql = "INSERT INTO mapel (nama_mapel, id_guru) VALUES (?, ?)";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log('tambahMapel prepare error: ' . $this->conn->error);
            return false;
        }

        $stmt->bind_param("si", $namaMapel, $idGuru);
        return $stmt->execute();
    }

    public function updateMapel($idMapel, $namaMapel, $idGuru = null) {
        $sql = "UPDATE mapel SET nama_mapel = ?, id_guru = ? WHERE id_mapel = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log('updateMapel prepare error: ' . $this->conn->error);
            return false;
        }

        $stmt->bind_param("sii", $namaMapel, $idGuru, $idMapel);
        return $stmt->execute();
    }

    public function hapusMapel($idMapel) {
        $checkSql = "SELECT COUNT(*) as total FROM jadwal WHERE id_mapel = ?";
        $stmt = $this->conn->prepare($checkSql);

        if (!$stmt) {
            error_log('hapusMapel check prepare error: ' . $this->conn->error);
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memeriksa data jadwal'
            ];
        }

        $stmt->bind_param("i", $idMapel);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : ['total' => 0];

        if (!empty($row['total'])) {
            return [
                'success' => false,
                'message' => 'Tidak dapat menghapus mata pelajaran karena sudah digunakan dalam jadwal'
            ];
        }

        $deleteSql = "DELETE FROM mapel WHERE id_mapel = ?";
        $stmt = $this->conn->prepare($deleteSql);

        if (!$stmt) {
            error_log('hapusMapel delete prepare error: ' . $this->conn->error);
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyiapkan penghapusan data'
            ];
        }

        $stmt->bind_param("i", $idMapel);

        if (!$stmt->execute()) {
            error_log('hapusMapel execute error: ' . $stmt->error);
            return [
                'success' => false,
                'message' => 'Gagal menghapus data mata pelajaran'
            ];
        }

        return ['success' => true];
    }
}

