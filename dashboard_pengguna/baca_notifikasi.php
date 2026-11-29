<?php
include '../koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false]);
    exit;
}

$userId  = intval($_SESSION['id']);
$notifId = intval($_POST['notif_id'] ?? 0);
$aksi    = trim($_POST['aksi'] ?? 'baca_satu');

$pkNotif = 'id';
$qCol = mysqli_query($conn, "SHOW COLUMNS FROM notifikasi");
if ($qCol) {
    while ($r = mysqli_fetch_assoc($qCol)) {
        if ($r['Key'] === 'PRI') {
            $pkNotif = $r['Field'];
            break;
        }
    }
}

if ($aksi === 'baca_semua') {
    mysqli_query($conn, "UPDATE notifikasi SET status = 'dibaca' WHERE user_id = {$userId} AND LOWER(TRIM(status)) = 'belum_dibaca'");
    echo json_encode(['ok' => true]);
    exit;
}

if ($notifId > 0) {
    mysqli_query($conn, "UPDATE notifikasi SET status = 'dibaca' WHERE `{$pkNotif}` = {$notifId} AND user_id = {$userId}");
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false]);