<?php
include '../includes_admin/header.php';

// =========================================================================
// 1. DETEKSI STRUKTUR KOLOM DATABASE & PENYIAPAN KOLOM BUKTI PENGEMBALIAN
// =========================================================================
$kolomPinjam = [];
$qCp = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman");
if ($qCp) {
    while ($r = mysqli_fetch_assoc($qCp)) {
        $kolomPinjam[] = $r['Field'];
    }
}

$pkPinjam = in_array('peminjaman_id', $kolomPinjam) ? 'peminjaman_id' : 'id';
$fkUserP  = in_array('user_id', $kolomPinjam) ? 'user_id' : 'id_user';

$colCatatan = null;
foreach (['catatan_admin', 'catatan', 'keterangan', 'alasan_tolak', 'pesan'] as $kc) {
    if (in_array($kc, $kolomPinjam)) {
        $colCatatan = $kc;
        break;
    }
}
if (!$colCatatan && mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN catatan_admin TEXT NULL")) {
    $colCatatan = 'catatan_admin';
}

// Pastikan kolom bukti pengembalian (Kondisi Baik/Rusak + Catatan + Foto Bukti + Waktu) tersedia
if (!in_array('kondisi_kembali', $kolomPinjam)) {
    @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN kondisi_kembali VARCHAR(50) NULL");
}
if (!in_array('catatan_kembali', $kolomPinjam)) {
    @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN catatan_kembali TEXT NULL");
}
if (!in_array('bukti_kembali', $kolomPinjam)) {
    @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN bukti_kembali VARCHAR(255) NULL");
}
if (!in_array('tgl_dikembalikan', $kolomPinjam)) {
    @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN tgl_dikembalikan DATETIME NULL");
}

$colSurat = null;
foreach (['surat_peminjaman', 'file_surat', 'proposal', 'dokumen', 'file'] as $ks) {
    if (in_array($ks, $kolomPinjam)) {
        $colSurat = $ks;
        break;
    }
}

$kolomUser = [];
$qCu = mysqli_query($conn, "SHOW COLUMNS FROM user");
if ($qCu) {
    while ($r = mysqli_fetch_assoc($qCu)) {
        $kolomUser[] = $r['Field'];
    }
}
$pkUser   = in_array('id', $kolomUser) ? 'id' : 'user_id';
$colNamaU = in_array('nama', $kolomUser) ? 'nama' : (in_array('nama_organisasi', $kolomUser) ? 'nama_organisasi' : 'username');
$colTelpU = null;
foreach (['no_hp', 'no_telp', 'telepon', 'hp', 'no_wa'] as $kt) {
    if (in_array($kt, $kolomUser)) {
        $colTelpU = $kt;
        break;
    }
}

$kolomAlat = [];
$qCa = mysqli_query($conn, "SHOW COLUMNS FROM peralatan");
if ($qCa) {
    while ($r = mysqli_fetch_assoc($qCa)) {
        $kolomAlat[] = $r['Field'];
    }
}
$pkAlat   = in_array('peralatan_id', $kolomAlat) ? 'peralatan_id' : 'id';
$colNamaA = in_array('nama_alat', $kolomAlat) ? 'nama_alat' : 'nama';
$colStokA = in_array('stok', $kolomAlat) ? 'stok' : 'jumlah';

$pesanSukses = '';
$pesanError  = '';

// Fungsi kirim notifikasi ke organisasi peminjam
function kirimNotifOrg($conn, $userId, $judul, $pesan, $link = 'index.php') {
    $cekTbl = mysqli_query($conn, "SHOW TABLES LIKE 'notifikasi'");
    if ($cekTbl && mysqli_num_rows($cekTbl) > 0 && $userId > 0) {
        $cols = [];
        $qCn = mysqli_query($conn, "SHOW COLUMNS FROM notifikasi");
        while ($r = mysqli_fetch_assoc($qCn)) {
            $cols[] = $r['Field'];
        }

        $f = ['user_id'];
        $v = [intval($userId)];
        if (in_array('judul', $cols))  { $f[] = 'judul';  $v[] = "'" . mysqli_real_escape_string($conn, $judul) . "'"; }
        if (in_array('pesan', $cols))  { $f[] = 'pesan';  $v[] = "'" . mysqli_real_escape_string($conn, $pesan) . "'"; }
        if (in_array('link', $cols))   { $f[] = 'link';   $v[] = "'" . mysqli_real_escape_string($conn, $link) . "'"; }
        if (in_array('status', $cols)) { $f[] = 'status'; $v[] = "'belum_dibaca'"; }

        @mysqli_query($conn, "INSERT INTO notifikasi (" . implode(',', $f) . ") VALUES (" . implode(',', $v) . ")");
    }
}

