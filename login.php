<?php
header('Content-Type: application/json');

// Database connection
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'absensi_siswa';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['username']) || !isset($data['password']) || !isset($data['role'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$username = $conn->real_escape_string($data['username']);
$password = $conn->real_escape_string($data['password']);
$role = $conn->real_escape_string($data['role']);

// Query to check user credentials
$query = "SELECT id_user, username, role FROM users WHERE username = ? AND password = ? AND role = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("sss", $username, $password, $role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Start session
    session_start();
    $_SESSION['user_id'] = $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['logged_in'] = true;
    
    // Determine redirect URL based on role
    $redirect_urls = [
        'siswa' => 'siswa/dashboard.php',
        'guru' => 'guru/dashboard.php', 
        'admin' => 'admin/dashboard.php'
    ];
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'redirect' => $redirect_urls[$role] ?? 'index.php',
        'user' => $user
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid username, password, or role']);
}

$stmt->close();
$conn->close();
?>
