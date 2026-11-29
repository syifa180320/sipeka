<?php
include '../includes_pengguna/header.php';

// Baca pengaturan aturan peminjaman dari Admin Sarpras
$aturanSistem = [
    'status_layanan'     => 'buka',
    'pesan_tutup'        => 'Layanan peminjaman sarpras sedang ditutup sementara.',
    'maks_hari_pinjam'   => 3,
    'min_hari_sebelum'   => 1,
    'maks_unit_per_alat' => 10,
    'wa_admin'           => '',
    'jam_operasional'    => 'Senin - Jumat, 08.00 - 16.00 WIB',
    'tata_tertib'        => ''
];
$cekTblAturan = mysqli_query($conn, "SHOW TABLES LIKE 'pengaturan_sistem'");
if ($cekTblAturan && mysqli_num_rows($cekTblAturan) > 0) {
    $qAt = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
    if ($qAt && mysqli_num_rows($qAt) > 0) {
        $aturanSistem = array_merge($aturanSistem, mysqli_fetch_assoc($qAt));
    }
}

// Hitung statistik khusus organisasi yang sedang login
$qMenunggu = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE user_id='$id' AND LOWER(TRIM(status)) IN ('menunggu', 'pending', '')");
$menunggu  = mysqli_fetch_assoc($qMenunggu)['total'];

// Pengajuan yang sudah dikembalikan tetap dihitung sebagai pengajuan yang disetujui/diterima
$qDiterima = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE user_id='$id' AND LOWER(TRIM(status)) IN ('diterima', 'disetujui', 'dipinjam', 'aktif', 'dikembalikan', 'selesai')");
$diterima  = mysqli_fetch_assoc($qDiterima)['total'];

$qDitolak  = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE user_id='$id' AND LOWER(TRIM(status)) IN ('ditolak', 'batal')");
$ditolak   = mysqli_fetch_assoc($qDitolak)['total'];

// Ambil notifikasi baru (hanya yang berstatus belum_dibaca)
$pkNotif = 'id';
$kolomNotif = [];
$qCn = mysqli_query($conn, "SHOW COLUMNS FROM notifikasi");
if ($qCn) {
    while ($r = mysqli_fetch_assoc($qCn)) {
        $kolomNotif[] = $r['Field'];
        if ($r['Key'] === 'PRI') $pkNotif = $r['Field'];
    }
}
$adaKolomLink = in_array('link', $kolomNotif);

