<?php
include '../includes_admin/header.php';

// =========================================================================
// 1. DETEKSI STRUKTUR KOLOM TABEL PERALATAN (TERMASUK TIPE ENUM KONDISI)
// =========================================================================
$kolomAlat = [];
$tipeKondisi = '';
$qCa = mysqli_query($conn, "SHOW COLUMNS FROM peralatan");
if ($qCa) {
    while ($r = mysqli_fetch_assoc($qCa)) {
        $kolomAlat[] = $r['Field'];
        if ($r['Field'] === 'kondisi') {
            $tipeKondisi = $r['Type'];
        }
    }
}

$pkAlat    = in_array('peralatan_id', $kolomAlat) ? 'peralatan_id' : 'id';
$colNamaA  = in_array('nama_alat', $kolomAlat) ? 'nama_alat' : 'nama';
$colStokA  = in_array('stok', $kolomAlat) ? 'stok' : 'jumlah';
$colKatA   = in_array('kategori', $kolomAlat) ? 'kategori' : null;
$colKondA  = in_array('kondisi', $kolomAlat) ? 'kondisi' : null;
$colKetA   = null;
foreach (['deskripsi', 'keterangan', 'spesifikasi', 'detail'] as $kk) {
    if (in_array($kk, $kolomAlat)) {
        $colKetA = $kk;
        break;
    }
}
$colFotoA  = null;
foreach (['gambar', 'foto', 'image', 'foto_alat'] as $kf) {
    if (in_array($kf, $kolomAlat)) {
        $colFotoA = $kf;
        break;
    }
}

// Jika kolom kondisi belum ada, tambahkan otomatis; jika masih ENUM ketat, ubah ke VARCHAR(50) agar fleksibel
if (!$colKondA) {
    if (@mysqli_query($conn, "ALTER TABLE peralatan ADD COLUMN kondisi VARCHAR(50) NOT NULL DEFAULT 'Baik'")) {
        $colKondA = 'kondisi';
    }
} elseif (stripos($tipeKondisi, 'enum(') === 0) {
    @mysqli_query($conn, "ALTER TABLE peralatan MODIFY COLUMN kondisi VARCHAR(50) NOT NULL DEFAULT 'Baik'");
}

// Perbaiki data lama yang kolom kondisinya masih kosong/NULL menjadi 'Baik'
if ($colKondA) {
    @mysqli_query($conn, "UPDATE peralatan SET `{$colKondA}` = 'Baik' WHERE `{$colKondA}` IS NULL OR TRIM(`{$colKondA}`) = ''");
}

$opsiKondisiStandar = ['Baik', 'Perlu Perbaikan', 'Rusak Ringan', 'Rusak Berat'];

$pesanSukses = '';
$pesanError  = '';

