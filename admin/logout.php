<?php
// Mulai session bila belum dimulai
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Bersihkan seluruh data session
$_SESSION = [];
session_unset();

// Hapus cookie session agar tidak bisa digunakan lagi
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Regenerasi ID dan hancurkan session
session_regenerate_id(true);
session_destroy();
session_write_close();

// Redirect ke halaman login utama
header('Location: ../index.php');
exit;