<?php
include '../includes_admin/header.php';

// 1. Deteksi struktur kolom tabel user, peminjaman, peralatan secara dinamis
$kolomUser = [];
$qCu = mysqli_query($conn, "SHOW COLUMNS FROM user");
if ($qCu) while ($r = mysqli_fetch_assoc($qCu)) $kolomUser[] = $r['Field'];
$pkUser   = in_array('id', $kolomUser) ? 'id' : 'user_id';
$colNamaU = in_array('nama', $kolomUser) ? 'nama' : (in_array('nama_organisasi', $kolomUser) ? 'nama_organisasi' : 'username');

$kolomPinjam = [];
$qCp = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman");
if ($qCp) while ($r = mysqli_fetch_assoc($qCp)) $kolomPinjam[] = $r['Field'];
$pkPinjam = in_array('peminjaman_id', $kolomPinjam) ? 'peminjaman_id' : 'id';
$fkUserP  = in_array('user_id', $kolomPinjam) ? 'user_id' : 'id_user';

$kolomAlat = [];
$qCa = mysqli_query($conn, "SHOW COLUMNS FROM peralatan");
if ($qCa) while ($r = mysqli_fetch_assoc($qCa)) $kolomAlat[] = $r['Field'];
$pkAlat   = in_array('peralatan_id', $kolomAlat) ? 'peralatan_id' : 'id';
$colNamaA = in_array('nama_alat', $kolomAlat) ? 'nama_alat' : 'nama';

// 2. Hitung Statistik Keseluruhan Kampus
$qMenunggu = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE LOWER(TRIM(status)) IN ('menunggu', 'pending', '')");
$menunggu  = $qMenunggu ? intval(mysqli_fetch_assoc($qMenunggu)['total'] ?? 0) : 0;

$qDiterima = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE LOWER(TRIM(status)) IN ('diterima', 'disetujui', 'dipinjam', 'aktif')");
$diterima  = $qDiterima ? intval(mysqli_fetch_assoc($qDiterima)['total'] ?? 0) : 0;

$qSelesai  = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE LOWER(TRIM(status)) IN ('dikembalikan', 'selesai')");
$selesai   = $qSelesai ? intval(mysqli_fetch_assoc($qSelesai)['total'] ?? 0) : 0;

$qAlatStat = mysqli_query($conn, "SELECT COUNT(*) AS jenis, COALESCE(SUM(stok), 0) AS total_stok FROM peralatan");
$statAlat  = $qAlatStat ? mysqli_fetch_assoc($qAlatStat) : ['jenis' => 0, 'total_stok' => 0];

$qOrgStat  = mysqli_query($conn, "SELECT COUNT(*) AS total FROM user WHERE LOWER(TRIM(role)) = 'pengguna'");
$totalOrg  = $qOrgStat ? intval(mysqli_fetch_assoc($qOrgStat)['total'] ?? 0) : 0;

// 3. Ambil seluruh data pengajuan untuk tabel interaktif + kalender jadwal kampus
$sqlPinjam = "
    SELECT p.*, u.`{$colNamaU}` AS nama_org,
           GROUP_CONCAT(CONCAT(pr.`{$colNamaA}`, ' (', dp.jumlah, ')') SEPARATOR ', ') AS alat
    FROM peminjaman p
    LEFT JOIN user u ON p.`{$fkUserP}` = u.`{$pkUser}`
    LEFT JOIN detail_peminjaman dp ON p.`{$pkPinjam}` = dp.peminjaman_id
    LEFT JOIN peralatan pr ON dp.peralatan_id = pr.`{$pkAlat}`
    GROUP BY p.`{$pkPinjam}`
    ORDER BY 
        CASE WHEN LOWER(TRIM(p.status)) IN ('menunggu', 'pending', '') THEN 0 ELSE 1 END ASC,
        p.`{$pkPinjam}` DESC
";
$qDataPinjam = mysqli_query($conn, $sqlPinjam);

$daftarPinjam = [];
$jadwalKalender = [];
if ($qDataPinjam) {
    while ($row = mysqli_fetch_assoc($qDataPinjam)) {
        $daftarPinjam[] = $row;

        $st = strtolower(trim($row['status'] ?? 'menunggu'));
        if (!in_array($st, ['ditolak', 'batal', 'dikembalikan', 'selesai'])) {
            $jadwalKalender[] = [
                'id'      => $row[$pkPinjam],
                'org'     => $row['nama_org'] ?? 'Organisasi',
                'event'   => $row['nama_event'] ?? 'Kegiatan',
                'mulai'   => $row['tgl_pinjam'],
                'selesai' => $row['tgl_kembali'],
                'status'  => $st
            ];
        }
    }
}
?>

