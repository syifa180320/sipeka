<?php
include '../includes_pengguna/header.php';

$peminjamanId = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

if (empty($peminjamanId)) {
    echo "<script>alert('ID Pengajuan tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

// Daftar status yang dianggap "Sedang Dipinjam / Disetujui" sehingga tombol pengembalian muncul
$statusBisaKembali = ['diterima', 'disetujui', 'dipinjam', 'aktif', 'approved'];

// =========================================================================
// PROSES AKSI PENGEMBALIAN ALAT (DARI MODAL KONFIRMASI + FOTO BUKTI)
// =========================================================================
$notifPengembalian = '';
$notifError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_kembalikan_alat'])) {
    $kondisiKembali = mysqli_real_escape_string($conn, trim($_POST['kondisi_kembali'] ?? 'Baik'));
    $catatanKembali = mysqli_real_escape_string($conn, trim($_POST['catatan_pengembalian'] ?? ''));

    if ($kondisiKembali === 'Rusak' && $catatanKembali === '') {
        $notifError = "Harap tuliskan keterangan kerusakan atau kekurangan alat pada kolom catatan.";
    } else {
        // Pastikan kolom bukti pengembalian tersedia di tabel peminjaman
        $kolomPeminjaman = [];
        $qColP = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman");
        if ($qColP) {
            while ($c = mysqli_fetch_assoc($qColP)) {
                $kolomPeminjaman[] = $c['Field'];
            }
        }
        if (!in_array('kondisi_kembali', $kolomPeminjaman)) {
            @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN kondisi_kembali VARCHAR(50) NULL");
            $kolomPeminjaman[] = 'kondisi_kembali';
        }
        if (!in_array('catatan_kembali', $kolomPeminjaman)) {
            @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN catatan_kembali TEXT NULL");
            $kolomPeminjaman[] = 'catatan_kembali';
        }
        if (!in_array('bukti_kembali', $kolomPeminjaman)) {
            @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN bukti_kembali VARCHAR(255) NULL");
            $kolomPeminjaman[] = 'bukti_kembali';
        }
        if (!in_array('tgl_dikembalikan', $kolomPeminjaman)) {
            @mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN tgl_dikembalikan DATETIME NULL");
            $kolomPeminjaman[] = 'tgl_dikembalikan';
        }

        // Proses upload foto bukti pengembalian
        $namaFileBukti = '';
        if (isset($_FILES['bukti_kembali']) && $_FILES['bukti_kembali']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['bukti_kembali']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $folder = __DIR__ . '/../gambar/bukti_kembali/';
                if (!is_dir($folder)) {
                    @mkdir($folder, 0777, true);
                }
                $namaFileBukti = 'bukti_' . intval($peminjamanId) . '_' . time() . '.' . $ext;
                if (!move_uploaded_file($_FILES['bukti_kembali']['tmp_name'], $folder . $namaFileBukti)) {
                    $notifError = "Gagal mengunggah foto bukti pengembalian ke server.";
                }
            } else {
                $notifError = "Format foto bukti harus JPG, JPEG, PNG, atau WEBP.";
            }
        } else {
            $notifError = "Harap unggah foto bukti peralatan yang dikembalikan terlebih dahulu.";
        }

        if ($notifError === '') {
            $setUpdate = [
                "status = 'dikembalikan'",
                "kondisi_kembali = '$kondisiKembali'",
                "catatan_kembali = '$catatanKembali'",
                "bukti_kembali = '$namaFileBukti'",
                "tgl_dikembalikan = NOW()"
            ];

            if ($catatanKembali !== '' && in_array('catatan_pengembalian', $kolomPeminjaman)) {
                $setUpdate[] = "catatan_pengembalian = '$catatanKembali'";
            }

            $statusInSql = "'" . implode("','", $statusBisaKembali) . "'";
            $sqlKembalikan = "UPDATE peminjaman 
                              SET " . implode(', ', $setUpdate) . " 
                              WHERE peminjaman_id = '$peminjamanId' 
                              AND user_id = '$id' 
                              AND LOWER(TRIM(status)) IN ($statusInSql)";

            if (mysqli_query($conn, $sqlKembalikan)) {
                $notifPengembalian = "Pengembalian peralatan berhasil dikonfirmasi beserta bukti foto (Kondisi: {$kondisiKembali}). Status berubah menjadi Dikembalikan.";
            } else {
                $notifError = "Gagal memproses pengembalian alat: " . mysqli_error($conn);
            }
        }
    }
}

