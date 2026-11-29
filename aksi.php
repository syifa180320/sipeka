<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !cek_token($_POST['token'] ?? '')) {
    header("Location: index.php?pesan=gagal");
    exit;
}

$username   = trim($_POST['username']);
$password   = $_POST['password'];
$ip_address = $_SERVER['REMOTE_ADDR'];

// Bersihkan log gagal login > 15 menit
mysqli_query($conn, "DELETE FROM login_gagal WHERE waktu < (NOW() - INTERVAL 15 MINUTE)");

// Cek Brute Force (Maksimal 5x)
$stmt_cek = mysqli_prepare($conn, "SELECT COUNT(*) FROM login_gagal WHERE ip_address = ? OR username = ?");
mysqli_stmt_bind_param($stmt_cek, "ss", $ip_address, $username);
mysqli_stmt_execute($stmt_cek);
mysqli_stmt_bind_result($stmt_cek, $jumlah_gagal);
mysqli_stmt_fetch($stmt_cek);
mysqli_stmt_close($stmt_cek);

if ($jumlah_gagal >= 5) {
    header("Location: index.php?pesan=blokir");
    exit;
}

// Ambil user (Anti SQL Injection)
$stmt = mysqli_prepare($conn, "SELECT id, nama, gambar, username, password, role, status FROM user WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$data  = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($stmt);

if ($data) {
    // Sesuai struktur database ENUM('belum_aktif', 'aktif', 'nonaktif')
    if ($data['status'] === 'belum_aktif' || empty($data['password'])) {
        header("Location: index.php?pesan=belum_aktif");
        exit;
    }

    if ($data['status'] === 'nonaktif') {
        header("Location: index.php?pesan=nonaktif");
        exit;
    }

    if ($data['status'] === 'aktif' && password_verify($password, $data['password'])) {
        $stmt_hapus = mysqli_prepare($conn, "DELETE FROM login_gagal WHERE ip_address = ? OR username = ?");
        mysqli_stmt_bind_param($stmt_hapus, "ss", $ip_address, $username);
        mysqli_stmt_execute($stmt_hapus);
        mysqli_stmt_close($stmt_hapus);

        session_regenerate_id(true);

        $_SESSION['id']       = $data['id'];
        $_SESSION['nama']     = $data['nama'];
        $_SESSION['gambar']   = $data['gambar'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['role']     = $data['role'];

        if ($data['role'] == "admin") {
            header("Location: dashboard_admin/index.php");
        } else {
            header("Location: dashboard_pengguna/index.php");
        }
        exit;
    }
}

$stmt_catat = mysqli_prepare($conn, "INSERT INTO login_gagal (ip_address, username) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt_catat, "ss", $ip_address, $username);
mysqli_stmt_execute($stmt_catat);
mysqli_stmt_close($stmt_catat);

header("Location: index.php?pesan=gagal");
exit;
?>