// Fungsi upload foto peralatan
function uploadFotoAlat($fileInput) {
    if (!isset($fileInput) || $fileInput['error'] !== UPLOAD_ERR_OK) {
        return '';
    }
    $ext = strtolower(pathinfo($fileInput['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        return false;
    }
    $folder = __DIR__ . '/../gambar/';
    if (!is_dir($folder)) {
        @mkdir($folder, 0777, true);
    }
    $namaBaru = 'alat_' . time() . '_' . rand(100, 999) . '.' . $ext;
    if (move_uploaded_file($fileInput['tmp_name'], $folder . $namaBaru)) {
        return $namaBaru;
    }
    return false;
}

// =========================================================================
// 2. PROSES TAMBAH / UBAH / HAPUS DATA PERALATAN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_alat'])) {
    $aksi = trim($_POST['aksi_alat']);

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $idEdit   = intval($_POST['peralatan_id'] ?? 0);
        $namaAlat = mysqli_real_escape_string($conn, trim($_POST['nama_alat'] ?? ''));
        $kategori = mysqli_real_escape_string($conn, trim($_POST['kategori'] ?? 'Umum'));
        $stok     = max(0, intval($_POST['stok'] ?? 0));
        $kondisiRaw = trim($_POST['kondisi'] ?? '');
        $kondisi  = mysqli_real_escape_string($conn, $kondisiRaw !== '' ? $kondisiRaw : 'Baik');
        $ket      = mysqli_real_escape_string($conn, trim($_POST['keterangan'] ?? ''));

        if ($namaAlat === '') {
            $pesanError = "Nama peralatan wajib diisi.";
        } else {
            $fotoUploaded = '';
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
                $resUp = uploadFotoAlat($_FILES['gambar']);
                if ($resUp === false) {
                    $pesanError = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";
                } else {
                    $fotoUploaded = $resUp;
                }
            }

            if ($pesanError === '') {
                if ($aksi === 'tambah') {
                    $fields = ["`{$colNamaA}`", "`{$colStokA}`"];
                    $values = ["'{$namaAlat}'", "{$stok}"];

                    if ($colKatA)  { $fields[] = "`{$colKatA}`";  $values[] = "'{$kategori}'"; }
                    if ($colKondA) { $fields[] = "`{$colKondA}`"; $values[] = "'{$kondisi}'"; }
                    if ($colKetA)  { $fields[] = "`{$colKetA}`";  $values[] = "'{$ket}'"; }
                    if ($colFotoA && $fotoUploaded !== '') {
                        $fields[] = "`{$colFotoA}`";
                        $values[] = "'{$fotoUploaded}'";
                    }

                    if (mysqli_query($conn, "INSERT INTO peralatan (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")")) {
                        $pesanSukses = "Peralatan '{$namaAlat}' berhasil ditambahkan ke inventaris.";
                    } else {
                        $pesanError = "Gagal menambah peralatan: " . mysqli_error($conn);
                    }
                } else {
                    $sets = [
                        "`{$colNamaA}` = '{$namaAlat}'",
                        "`{$colStokA}` = {$stok}"
                    ];
                    if ($colKatA)  { $sets[] = "`{$colKatA}` = '{$kategori}'"; }
                    if ($colKondA) { $sets[] = "`{$colKondA}` = '{$kondisi}'"; }
                    if ($colKetA)  { $sets[] = "`{$colKetA}` = '{$ket}'"; }
                    if ($colFotoA && $fotoUploaded !== '') {
                        $sets[] = "`{$colFotoA}` = '{$fotoUploaded}'";
                    }

                    if (mysqli_query($conn, "UPDATE peralatan SET " . implode(', ', $sets) . " WHERE `{$pkAlat}` = {$idEdit}")) {
                        $pesanSukses = "Data peralatan '{$namaAlat}' berhasil diperbarui (Kondisi: {$kondisi}).";
                    } else {
                        $pesanError = "Gagal memperbarui peralatan: " . mysqli_error($conn);
                    }
                }
            }
        }
    } elseif ($aksi === 'hapus') {
        $idHapus = intval($_POST['peralatan_id'] ?? 0);
        if ($idHapus > 0) {
            if (mysqli_query($conn, "DELETE FROM peralatan WHERE `{$pkAlat}` = {$idHapus}")) {
                $pesanSukses = "Data peralatan berhasil dihapus dari inventaris.";
            } else {
                $pesanError = "Gagal menghapus peralatan (mungkin masih terkait riwayat peminjaman): " . mysqli_error($conn);
            }
        }
    }
}

// =========================================================================
// 3. PENCARIAN & PENGAMBILAN DATA INVENTARIS
// =========================================================================
$cari = trim($_GET['q'] ?? '');
$whereAlat = "";
if ($cari !== '') {
    $cariEsc = mysqli_real_escape_string($conn, $cari);
    $conds = ["`{$colNamaA}` LIKE '%{$cariEsc}%'"];
    if ($colKatA)  $conds[] = "`{$colKatA}` LIKE '%{$cariEsc}%'";
    if ($colKondA) $conds[] = "`{$colKondA}` LIKE '%{$cariEsc}%'";
    $whereAlat = "WHERE " . implode(" OR ", $conds);
}

$qAlat = mysqli_query($conn, "SELECT * FROM peralatan {$whereAlat} ORDER BY `{$pkAlat}` DESC");
$totalJenisAlat = $qAlat ? mysqli_num_rows($qAlat) : 0;

