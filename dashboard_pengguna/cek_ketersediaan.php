<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../koneksi.php';

$mode = $_GET['mode'] ?? 'alat';

function getDaftarKolom($conn, $namaTabel) {
    $cols = [];
    $q = mysqli_query($conn, "SHOW COLUMNS FROM `{$namaTabel}`");
    if ($q) {
        while ($c = mysqli_fetch_assoc($q)) {
            $cols[] = $c['Field'];
        }
    }
    return $cols;
}

function pilihKolom($daftarKolom, $kandidat, $default = null) {
    foreach ($kandidat as $k) {
        if (in_array($k, $daftarKolom)) {
            return $k;
        }
    }
    return $default;
}

// 1. Deteksi Tabel Peralatan
$kolomAlat = getDaftarKolom($conn, 'peralatan');
$pkAlat    = pilihKolom($kolomAlat, ['peralatan_id', 'id_peralatan', 'id'], 'id');
$colNama   = pilihKolom($kolomAlat, ['nama_alat', 'nama_peralatan', 'nama'], 'nama_alat');
$colStok   = pilihKolom($kolomAlat, ['stok', 'jumlah', 'stok_total', 'qty'], 'stok');
$colGambar = pilihKolom($kolomAlat, ['gambar', 'foto', 'image'], null);

// 2. Deteksi Tabel Peminjaman
$kolomPinjam   = getDaftarKolom($conn, 'peminjaman');
$pkPinjam      = pilihKolom($kolomPinjam, ['peminjaman_id', 'id_peminjaman', 'id'], 'id');
$colTglMulai   = pilihKolom($kolomPinjam, ['tgl_pinjam', 'tanggal_pinjam', 'tgl_mulai', 'tanggal_mulai'], 'tgl_pinjam');
$colTglSelesai = pilihKolom($kolomPinjam, ['tgl_kembali', 'tanggal_kembali', 'tgl_selesai', 'tanggal_selesai'], 'tgl_kembali');
$colAlatDirect = pilihKolom($kolomPinjam, ['peralatan_id', 'id_peralatan', 'alat_id', 'id_alat'], null);
$colQtyDirect  = pilihKolom($kolomPinjam, ['jumlah', 'qty', 'jumlah_pinjam', 'jumlah_alat'], null);

// 3. Cari Tabel Detail Peminjaman (apapun namanya)
$namaTabelDetail = null;
foreach (['detail_peminjaman', 'peminjaman_detail', 'detail_pinjam', 'tb_detail_peminjaman'] as $kandidatTbl) {
    $cekTbl = mysqli_query($conn, "SHOW TABLES LIKE '{$kandidatTbl}'");
    if ($cekTbl && mysqli_num_rows($cekTbl) > 0) {
        $namaTabelDetail = $kandidatTbl;
        break;
    }
}

$pakaiDetail    = false;
$fkPinjamDetail = null;
$fkAlatDetail   = null;
$colQtyDetail   = null;

if ($namaTabelDetail) {
    $kolomDetail    = getDaftarKolom($conn, $namaTabelDetail);
    $fkPinjamDetail = pilihKolom($kolomDetail, ['peminjaman_id', 'id_peminjaman', 'id_pinjam'], null);
    $fkAlatDetail   = pilihKolom($kolomDetail, ['peralatan_id', 'id_peralatan', 'alat_id', 'id_alat'], null);
    $colQtyDetail   = pilihKolom($kolomDetail, ['jumlah', 'qty', 'jumlah_pinjam', 'jumlah_alat'], null);

    if ($fkPinjamDetail && $fkAlatDetail && $colQtyDetail) {
        $pakaiDetail = true;
    }
}

// Semua status aktif (termasuk menunggu / pending / kosong) langsung mengunci stok
$kondisiAktifP = "LOWER(TRIM(COALESCE(p.status, ''))) NOT IN ('ditolak', 'tolak', 'batal', 'dibatalkan', 'selesai', 'dikembalikan', 'kembali')";
$kondisiAktif  = "LOWER(TRIM(COALESCE(status, ''))) NOT IN ('ditolak', 'tolak', 'batal', 'dibatalkan', 'selesai', 'dikembalikan', 'kembali')";

