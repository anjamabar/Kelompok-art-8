<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $conn = new mysqli('localhost', 'root', '', 'sekolah');
    
    $query = "SELECT u.*, a.id_admin, a.nama_admin 
              FROM users u 
              LEFT JOIN admin a ON u.id_user = a.id_user 
              WHERE u.username = ? AND u.password = ? AND u.role = 'admin'";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['nama'] = $user['nama_admin'] ?? $user['username'];
        
        header('Location: admin/dashboard.php');
        exit();
    } else {
        $error = "Username atau password salah";
    }
}
?>
<!-- HTML form login di sini -->