$qSumUnit = mysqli_query($conn, "SELECT COALESCE(SUM(`{$colStokA}`), 0) AS total_unit FROM peralatan");
$totalSemuaUnit = $qSumUnit ? intval(mysqli_fetch_assoc($qSumUnit)['total_unit']) : 0;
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

    <!-- Banner Inventaris Peralatan -->
    <div class="welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <h1 class="h5 mb-1 font-weight-bold banner-title-calm">
                Kelola Inventaris Peralatan Sarpras
            </h1>
            <p class="mb-0 banner-sub-calm">
                Atur daftar peralatan kampus, kuota unit harian, serta status kelayakan kondisi alat.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" class="btn btn-calm-primary px-3 py-2" data-toggle="modal" data-target="#modalTambahAlat">
                <i class="fas fa-plus mr-1"></i> Tambah Peralatan Baru
            </button>
        </div>
    </div>

    <!-- Ringkasan Kuota Harian -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card stat-card-blue h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted font-weight-semibold stat-label-sm">Total Jenis Peralatan</div>
                        <div class="font-weight-bold stat-number-lg mt-1"><?= $totalJenisAlat ?> Jenis Alat</div>
                        <div class="text-muted stat-hint-xs mt-1">Tercatat dalam katalog inventaris sarpras</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-blue-soft" style="width: 46px; height: 46px;">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card stat-card-blue h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted font-weight-semibold stat-label-sm">Total Kuota Unit Harian</div>
                        <div class="font-weight-bold stat-number-lg mt-1"><?= $totalSemuaUnit ?> Unit</div>
                        <div class="text-muted stat-hint-xs mt-1">Otomatis tersedia kembali pada tanggal peminjaman berikutnya</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-blue-soft" style="width: 46px; height: 46px;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Peralatan -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
            <h6 class="m-0 font-weight-bold card-title-calm">
                <i class="fas fa-list-ul mr-2 text-primary"></i>Daftar Peralatan &amp; Kuota Harian
            </h6>
            <form method="GET" class="d-flex" style="gap: 6px;">
                <input type="text" name="q" value="<?= htmlspecialchars($cari) ?>" class="form-control form-control-sm search-input-calm"
                       placeholder="Cari nama alat / kategori / kondisi...">
                <button type="submit" class="btn btn-sm btn-primary px-3 btn-rounded-9">
                    <i class="fas fa-search"></i>
                </button>
                <?php if ($cari !== ''): ?>
                    <a href="peralatan.php" class="btn btn-sm btn-light border btn-rounded-9">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-modern table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 72px;">Foto</th>
                        <th>Nama Peralatan</th>
                        <th>Kategori</th>
                        <th class="text-center">Jumlah Kuota</th>
                        <th class="text-center">Kondisi</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($qAlat && mysqli_num_rows($qAlat) > 0):
                        while ($row = mysqli_fetch_assoc($qAlat)):
                            $idA       = intval($row[$pkAlat]);
                            $namaA     = $row[$colNamaA] ?? '-';
                            $katA      = $colKatA ? ($row[$colKatA] ?? 'Umum') : 'Umum';
                            $stokA     = intval($row[$colStokA] ?? 0);
                            $ketA      = $colKetA ? ($row[$colKetA] ?? '') : '';
                            $fotoA     = $colFotoA ? ($row[$colFotoA] ?? '') : '';

                            // Normalisasi tampilan kondisi agar tidak pernah kosong
                            $kondRaw   = $colKondA ? trim((string)($row[$colKondA] ?? '')) : 'Baik';
                            $kondTampil = ($kondRaw !== '') ? $kondRaw : 'Baik';
                            $kondLower  = strtolower($kondTampil);

                            $badgeKondClass = 'badge-success';
                            $badgeKondStyle = 'background-color:#0d9488;color:#ffffff;';
                            if (strpos($kondLower, 'perbaikan') !== false || strpos($kondLower, 'ringan') !== false) {
                                $badgeKondClass = 'badge-warning';
                                $badgeKondStyle = 'background-color:#f59e0b;color:#ffffff;';
                            } elseif (strpos($kondLower, 'rusak') !== false || strpos($kondLower, 'berat') !== false || strpos($kondLower, 'tidak') !== false) {
                                $badgeKondClass = 'badge-danger';
                                $badgeKondStyle = 'background-color:#dc2626;color:#ffffff;';
                            }

                            $payloadEdit = [
                                'id'         => $idA,
                                'nama_alat'  => $namaA,
                                'kategori'   => $katA,
                                'stok'       => $stokA,
                                'kondisi'    => $kondTampil,
                                'keterangan' => $ketA
                            ];
                    ?>
                        <tr>
                            <td>
                                <?php if ($fotoA !== '' && file_exists(__DIR__ . '/../gambar/' . $fotoA)): ?>
                                    <img src="../gambar/<?= htmlspecialchars($fotoA) ?>" class="alat-thumb-admin" alt="<?= htmlspecialchars($namaA) ?>">
                                <?php else: ?>
                                    <div class="alat-thumb-admin d-flex align-items-center justify-content-center text-muted">
                                        <i class="fas fa-box"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($namaA) ?></div>
                                <?php if ($ketA !== ''): ?>
                                    <div class="text-muted table-sub-xs text-truncate alat-desc-truncate"><?= htmlspecialchars($ketA) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="text-dark small font-weight-semibold"><?= htmlspecialchars($katA) ?></span>
                            </td>
                            <td class="text-center">
                                <span class="stok-pill stok-master"><?= $stokA ?> Unit</span>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $badgeKondClass ?> px-3 py-1" style="border-radius: 8px; font-size: 0.74rem; <?= $badgeKondStyle ?>">
                                    <?= htmlspecialchars($kondTampil) ?>
                                </span>
                            </td>
                            <td class="text-center" style="white-space: nowrap;">
                                <button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-rounded-8"
                                        title="Ubah Data Peralatan"
                                        onclick='bukaModalEditAlat(<?= json_encode($payloadEdit) ?>)'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus peralatan <?= htmlspecialchars(addslashes($namaA)) ?>?');">
                                    <input type="hidden" name="aksi_alat" value="hapus">
                                    <input type="hidden" name="peralatan_id" value="<?= $idA ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-rounded-8" title="Hapus Peralatan">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                Belum ada data peralatan yang ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH PERALATAN BARU -->
