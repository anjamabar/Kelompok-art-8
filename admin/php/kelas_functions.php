<?php

class KelasHandler {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllKelas() {
        $sql = "SELECT k.*, g.nama_guru AS nama_wali 
                FROM kelas k
                LEFT JOIN guru g ON k.id_wali = g.id_guru
                ORDER BY k.nama_kelas";

        $result = $this->conn->query($sql);
        if (!$result) {
            error_log('getAllKelas error: ' . $this->conn->error);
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

    public function tambahKelas($namaKelas, $idWali = null) {
        $sql = "INSERT INTO kelas (nama_kelas, id_wali) VALUES (?, ?)";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log('tambahKelas prepare error: ' . $this->conn->error);
            return false;
        }

        $stmt->bind_param("si", $namaKelas, $idWali);
        return $stmt->execute();
    }

    public function getKelasById($idKelas) {
        $sql = "SELECT k.*, g.nama_guru AS nama_wali 
                FROM kelas k
                LEFT JOIN guru g ON k.id_wali = g.id_guru
                WHERE k.id_kelas = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log('getKelasById prepare error: ' . $this->conn->error);
            return null;
        }

        $stmt->bind_param("i", $idKelas);
        $stmt->execute();

        $result = $stmt->get_result();
        return $result ? $result->fetch_assoc() : null;
    }

    public function updateKelas($idKelas, $namaKelas, $idWali = null) {
        $sql = "UPDATE kelas SET nama_kelas = ?, id_wali = ? WHERE id_kelas = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log('updateKelas prepare error: ' . $this->conn->error);
            return false;
        }

        $stmt->bind_param("sii", $namaKelas, $idWali, $idKelas);
        return $stmt->execute();
    }

    public function hapusKelas($idKelas) {
        $sql = "DELETE FROM kelas WHERE id_kelas = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log('hapusKelas prepare error: ' . $this->conn->error);
            return false;
        }

        $stmt->bind_param("i", $idKelas);
        return $stmt->execute();
    }
}