// =========================================================================
// 2. PROSES AKSI ADMIN (SETUJUI / TOLAK / PENGEMBALIAN / UPLOAD BUKTI)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_peminjaman'])) {
    $idP     = intval($_POST['peminjaman_id'] ?? 0);
    $aksi    = trim($_POST['aksi_peminjaman'] ?? '');
    $catatan = mysqli_real_escape_string($conn, trim($_POST['catatan_admin'] ?? ''));

    $qCekP = mysqli_query($conn, "SELECT * FROM peminjaman WHERE `{$pkPinjam}` = {$idP} LIMIT 1");
    $dataP = $qCekP ? mysqli_fetch_assoc($qCekP) : null;

    if (!$dataP) {
        $pesanError = "Data pengajuan peminjaman tidak ditemukan.";
    } else {
        $targetUserId = intval($dataP[$fkUserP] ?? 0);
        $namaEvent    = $dataP['nama_event'] ?? 'Kegiatan';

        if ($aksi === 'setujui') {
            $sets = ["status = 'diterima'"];
            if ($colCatatan && $catatan !== '') {
                $sets[] = "`{$colCatatan}` = '{$catatan}'";
            }
            if (mysqli_query($conn, "UPDATE peminjaman SET " . implode(', ', $sets) . " WHERE `{$pkPinjam}` = {$idP}")) {
                kirimNotifOrg(
                    $conn,
                    $targetUserId,
                    "Peminjaman Disetujui",
                    "Pengajuan peminjaman untuk '{$namaEvent}' telah disetujui oleh Admin Sarpras.",
                    "detail_pengajuan.php?id={$idP}"
                );
                $pesanSukses = "Pengajuan #{$idP} ({$namaEvent}) berhasil disetujui.";
            } else {
                $pesanError = "Gagal menyetujui pengajuan: " . mysqli_error($conn);
            }

        } elseif ($aksi === 'tolak') {
            $alasanFinal = ($catatan !== '') ? $catatan : 'Pengajuan belum dapat disetujui oleh Admin Sarpras.';
            $sets = ["status = 'ditolak'"];
            if ($colCatatan) {
                $sets[] = "`{$colCatatan}` = '{$alasanFinal}'";
            }
            if (mysqli_query($conn, "UPDATE peminjaman SET " . implode(', ', $sets) . " WHERE `{$pkPinjam}` = {$idP}")) {
                kirimNotifOrg(
                    $conn,
                    $targetUserId,
                    "Peminjaman Ditolak",
                    "Pengajuan '{$namaEvent}' ditolak. Alasan: {$alasanFinal}",
                    "detail_pengajuan.php?id={$idP}"
                );
                $pesanSukses = "Pengajuan #{$idP} ({$namaEvent}) telah ditolak.";
            } else {
                $pesanError = "Gagal menolak pengajuan: " . mysqli_error($conn);
            }

        } elseif ($aksi === 'kembali') {
            $kondisiKembali = mysqli_real_escape_string($conn, trim($_POST['kondisi_kembali'] ?? 'Baik'));
            $catatanKembali = mysqli_real_escape_string($conn, trim($_POST['catatan_kembali'] ?? ''));

            if ($kondisiKembali === 'Rusak' && $catatanKembali === '') {
                $pesanError = "Harap tuliskan bagian alat yang rusak atau kurang pada kolom catatan pemeriksaan.";
            } else {
                $namaFileBukti = '';
                if (isset($_FILES['bukti_kembali']) && $_FILES['bukti_kembali']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['bukti_kembali']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $folder = __DIR__ . '/../gambar/bukti_kembali/';
                        if (!is_dir($folder)) {
                            @mkdir($folder, 0777, true);
                        }
                        $namaFileBukti = 'bukti_' . $idP . '_' . time() . '.' . $ext;
                        move_uploaded_file($_FILES['bukti_kembali']['tmp_name'], $folder . $namaFileBukti);
                    } else {
                        $pesanError = "Format foto bukti harus JPG, JPEG, PNG, atau WEBP.";
                    }
                }

                if ($pesanError === '') {
                    $sets = [
                        "status = 'dikembalikan'",
                        "kondisi_kembali = '{$kondisiKembali}'",
                        "catatan_kembali = '{$catatanKembali}'",
                        "tgl_dikembalikan = NOW()"
                    ];
                    if ($namaFileBukti !== '') {
                        $sets[] = "bukti_kembali = '{$namaFileBukti}'";
                    }

                    if (mysqli_query($conn, "UPDATE peminjaman SET " . implode(', ', $sets) . " WHERE `{$pkPinjam}` = {$idP}")) {
                        $infoKondisi = ($kondisiKembali === 'Baik')
                            ? "Seluruh peralatan diterima kembali dalam kondisi baik dan lengkap."
                            : "Peralatan dikembalikan dengan catatan kerusakan/kekurangan: {$catatanKembali}";

                        kirimNotifOrg(
                            $conn,
                            $targetUserId,
                            "Pengembalian Dicatat",
                            "Pengembalian alat untuk '{$namaEvent}' telah dikonfirmasi. {$infoKondisi}",
                            "detail_pengajuan.php?id={$idP}"
                        );
                        $pesanSukses = "Pengembalian #{$idP} berhasil dicatat dengan kondisi: {$kondisiKembali}.";
                    } else {
                        $pesanError = "Gagal mencatat pengembalian: " . mysqli_error($conn);
                    }
                }
            }

        } elseif ($aksi === 'upload_bukti_susulan') {
            if (isset($_FILES['bukti_kembali']) && $_FILES['bukti_kembali']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['bukti_kembali']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $folder = __DIR__ . '/../gambar/bukti_kembali/';
                    if (!is_dir($folder)) {
                        @mkdir($folder, 0777, true);
                    }
                    $namaFileBukti = 'bukti_' . $idP . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['bukti_kembali']['tmp_name'], $folder . $namaFileBukti)) {
                        if (!empty($dataP['bukti_kembali']) && file_exists($folder . $dataP['bukti_kembali'])) {
                            @unlink($folder . $dataP['bukti_kembali']);
                        }
                        mysqli_query($conn, "UPDATE peminjaman SET bukti_kembali = '{$namaFileBukti}' WHERE `{$pkPinjam}` = {$idP}");
                        $pesanSukses = "Foto bukti pengembalian untuk #{$idP} berhasil disimpan.";
                    } else {
                        $pesanError = "Gagal menyimpan file foto bukti.";
                    }
                } else {
                    $pesanError = "Format foto bukti harus JPG, JPEG, PNG, atau WEBP.";
                }
            } else {
                $pesanError = "Pilih file foto terlebih dahulu sebelum mengunggah.";
            }
        }
    }
}