// =========================================================================
// DETEKSI KOLOM TABEL USER AGAR TIDAK ERROR UNKNOWN COLUMN
// =========================================================================
$kolomUser = [];
$qColU = mysqli_query($conn, "SHOW COLUMNS FROM user");
if ($qColU) {
    while ($c = mysqli_fetch_assoc($qColU)) {
        $kolomUser[] = $c['Field'];
    }
}
$pkUser    = in_array('id', $kolomUser) ? 'id' : 'user_id';
$colNamaU  = in_array('nama', $kolomUser) ? 'nama' : (in_array('nama_organisasi', $kolomUser) ? 'nama_organisasi' : 'username');
$colEmailU = in_array('gmail', $kolomUser) ? 'gmail' : (in_array('email', $kolomUser) ? 'email' : (in_array('username', $kolomUser) ? 'username' : null));
$selectEmail = $colEmailU ? "u.`$colEmailU` AS gmail_org" : "'-' AS gmail_org";

// Pastikan hanya bisa mengakses pengajuan milik organisasi yang sedang login
$qPinjam = mysqli_query($conn, "
    SELECT p.*, u.`$colNamaU` AS nama_org, $selectEmail
    FROM peminjaman p
    JOIN user u ON p.user_id = u.`$pkUser`
    WHERE p.peminjaman_id = '$peminjamanId' AND p.user_id = '$id'
    LIMIT 1
");

if (!$qPinjam || mysqli_num_rows($qPinjam) == 0) {
    echo "<script>alert('Data pengajuan tidak ditemukan atau bukan milik organisasi Anda!'); window.location='index.php';</script>";
    exit;
}

$p = mysqli_fetch_assoc($qPinjam);
$status = strtolower(trim($p['status']));

// Flag status utama
$isDisetujui    = in_array($status, $statusBisaKembali);
$isDikembalikan = in_array($status, ['dikembalikan', 'selesai', 'kembali']);
$isDitolak      = in_array($status, ['ditolak', 'tolak', 'batal', 'dibatalkan']);

// Ambil rincian peralatan yang dipinjam
$qDetail = mysqli_query($conn, "
    SELECT dp.jumlah, pr.nama_alat, pr.kategori, pr.kondisi
    FROM detail_peminjaman dp
    JOIN peralatan pr ON dp.peralatan_id = pr.peralatan_id
    WHERE dp.peminjaman_id = '$peminjamanId'
");

$daftarAlat = [];
if ($qDetail) {
    while ($row = mysqli_fetch_assoc($qDetail)) {
        $daftarAlat[] = $row;
    }
}

// =========================================================================
// AMBIL IDENTITAS ADMIN SARPRAS DARI PENGATURAN SISTEM UNTUK BERITA ACARA
// =========================================================================
$baNamaAdmin    = 'Admin Sarana & Prasarana';
$baNipAdmin     = '';
$baJabatanAdmin = 'Bagian Sarana & Prasarana Universitas BTH';

$cekTblSet = mysqli_query($conn, "SHOW TABLES LIKE 'pengaturan_sistem'");
if ($cekTblSet && mysqli_num_rows($cekTblSet) > 0) {
    $qSetBa = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
    if ($qSetBa && $rowSetBa = mysqli_fetch_assoc($qSetBa)) {
        if (!empty(trim($rowSetBa['nama_admin'] ?? ''))) {
            $baNamaAdmin = trim($rowSetBa['nama_admin']);
        }
        if (!empty(trim($rowSetBa['nip_admin'] ?? ''))) {
            $baNipAdmin = trim($rowSetBa['nip_admin']);
        }
        if (!empty(trim($rowSetBa['jabatan_admin'] ?? ''))) {
            $baJabatanAdmin = trim($rowSetBa['jabatan_admin']);
        }
    }
}

// Helper format tanggal Bahasa Indonesia untuk Berita Acara resmi
function formatTanggalIndoBA($tanggalStr) {
    if (empty($tanggalStr)) return '-';
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($tanggalStr);
    return date('d', $ts) . ' ' . $bulanIndo[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

// Hitung total unit alat yang dipinjam
$totalUnitPinjam = 0;
foreach ($daftarAlat as $al) {
    $totalUnitPinjam += (int)$al['jumlah'];
}

// Konfigurasi tahap progres
$step2Done = ($isDisetujui || $isDitolak || $isDikembalikan);
$step3Done = ($isDisetujui || $isDikembalikan);
$step4Done = $isDikembalikan;
?>

<style id="dynamicPageSizeStyle">
    @page {
        size: A4 portrait;
        margin: 0;
    }
</style>

<style>
    /* Stepper Progres Pengajuan */
    .progress-stepper {
        display: flex;
        justify-content: space-between;
        position: relative;
        margin: 1.25rem 0 0.5rem;
    }
    .progress-stepper::before {
        content: "";
        position: absolute;
        top: 19px;
        left: 10%;
        right: 10%;
        height: 3px;
        background-color: #e2e8f0;
        z-index: 1;
    }
    .step-item {
        position: relative;
        z-index: 2;
        text-align: center;
        flex: 1;
        padding: 0 6px;
    }
    .step-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #f1f5f9;
        border: 2px solid #cbd5e1;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }
    .step-item.done .step-circle {
        background-color: #2b6cb0;
        border-color: #2b6cb0;
        color: #ffffff;
    }
    .step-item.active .step-circle {
        background-color: #fef3c7;
        border-color: #f59e0b;
        color: #b45309;
        box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.18);
    }
    .step-item.rejected .step-circle {
        background-color: #e11d48;
        border-color: #e11d48;
        color: #ffffff;
    }
    .step-title {
        font-size: 0.78rem;
        font-weight: 700;
        color: #1e293b;
    }
    .step-desc {
        font-size: 0.7rem;
        color: #64748b;
    }

    /* Tombol & Kartu Pengembalian Alat */
    .btn-kembalikan-alat {
        background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
        border: none;
        color: #ffffff !important;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 700;
        transition: all 0.18s ease;
    }
    .btn-kembalikan-alat:hover {
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(13, 148, 136, 0.28);
    }
    .return-banner-box {
        background: linear-gradient(135deg, #f0fdfa 0%, #ecfdf5 100%);
        border: 1px solid #99f6e4;
        border-radius: 12px;
        padding: 1rem 1.2rem;
    }

    /* Styling Dokumen Berita Acara (Berlaku untuk Pratinjau Modal & Print) */
    .berita-acara-sheet {
        width: 100%;
        background: #ffffff;
        color: #000000;
        font-family: "Times New Roman", Times, serif;
        box-sizing: border-box;
    }
    .kop-surat-ba {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        border-bottom: 3px double #000000;
        padding: 0 18px 10px 18px;
        margin-bottom: 16px;
    }
    .kop-surat-ba-logo {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .kop-surat-ba-logo img {
        height: 60px;
        width: auto;
    }
    .kop-surat-ba-text {
        text-align: center;
    }
    .ba-table-full {
        width: 100%;
        border-collapse: collapse;
    }
    .ba-table-full th,
    .ba-table-full td {
        border: 1px solid #000000 !important;
        padding: 6px 8px !important;
        color: #000000;
    }
    .ba-ttd-section {
        width: 100%;
        margin-top: 38px;
        padding-top: 4px;
    }
    .ba-ttd-space {
        height: 76px;
    }
    .ba-preview-scroll {
        max-height: 62vh;
        overflow-y: auto;
        background: #e2e8f0;
        padding: 16px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
    }
    .ba-preview-paper {
        background: #ffffff;
        padding: 14mm 16mm;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.14);
        margin: 0 auto;
        max-width: 760px;
    }

    /* Berita Acara Print Wrapper */
    #printWrapperBeritaAcara {
        display: none;
    }

    @media print {
        html, body {
            width: 100%;
            height: 100%;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }
        body * {
            visibility: hidden;
        }
        #printWrapperBeritaAcara {
            display: block !important;
            visibility: visible !important;
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 14mm 16mm;
            background: #ffffff;
            z-index: 99999;
            box-sizing: border-box;
        }
        #printWrapperBeritaAcara * {
            visibility: visible !important;
        }
        #printWrapperBeritaAcara .berita-acara-sheet {
            display: block;
        }
        #printWrapperBeritaAcara .ba-ttd-section {
            margin-top: 42px;
        }
        .no-print,
        .modal,
        .modal-backdrop {
            display: none !important;
        }
    }
