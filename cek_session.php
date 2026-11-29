<?php
require_once __DIR__ . '/koneksi.php';

function wajib_login($role_diizinkan) {
    if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
        header("Location: ../index.php?pesan=belum_login");
        exit;
    }

    if ($_SESSION['role'] !== $role_diizinkan) {
        header("Location: ../index.php?pesan=akses_ditolak");
        exit;
    }
}
?>