$qNotif = mysqli_query($conn, "
    SELECT * FROM notifikasi 
    WHERE user_id = '$id' AND LOWER(TRIM(status)) = 'belum_dibaca' 
    ORDER BY tanggal DESC 
    LIMIT 10
");
$jmlNotifBaru = ($qNotif) ? mysqli_num_rows($qNotif) : 0;
?>
<link href="../assets/css/checkout_booking.css?v=2" rel="stylesheet">
<style>
    .stat-clickable {
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .stat-clickable:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(30, 58, 95, 0.1) !important;
    }
    .stat-clickable.stat-active {
        box-shadow: 0 0 0 2.5px #2b6cb0 !important;
    }
    .notif-item-clickable {
        border-color: #f1f5f9 !important;
        background-color: #eff6ff !important;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .notif-item-clickable:hover {
        background-color: #dbeafe !important;
    }
</style>

<div class="container-fluid px-4" id="container-wrapper">
    <!-- Banner Sambutan Biru Tenang -->
    <div class="welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <h1 class="h5 mb-1 font-weight-bold" style="color: #1e3a5f; font-size: 1.18rem;">
                Halo, <?php echo htmlspecialchars($namaLogin); ?>
            </h1>
            <p class="mb-0" style="color: #334155; font-size: 0.82rem;">
                Pilih tanggal pada kalender di bawah untuk mengecek ketersediaan alat dan melakukan checkout peminjaman.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <span class="px-3 py-2 rounded-pill font-weight-semibold d-inline-block" style="background: #ffffff; color: #1d4ed8; font-size: 0.76rem; border: 1px solid #bfdbfe; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <i class="far fa-calendar-check mr-1"></i> Klik tanggal kalender untuk booking
            </span>
        </div>
    </div>

    <!-- Peringatan Otomatis Jika Layanan Ditutup Oleh Admin -->
    <?php if (($aturanSistem['status_layanan'] ?? 'buka') === 'tutup'): ?>
    <div class="alert alert-danger d-flex align-items-center mb-4 shadow-sm" style="border-radius: 12px; border: 1px solid #fecdd3; background-color: #fff1f2; color: #9f1239;">
        <i class="fas fa-circle-exclamation fa-lg mr-3"></i>
        <div>
            <div class="font-weight-bold" style="font-size: 0.86rem;">Layanan Peminjaman Sarpras Sedang Ditutup Sementara</div>
            <div style="font-size: 0.8rem;"><?= htmlspecialchars($aturanSistem['pesan_tutup']) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- BARIS 1: KARTU STATISTIK INTERAKTIF (KLIK UNTUK FILTER) -->
    <div class="row mb-2">
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card stat-card-amber stat-clickable h-100" id="cardStat-menunggu" onclick="filterStatusPinjam('menunggu')" title="Klik untuk menampilkan pengajuan menunggu persetujuan">
                <div class="card-body py-3 px-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-weight-semibold mb-1" style="font-size: 0.75rem;">Menunggu Persetujuan</div>
                            <div class="font-weight-bold" style="font-size: 1.5rem; color: #1e3a5f;"><?php echo $menunggu; ?></div>
                            <div class="text-muted mt-1" style="font-size: 0.73rem;">Klik untuk filter status menunggu</div>
                        </div>
                        <div class="stat-icon-box bg-amber-soft">
                            <i class="far fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card stat-card-teal stat-clickable h-100" id="cardStat-diterima" onclick="filterStatusPinjam('diterima')" title="Klik untuk menampilkan pengajuan diterima & selesai dikembalikan">
                <div class="card-body py-3 px-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-weight-semibold mb-1" style="font-size: 0.75rem;">Pengajuan Diterima</div>
                            <div class="font-weight-bold" style="font-size: 1.5rem; color: #1e3a5f;"><?php echo $diterima; ?></div>
                            <div class="text-muted mt-1" style="font-size: 0.73rem;">Termasuk peminjaman selesai/dikembalikan</div>
                        </div>
                        <div class="stat-icon-box bg-emerald-soft">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
      
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card stat-card-rose stat-clickable h-100" id="cardStat-ditolak" onclick="filterStatusPinjam('ditolak')" title="Klik untuk menampilkan pengajuan ditolak">
                <div class="card-body py-3 px-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-weight-semibold mb-1" style="font-size: 0.75rem;">Pengajuan Ditolak</div>
                            <div class="font-weight-bold" style="font-size: 1.5rem; color: #1e3a5f;"><?php echo $ditolak; ?></div>
                            <div class="text-muted mt-1" style="font-size: 0.73rem;">Klik untuk filter status ditolak</div>
                        </div>
                        <div class="stat-icon-box bg-rose-soft">
                            <i class="fas fa-xmark"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BARIS 2: KALENDER & DAFTAR PENGAJUAN ORGANISASI LOGIN -->
    <div class="row mb-2">
        <!-- KALENDER -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.9rem;">
                        Jadwal Ketersediaan
                    </h6>
                    <span class="text-muted" style="font-size: 0.72rem;">Klik tanggal</span>
                </div>
                <div class="calendar">
                    <div class="calendar-header">
                        <button type="button" onclick="prevMonth()" class="nav-btn"><i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i></button>
                        <h5 id="month-year">November 2026</h5>
                        <button type="button" onclick="nextMonth()" class="nav-btn"><i class="fas fa-chevron-right" style="font-size: 0.7rem;"></i></button>
                    </div>

                    <div class="calendar-grid" id="calendar-grid">
                        <!-- Diisi oleh checkout_booking.js -->
                    </div>

                    <div class="mt-3 pt-3 border-top" style="font-size: 0.75rem; color: #64748b;">
                        <div class="d-flex align-items-center mb-1">
                            <span style="display:inline-block;width:12px;height:12px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:4px;margin-right:8px;"></span>
                            Kosong (Semua alat tersedia)
                        </div>
                        <div class="d-flex align-items-center mb-1">
                            <span style="display:inline-block;width:12px;height:12px;background:#2b6cb0;border-radius:4px;margin-right:8px;"></span>
                            Sebagian Booking (Sisa unit tersedia)
                        </div>
                        <div class="d-flex align-items-center">
                            <span style="display:inline-block;width:12px;height:12px;background:#e11d48;border-radius:4px;margin-right:8px;"></span>
                            Full Booking (Seluruh stok habis)
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DAFTAR PENGAJUAN KHUSUS USER LOGIN (MAKSIMAL 5 BARIS PER HALAMAN) -->
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card h-100 d-flex flex-column">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.9rem;">
                            Daftar Pengajuan Peminjaman Anda
                        </h6>
                        <button type="button" id="btnResetFilter" onclick="filterStatusPinjam('semua')" class="btn btn-sm btn-outline-primary ml-2 py-0 px-2 d-none" style="font-size: 0.72rem; border-radius: 999px;">
                            <i class="fas fa-rotate-left mr-1"></i> Tampilkan Semua
                        </button>
                    </div>
                    <!-- Tombol Navigasi Panah Kiri & Kanan -->
                    <div class="d-flex align-items-center">
                        <span id="infoHalamanPinjam" class="text-muted mr-2 font-weight-semibold" style="font-size: 0.74rem;">
                            Hal. 1 dari 1
                        </span>
                        <button type="button" id="btnPrevPinjam" onclick="gantiHalamanPinjam(-1)" class="nav-btn mr-1" title="Sebelumnya">
                            <i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i>
                        </button>
                        <button type="button" id="btnNextPinjam" onclick="gantiHalamanPinjam(1)" class="nav-btn" title="Berikutnya">
                            <i class="fas fa-chevron-right" style="font-size: 0.7rem;"></i>
                        </button>
                    </div>
                </div>

                <div class="table-responsive flex-grow-1">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 42px;">No</th>
                                <th>Kegiatan &amp; PJ</th>
                                <th class="text-center">Jadwal Pinjam</th>
                                <th>Peralatan</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Progres</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyDaftarPinjam">
                            <?php
                            $no = 1;
                            $sqlPinjam = "
                                SELECT p.*, u.nama AS nama_org,
                                GROUP_CONCAT(CONCAT(pr.nama_alat, ' (', dp.jumlah, ')') SEPARATOR ', ') AS alat
                                FROM peminjaman p
                                JOIN user u ON p.user_id = u.id
                                LEFT JOIN detail_peminjaman dp ON p.peminjaman_id = dp.peminjaman_id
                                LEFT JOIN peralatan pr ON dp.peralatan_id = pr.peralatan_id
                                WHERE p.user_id = '$id'
                                GROUP BY p.peminjaman_id
                                ORDER BY p.created_at DESC
                            ";
                            $data = mysqli_query($conn, $sqlPinjam);
                            if ($data and mysqli_num_rows($data) > 0) {
                                while ($d = mysqli_fetch_assoc($data)) {
                                    $statusRaw   = strtolower(trim($d['status']));
                                    $kelasStatus = 'status-menunggu';
                                    $filterGroup = 'menunggu';

                                    if (in_array($statusRaw, ['diterima', 'disetujui', 'dipinjam', 'aktif'])) {
                                        $kelasStatus = 'status-diterima';
                                        $filterGroup = 'diterima';
                                    } elseif (in_array($statusRaw, ['dikembalikan', 'selesai'])) {
                                        $kelasStatus = 'status-dikembalikan';
                                        $filterGroup = 'diterima';
                                    } elseif (in_array($statusRaw, ['ditolak', 'batal'])) {
                                        $kelasStatus = 'status-ditolak';
                                        $filterGroup = 'ditolak';
                                    }
                            ?>
                                    <tr class="baris-peminjaman" data-status="<?php echo htmlspecialchars($filterGroup); ?>">
                                        <td class="text-center text-muted nomor-urut"><?php echo $no++; ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?php echo htmlspecialchars($d['nama_event'] ?? $d['nama_org']); ?></div>
                                            <div class="text-muted" style="font-size: 0.72rem;">PJ: <?php echo htmlspecialchars($d['pj']); ?></div>
                                        </td>
                                        <td class="text-center" style="white-space: nowrap; font-size: 0.76rem;">
                                            <div><?php echo date('d M Y', strtotime($d['tgl_pinjam'])); ?></div>
                                            <div class="text-muted" style="font-size: 0.7rem;">s/d <?php echo date('d M Y', strtotime($d['tgl_kembali'])); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($d['alat']); ?></td>
                                        <td class="text-center">
                                            <span class="badge-pill-soft <?php echo $kelasStatus; ?> text-uppercase">
                                                <?php echo htmlspecialchars($d['status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center" style="white-space: nowrap;">
                                            <a href="detail_pengajuan.php?id=<?php echo $d['peminjaman_id']; ?>" class="btn btn-sm btn-outline-primary px-2 py-1" style="border-radius: 8px; font-size: 0.73rem; font-weight: 600;">
                                                <i class="fas fa-eye mr-1"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr id="barisKosongAwal">
                                    <td colspan="6" class="text-center text-muted py-5">
                                        Organisasi Anda belum memiliki riwayat pengajuan peminjaman. Klik tanggal pada kalender untuk mulai meminjam.
                                    </td>
                                </tr>
                            <?php } ?>
                            <tr id="barisKosongFilter" style="display: none;">
                                <td colspan="6" class="text-center text-muted py-5">
                                    Tidak ada pengajuan dengan status yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer Info Jumlah Data -->
                <div class="card-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center" style="border-top: 1px solid #edf2f7; font-size: 0.74rem; color: #64748b;">
                    <span id="keteranganDataPinjam">Menampilkan maksimal 5 data per halaman</span>
                    <div class="d-flex align-items-center">
                        <button type="button" id="btnPrevPinjamBawah" onclick="gantiHalamanPinjam(-1)" class="btn btn-sm btn-light border py-0 px-2 mr-1" style="font-size: 0.74rem;">
                            <i class="fas fa-arrow-left mr-1"></i> Sebelumnya
                        </button>
                        <button type="button" id="btnNextPinjamBawah" onclick="gantiHalamanPinjam(1)" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.74rem;">
                            Berikutnya <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BARIS 3: NOTIFIKASI AKTIVITAS BARU (KLIK UNTUK BACA & HILANGKAN) -->
    <div class="row mb-4" id="sectionNotifikasi">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.9rem;">
                        <i class="far fa-bell mr-1" style="color: #2b6cb0;"></i> Notifikasi Aktivitas Baru
                        <?php if ($jmlNotifBaru > 0): ?>
                            <span id="badgeJumlahNotif" class="badge badge-primary ml-1 px-2 py-1" style="font-size: 0.72rem; border-radius: 999px;">
                                <?= $jmlNotifBaru ?>
                            </span>
                        <?php endif; ?>
                    </h6>
                    <?php if ($jmlNotifBaru > 0): ?>
                        <button type="button" id="btnTandaiSemuaDibaca" onclick="tandaiSemuaNotifDibaca()" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.73rem; border-radius: 8px;">
                            <i class="fas fa-check-double mr-1"></i> Tandai semua dibaca
                        </button>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0" style="max-height: 240px; overflow-y: auto;">
                    <div class="list-group list-group-flush" id="daftarNotifikasiList">
                        <?php if ($jmlNotifBaru > 0):
                            while ($n = mysqli_fetch_assoc($qNotif)):
                                $idNotif   = intval($n[$pkNotif]);
                                $linkNotif = ($adaKolomLink && !empty($n['link'])) ? $n['link'] : '';
                        ?>
                                <a href="<?= $linkNotif !== '' ? htmlspecialchars($linkNotif) : 'javascript:void(0)' ?>"
                                   id="notif-item-<?= $idNotif ?>"
                                   onclick="klikNotifikasi(event, <?= $idNotif ?>, '<?= htmlspecialchars($linkNotif, ENT_QUOTES) ?>')"
                                   class="list-group-item list-group-item-action notif-item-clickable d-flex justify-content-between align-items-center px-4 py-3">
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <span style="width: 8px; height: 8px; border-radius: 50%; background-color: #2563eb; flex-shrink: 0;"></span>
                                        <span style="font-size: 0.81rem; color: #1e293b;">
                                            <?php echo htmlspecialchars($n['pesan']); ?>
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center ml-3" style="gap: 10px; white-space: nowrap;">
                                        <small class="text-muted" style="font-size: 0.73rem;">
                                            <?php echo date('d M Y, H:i', strtotime($n['tanggal'])); ?>
                                        </small>
                                        <i class="fas fa-chevron-right text-primary" style="font-size: 0.72rem;"></i>
                                    </div>
                                </a>
                        <?php endwhile; else: ?>
                            <div id="notifKosongMsg" class="p-4 text-center text-muted" style="font-size: 0.81rem;">
                                Tidak ada notifikasi baru yang belum dibaca.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CHECKOUT PEMINJAMAN -->
<div class="modal fade" id="modalCheckout" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white py-3 px-4" style="background: linear-gradient(90deg, #1e3a5f 0%, #2b6cb0 100%);">
                <h5 class="modal-title font-weight-bold d-flex align-items-center" style="font-size: 1rem;">
                    <i class="fas fa-bag-shopping mr-2 text-warning"></i> 
                    Checkout Peminjaman Alat 
                    <span id="labelTanggalPilih" class="badge badge-light text-dark ml-2 px-2 py-1" style="font-size: 0.78rem;"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>

            <form id="formCheckout" action="proses_pinjam.php" method="POST">
                <div class="modal-body p-4" style="background-color: #eef3f8;">
                    <div class="row">
                        <div class="col-lg-7 mb-3 mb-lg-0">
                            <div class="card h-100">
                                <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="font-weight-bold text-dark" style="font-size: 0.82rem;">1. Pilih Peralatan Tersedia</span>
                                    <span class="text-muted" style="font-size: 0.72rem;">Maks. <?= intval($aturanSistem['maks_unit_per_alat']) ?> unit/jenis alat</span>
                                </div>
                                <div class="card-body p-3" style="max-height: 480px; overflow-y: auto;">
                                    <div class="row" id="daftarPeralatanCheckout"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="card h-100">
                                <div class="card-header py-2 px-3">
                                    <span class="font-weight-bold" style="color: #1e3a5f; font-size: 0.82rem;">
                                        2. Ringkasan Checkout &amp; Data Kegiatan
                                    </span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="mb-3 rounded" style="background-color: #f8fafc; border: 1px dashed #cbd5e1; padding: 10px;">
                                        <div class="font-weight-bold text-dark mb-1" style="font-size: 0.78rem;">Keranjang Alat:</div>
                                        <div id="ringkasanKeranjang" class="text-muted" style="font-size: 0.78rem;">
                                            Belum ada alat yang dipilih.
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-6 form-group mb-2">
                                            <label class="font-weight-semibold mb-1" style="font-size: 0.75rem;">Tanggal Pinjam</label>
                                            <input type="date" name="tgl_pinjam" id="tgl_pinjam" class="form-control form-control-sm" readonly required>
                                        </div>
                                        <div class="col-6 form-group mb-2">
                                            <label class="font-weight-semibold mb-1" style="font-size: 0.75rem;">Tanggal Kembali</label>
                                            <input type="date" name="tgl_kembali" id="tgl_kembali" class="form-control form-control-sm" required>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-6 form-group mb-2">
                                            <label class="font-weight-semibold mb-1" style="font-size: 0.75rem;">Penanggung Jawab</label>
                                            <input type="text" name="pj" id="pj" class="form-control form-control-sm" placeholder="Nama lengkap PJ" required>
                                        </div>
                                        <div class="col-6 form-group mb-2">
                                            <label class="font-weight-semibold mb-1" style="font-size: 0.75rem;">No. WhatsApp PJ</label>
                                            <input type="text" name="no_hp_pj" id="no_hp_pj" class="form-control form-control-sm" placeholder="08xxxxxxxxxx" required>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-6 form-group mb-2">
                                            <label class="font-weight-semibold mb-1" style="font-size: 0.75rem;">Nama Event</label>
                                            <input type="text" name="nama_event" id="nama_event" class="form-control form-control-sm" placeholder="Contoh: Seminar Nasional" required>
                                        </div>
                                        <div class="col-6 form-group mb-2">
                                            <label class="font-weight-semibold mb-1" style="font-size: 0.75rem;">Tempat Event</label>
                                            <input type="text" name="tempat_event" id="tempat_event" class="form-control form-control-sm" placeholder="Contoh: Graha BTH" required>
                                        </div>
                                    </div>

                                    <div class="form-group mb-2">
                                        <label class="font-weight-semibold mb-1" style="font-size: 0.75rem;">Keperluan Peminjaman</label>
                                        <textarea name="keperluan" id="keperluan" rows="2" class="form-control form-control-sm" placeholder="Jelaskan singkat keperluan acara..." required></textarea>
                                    </div>

                                    <!-- Kotak Aturan & Tata Tertib dari Pengaturan Admin -->
                                    <div class="p-2 rounded" style="background-color: #eff6ff; border: 1px solid #bfdbfe; font-size: 0.72rem; color: #1e3a5f;">
                                        <div class="font-weight-bold mb-1">
                                            <i class="fas fa-info-circle mr-1 text-primary"></i> Ketentuan Peminjaman (Maks. <?= intval($aturanSistem['maks_hari_pinjam']) ?> hari, min. H-<?= intval($aturanSistem['min_hari_sebelum']) ?>):
                                        </div>
                                        <?php if (!empty($aturanSistem['tata_tertib'])): ?>
                                            <div style="white-space: pre-line; color: #334155;"><?= htmlspecialchars($aturanSistem['tata_tertib']) ?></div>
                                        <?php endif; ?>
                                        <div class="mt-1 text-muted">
                                            <strong>Jam Layanan:</strong> <?= htmlspecialchars($aturanSistem['jam_operasional']) ?>
                                            <?php if (!empty($aturanSistem['wa_admin'])): ?>
                                                &bull; <strong>WA Sarpras:</strong> <?= htmlspecialchars($aturanSistem['wa_admin']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-footer bg-white border-top p-3">
                                    <button type="submit" class="btn btn-block text-white font-weight-bold py-2" style="background-color: #2b6cb0; border-radius: 10px; font-size: 0.85rem;">
                                        <i class="fas fa-check-circle mr-1"></i> Checkout &amp; Ajukan Peminjaman
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script Filter Status, Pagination 5 Data & Klik Notifikasi -->
<script>
let halamanPinjamAktif = 1;
let filterStatusAktif = 'semua';
const batasPerHalaman = 5;

function filterStatusPinjam(status) {
    if (filterStatusAktif === status && status !== 'semua') {
        filterStatusAktif = 'semua';
    } else {
        filterStatusAktif = status;
    }

    halamanPinjamAktif = 1;

    ['menunggu', 'diterima', 'ditolak'].forEach(st => {
        const card = document.getElementById('cardStat-' + st);
        if (card) {
            card.classList.toggle('stat-active', filterStatusAktif === st);
        }
    });

    const btnReset = document.getElementById('btnResetFilter');
    if (btnReset) {
        btnReset.classList.toggle('d-none', filterStatusAktif === 'semua');
    }

    renderPaginationPinjam();
}

function renderPaginationPinjam() {
    const semuaBaris = Array.from(document.querySelectorAll('.baris-peminjaman'));
    const barisCocok = semuaBaris.filter(tr => {
        if (filterStatusAktif === 'semua') return true;
        return tr.getAttribute('data-status') === filterStatusAktif;
    });

    const totalData = barisCocok.length;
    const totalHalaman = Math.max(1, Math.ceil(totalData / batasPerHalaman));

    if (halamanPinjamAktif > totalHalaman) halamanPinjamAktif = totalHalaman;
    if (halamanPinjamAktif < 1) halamanPinjamAktif = 1;

    const mulai = (halamanPinjamAktif - 1) * batasPerHalaman;
    const selesai = mulai + batasPerHalaman;

    semuaBaris.forEach(tr => tr.style.display = 'none');

    barisCocok.forEach((tr, index) => {
        if (index >= mulai && index < selesai) {
            tr.style.display = '';
            const kolomNo = tr.querySelector('.nomor-urut');
            if (kolomNo) kolomNo.innerText = index + 1;
        }
    });

    const barisKosongFilter = document.getElementById('barisKosongFilter');
    if (barisKosongFilter && semuaBaris.length > 0) {
        barisKosongFilter.style.display = (totalData === 0) ? '' : 'none';
    }

    const infoEl = document.getElementById('infoHalamanPinjam');
    const ketEl = document.getElementById('keteranganDataPinjam');
    if (infoEl) infoEl.innerText = `Hal. ${halamanPinjamAktif} dari ${totalHalaman}`;
    if (ketEl) {
        const tampilMulai = totalData === 0 ? 0 : mulai + 1;
        const tampilSelesai = Math.min(selesai, totalData);
        const labelStatus = filterStatusAktif === 'semua' ? 'pengajuan' : `pengajuan (${filterStatusAktif})`;
        ketEl.innerText = `Menampilkan ${tampilMulai}–${tampilSelesai} dari ${totalData} ${labelStatus}`;
    }

    const disablePrev = (halamanPinjamAktif <= 1);
    const disableNext = (halamanPinjamAktif >= totalHalaman);

    ['btnPrevPinjam', 'btnPrevPinjamBawah'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.disabled = disablePrev;
    });

    ['btnNextPinjam', 'btnNextPinjamBawah'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.disabled = disableNext;
    });
}

function gantiHalamanPinjam(arah) {
    halamanPinjamAktif += arah;
    renderPaginationPinjam();
}

function klikNotifikasi(event, notifId, targetLink) {
    event.preventDefault();

    const itemEl = document.getElementById('notif-item-' + notifId);
    if (itemEl) {
        itemEl.style.opacity = '0.4';
        itemEl.style.pointerEvents = 'none';
    }

    const formData = new FormData();
    formData.append('aksi', 'baca_satu');
    formData.append('notif_id', notifId);

    fetch('baca_notifikasi.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(() => {
        if (itemEl) itemEl.remove();

        const sisa = document.querySelectorAll('#daftarNotifikasiList a').length;
        const badge = document.getElementById('badgeJumlahNotif');
        if (badge) {
            if (sisa > 0) {
                badge.innerText = sisa;
            } else {
                badge.remove();
            }
        }

        if (sisa === 0) {
            const btnAll = document.getElementById('btnTandaiSemuaDibaca');
            if (btnAll) btnAll.remove();
            document.getElementById('daftarNotifikasiList').innerHTML =
                '<div id="notifKosongMsg" class="p-4 text-center text-muted" style="font-size: 0.81rem;">Tidak ada notifikasi baru yang belum dibaca.</div>';
        }

        if (targetLink && targetLink !== '') {
            window.location.href = targetLink;
        }
    })
    .catch(() => {
        if (targetLink && targetLink !== '') {
            window.location.href = targetLink;
        }
    });
}

function tandaiSemuaNotifDibaca() {
    const formData = new FormData();
    formData.append('aksi', 'baca_semua');

    fetch('baca_notifikasi.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(() => {
        const badge = document.getElementById('badgeJumlahNotif');
        const btnAll = document.getElementById('btnTandaiSemuaDibaca');
        if (badge) badge.remove();
        if (btnAll) btnAll.remove();

        document.getElementById('daftarNotifikasiList').innerHTML =
            '<div id="notifKosongMsg" class="p-4 text-center text-muted" style="font-size: 0.81rem;">Tidak ada notifikasi baru yang belum dibaca.</div>';
    });
}

document.addEventListener('DOMContentLoaded', renderPaginationPinjam);
</script>
<script src="../assets/js/checkout_booking.js?v=5"></script>

<?php include '../includes_pengguna/footer.php'; ?>