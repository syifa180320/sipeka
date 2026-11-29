<?php
include '../includes_pengguna/header.php';

// Hitung total jenis alat & total unit tersedia
$qStatAlat = mysqli_query($conn, "SELECT COUNT(*) AS jml_jenis, COALESCE(SUM(stok), 0) AS total_unit FROM peralatan");
$statAlat  = $qStatAlat ? mysqli_fetch_assoc($qStatAlat) : ['jml_jenis' => 0, 'total_unit' => 0];
?>

<!-- Memanggil CSS khusus Katalog Peralatan -->
<link href="../assets/css/peralatan.css?v=1" rel="stylesheet">

<div class="container-fluid px-4" id="container-wrapper">
    <!-- Banner Header Halaman (Seragam dengan Beranda) -->
    <div class="welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <h1 class="h5 mb-1 font-weight-bold" style="color: #1e3a5f; font-size: 1.08rem;">
                Katalog Peralatan Event Kampus
            </h1>
            <p class="mb-0" style="color: #334155; font-size: 0.78rem;">
                Tersedia <b><?php echo (int)$statAlat['jml_jenis']; ?> jenis peralatan</b> (total <b><?php echo (int)$statAlat['total_unit']; ?> unit</b>) milik Sarpras Universitas BTH.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="index.php" class="btn btn-sm font-weight-bold px-3 py-2 text-white shadow-sm" style="background-color: #2b6cb0; border-radius: 10px; font-size: 0.76rem;">
                <i class="far fa-calendar-check mr-1"></i> Booking Lewat Kalender
            </a>
        </div>
    </div>

    <!-- Bar Pencarian & Filter Kondisi -->
    <div class="card mb-4">
        <div class="card-body py-2 px-3">
            <div class="row align-items-center">
                <div class="col-md-7 mb-2 mb-md-0">
                    <div class="input-group search-box-calm">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-0 pr-1" style="color: #2b6cb0;">
                                <i class="fas fa-search" style="font-size: 0.82rem;"></i>
                            </span>
                        </div>
                        <input type="text" id="cariAlat" class="form-control" placeholder="Cari nama atau kode peralatan (contoh: Sound System, Kursi, Proyektor)...">
                    </div>
                </div>
                <div class="col-md-5 d-flex align-items-center justify-content-md-end flex-wrap" style="gap: 6px;">
                    <button type="button" class="filter-pill-btn active" onclick="filterKondisiAlat('semua', this)">Semua</button>
                    <button type="button" class="filter-pill-btn" onclick="filterKondisiAlat('baik', this)">Kondisi Baik</button>
                    <button type="button" class="filter-pill-btn" onclick="filterKondisiAlat('rusak', this)">Rusak</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Grid Katalog Peralatan (4 Kolom Rapi & Sejajar) -->
    <div class="row" id="gridPeralatan">
        <?php
        $qAlat = mysqli_query($conn, "SELECT * FROM peralatan ORDER BY nama_alat ASC");
        if ($qAlat and mysqli_num_rows($qAlat) > 0) {
            while ($alat = mysqli_fetch_assoc($qAlat)) {
                $kondisi       = !empty($alat['kondisi']) ? trim($alat['kondisi']) : 'Baik';
                $kondisiLower  = strtolower($kondisi);
                $kelasKondisi  = ($kondisiLower == 'baik') ? 'kondisi-baik' : 'kondisi-perbaikan';
                $kodeAlat      = !empty($alat['kode']) ? $alat['kode'] : 'ALT-' . str_pad($alat['peralatan_id'], 3, '0', STR_PAD_LEFT);
                $stok          = intval($alat['stok']);

                $fileGambar = $alat['gambar'] ?? '';
                $adaGambar  = (!empty($fileGambar) and file_exists(__DIR__ . "/../gambar/" . $fileGambar));
        ?>
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 mb-4 item-alat"
                 data-nama="<?php echo strtolower(htmlspecialchars($alat['nama_alat'] . ' ' . $kodeAlat)); ?>"
                 data-kondisi="<?php echo htmlspecialchars($kondisiLower); ?>"
                 data-stok="<?php echo $stok; ?>">
                <div class="catalog-card shadow-sm">
                    <!-- Area Gambar Seragam -->
                    <div class="catalog-img-wrap">
                        <?php if ($adaGambar): ?>
                            <img src="../gambar/<?php echo htmlspecialchars($fileGambar); ?>"
                                 alt="<?php echo htmlspecialchars($alat['nama_alat']); ?>">
                        <?php else: ?>
                            <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center" style="color: #64748b;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center mb-1" style="width: 46px; height: 46px; background: #dbeafe; color: #2b6cb0;">
                                    <i class="fas fa-box-open" style="font-size: 1.15rem;"></i>
                                </div>
                                <span style="font-size: 0.68rem; font-weight: 500;">Foto belum tersedia</span>
                            </div>
                        <?php endif; ?>

                        <span class="catalog-badge-kondisi <?php echo $kelasKondisi; ?>">
                            <?php echo htmlspecialchars($kondisi); ?>
                        </span>
                    </div>

                    <!-- Isi Kartu -->
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div>
                            <span class="catalog-kode"><?php echo htmlspecialchars($kodeAlat); ?></span>
                        </div>

                        <h6 class="catalog-title" title="<?php echo htmlspecialchars($alat['nama_alat']); ?>">
                            <?php echo htmlspecialchars($alat['nama_alat']); ?>
                        </h6>

                        <p class="catalog-desc">
                            <?php echo !empty($alat['keterangan']) ? htmlspecialchars($alat['keterangan']) : 'Peralatan pendukung kegiatan & acara organisasi mahasiswa Universitas BTH.'; ?>
                        </p>

                        <div class="catalog-footer">
                            <span style="font-size: 0.71rem; color: #64748b; font-weight: 500;">Kapasitas Harian</span>
                            <span class="stok-pill"><?php echo $stok; ?> Unit / Hari</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php
            }
        } else {
        ?>
            <div class="col-12">
                <div class="card p-5 text-center text-muted">
                    <i class="fas fa-boxes-stacked fa-2x mb-2" style="color: #94a3b8;"></i>
                    <h6 class="font-weight-bold mb-1" style="font-size: 0.9rem; color: #1e3a5f;">Belum Ada Data Peralatan</h6>
                    <p class="mb-0" style="font-size: 0.78rem;">Admin Sarpras belum menambahkan data peralatan ke dalam sistem.</p>
                </div>
            </div>
        <?php } ?>

        <!-- Pesan Jika Pencarian Tidak Ditemukan -->
        <div class="col-12 d-none" id="pesanTidakDitemukan">
            <div class="card p-4 text-center text-muted">
                <i class="fas fa-search mb-2" style="font-size: 1.4rem; color: #94a3b8;"></i>
                <div class="font-weight-bold" style="font-size: 0.85rem; color: #1e3a5f;">Peralatan tidak ditemukan</div>
                <div style="font-size: 0.76rem;">Coba gunakan kata kunci pencarian atau filter lain.</div>
            </div>
        </div>
    </div>
</div>

<!-- Memanggil JavaScript khusus Katalog Peralatan -->
<script src="../assets/js/peralatan.js?v=1"></script>

<?php include '../includes_pengguna/footer.php'; ?>