// =========================================================================
// 3. FILTER STATUS & PENCARIAN
// =========================================================================
$filterStatus = strtolower(trim($_GET['status'] ?? 'semua'));
$cari         = trim($_GET['q'] ?? '');
$detailAuto   = intval($_GET['detail'] ?? 0);

$whereParts = [];
if ($filterStatus === 'menunggu') {
    $whereParts[] = "LOWER(TRIM(p.status)) IN ('menunggu', 'pending', '')";
} elseif ($filterStatus === 'dipinjam') {
    $whereParts[] = "LOWER(TRIM(p.status)) IN ('diterima', 'disetujui', 'dipinjam', 'aktif')";
} elseif ($filterStatus === 'dikembalikan') {
    $whereParts[] = "LOWER(TRIM(p.status)) IN ('dikembalikan', 'selesai')";
} elseif ($filterStatus === 'ditolak') {
    $whereParts[] = "LOWER(TRIM(p.status)) IN ('ditolak', 'batal')";
}

if ($cari !== '') {
    $cariEsc = mysqli_real_escape_string($conn, $cari);
    $whereParts[] = "(p.nama_event LIKE '%{$cariEsc}%' OR p.pj LIKE '%{$cariEsc}%' OR u.`{$colNamaU}` LIKE '%{$cariEsc}%')";
}

$whereSQL = count($whereParts) > 0 ? "WHERE " . implode(" AND ", $whereParts) : "";

