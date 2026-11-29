<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    session_start();
}

$server_name = "localhost";
$username    = "root";
$password    = "";
$database    = "sipeka";

$conn = mysqli_connect($server_name, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Token keamanan form (Anti CSRF)
function buat_token() {
    if (empty($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token'];
}

function cek_token($token) {
    return isset($_SESSION['token']) && hash_equals($_SESSION['token'], $token);
}

// Sanitasi output (Anti XSS)
function aman($teks) {
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}
?>