<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "../koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['id'])) {
    header("Location: index.php");
    exit;
}

$user_id      = intval($_SESSION['id']);
$nama_org     = mysqli_real_escape_string($conn, $_SESSION['nama'] ?? 'Organisasi');
$pj           = mysqli_real_escape_string($conn, trim($_POST['pj'] ?? ''));
$no_hp_pj     = mysqli_real_escape_string($conn, trim($_POST['no_hp_pj'] ?? ''));
$nama_event   = mysqli_real_escape_string($conn, trim($_POST['nama_event'] ?? ''));
$tempat_event = mysqli_real_escape_string($conn, trim($_POST['tempat_event'] ?? ''));
$tgl_p_raw    = trim($_POST['tgl_pinjam'] ?? '');
$tgl_k_raw    = trim($_POST['tgl_kembali'] ?? '');
$keperluan    = mysqli_real_escape_string($conn, trim($_POST['keperluan'] ?? ''));

$peralatan_id = $_POST['peralatan_id'] ?? [];
$jumlah_alat  = $_POST['jumlah'] ?? [];

if (empty($peralatan_id)) {
    echo "<script>alert('Pilih minimal 1 peralatan yang akan dipinjam!'); window.location='index.php';</script>";
    exit;
}

// =========================================================================
// 1. BACA ATURAN SISTEM DARI PENGATURAN ADMIN
// =========================================================================
$aturanSistem = [
    'status_layanan'     => 'buka',
    'pesan_tutup'        => 'Layanan peminjaman sarpras sedang ditutup sementara oleh Admin.',
    'maks_hari_pinjam'   => 3,
    'min_hari_sebelum'   => 1,
    'maks_unit_per_alat' => 10
];

$cekTblAturan = mysqli_query($conn, "SHOW TABLES LIKE 'pengaturan_sistem'");
if ($cekTblAturan && mysqli_num_rows($cekTblAturan) > 0) {
    $qAt = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
    if ($qAt && mysqli_num_rows($qAt) > 0) {
        $aturanSistem = array_merge($aturanSistem, mysqli_fetch_assoc($qAt));
    }
}

// Validasi A: Cek apakah layanan sedang dibuka oleh Admin
if (($aturanSistem['status_layanan'] ?? 'buka') === 'tutup') {
    $pesanTutup = addslashes($aturanSistem['pesan_tutup'] ?: 'Layanan peminjaman sarpras sedang ditutup sementara oleh Admin.');
    echo "<script>alert('Peminjaman Ditutup: {$pesanTutup}'); window.location='index.php';</script>";
    exit;
}

// Validasi B: Cek format dan urutan tanggal pinjam & kembali
$dtPinjam  = DateTime::createFromFormat('Y-m-d', $tgl_p_raw);
$dtKembali = DateTime::createFromFormat('Y-m-d', $tgl_k_raw);
$dtHariIni = new DateTime(date('Y-m-d'));

if (!$dtPinjam || !$dtKembali) {
    echo "<script>alert('Format tanggal pinjam atau tanggal kembali tidak valid.'); window.location='index.php';</script>";
    exit;
}

$dtPinjam->setTime(0, 0, 0);
$dtKembali->setTime(0, 0, 0);
$dtHariIni->setTime(0, 0, 0);

if ($dtKembali < $dtPinjam) {
    echo "<script>alert('Tanggal kembali tidak boleh lebih awal dari tanggal pinjam!'); window.location='index.php';</script>";
    exit;
}

// Validasi C: Cek aturan minimal pengajuan (H-Berapa sebelum acara)
$minHariSebelum = max(0, intval($aturanSistem['min_hari_sebelum']));
$selisihHariIni = (int) $dtHariIni->diff($dtPinjam)->format('%r%a');

if ($selisihHariIni < $minHariSebelum) {
    $infoH = ($minHariSebelum === 0) ? 'hari ini' : "minimal H-{$minHariSebelum} sebelum tanggal acara";
    echo "<script>alert('Pengajuan ditolak! Peminjaman harus diajukan {$infoH}.'); window.location='index.php';</script>";
    exit;
}

// Validasi D: Cek aturan maksimal durasi peminjaman (inklusif)
$maksHariPinjam = max(1, intval($aturanSistem['maks_hari_pinjam']));
$durasiHari     = ((int) $dtPinjam->diff($dtKembali)->format('%a')) + 1;

if ($durasiHari > $maksHariPinjam) {
    echo "<script>alert('Durasi peminjaman Anda ({$durasiHari} hari) melebihi batas maksimal yang diizinkan Admin ({$maksHariPinjam} hari).'); window.location='index.php';</script>";
    exit;
}