<div class="modal fade" id="modalTambahAlat" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-calm-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header text-white modal-calm-header">
                    <h6 class="modal-title font-weight-bold"><i class="fas fa-plus-circle mr-2"></i>Tambah Peralatan Baru</h6>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi_alat" value="tambah">

                    <div class="form-group">
                        <label class="small font-weight-bold text-dark">Nama Peralatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_alat" class="form-control input-calm" placeholder="Contoh: Proyektor LCD Epson" required>
                    </div>

                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label class="small font-weight-bold text-dark">Kategori</label>
                            <input type="text" name="kategori" class="form-control input-calm" placeholder="Audio / Visual / Kursi" value="Umum">
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold text-dark">Jumlah Unit</label>
                            <input type="number" name="stok" class="form-control input-calm" min="0" value="1" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold text-dark">Kondisi</label>
                            <select name="kondisi" class="form-control input-calm" required>
                                <?php foreach ($opsiKondisiStandar as $op): ?>
                                    <option value="<?= htmlspecialchars($op) ?>"><?= htmlspecialchars($op) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold text-dark">Keterangan / Kelengkapan</label>
                        <textarea name="keterangan" class="form-control input-calm" rows="2" placeholder="Contoh: Termasuk kabel HDMI, kabel power, dan tas"></textarea>
                    </div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold text-dark">Foto Peralatan (Opsional)</label>
                        <input type="file" name="gambar" class="form-control-file small" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary px-3 btn-rounded-8" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-calm-primary px-4 py-2">Simpan Peralatan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL UBAH DATA PERALATAN -->
<div class="modal fade" id="modalEditAlat" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-calm-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header text-white modal-calm-header">
                    <h6 class="modal-title font-weight-bold"><i class="fas fa-pen-to-square mr-2"></i>Ubah Data Peralatan</h6>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi_alat" value="ubah">
                    <input type="hidden" name="peralatan_id" id="edit_id">

                    <div class="form-group">
                        <label class="small font-weight-bold text-dark">Nama Peralatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_alat" id="edit_nama_alat" class="form-control input-calm" required>
                    </div>

                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label class="small font-weight-bold text-dark">Kategori</label>
                            <input type="text" name="kategori" id="edit_kategori" class="form-control input-calm">
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold text-dark">Jumlah Unit</label>
                            <input type="number" name="stok" id="edit_stok" class="form-control input-calm" min="0" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold text-dark">Kondisi</label>
                            <select name="kondisi" id="edit_kondisi" class="form-control input-calm" required>
                                <?php foreach ($opsiKondisiStandar as $op): ?>
                                    <option value="<?= htmlspecialchars($op) ?>"><?= htmlspecialchars($op) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold text-dark">Keterangan / Kelengkapan</label>
                        <textarea name="keterangan" id="edit_keterangan" class="form-control input-calm" rows="2"></textarea>
                    </div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold text-dark">Ganti Foto (Kosongkan jika tetap)</label>
                        <input type="file" name="gambar" class="form-control-file small" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary px-3 btn-rounded-8" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-calm-primary px-4 py-2">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function bukaModalEditAlat(data) {
    document.getElementById('edit_id').value         = data.id;
    document.getElementById('edit_nama_alat').value  = data.nama_alat;
    document.getElementById('edit_kategori').value   = data.kategori;
    document.getElementById('edit_stok').value       = data.stok;
    document.getElementById('edit_keterangan').value = data.keterangan || '';

    const selectKondisi = document.getElementById('edit_kondisi');
    const targetKond = (data.kondisi || 'Baik').trim();
    let ditemukan = false;

    // Cocokkan tanpa peduli huruf besar/kecil
    for (let i = 0; i < selectKondisi.options.length; i++) {
        if (selectKondisi.options[i].value.toLowerCase() === targetKond.toLowerCase()) {
            selectKondisi.selectedIndex = i;
            ditemukan = true;
            break;
        }
    }

    // Jika database punya nilai kondisi kustom lain, tambahkan otomatis ke dropdown agar tidak kosong
    if (!ditemukan && targetKond !== '') {
        const optBaru = document.createElement('option');
        optBaru.value = targetKond;
        optBaru.text  = targetKond;
        selectKondisi.add(optBaru);
        selectKondisi.value = targetKond;
    } else if (!ditemukan) {
        selectKondisi.value = 'Baik';
    }

    $('#modalEditAlat').modal('show');
}
</script>

<?php include '../includes_admin/footer.php'; ?>