</style>

<div class="container-fluid px-4 no-print" id="container-wrapper">

    <?php if (!empty($notifPengembalian)): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" style="border-radius: 12px; font-size: 0.84rem;" role="alert">
            <i class="fas fa-check-circle mr-1"></i> <?= htmlspecialchars($notifPengembalian); ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($notifError)): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" style="border-radius: 12px; font-size: 0.84rem;" role="alert">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?= htmlspecialchars($notifError); ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>

    <!-- Header Navigasi Kembali & Tombol Aksi -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
        <div>
            <a href="index.php" class="btn btn-sm btn-white border shadow-sm px-3 py-2 mb-2" style="border-radius: 10px; font-weight: 600; color: #1e3a5f; background: #ffffff;">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
            </a>
            <h1 class="h5 mb-0 font-weight-bold" style="color: #1e3a5f;">
                Detail &amp; Progres Pengajuan Peminjaman
            </h1>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap: 8px;">
            <?php if ($isDisetujui): ?>
                <button type="button" data-toggle="modal" data-target="#modalPengembalianAlat" class="btn btn-kembalikan-alat px-3 py-2 shadow-sm">
                    <i class="fas fa-undo-alt mr-1"></i> Kembalikan Alat
                </button>
            <?php endif; ?>

            <?php if ($isDisetujui || $isDikembalikan): ?>
                <button type="button" data-toggle="modal" data-target="#modalCetakBeritaAcara" class="btn btn-primary px-3 py-2 font-weight-bold shadow-sm" style="background-color: #2b6cb0; border-color: #2b6cb0; border-radius: 10px; font-size: 0.82rem;">
                    <i class="fas fa-file-pdf mr-1"></i> Pratinjau &amp; Cetak Berita Acara
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- KARTU 1: PELACAKAN TAHAP PROGRES -->
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.9rem;">
                <i class="fas fa-route mr-1" style="color: #2b6cb0;"></i> Status Progres Pengajuan
            </h6>
            <?php
            $badgeClass = 'status-menunggu';
            if ($isDisetujui) $badgeClass = 'status-diterima';
            elseif ($isDitolak) $badgeClass = 'status-ditolak';
            elseif ($isDikembalikan) $badgeClass = 'status-dikembalikan';
            ?>
            <span class="badge-pill-soft <?= $badgeClass; ?> text-uppercase">
                Status Saat Ini: <?= htmlspecialchars($p['status']); ?>
            </span>
        </div>
        <div class="card-body">
            <?php if ($isDisetujui): ?>
                <div class="return-banner-box mb-3 d-flex flex-wrap align-items-center justify-content-between">
                    <div class="mb-2 mb-md-0 pr-md-3" style="font-size: 0.82rem; color: #0f766e;">
                        <i class="fas fa-circle-check mr-1"></i> <b>Pengajuan Disetujui:</b> Silakan unduh/cetak <b>Berita Acara Peminjaman</b> untuk pengambilan alat. Jika kegiatan sudah selesai, klik tombol <b>Kembalikan Alat</b> sambil melampirkan foto bukti kondisi alat.
                    </div>
                    <button type="button" data-toggle="modal" data-target="#modalPengembalianAlat" class="btn btn-sm btn-kembalikan-alat px-3 py-2 flex-shrink-0">
                        <i class="fas fa-check-double mr-1"></i> Konfirmasi Pengembalian
                    </button>
                </div>
            <?php elseif ($isDitolak): ?>
                <div class="alert alert-danger border-0 mb-3" style="background-color: #fff1f2; color: #9f1239; border-radius: 10px; font-size: 0.82rem;">
                    <i class="fas fa-circle-xmark mr-1"></i> <b>Pengajuan Ditolak:</b> Mohon maaf, pengajuan Anda tidak dapat disetujui.
                    <?php if (!empty($p['catatan_admin'] ?? $p['alasan_penolakan'] ?? '')): ?>
                        <div class="mt-1"><b>Catatan Sarpras:</b> <?= htmlspecialchars($p['catatan_admin'] ?? $p['alasan_penolakan']); ?></div>
                    <?php endif; ?>
                </div>
            <?php elseif ($isDikembalikan): ?>
                <?php
                    $kondisiHasil   = $p['kondisi_kembali'] ?? 'Baik';
                    $isKondisiBaik  = (strtolower($kondisiHasil) === 'baik');
                    $catatanHasil   = $p['catatan_kembali'] ?? ($p['catatan_pengembalian'] ?? '');
                    $fotoBuktiHasil = $p['bukti_kembali'] ?? '';
                ?>
                <div class="alert <?= $isKondisiBaik ? 'alert-success' : 'alert-warning'; ?> border-0 mb-3" style="background-color: <?= $isKondisiBaik ? '#ecfdf5' : '#fffbeb'; ?>; color: <?= $isKondisiBaik ? '#065f46' : '#92400e'; ?>; border-radius: 12px; font-size: 0.82rem;">
                    <div class="d-flex flex-wrap align-items-start justify-content-between" style="gap: 12px;">
                        <div>
                            <div class="font-weight-bold mb-1">
                                <i class="fas fa-box-archive mr-1"></i> Selesai &amp; Dikembalikan
                                <span class="badge <?= $isKondisiBaik ? 'badge-success' : 'badge-danger'; ?> ml-2 px-2 py-1">
                                    Kondisi: <?= $isKondisiBaik ? 'Baik & Lengkap' : 'Rusak / Kurang'; ?>
                                </span>
                            </div>
                            <div>Seluruh peralatan telah dikembalikan ke Sarpras Kampus dan stok telah dilepas kembali.</div>
                            <?php if (!empty($p['tgl_dikembalikan'])): ?>
                                <div class="mt-1"><b>Waktu Pengembalian:</b> <?= date('d M Y, H:i', strtotime($p['tgl_dikembalikan'])); ?> WIB</div>
                            <?php endif; ?>
                            <?php if ($catatanHasil !== ''): ?>
                                <div class="mt-1"><b>Catatan Kondisi Pengembalian:</b> <?= htmlspecialchars($catatanHasil); ?></div>
                            <?php endif; ?>
                        </div>

                        <?php if ($fotoBuktiHasil !== ''): ?>
                            <div class="text-center">
                                <a href="../gambar/bukti_kembali/<?= htmlspecialchars($fotoBuktiHasil); ?>" target="_blank" title="Klik untuk memperbesar foto bukti">
                                    <img src="../gambar/bukti_kembali/<?= htmlspecialchars($fotoBuktiHasil); ?>"
                                         alt="Bukti Pengembalian Alat"
                                         style="height: 86px; width: 120px; object-fit: cover; border-radius: 10px; border: 1px solid #cbd5e1;">
                                </a>
                                <div class="small text-muted mt-1" style="font-size: 0.7rem;">Foto Bukti Pengembalian</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning border-0 mb-3" style="background-color: #fffbeb; color: #92400e; border-radius: 10px; font-size: 0.82rem;">
                    <i class="far fa-clock mr-1"></i> <b>Menunggu Persetujuan Sarpras:</b> Pengajuan Anda telah masuk ke sistem dan sedang ditinjau oleh admin Sarpras Kampus. Tombol <b>Kembalikan Alat</b> &amp; Cetak PDF Berita Acara akan aktif setelah disetujui admin.
                </div>
            <?php endif; ?>

            <!-- Visual Stepper -->
            <div class="progress-stepper">
                <div class="step-item done">
                    <div class="step-circle"><i class="fas fa-paper-plane"></i></div>
                    <div class="step-title">1. Pengajuan Terkirim</div>
                    <div class="step-desc"><?= date('d M Y, H:i', strtotime($p['created_at'])); ?></div>
                </div>

                <div class="step-item <?= $step2Done ? 'done' : 'active'; ?>">
                    <div class="step-circle"><i class="fas fa-magnifying-glass"></i></div>
                    <div class="step-title">2. Verifikasi Sarpras</div>
                    <div class="step-desc"><?= $step2Done ? 'Selesai ditinjau' : 'Sedang diperiksa'; ?></div>
                </div>

                <div class="step-item <?= $isDitolak ? 'rejected' : ($step3Done ? 'done' : ''); ?>">
                    <div class="step-circle">
                        <i class="fas <?= $isDitolak ? 'fa-xmark' : 'fa-file-signature'; ?>"></i>
                    </div>
                    <div class="step-title">3. <?= $isDitolak ? 'Pengajuan Ditolak' : 'Persetujuan & Berita Acara'; ?></div>
                    <div class="step-desc">
                        <?php
                        if ($isDitolak) echo 'Tidak disetujui';
                        elseif ($step3Done) echo 'Disetujui & siap diambil';
                        else echo 'Menunggu keputusan';
                        ?>
                    </div>
                </div>

                <div class="step-item <?= $step4Done ? 'done' : ($isDisetujui ? 'active' : ''); ?>">
                    <div class="step-circle"><i class="fas fa-boxes-packing"></i></div>
                    <div class="step-title">4. Pengembalian Alat</div>
                    <div class="step-desc"><?= $step4Done ? 'Sudah dikembalikan' : 'Jadwal: ' . date('d M Y', strtotime($p['tgl_kembali'])); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- KARTU 2: RINCIAN KEGIATAN & DAFTAR PERALATAN -->
    <div class="row mb-4">
        <div class="col-lg-5 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.9rem;">
                        Informasi Kegiatan &amp; Peminjam
                    </h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0" style="font-size: 0.82rem;">
                        <tr>
                            <td class="text-muted" style="width: 40%;">Organisasi</td>
                            <td class="font-weight-bold text-dark">: <?= htmlspecialchars($p['nama_org']); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Penanggung Jawab</td>
                            <td class="font-weight-semibold">: <?= htmlspecialchars($p['pj']); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">No. WhatsApp PJ</td>
                            <td>: <?= htmlspecialchars($p['no_hp_pj'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Nama Event</td>
                            <td class="font-weight-bold text-primary">: <?= htmlspecialchars($p['nama_event'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tempat Event</td>
                            <td>: <?= htmlspecialchars($p['tempat_event'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal Pinjam</td>
                            <td class="font-weight-semibold">: <?= formatTanggalIndoBA($p['tgl_pinjam']); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal Kembali</td>
                            <td class="font-weight-semibold">: <?= formatTanggalIndoBA($p['tgl_kembali']); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Keperluan</td>
                            <td>: <?= htmlspecialchars($p['keperluan'] ?? '-'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.9rem;">
                        Rincian Peralatan yang Diajukan
                    </h6>
                    <?php if ($isDisetujui): ?>
                        <button type="button" data-toggle="modal" data-target="#modalPengembalianAlat" class="btn btn-sm btn-kembalikan-alat px-3 py-1">
                            <i class="fas fa-undo-alt mr-1"></i> Kembalikan Alat
                        </button>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th>Nama Peralatan</th>
                                <th>Kategori</th>
                                <th class="text-center">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($daftarAlat) > 0): ?>
                                <?php foreach ($daftarAlat as $idx => $alat): ?>
                                    <tr>
                                        <td class="text-center text-muted"><?= $idx + 1; ?></td>
                                        <td class="font-weight-bold text-dark"><?= htmlspecialchars($alat['nama_alat']); ?></td>
                                        <td class="text-muted"><?= htmlspecialchars($alat['kategori'] ?? 'Sarpras Kampus'); ?></td>
                                        <td class="text-center font-weight-bold" style="color: #2b6cb0;"><?= (int)$alat['jumlah']; ?> Unit</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Tidak ada rincian peralatan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     TEMPLATE DOKUMEN BERITA ACARA (DIPAKAI UNTUK PRATINJAU MODAL & CETAK PDF)
     ========================================================================= -->
<?php if ($isDisetujui || $isDikembalikan): ?>
<?php
ob_start();
?>
<div class="berita-acara-sheet">
    <div>
        <!-- Kop Surat Resmi (Logo Terpusat Proporsional dengan Teks) -->
        <div class="kop-surat-ba">
            <div class="kop-surat-ba-logo">
                <img src="../gambar/logoBTH.png" alt="Logo Universitas BTH">
            </div>
            <div class="kop-surat-ba-text">
                <div style="font-size: 10.5pt; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;">
                    Yayasan Bakti Tunas Husada
                </div>
                <div style="font-size: 14.5pt; font-weight: 800; letter-spacing: 0.02em; text-transform: uppercase; line-height: 1.15;">
                    Universitas Bakti Tunas Husada
                </div>
                <div style="font-size: 9pt; color: #1e293b; margin-top: 2px;">
                    Bagian Sarana dan Prasarana Kampus (SIPEKA BTH) &bull; Jl. Cilolohan No. 36 Kota Tasikmalaya
                </div>
            </div>
        </div>

        <!-- Judul & Nomor Surat -->
        <div class="text-center mb-3">
            <div style="font-size: 12pt; font-weight: 700; text-decoration: underline; letter-spacing: 0.03em;">
                <?= $isDikembalikan ? 'BERITA ACARA PEMINJAMAN &amp; PENGEMBALIAN PERALATAN' : 'BERITA ACARA PEMINJAMAN PERALATAN KAMPUS'; ?>
            </div>
            <div style="font-size: 9.5pt; margin-top: 2px;">
                Nomor: BA-SIPEKA/<?= date('Y/m', strtotime($p['created_at'])); ?>/<?= str_pad($p['peminjaman_id'], 4, '0', STR_PAD_LEFT); ?>
            </div>
        </div>

        <p style="font-size: 10pt; line-height: 1.55; text-align: justify; margin-bottom: 10px;">
            Pada hari ini, telah disetujui permohonan peminjaman sarana dan prasarana kegiatan kemahasiswaan Universitas Bakti Tunas Husada dengan rincian peminjam sebagai berikut:
        </p>

        <!-- Identitas Peminjam & Kegiatan -->
        <table style="width: 100%; font-size: 10pt; margin-bottom: 12px; border-collapse: collapse;">
            <tr>
                <td style="width: 31%; padding: 2px 0;">Nama Organisasi</td>
                <td style="width: 2%; padding: 2px 0;">:</td>
                <td style="font-weight: 700; padding: 2px 0;"><?= htmlspecialchars($p['nama_org']); ?></td>
            </tr>
            <tr>
                <td style="padding: 2px 0;">Penanggung Jawab (PJ)</td>
                <td style="padding: 2px 0;">:</td>
                <td style="padding: 2px 0;"><?= htmlspecialchars($p['pj']); ?> (Telp/WA: <?= htmlspecialchars($p['no_hp_pj'] ?? '-'); ?>)</td>
            </tr>
            <tr>
                <td style="padding: 2px 0;">Nama &amp; Lokasi Kegiatan</td>
                <td style="padding: 2px 0;">:</td>
                <td style="padding: 2px 0;"><?= htmlspecialchars($p['nama_event'] ?? '-'); ?> &mdash; <?= htmlspecialchars($p['tempat_event'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td style="padding: 2px 0;">Jadwal Peminjaman</td>
                <td style="padding: 2px 0;">:</td>
                <td style="font-weight: 700; padding: 2px 0;">
                    <?= formatTanggalIndoBA($p['tgl_pinjam']); ?> s/d <?= formatTanggalIndoBA($p['tgl_kembali']); ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 2px 0;">Status Dokumen</td>
                <td style="padding: 2px 0;">:</td>
                <td style="font-weight: 700; padding: 2px 0;">
                    <?= $isDikembalikan ? 'SELESAI / SUDAH DIKEMBALIKAN' : 'DISETUJUI (SIAP SERAH TERIMA)'; ?>
                </td>
            </tr>
        </table>

        <!-- Tabel Daftar Peralatan -->
        <div style="font-size: 10pt; font-weight: 700; margin-bottom: 5px;">Daftar Peralatan yang Dipinjamkan:</div>
        <table class="ba-table-full" style="font-size: 9.5pt; margin-bottom: 12px;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th style="text-align: center; width: 38px;">No</th>
                    <th>Nama Peralatan</th>
                    <th style="text-align: center; width: 95px;">Jumlah</th>
                    <th style="text-align: center; width: 135px;">Kondisi Keluar</th>
                    <th style="text-align: center; width: 135px;">Kondisi Kembali</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarAlat as $idx => $alat): ?>
                    <tr>
                        <td style="text-align: center;"><?= $idx + 1; ?></td>
                        <td><?= htmlspecialchars($alat['nama_alat']); ?></td>
                        <td style="text-align: center;"><?= (int)$alat['jumlah']; ?> Unit</td>
                        <td style="text-align: center;">Baik / Layak Pakai</td>
                        <td style="text-align: center;">
                            <?= $isDikembalikan ? htmlspecialchars($p['kondisi_kembali'] ?? 'Baik') : '................'; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background-color: #f8fafc;">
                    <th colspan="2" style="text-align: right;">Total Keseluruhan Unit</th>
                    <th style="text-align: center;"><?= $totalUnitPinjam; ?> Unit</th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        </table>

        <?php if ($isDikembalikan): ?>
            <div style="border: 1px solid #000000; padding: 6px 10px; font-size: 9.2pt; margin-bottom: 12px; background: #f8fafc;">
                <b>Keterangan Pengembalian:</b> Peralatan telah dikembalikan pada tanggal
                <b><?= !empty($p['tgl_dikembalikan']) ? formatTanggalIndoBA($p['tgl_dikembalikan']) . ' (' . date('H:i', strtotime($p['tgl_dikembalikan'])) . ' WIB)' : formatTanggalIndoBA($p['tgl_kembali']); ?></b>
                dengan kondisi <b><?= htmlspecialchars($p['kondisi_kembali'] ?? 'Baik'); ?></b>.
                <?php if (!empty($p['catatan_kembali'])): ?>
                    Catatan: <i><?= htmlspecialchars($p['catatan_kembali']); ?></i>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <p style="font-size: 9.8pt; line-height: 1.55; text-align: justify; margin-bottom: 0;">
            Pihak peminjam bertanggung jawab penuh menjaga keutuhan, keamanan, dan kebersihan peralatan selama masa peminjaman serta wajib mengembalikan tepat waktu sesuai jadwal yang telah ditetapkan. Apabila terjadi kerusakan atau kehilangan akibat kelalaian selama masa peminjaman, pihak peminjam bersedia bertanggung jawab sesuai ketentuan Bagian Sarana dan Prasarana Universitas Bakti Tunas Husada.
        </p>
    </div>

    <!-- Kolom Tanda Tangan Resmi (Posisi Proporsional & Siap Tanda Tangan Basah) -->
    <div class="ba-ttd-section">
        <table style="width: 100%; text-align: center; font-size: 10pt; border-collapse: collapse;">
            <tr>
                <td style="width: 50%; vertical-align: top; padding: 0 12px;">
                    <div style="margin-bottom: 2px;">&nbsp;</div>
                    <div>Pihak Peminjam,</div>
                    <div style="font-weight: 700;"><?= htmlspecialchars($p['nama_org']); ?></div>
                    <div class="ba-ttd-space"></div>
                    <div style="font-weight: 700; text-decoration: underline;"><?= htmlspecialchars($p['pj']); ?></div>
                    <div style="font-size: 9pt; color: #334155;">Penanggung Jawab Kegiatan</div>
                </td>
                <td style="width: 50%; vertical-align: top; padding: 0 12px;">
                    <div style="margin-bottom: 2px;">Tasikmalaya, <?= formatTanggalIndoBA($p['tgl_pinjam']); ?></div>
                    <div>Menyetujui,</div>
                    <div style="font-weight: 700;"><?= htmlspecialchars($baJabatanAdmin); ?></div>
                    <div class="ba-ttd-space"></div>
                    <div style="font-weight: 700; text-decoration: underline;"><?= htmlspecialchars($baNamaAdmin); ?></div>
                    <div style="font-size: 9pt; color: #334155;">
                        <?= $baNipAdmin !== '' ? 'NIP/NIDN: ' . htmlspecialchars($baNipAdmin) : 'Universitas Bakti Tunas Husada'; ?>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>
<?php
$htmlBeritaAcara = ob_get_clean();
?>

<!-- Area Cetak Aktual -->
<div id="printWrapperBeritaAcara">
    <?= $htmlBeritaAcara; ?>
</div>

<!-- MODAL PRATINJAU & PILIH UKURAN KERTAS CETAK / PDF (A4 / F4) -->
<div class="modal fade no-print" id="modalCetakBeritaAcara" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e3a5f 0%, #2b6cb0 100%);">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-file-pdf mr-2"></i>Pratinjau &amp; Cetak Berita Acara Peminjaman</h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 10px;">
                    <div class="small text-muted" style="max-width: 460px;">
                        Periksa detail Berita Acara di bawah ini. Pada jendela cetak browser berikutnya, pilih <b>"Save as PDF / Simpan sebagai PDF"</b> untuk mengunduh file PDF atau cetak langsung ke kertas.
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <label for="pilihUkuranKertas" class="small font-weight-bold text-dark mb-0">Ukuran Kertas:</label>
                        <select id="pilihUkuranKertas" class="form-control form-control-sm" style="border-radius: 8px; font-size: 0.82rem; width: auto;">
                            <option value="A4">A4 (210 &times; 297 mm)</option>
                            <option value="F4">F4 / Folio (215 &times; 330 mm)</option>
                        </select>
                    </div>
                </div>

                <!-- Pratinjau Langsung Berita Acara -->
                <div class="ba-preview-scroll">
                    <div class="ba-preview-paper">
                        <?= $htmlBeritaAcara; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-dismiss="modal" style="border-radius: 8px;">Tutup</button>
                <button type="button" onclick="prosesCetakBeritaAcara()" class="btn btn-sm btn-primary px-4 font-weight-bold" style="background-color: #2b6cb0; border-color: #2b6cb0; border-radius: 8px;">
                    <i class="fas fa-print mr-1"></i> Cetak / Simpan PDF Sekarang
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MODAL KONFIRMASI PENGEMBALIAN ALAT + UNGGAH FOTO BUKTI & KONDISI -->
<?php if ($isDisetujui): ?>
<div class="modal fade no-print" id="modalPengembalianAlat" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);">
                    <h6 class="modal-title font-weight-bold"><i class="fas fa-undo-alt mr-2"></i>Konfirmasi Pengembalian Peralatan</h6>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi_kembalikan_alat" value="1">
                    <div class="p-3 mb-3 rounded" style="background: #f0fdfa; border: 1px solid #99f6e4; font-size: 0.82rem; color: #0f766e;">
                        <i class="fas fa-info-circle mr-1"></i> Pastikan seluruh peralatan (<b><?= count($daftarAlat); ?> jenis alat</b>) telah dikembalikan ke bagian Sarpras Kampus beserta bukti foto kondisi alat.
                    </div>

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-dark">Kondisi Peralatan Saat Dikembalikan <span class="text-danger">*</span></label>
                        <select name="kondisi_kembali" id="user_kondisi_kembali" class="form-control" style="border-radius: 10px; font-size: 0.84rem;" required>
                            <option value="Baik">Baik &amp; Lengkap (Tidak ada kerusakan)</option>
                            <option value="Rusak">Rusak / Ada Komponen Kurang</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-dark">Unggah Foto Bukti Alat yang Dikembalikan <span class="text-danger">*</span></label>
                        <input type="file" name="bukti_kembali" class="form-control-file small" accept=".jpg,.jpeg,.png,.webp" required>
                        <small class="text-muted d-block mt-1">Format: JPG, JPEG, PNG, atau WEBP.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold text-dark">Catatan Kondisi Alat (Wajib diisi jika kondisi Rusak)</label>
                        <textarea name="catatan_pengembalian" class="form-control" rows="3" placeholder="Contoh: Semua peralatan lengkap, bersih, dan berfungsi dengan baik / Kabel mic putus..." style="border-radius: 10px; font-size: 0.84rem;"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-dismiss="modal" style="border-radius: 8px;">Batal</button>
                    <button type="submit" class="btn btn-sm btn-kembalikan-alat px-3 py-2">
                        <i class="fas fa-check mr-1"></i> Kirim Bukti &amp; Konfirmasi Dikembalikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function prosesCetakBeritaAcara() {
    const ukuran = document.getElementById('pilihUkuranKertas').value;
    const styleTag = document.getElementById('dynamicPageSizeStyle');

    if (ukuran === 'F4') {
        styleTag.innerHTML = '@page { size: 215mm 330mm; margin: 0; }';
    } else {
        styleTag.innerHTML = '@page { size: A4 portrait; margin: 0; }';
    }

    $('#modalCetakBeritaAcara').modal('hide');
    setTimeout(function() {
        window.print();
    }, 350);
}
</script>

<?php include '../includes_pengguna/footer.php'; ?>