<div class="container-fluid px-4" id="container-wrapper">

    <!-- Banner Sambutan Biru Tenang -->
    <div class="welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <h1 class="h5 mb-1 font-weight-bold banner-title-calm">
                Halo, <?php echo htmlspecialchars($namaLogin); ?>
            </h1>
            <p class="mb-0 banner-sub-calm">
                Pantau seluruh ajuan peminjaman sarana &amp; prasarana kampus, verifikasi permohonan organisasi, dan cek jadwal pemakaian alat.
            </p>
        </div>
        <div class="mt-2 mt-md-0 d-flex flex-wrap" style="gap: 8px;">
            <a href="peralatan.php" class="px-3 py-2 rounded-pill font-weight-semibold d-inline-block banner-pill-link">
                <i class="fas fa-boxes-stacked mr-1"></i> <?= intval($statAlat['jenis']) ?> Jenis Alat (<?= intval($statAlat['total_stok']) ?> Unit)
            </a>
            <a href="organisasi.php" class="px-3 py-2 rounded-pill font-weight-semibold d-inline-block banner-pill-link">
                <i class="fas fa-users mr-1"></i> <?= $totalOrg ?> Organisasi Aktif
            </a>
        </div>
    </div>

    <!-- BARIS 1: 3 KARTU STATISTIK INTERAKTIF (KLIK UNTUK FILTER TABEL) -->
    <div class="row mb-2">
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card stat-card-amber stat-clickable h-100" id="cardStat-menunggu" onclick="filterStatusAdmin('menunggu')" title="Klik untuk menampilkan ajuan menunggu verifikasi">
                <div class="card-body py-3 px-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-weight-semibold mb-1 stat-label-sm">Perlu Verifikasi</div>
                            <div class="font-weight-bold stat-number-lg"><?php echo $menunggu; ?></div>
                            <div class="text-muted mt-1 stat-hint-xs">Klik untuk filter ajuan menunggu</div>
                        </div>
                        <div class="stat-icon-box bg-amber-soft">
                            <i class="far fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card stat-card-teal stat-clickable h-100" id="cardStat-diterima" onclick="filterStatusAdmin('diterima')" title="Klik untuk menampilkan peminjaman sedang berlangsung">
                <div class="card-body py-3 px-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-weight-semibold mb-1 stat-label-sm">Disetujui / Sedang Dipinjam</div>
                            <div class="font-weight-bold stat-number-lg"><?php echo $diterima; ?></div>
                            <div class="text-muted mt-1 stat-hint-xs">Klik untuk filter peminjaman aktif</div>
                        </div>
                        <div class="stat-icon-box bg-emerald-soft">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card stat-card-blue stat-clickable h-100" id="cardStat-dikembalikan" onclick="filterStatusAdmin('dikembalikan')" title="Klik untuk menampilkan riwayat dikembalikan">
                <div class="card-body py-3 px-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-weight-semibold mb-1 stat-label-sm">Selesai &amp; Dikembalikan</div>
                            <div class="font-weight-bold stat-number-lg"><?php echo $selesai; ?></div>
                            <div class="text-muted mt-1 stat-hint-xs">Klik untuk filter riwayat selesai</div>
                        </div>
                        <div class="stat-icon-box bg-blue-soft">
                            <i class="fas fa-rotate-left"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BARIS 2: KALENDER AGENDA SARPRAS (KIRI) & DAFTAR PENGAJUAN MASUK (KANAN) -->
    <div class="row mb-4">
        <!-- KALENDER AGENDA PEMAKAIAN ALAT -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold card-title-calm">
                        Kalender Pemakaian Sarpras
                    </h6>
                    <span class="text-muted stat-hint-xs">Klik tanggal</span>
                </div>
                <div class="calendar calendar-calm-wrap">
                    <div class="calendar-header">
                        <button type="button" onclick="prevMonthAdmin()" class="nav-btn" title="Bulan Sebelumnya">
                            <i class="fas fa-chevron-left nav-icon-xs"></i>
                        </button>
                        <h5 id="month-year-admin">November 2026</h5>
                        <button type="button" onclick="nextMonthAdmin()" class="nav-btn" title="Bulan Berikutnya">
                            <i class="fas fa-chevron-right nav-icon-xs"></i>
                        </button>
                    </div>

                    <div class="calendar-grid" id="calendar-grid-admin" data-jadwal='<?= htmlspecialchars(json_encode($jadwalKalender), ENT_QUOTES, 'UTF-8') ?>'></div>

                    <!-- Detail Agenda Tanggal Terpilih -->
                    <div id="infoTanggalKalenderAdmin" class="mt-3 rounded kalender-detail-box">
                        <span class="text-muted">Klik tanggal pada kalender untuk melihat organisasi yang meminjam pada tanggal tersebut.</span>
                    </div>

                    <div class="mt-3 pt-3 border-top kalender-legend-box">
                        <div class="d-flex align-items-center mb-2">
                            <span class="legend-dot legend-kosong"></span>
                            Tidak ada jadwal peminjaman
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <span class="legend-dot legend-menunggu"></span>
                            Ada ajuan menunggu verifikasi
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="legend-dot legend-aktif"></span>
                            Jadwal peminjaman disetujui / aktif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DAFTAR PENGAJUAN PEMINJAMAN ORGANISASI (MAKSIMAL 5 BARIS PER HALAMAN) -->
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card h-100 d-flex flex-column">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    <div class="d-flex align-items-center">
                        <h6 class="m-0 font-weight-bold card-title-calm">
                            Daftar Pengajuan Peminjaman Masuk
                        </h6>
                        <button type="button" id="btnResetFilterAdmin" onclick="filterStatusAdmin('semua')" class="btn btn-sm btn-outline-primary ml-2 py-0 px-2 d-none btn-reset-pill">
                            <i class="fas fa-rotate-left mr-1"></i> Tampilkan Semua
                        </button>
                    </div>

                    <!-- Navigasi Panah Geser Kiri & Kanan -->
                    <div class="d-flex align-items-center" style="gap: 6px;">
                        <span id="infoHalamanAdmin" class="text-muted mr-1 font-weight-semibold stat-hint-xs">
                            Hal. 1 dari 1
                        </span>
                        <button type="button" id="btnPrevAdmin" onclick="gantiHalamanAdmin(-1)" class="btn-nav-table-calm" title="Halaman Sebelumnya">
                            <i class="fas fa-chevron-left nav-icon-xs"></i>
                        </button>
                        <button type="button" id="btnNextAdmin" onclick="gantiHalamanAdmin(1)" class="btn-nav-table-calm" title="Halaman Berikutnya">
                            <i class="fas fa-chevron-right nav-icon-xs"></i>
                        </button>
                    </div>
                </div>

                <div class="table-responsive flex-grow-1">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 42px;">No</th>
                                <th>Organisasi &amp; Kegiatan</th>
                                <th class="text-center">Jadwal Pinjam</th>
                                <th>Peralatan</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyDaftarAdmin">
                            <?php if (count($daftarPinjam) > 0):
                                $no = 1;
                                foreach ($daftarPinjam as $d):
                                    $idP       = intval($d[$pkPinjam]);
                                    $statusRaw = strtolower(trim($d['status'] ?? 'menunggu'));
                                    $statusGroup = 'menunggu';
                                    $kelasStatus = 'status-menunggu';
                                    $labelStatus = 'Menunggu';

                                    if (in_array($statusRaw, ['diterima', 'disetujui', 'dipinjam', 'aktif'])) {
                                        $statusGroup = 'diterima';
                                        $kelasStatus = 'status-diterima';
                                        $labelStatus = 'Diterima';
                                    } elseif (in_array($statusRaw, ['dikembalikan', 'selesai'])) {
                                        $statusGroup = 'dikembalikan';
                                        $kelasStatus = 'status-dikembalikan';
                                        $labelStatus = 'Dikembalikan';
                                    } elseif (in_array($statusRaw, ['ditolak', 'batal'])) {
                                        $statusGroup = 'ditolak';
                                        $kelasStatus = 'status-ditolak';
                                        $labelStatus = 'Ditolak';
                                    }
                            ?>
                                    <tr class="baris-peminjaman-admin" data-status="<?= $statusGroup ?>">
                                        <td class="text-center text-muted nomor-urut-admin"><?= $no++ ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= htmlspecialchars($d['nama_org'] ?? '-') ?></div>
                                            <div class="text-primary font-weight-semibold table-sub-xs"><?= htmlspecialchars($d['nama_event'] ?? '-') ?></div>
                                            <div class="text-muted table-sub-xs">PJ: <?= htmlspecialchars($d['pj'] ?? '-') ?></div>
                                        </td>
                                        <td class="text-center table-date-cell">
                                            <div><?= date('d M Y', strtotime($d['tgl_pinjam'])) ?></div>
                                            <div class="text-muted table-sub-xs">s/d <?= date('d M Y', strtotime($d['tgl_kembali'])) ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($d['alat'] ?: '-') ?></td>
                                        <td class="text-center">
                                            <span class="badge-pill-soft <?= $kelasStatus ?> text-uppercase">
                                                <?= $labelStatus ?>
                                            </span>
                                        </td>
                                        <td class="text-center" style="white-space: nowrap;">
                                            <a href="peminjaman.php?detail=<?= $idP ?>" class="btn btn-sm btn-outline-primary px-2 py-1 btn-detail-sm">
                                                <i class="fas fa-clipboard-check mr-1"></i> Kelola
                                            </a>
                                        </td>
                                    </tr>
                            <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        Belum ada pengajuan peminjaman dari organisasi mahasiswa.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr id="barisKosongFilterAdmin" style="display: none;">
                                <td colspan="6" class="text-center text-muted py-5">
                                    Tidak ada pengajuan dengan kategori status yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer Pagination -->
                <div class="card-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center table-footer-calm">
                    <span id="keteranganDataAdmin">Menampilkan maksimal 5 data per halaman</span>
                    <div class="d-flex align-items-center">
                        <button type="button" id="btnPrevAdminBawah" onclick="gantiHalamanAdmin(-1)" class="btn btn-sm btn-light border py-1 px-2 mr-1 btn-pagin-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Sebelumnya
                        </button>
                        <button type="button" id="btnNextAdminBawah" onclick="gantiHalamanAdmin(1)" class="btn btn-sm btn-light border py-1 px-2 btn-pagin-sm">
                            Berikutnya <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="../assets/js/admin_dashboard.js"></script>
<?php include '../includes_admin/footer.php'; ?>