$qCounts = mysqli_query($conn, "
    SELECT 
        COUNT(*) AS semua,
        SUM(CASE WHEN LOWER(TRIM(status)) IN ('menunggu', 'pending', '') THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN LOWER(TRIM(status)) IN ('diterima', 'disetujui', 'dipinjam', 'aktif') THEN 1 ELSE 0 END) AS dipinjam,
        SUM(CASE WHEN LOWER(TRIM(status)) IN ('dikembalikan', 'selesai') THEN 1 ELSE 0 END) AS dikembalikan,
        SUM(CASE WHEN LOWER(TRIM(status)) IN ('ditolak', 'batal') THEN 1 ELSE 0 END) AS ditolak
    FROM peminjaman
");
$tabCount = $qCounts ? mysqli_fetch_assoc($qCounts) : [
    'semua'        => 0,
    'menunggu'     => 0,
    'dipinjam'     => 0,
    'dikembalikan' => 0,
    'ditolak'      => 0
];

$sqlData = "
    SELECT p.*, u.`{$colNamaU}` AS nama_org" . ($colTelpU ? ", u.`{$colTelpU}` AS telp_org" : "") . "
    FROM peminjaman p
    LEFT JOIN user u ON p.`{$fkUserP}` = u.`{$pkUser}`
    {$whereSQL}
    ORDER BY 
        CASE WHEN LOWER(TRIM(p.status)) IN ('menunggu', 'pending', '') THEN 0
             WHEN LOWER(TRIM(p.status)) IN ('diterima', 'disetujui', 'dipinjam', 'aktif') THEN 1
             ELSE 2 END ASC,
        p.`{$pkPinjam}` DESC
";
$qData = mysqli_query($conn, $sqlData);

// Preload rincian alat per peminjaman
$rincianMap = [];
$qDetAll = mysqli_query($conn, "
    SELECT dp.*, a.`{$colNamaA}` AS nama_alat, a.`{$colStokA}` AS stok_master
    FROM detail_peminjaman dp
    LEFT JOIN peralatan a ON dp.peralatan_id = a.`{$pkAlat}`
");
if ($qDetAll) {
    while ($d = mysqli_fetch_assoc($qDetAll)) {
        $pid = intval($d['peminjaman_id']);
        $rincianMap[$pid][] = [
            'nama_alat'   => $d['nama_alat'] ?? 'Peralatan',
            'jumlah'      => intval($d['jumlah'] ?? 0),
            'stok_master' => intval($d['stok_master'] ?? 0)
        ];
    }
}
?>

<div class="container-fluid px-4" id="container-wrapper">

    <?php if ($pesanSukses): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm alert-calm">
            <i class="fas fa-check-circle mr-1"></i> <?= htmlspecialchars($pesanSukses) ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>

    <?php if ($pesanError): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm alert-calm">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?= htmlspecialchars($pesanError) ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>

    <!-- Banner Sambutan Biru Tenang -->
    <div class="welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <h1 class="h5 mb-1 font-weight-bold banner-title-calm">
                Kelola Peminjaman Sarpras
            </h1>
            <p class="mb-0 banner-sub-calm">
                Tinjau ajuan masuk dari organisasi, pantau peminjaman yang sedang berjalan, dan catat kondisi pengembalian alat.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <span class="px-3 py-2 rounded-pill font-weight-semibold d-inline-block banner-pill-link">
                <i class="fas fa-clipboard-check mr-1"></i> <?= intval($tabCount['menunggu']) ?> Ajuan Menunggu Tinjauan
            </span>
        </div>
    </div>

    <!-- Bar Filter Pill & Pencarian (Sejajar 1 Baris Horizontal) -->
    <div class="d-flex flex-nowrap align-items-center justify-content-between mb-3" style="gap: 12px;">
        <div class="filter-pill-bar d-flex align-items-center" style="flex: 1 1 auto; min-width: 0; overflow-x: auto; flex-wrap: nowrap; gap: 6px; padding-bottom: 2px;">
            <a href="peminjaman.php?status=semua"
               class="filter-pill-item <?= $filterStatus === 'semua' ? 'active' : '' ?>"
               style="white-space: nowrap; padding: 6px 12px; font-size: 0.78rem; <?= $filterStatus === 'semua' ? 'background:#1e3a5f;color:#ffffff;border-color:#1e3a5f;' : 'background:#ffffff;color:#334155;border-color:#cbd5e1;' ?>">
                Semua Ajuan
                <span class="filter-pill-count" style="<?= $filterStatus === 'semua' ? 'background:rgba(255,255,255,0.22);color:#ffffff;' : '' ?>">
                    <?= intval($tabCount['semua']) ?>
                </span>
            </a>

            <a href="peminjaman.php?status=menunggu"
               class="filter-pill-item <?= $filterStatus === 'menunggu' ? 'active' : '' ?>"
               style="white-space: nowrap; padding: 6px 12px; font-size: 0.78rem; <?= $filterStatus === 'menunggu' ? 'background:#1e3a5f;color:#ffffff;border-color:#1e3a5f;' : 'background:#ffffff;color:#334155;border-color:#cbd5e1;' ?>">
                Perlu Persetujuan
                <span class="filter-pill-count" style="<?= $filterStatus === 'menunggu' ? 'background:rgba(255,255,255,0.22);color:#ffffff;' : '' ?>">
                    <?= intval($tabCount['menunggu']) ?>
                </span>
            </a>

            <a href="peminjaman.php?status=dipinjam"
               class="filter-pill-item <?= $filterStatus === 'dipinjam' ? 'active' : '' ?>"
               style="white-space: nowrap; padding: 6px 12px; font-size: 0.78rem; <?= $filterStatus === 'dipinjam' ? 'background:#1e3a5f;color:#ffffff;border-color:#1e3a5f;' : 'background:#ffffff;color:#334155;border-color:#cbd5e1;' ?>">
                Sedang Dipinjam
                <span class="filter-pill-count" style="<?= $filterStatus === 'dipinjam' ? 'background:rgba(255,255,255,0.22);color:#ffffff;' : '' ?>">
                    <?= intval($tabCount['dipinjam']) ?>
                </span>
            </a>

            <a href="peminjaman.php?status=dikembalikan"
               class="filter-pill-item <?= $filterStatus === 'dikembalikan' ? 'active' : '' ?>"
               style="white-space: nowrap; padding: 6px 12px; font-size: 0.78rem; <?= $filterStatus === 'dikembalikan' ? 'background:#1e3a5f;color:#ffffff;border-color:#1e3a5f;' : 'background:#ffffff;color:#334155;border-color:#cbd5e1;' ?>">
                Sudah Dikembalikan
                <span class="filter-pill-count" style="<?= $filterStatus === 'dikembalikan' ? 'background:rgba(255,255,255,0.22);color:#ffffff;' : '' ?>">
                    <?= intval($tabCount['dikembalikan']) ?>
                </span>
            </a>

            <a href="peminjaman.php?status=ditolak"
               class="filter-pill-item <?= $filterStatus === 'ditolak' ? 'active' : '' ?>"
               style="white-space: nowrap; padding: 6px 12px; font-size: 0.78rem; <?= $filterStatus === 'ditolak' ? 'background:#1e3a5f;color:#ffffff;border-color:#1e3a5f;' : 'background:#ffffff;color:#334155;border-color:#cbd5e1;' ?>">
                Ditolak
                <span class="filter-pill-count" style="<?= $filterStatus === 'ditolak' ? 'background:rgba(255,255,255,0.22);color:#ffffff;' : '' ?>">
                    <?= intval($tabCount['ditolak']) ?>
                </span>
            </a>
        </div>

        <form method="GET" class="d-flex align-items-center" style="flex-shrink: 0; gap: 6px;">
            <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
            <input type="text" name="q" value="<?= htmlspecialchars($cari) ?>" class="form-control form-control-sm search-input-calm"
                   style="width: 215px;"
                   placeholder="Cari organisasi, kegiatan, PJ...">
            <button type="submit" class="btn btn-sm btn-primary px-3 btn-rounded-9">
                <i class="fas fa-search"></i>
            </button>
            <?php if ($cari !== ''): ?>
                <a href="peminjaman.php?status=<?= htmlspecialchars($filterStatus) ?>" class="btn btn-sm btn-light border btn-rounded-9">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabel Daftar Peminjaman -->
    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table table-modern table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 72px;">Kode</th>
                        <th>Organisasi &amp; Kegiatan</th>
                        <th>Jadwal Pemakaian</th>
                        <th>Peralatan &amp; Jumlah</th>
                        <th class="text-center">Status &amp; Kondisi</th>
                        <th class="text-center" style="width: 165px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($qData && mysqli_num_rows($qData) > 0):
                        while ($p = mysqli_fetch_assoc($qData)):
                            $idP   = intval($p[$pkPinjam]);
                            $stRaw = strtolower(trim($p['status'] ?? 'menunggu'));
                            $items = $rincianMap[$idP] ?? [];

                            $badgeClass  = 'status-menunggu';
                            $labelStatus = 'Menunggu';
                            $btnLabel    = 'Tinjau Ajuan';
                            $btnClass    = 'btn-primary';
                            $btnStyle    = 'background:#2b6cb0;border-color:#2b6cb0;color:#ffffff;';
                            $btnIcon     = 'fa-clipboard-check';

                            if (in_array($stRaw, ['diterima', 'disetujui', 'dipinjam', 'aktif'])) {
                                $badgeClass  = 'status-diterima';
                                $labelStatus = 'Sedang Dipinjam';
                                $btnLabel    = 'Proses Kembali';
                                $btnClass    = 'btn-success';
                                $btnStyle    = 'background:#0d9488;border-color:#0d9488;color:#ffffff;';
                                $btnIcon     = 'fa-rotate-left';
                            } elseif (in_array($stRaw, ['dikembalikan', 'selesai'])) {
                                $badgeClass  = 'status-dikembalikan';
                                $labelStatus = 'Dikembalikan';
                                $btnLabel    = 'Lihat Bukti';
                                $btnClass    = 'btn-outline-primary';
                                $btnStyle    = 'background:#ffffff;border-color:#2b6cb0;color:#1d4ed8;';
                                $btnIcon     = 'fa-file-circle-check';
                            } elseif (in_array($stRaw, ['ditolak', 'batal'])) {
                                $badgeClass  = 'status-ditolak';
                                $labelStatus = 'Ditolak';
                                $btnLabel    = 'Lihat Rincian';
                                $btnClass    = 'btn-outline-secondary';
                                $btnStyle    = 'background:#ffffff;border-color:#94a3b8;color:#475569;';
                                $btnIcon     = 'fa-eye';
                            }

                            $kondisiKembali = $p['kondisi_kembali'] ?? '';
                            $catatanKembali = $p['catatan_kembali'] ?? '';
                            $buktiKembali   = $p['bukti_kembali'] ?? '';
                            $tglKembaliReal = !empty($p['tgl_dikembalikan']) ? date('d M Y, H:i', strtotime($p['tgl_dikembalikan'])) : '';

                            $payloadModal = [
                                'id'               => $idP,
                                'org'              => $p['nama_org'] ?? '-',
                                'telp'             => $p['telp_org'] ?? ($p['no_hp'] ?? '-'),
                                'pj'               => $p['pj'] ?? '-',
                                'event'            => $p['nama_event'] ?? '-',
                                'tempat'           => $p['tempat_event'] ?? '-',
                                'tgl_pinjam'       => date('d M Y', strtotime($p['tgl_pinjam'])),
                                'tgl_kembali'      => date('d M Y', strtotime($p['tgl_kembali'])),
                                'status'           => $stRaw,
                                'label'            => $labelStatus,
                                'catatan'          => $colCatatan ? ($p[$colCatatan] ?? '') : '',
                                'surat'            => ($colSurat && !empty($p[$colSurat])) ? $p[$colSurat] : '',
                                'kondisi_kembali'  => $kondisiKembali,
                                'catatan_kembali'  => $catatanKembali,
                                'bukti_kembali'    => $buktiKembali,
                                'tgl_dikembalikan' => $tglKembaliReal,
                                'items'            => $items
                            ];
                    ?>
                        <tr>
                            <td class="font-weight-bold text-primary">#<?= $idP ?></td>
                            <td>
                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($p['nama_org'] ?? '-') ?></div>
                                <div class="text-primary font-weight-semibold table-sub-xs"><?= htmlspecialchars($p['nama_event'] ?? '-') ?></div>
                                <div class="text-muted table-sub-xs">PJ: <?= htmlspecialchars($p['pj'] ?? '-') ?> &bull; <?= htmlspecialchars($p['tempat_event'] ?? '-') ?></div>
                            </td>
                            <td class="table-date-cell">
                                <div class="font-weight-semibold text-dark"><?= date('d M Y', strtotime($p['tgl_pinjam'])) ?></div>
                                <div class="text-muted table-sub-xs">s/d <?= date('d M Y', strtotime($p['tgl_kembali'])) ?></div>
                            </td>
                            <td>
                                <?php if (count($items) > 0): ?>
                                    <div class="alat-chip-list">
                                        <?php foreach ($items as $it): ?>
                                            <span class="alat-chip" style="background:#f1f5f9;border:1px solid #cbd5e1;">
                                                <?= htmlspecialchars($it['nama_alat']) ?>
                                                <strong>(<?= $it['jumlah'] ?> unit)</strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge-pill-soft <?= $badgeClass ?> text-uppercase">
                                    <?= $labelStatus ?>
                                </span>
                                <?php if ($kondisiKembali !== ''): ?>
                                    <div class="mt-1">
                                        <span class="badge <?= $kondisiKembali === 'Baik' ? 'badge-success' : 'badge-danger' ?> px-2 py-1" style="font-size: 0.68rem;">
                                            <i class="fas <?= $kondisiKembali === 'Baik' ? 'fa-shield-check' : 'fa-triangle-exclamation' ?> mr-1"></i>
                                            Kondisi: <?= htmlspecialchars($kondisiKembali) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" style="white-space: nowrap;">
                                <button type="button" id="btnDetail_<?= $idP ?>"
                                        class="btn btn-sm <?= $btnClass ?> px-3 py-1 font-weight-bold"
                                        style="border-radius: 8px; font-size: 0.76rem; <?= $btnStyle ?>"
                                        onclick='bukaDetailPinjam(<?= json_encode($payloadModal) ?>)'>
                                    <i class="fas <?= $btnIcon ?> mr-1"></i> <?= $btnLabel ?>
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-2x mb-2 d-block text-secondary"></i>
                                Belum ada pengajuan peminjaman pada kategori ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL RINCIAN, VERIFIKASI & BUKTI PENGEMBALIAN -->
<div class="modal fade" id="modalDetailPinjam" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content modal-calm-content">
            <div class="modal-header text-white modal-calm-header" style="background: linear-gradient(90deg, #1e3a5f 0%, #2b6cb0 100%);">
                <h6 class="modal-title font-weight-bold">
                    <i class="fas fa-clipboard-list mr-2"></i>Rincian Peminjaman <span id="det_kode"></span>
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <!-- Informasi Kegiatan & Organisasi -->
                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <div class="small text-muted">Organisasi Peminjam</div>
                        <div class="font-weight-bold text-dark" id="det_org"></div>
                        <div class="small text-muted">PJ: <span id="det_pj"></span> (<span id="det_telp"></span>)</div>
                    </div>
                    <div class="col-md-6 mb-2">
                        <div class="small text-muted">Kegiatan &amp; Lokasi</div>
                        <div class="font-weight-bold text-dark" id="det_event"></div>
                        <div class="small text-muted" id="det_tempat"></div>
                    </div>
                    <div class="col-md-6 mt-1">
                        <div class="small text-muted">Jadwal Peminjaman</div>
                        <div class="font-weight-semibold text-primary" id="det_jadwal"></div>
                    </div>
                    <div class="col-md-6 mt-1">
                        <div class="small text-muted">Status Pengajuan</div>
                        <div id="det_status_badge" class="mt-1"></div>
                    </div>
                </div>

                <!-- Lampiran Surat jika ada -->
                <div id="box_surat" class="mb-3 d-none">
                    <a id="link_surat" href="#" target="_blank" class="btn btn-sm btn-outline-primary btn-rounded-8">
                        <i class="fas fa-file-pdf mr-1"></i> Lihat Dokumen Pengajuan
                    </a>
                </div>

                <!-- Daftar Alat & Jumlah Unit -->
                <div class="small font-weight-bold text-dark mb-2">Daftar Peralatan yang Dipinjam:</div>
                <div class="table-responsive border rounded mb-3">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="px-3 py-2">Nama Peralatan</th>
                                <th class="text-center py-2">Jumlah Dipinjam</th>
                                <th class="text-center py-2">Kuota Harian Alat</th>
                            </tr>
                        </thead>
                        <tbody id="det_tabel_alat"></tbody>
                    </table>
                </div>

                <!-- HASIL BUKTI PENGEMBALIAN (Tampil jika status sudah Dikembalikan) -->
                <div id="boxHasilKembali" class="p-3 rounded border bg-light mb-3 d-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="font-weight-bold text-dark small">
                            <i class="fas fa-clipboard-check text-success mr-1"></i> Berita Acara &amp; Bukti Pengembalian
                        </span>
                        <span class="text-muted small" id="det_tgl_kembali_real"></span>
                    </div>
                    <div class="row">
                        <div class="col-md-7">
                            <div class="small mb-1">Kondisi Alat: <span id="det_kondisi_badge" class="font-weight-bold"></span></div>
                            <div class="small text-muted mb-2">Catatan Pemeriksaan: <span id="det_catatan_kembali" class="text-dark"></span></div>
                            <form method="POST" enctype="multipart/form-data" class="mt-2">
                                <input type="hidden" name="aksi_peminjaman" value="upload_bukti_susulan">
                                <input type="hidden" name="peminjaman_id" id="susulan_id_p">
                                <label class="small font-weight-bold text-dark mb-1">Unggah / Ganti Foto Bukti Pengembalian:</label>
                                <div class="d-flex" style="gap: 6px;">
                                    <input type="file" name="bukti_kembali" accept="image/*" class="form-control form-control-sm" required>
                                    <button type="submit" class="btn btn-sm btn-primary px-3">Unggah</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-5 text-center mt-2 mt-md-0">
                            <img id="det_img_bukti" src="" alt="Bukti Pengembalian" class="img-fluid rounded border d-none" style="max-height: 150px;">
                            <div id="det_no_bukti" class="text-muted small py-4 border rounded bg-white">Belum ada foto bukti</div>
                        </div>
                    </div>
                </div>

                <!-- FORM TINDAKAN ADMIN: SETUJUI / TOLAK (Saat status Menunggu) -->
                <div id="boxAksiVerifikasi" class="border-top pt-3 d-none">
                    <form method="POST">
                        <input type="hidden" name="peminjaman_id" id="verif_id_p">
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-dark">Catatan / Pesan untuk Organisasi (Opsional saat disetujui, wajib jika ditolak):</label>
                            <textarea name="catatan_admin" id="verif_catatan" rows="2" class="form-control input-calm" placeholder="Tuliskan catatan pengambilan alat atau alasan penolakan..."></textarea>
                        </div>
                        <div class="d-flex justify-content-end" style="gap: 8px;">
                            <button type="submit" name="aksi_peminjaman" value="tolak" class="btn btn-sm btn-outline-danger px-3 py-2 font-weight-bold btn-rounded-8" onclick="return confirm('Tolak pengajuan peminjaman ini?');">
                                <i class="fas fa-times mr-1"></i> Tolak Ajuan
                            </button>
                            <button type="submit" name="aksi_peminjaman" value="setujui" class="btn btn-sm btn-success px-4 py-2 font-weight-bold btn-rounded-8">
                                <i class="fas fa-check mr-1"></i> Setujui Peminjaman
                            </button>
                        </div>
                    </form>
                </div>

                <!-- FORM PROSES PENGEMBALIAN ALAT (Saat status Sedang Dipinjam) -->
                <div id="boxAksiKembali" class="border-top pt-3 d-none">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi_peminjaman" value="kembali">
                        <input type="hidden" name="peminjaman_id" id="kembali_id_p">
                        <div class="row">
                            <div class="col-md-6 form-group mb-2">
                                <label class="small font-weight-bold text-dark">Kondisi Alat Saat Dikembalikan <span class="text-danger">*</span></label>
                                <select name="kondisi_kembali" class="form-control input-calm" required>
                                    <option value="Baik">Baik &amp; Lengkap</option>
                                    <option value="Rusak">Rusak / Ada Kekurangan</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group mb-2">
                                <label class="small font-weight-bold text-dark">Foto Bukti Pengembalian (Opsional)</label>
                                <input type="file" name="bukti_kembali" accept="image/*" class="form-control form-control-sm input-calm">
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Catatan Pemeriksaan Alat</label>
                            <textarea name="catatan_kembali" rows="2" class="form-control input-calm" placeholder="Wajib diisi jika terdapat alat yang rusak atau kurang..."></textarea>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-sm btn-primary px-4 py-2 font-weight-bold btn-rounded-8">
                                <i class="fas fa-rotate-left mr-1"></i> Konfirmasi Pengembalian Alat
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Catatan Admin sebelumnya jika status Ditolak -->
                <div id="boxCatatanDitolak" class="alert alert-secondary small mb-0 d-none">
                    <strong>Catatan Admin:</strong> <span id="det_catatan_tolak"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function bukaDetailPinjam(data) {
    document.getElementById('det_kode').innerText   = '#' + data.id;
    document.getElementById('det_org').innerText    = data.org;
    document.getElementById('det_pj').innerText     = data.pj;
    document.getElementById('det_telp').innerText   = data.telp;
    document.getElementById('det_event').innerText  = data.event;
    document.getElementById('det_tempat').innerText = data.tempat;
    document.getElementById('det_jadwal').innerText = data.tgl_pinjam + ' s/d ' + data.tgl_kembali;

    document.getElementById('verif_id_p').value   = data.id;
    document.getElementById('kembali_id_p').value = data.id;
    document.getElementById('susulan_id_p').value = data.id;

    // Badge status
    document.getElementById('det_status_badge').innerHTML =
        `<span class="badge badge-primary px-3 py-1 text-uppercase">${data.label}</span>`;

    // Dokumen surat
    const boxSurat = document.getElementById('box_surat');
    if (data.surat) {
        boxSurat.classList.remove('d-none');
        document.getElementById('link_surat').href = '../uploads/' + data.surat;
    } else {
        boxSurat.classList.add('d-none');
    }

    // Tabel alat
    const tbody = document.getElementById('det_tabel_alat');
    tbody.innerHTML = '';
    if (data.items && data.items.length > 0) {
        data.items.forEach(it => {
            tbody.innerHTML += `
                <tr>
                    <td class="px-3 py-2 font-weight-semibold text-dark">${it.nama_alat}</td>
                    <td class="text-center py-2"><span class="badge badge-info px-2 py-1">${it.jumlah} unit</span></td>
                    <td class="text-center py-2 text-muted">${it.stok_master} unit</td>
                </tr>
            `;
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-3">Tidak ada rincian peralatan</td></tr>';
    }

    // Sembunyikan semua panel aksi terlebih dahulu
    document.getElementById('boxAksiVerifikasi').classList.add('d-none');
    document.getElementById('boxAksiKembali').classList.add('d-none');
    document.getElementById('boxHasilKembali').classList.add('d-none');
    document.getElementById('boxCatatanDitolak').classList.add('d-none');

    const st = (data.status || '').toLowerCase();
    if (['menunggu', 'pending', ''].includes(st)) {
        document.getElementById('boxAksiVerifikasi').classList.remove('d-none');
    } else if (['diterima', 'disetujui', 'dipinjam', 'aktif'].includes(st)) {
        document.getElementById('boxAksiKembali').classList.remove('d-none');
    } else if (['dikembalikan', 'selesai'].includes(st)) {
        document.getElementById('boxHasilKembali').classList.remove('d-none');
        document.getElementById('det_tgl_kembali_real').innerText = data.tgl_dikembalikan ? 'Dicatat: ' + data.tgl_dikembalikan : '';
        document.getElementById('det_kondisi_badge').innerText    = data.kondisi_kembali || 'Baik';
        document.getElementById('det_catatan_kembali').innerText  = data.catatan_kembali || '-';

        const imgEl = document.getElementById('det_img_bukti');
        const noEl  = document.getElementById('det_no_bukti');
        if (data.bukti_kembali) {
            imgEl.src = '../gambar/bukti_kembali/' + data.bukti_kembali;
            imgEl.classList.remove('d-none');
            noEl.classList.add('d-none');
        } else {
            imgEl.classList.add('d-none');
            noEl.classList.remove('d-none');
        }
    } else if (['ditolak', 'batal'].includes(st)) {
        document.getElementById('boxCatatanDitolak').classList.remove('d-none');
        document.getElementById('det_catatan_tolak').innerText = data.catatan || '-';
    }

    $('#modalDetailPinjam').modal('show');
}

// Buka modal detail otomatis jika dipanggil dari dashboard (?detail=ID)
document.addEventListener('DOMContentLoaded', () => {
    const autoId = <?= intval($detailAuto) ?>;
    if (autoId > 0) {
        const btnTarget = document.getElementById('btnDetail_' + autoId);
        if (btnTarget) btnTarget.click();
    }
});
</script>

<?php include '../includes_admin/footer.php'; ?>