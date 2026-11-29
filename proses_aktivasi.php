<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !cek_token($_POST['token'] ?? '')) {
    header("Location: aktivasi.php");
    exit;
}

$id         = intval($_POST['id'] ?? 0);
$username   = trim($_POST['username'] ?? '');
$gmail      = trim($_POST['gmail'] ?? '');
$tlp        = trim($_POST['tlp'] ?? '');
$password   = $_POST['password'] ?? '';
$konfirmasi = $_POST['konfirmasi_password'] ?? '';

// 1. Validasi Panjang & Kecocokan Password
if (strlen($password) < 8) {
    header("Location: aktivasi.php?pilih=$id&pesan=password_pendek");
    exit;
}

if ($password !== $konfirmasi) {
    header("Location: aktivasi.php?pilih=$id&pesan=password_beda");
    exit;
}

// 2. Pastikan ID Organisasi valid dan statusnya masih 'belum_aktif'
$stmt = mysqli_prepare($conn, "SELECT id, status FROM user WHERE id = ? AND role = 'pengguna' LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$data  = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($stmt);

if (!$data || $data['status'] !== 'belum_aktif') {
    header("Location: aktivasi.php?pesan=tidak_ditemukan");
    exit;
}

// 3. Cek apakah username baru bentrok dengan user lain
$stmt_cek = mysqli_prepare($conn, "SELECT id FROM user WHERE username = ? AND id != ? LIMIT 1");
mysqli_stmt_bind_param($stmt_cek, "si", $username, $id);
mysqli_stmt_execute($stmt_cek);
mysqli_stmt_store_result($stmt_cek);
if (mysqli_stmt_num_rows($stmt_cek) > 0) {
    mysqli_stmt_close($stmt_cek);
    header("Location: aktivasi.php?pilih=$id&pesan=username_dipakai");
    exit;
}
mysqli_stmt_close($stmt_cek);

// 4. Enkripsi Password & Aktifkan Akun
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt_update = mysqli_prepare($conn, "UPDATE user SET username = ?, gmail = ?, tlp = ?, password = ?, status = 'aktif' WHERE id = ?");
mysqli_stmt_bind_param($stmt_update, "ssssi", $username, $gmail, $tlp, $password_hash, $id);
mysqli_stmt_execute($stmt_update);
mysqli_stmt_close($stmt_update);

header("Location: index.php?pesan=aktivasi_sukses");
exit;
?>