// =========================================================================
// MODE 1: KALENDER BULANAN
// =========================================================================
if ($mode === 'kalender') {
    $bulan = intval($_GET['bulan'] ?? date('n'));
    $tahun = intval($_GET['tahun'] ?? date('Y'));
    $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);

    $qTotal = mysqli_query($conn, "SELECT SUM(`{$colStok}`) AS total_semua FROM peralatan");
    $totalSemuaAlat = intval(mysqli_fetch_assoc($qTotal)['total_semua'] ?? 0);

    $hasilKalender = [];

    for ($d = 1; $d <= $jumlahHari; $d++) {
        $tglStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
        $terpakai = 0;

        if ($pakaiDetail) {
            $sql1 = "SELECT COALESCE(SUM(dp.`{$colQtyDetail}`), 0) AS jml
                     FROM `{$namaTabelDetail}` dp
                     JOIN peminjaman p ON dp.`{$fkPinjamDetail}` = p.`{$pkPinjam}`
                     WHERE {$kondisiAktifP}
                     AND '{$tglStr}' BETWEEN DATE(p.`{$colTglMulai}`) AND DATE(p.`{$colTglSelesai}`)";
            $r1 = mysqli_query($conn, $sql1);
            $terpakai += $r1 ? intval(mysqli_fetch_assoc($r1)['jml'] ?? 0) : 0;
        }

        if ($colAlatDirect && $colQtyDirect) {
            $sql2 = "SELECT COALESCE(SUM(`{$colQtyDirect}`), 0) AS jml
                     FROM peminjaman
                     WHERE {$kondisiAktif}
                     AND `{$colAlatDirect}` IS NOT NULL AND `{$colAlatDirect}` > 0
                     AND '{$tglStr}' BETWEEN DATE(`{$colTglMulai}`) AND DATE(`{$colTglSelesai}`)";
            $r2 = mysqli_query($conn, $sql2);
            $terpakai += $r2 ? intval(mysqli_fetch_assoc($r2)['jml'] ?? 0) : 0;
        }

        if ($terpakai > 0) {
            $hasilKalender[$tglStr] = ($totalSemuaAlat > 0 && $terpakai >= $totalSemuaAlat) ? 'full' : 'sebagian';
        }
    }

    echo json_encode($hasilKalender);
    exit;
}

// =========================================================================
// MODE 2: DAFTAR ALAT & SISA STOK REAL-TIME
// =========================================================================
$tglPinjam  = mysqli_real_escape_string($conn, $_GET['tgl_pinjam'] ?? date('Y-m-d'));
$tglKembali = mysqli_real_escape_string($conn, $_GET['tgl_kembali'] ?? $tglPinjam);

$qAlat = mysqli_query($conn, "SELECT * FROM peralatan ORDER BY `{$colNama}` ASC");
if (!$qAlat) {
    echo json_encode(['error' => 'Gagal membaca tabel peralatan: ' . mysqli_error($conn)]);
    exit;
}

$daftarAlat = [];
while ($row = mysqli_fetch_assoc($qAlat)) {
    $idAlat    = intval($row[$pkAlat]);
    $stokTotal = intval($row[$colStok] ?? 0);
    $terpakai  = 0;

    if ($pakaiDetail) {
        $sql1 = "SELECT COALESCE(SUM(dp.`{$colQtyDetail}`), 0) AS jml
                 FROM `{$namaTabelDetail}` dp
                 JOIN peminjaman p ON dp.`{$fkPinjamDetail}` = p.`{$pkPinjam}`
                 WHERE dp.`{$fkAlatDetail}` = {$idAlat}
                 AND {$kondisiAktifP}
                 AND DATE(p.`{$colTglMulai}`) <= '{$tglKembali}'
                 AND DATE(p.`{$colTglSelesai}`) >= '{$tglPinjam}'";
        $r1 = mysqli_query($conn, $sql1);
        $terpakai += $r1 ? intval(mysqli_fetch_assoc($r1)['jml'] ?? 0) : 0;
    }

    if ($colAlatDirect && $colQtyDirect) {
        $sql2 = "SELECT COALESCE(SUM(`{$colQtyDirect}`), 0) AS jml
                 FROM peminjaman
                 WHERE `{$colAlatDirect}` = {$idAlat}
                 AND {$kondisiAktif}
                 AND DATE(`{$colTglMulai}`) <= '{$tglKembali}'
                 AND DATE(`{$colTglSelesai}`) >= '{$tglPinjam}'";
        $r2 = mysqli_query($conn, $sql2);
        $terpakai += $r2 ? intval(mysqli_fetch_assoc($r2)['jml'] ?? 0) : 0;
    }

    $sisaStok = max(0, $stokTotal - $terpakai);

    $daftarAlat[] = [
        'peralatan_id' => $idAlat,
        'nama_alat'    => $row[$colNama] ?? 'Alat',
        'stok_total'   => $stokTotal,
        'terpakai'     => $terpakai,
        'sisa_stok'    => $sisaStok,
        'gambar'       => $colGambar ? ($row[$colGambar] ?? '') : ''
    ];
}

echo json_encode($daftarAlat);