$tgl_p_esc   = mysqli_real_escape_string($conn, $tgl_p_raw);
$tgl_k_esc   = mysqli_real_escape_string($conn, $tgl_k_raw);
$tgl_pinjam  = $tgl_p_esc . " 08:00:00";
$tgl_kembali = $tgl_k_esc . " 17:00:00";

$maksUnitPerAlat = max(1, intval($aturanSistem['maks_unit_per_alat']));

// =========================================================================
// 2. MULAI TRANSAKSI DATABASE (VALIDASI STOK & SIMPAN DATA)
// =========================================================================
mysqli_begin_transaction($conn);

try {
    foreach ($peralatan_id as $id_alat) {
        $id_alat = intval($id_alat);
        $qty     = max(1, intval($jumlah_alat[$id_alat] ?? 1));

        $qMaster = mysqli_query($conn, "SELECT nama_alat, stok FROM peralatan WHERE peralatan_id = '$id_alat' FOR UPDATE");
        $master  = mysqli_fetch_assoc($qMaster);

        if (!$master) {
            throw new Exception("Alat tidak ditemukan.");
        }

        // Validasi E: Cek batas maksimal unit per jenis alat dari pengaturan admin
        if ($qty > $maksUnitPerAlat) {
            throw new Exception("Jumlah pinjam {$master['nama_alat']} ({$qty} unit) melebihi batas maksimal {$maksUnitPerAlat} unit per pengajuan.");
        }

        $qTerpakai = mysqli_query($conn, "
            SELECT COALESCE(SUM(dp.jumlah), 0) AS terpakai
            FROM detail_peminjaman dp
            JOIN peminjaman pm ON dp.peminjaman_id = pm.peminjaman_id
            WHERE dp.peralatan_id = '$id_alat'
              AND LOWER(TRIM(pm.status)) IN ('menunggu', 'diterima', 'disetujui', 'dipinjam', 'aktif')
              AND (pm.tgl_pinjam <= '$tgl_kembali' AND pm.tgl_kembali >= '$tgl_pinjam')
        ");
        $terpakai = intval(mysqli_fetch_assoc($qTerpakai)['terpakai']);
        $sisaStok = intval($master['stok']) - $terpakai;

        if ($qty > $sisaStok) {
            throw new Exception("Maaf, stok {$master['nama_alat']} pada tanggal tersebut sudah habis atau tersisa {$sisaStok} unit!");
        }
    }

    $kode_pinjam = "PJM-" . date("Ymd") . "-" . rand(100, 999);
    $sqlHeader = "INSERT INTO peminjaman (kode_pinjam, user_id, pj, no_hp_pj, nama_event, tempat_event, tgl_pinjam, tgl_kembali, keperluan, status)
                  VALUES ('$kode_pinjam', '$user_id', '$pj', '$no_hp_pj', '$nama_event', '$tempat_event', '$tgl_pinjam', '$tgl_kembali', '$keperluan', 'menunggu')";
    
    if (!mysqli_query($conn, $sqlHeader)) {
        throw new Exception("Gagal menyimpan data peminjaman.");
    }

    $peminjaman_id = mysqli_insert_id($conn);

    foreach ($peralatan_id as $id_alat) {
        $id_alat = intval($id_alat);
        $qty     = max(1, intval($jumlah_alat[$id_alat] ?? 1));

        $sqlDetail = "INSERT INTO detail_peminjaman (peminjaman_id, peralatan_id, jumlah) 
                      VALUES ('$peminjaman_id', '$id_alat', '$qty')";
        if (!mysqli_query($conn, $sqlDetail)) {
            throw new Exception("Gagal menyimpan detail peralatan.");
        }
    }

    $qAdmin = mysqli_query($conn, "SELECT id FROM user WHERE role = 'admin'");
    while ($adm = mysqli_fetch_assoc($qAdmin)) {
        $admin_id = intval($adm['id']);
        $pesan = "Pengajuan peminjaman baru ($kode_pinjam) dari $nama_org untuk acara $nama_event.";
        mysqli_query($conn, "INSERT INTO notifikasi (user_id, peminjaman_id, pesan, status, suara) 
                             VALUES ('$admin_id', '$peminjaman_id', '$pesan', 'belum_dibaca', 1)");
    }

    mysqli_commit($conn);

    echo "<script>
            alert('Berhasil! Pengajuan peminjaman ($kode_pinjam) telah dikirim dan kuota alat berhasil dikunci.');
            window.location='index.php';
          </script>";

} catch (Exception $e) {
    mysqli_rollback($conn);
    $pesanError = addslashes($e->getMessage());
    echo "<script>
            alert('Gagal Mengajukan: $pesanError');
            window.location='index.php';
          </script>";
}
?>