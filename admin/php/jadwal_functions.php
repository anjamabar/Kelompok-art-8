<?php
// Koneksi ke database sudah diinclude di config.php

// Fungsi untuk mendapatkan semua jadwal
function getAllJadwal($koneksi) {
    $query = "
        SELECT j.*, k.nama_kelas, m.nama_mapel, g.nama_guru 
        FROM jadwal j 
        JOIN kelas k ON j.id_kelas = k.id_kelas 
        JOIN mapel m ON j.id_mapel = m.id_mapel 
        LEFT JOIN guru g ON m.id_guru = g.id_guru
        ORDER BY 
            CASE j.hari 
                WHEN 'Senin' THEN 1
                WHEN 'Selasa' THEN 2
                WHEN 'Rabu' THEN 3
                WHEN 'Kamis' THEN 4
                WHEN 'Jumat' THEN 5
                WHEN 'Sabtu' THEN 6
                ELSE 7
            END,
            j.jam_mulai
    ";
    return mysqli_query($koneksi, $query);
}

// Fungsi untuk mendapatkan jadwal berdasarkan ID
function getJadwalById($koneksi, $id_jadwal) {
    $query = "
        SELECT j.*, k.nama_kelas, m.nama_mapel, g.nama_guru 
        FROM jadwal j
        JOIN kelas k ON j.id_kelas = k.id_kelas
        JOIN mapel m ON j.id_mapel = m.id_mapel
        LEFT JOIN guru g ON m.id_guru = g.id_guru
        WHERE j.id_jadwal = ?
    ";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, 'i', $id_jadwal);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// Fungsi untuk menambahkan jadwal baru
function tambahJadwal($koneksi, $data) {
    $query = "
        INSERT INTO jadwal (id_kelas, id_mapel, hari, jam_mulai, jam_selesai) 
        VALUES (?, ?, ?, ?, ?)
    ";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, 'iisss', 
        $data['id_kelas'], 
        $data['id_mapel'], 
        $data['hari'], 
        $data['jam_mulai'], 
        $data['jam_selesai']
    );
    return mysqli_stmt_execute($stmt);
}

// Fungsi untuk mengupdate jadwal
function updateJadwal($koneksi, $id_jadwal, $data) {
    $query = "
        UPDATE jadwal 
        SET id_kelas = ?, id_mapel = ?, hari = ?, 
            jam_mulai = ?, jam_selesai = ?
        WHERE id_jadwal = ?
    ";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, 'iisssi', 
        $data['id_kelas'], 
        $data['id_mapel'], 
        $data['hari'], 
        $data['jam_mulai'], 
        $data['jam_selesai'],
        $id_jadwal
    );
    return mysqli_stmt_execute($stmt);
}

// Fungsi untuk menghapus jadwal
function hapusJadwal($koneksi, $id_jadwal) {
    // Hapus dulu data absensi yang terkait
    $query1 = "DELETE FROM absensi WHERE id_jadwal = ?";
    $stmt1 = mysqli_prepare($koneksi, $query1);
    mysqli_stmt_bind_param($stmt1, 'i', $id_jadwal);
    mysqli_stmt_execute($stmt1);
    
    // Kemudian hapus jadwal
    $query2 = "DELETE FROM jadwal WHERE id_jadwal = ?";
    $stmt2 = mysqli_prepare($koneksi, $query2);
    mysqli_stmt_bind_param($stmt2, 'i', $id_jadwal);
    return mysqli_stmt_execute($stmt2);
}

// Fungsi untuk mengecek konflik jadwal
function cekKonflikJadwal($koneksi, $id_kelas, $hari, $jam_mulai, $jam_selesai, $id_jadwal = null) {
    $query = "
        SELECT * FROM jadwal 
        WHERE id_kelas = ? 
        AND hari = ? 
        AND id_jadwal != IFNULL(?, 0)
        AND ((? < jam_selesai AND ? > jam_mulai))
    ";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, 'isisss', 
        $id_kelas, 
        $hari, 
        $id_jadwal,
        $jam_mulai,
        $jam_selesai
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_num_rows($result) > 0;
}

// Fungsi untuk mendapatkan jadwal berdasarkan kelas
function getJadwalByKelas($koneksi, $id_kelas) {
    $query = "
        SELECT j.*, m.nama_mapel, g.nama_guru 
        FROM jadwal j
        JOIN mapel m ON j.id_mapel = m.id_mapel
        LEFT JOIN guru g ON m.id_guru = g.id_guru
        WHERE j.id_kelas = ?
        ORDER BY 
            CASE j.hari 
                WHEN 'Senin' THEN 1
                WHEN 'Selasa' THEN 2
                WHEN 'Rabu' THEN 3
                WHEN 'Kamis' THEN 4
                WHEN 'Jumat' THEN 5
                WHEN 'Sabtu' THEN 6
                ELSE 7
            END,
            j.jam_mulai
    ";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, 'i', $id_kelas);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// Fungsi untuk mendapatkan jadwal berdasarkan guru
function getJadwalByGuru($koneksi, $id_guru) {
    $query = "
        SELECT j.*, k.nama_kelas, m.nama_mapel 
        FROM jadwal j
        JOIN mapel m ON j.id_mapel = m.id_mapel
        JOIN kelas k ON j.id_kelas = k.id_kelas
        WHERE m.id_guru = ?
        ORDER BY 
            CASE j.hari 
                WHEN 'Senin' THEN 1
                WHEN 'Selasa' THEN 2
                WHEN 'Rabu' THEN 3
                WHEN 'Kamis' THEN 4
                WHEN 'Jumat' THEN 5
                WHEN 'Sabtu' THEN 6
                ELSE 7
            END,
            j.jam_mulai
    ";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, 'i', $id_guru);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}
?>
