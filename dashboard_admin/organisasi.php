<?php
include '../includes_admin/header.php';

// =========================================================================
// 1. DETEKSI STRUKTUR KOLOM TABEL USER (GUNAKAN KOLOM `status` ENUM ASLI)
// =========================================================================
$kolomUser = [];
$qCu = mysqli_query($conn, "SHOW COLUMNS FROM user");
if ($qCu) {
    while ($r = mysqli_fetch_assoc($qCu)) {
        $kolomUser[] = $r['Field'];
    }
}

$pkUser    = in_array('id', $kolomUser) ? 'id' : 'user_id';
$colNamaU  = in_array('nama', $kolomUser) ? 'nama' : (in_array('nama_organisasi', $kolomUser) ? 'nama_organisasi' : 'username');
$colUserU  = in_array('username', $kolomUser) ? 'username' : 'email';
$colEmailU = in_array('gmail', $kolomUser) ? 'gmail' : (in_array('email', $kolomUser) ? 'email' : null);
$colPassU  = in_array('password', $kolomUser) ? 'password' : 'pass';
$colRoleU  = in_array('role', $kolomUser) ? 'role' : null;
$colTelpU  = in_array('no_hp', $kolomUser) ? 'no_hp' : (in_array('telepon', $kolomUser) ? 'telepon' : null);

// Bersihkan kolom duplikat `status_akun` jika sempat terbuat agar hanya memakai `status`
if (in_array('status_akun', $kolomUser)) {
    @mysqli_query($conn, "ALTER TABLE user DROP COLUMN status_akun");
}

$pesanSukses = '';
$pesanError  = '';

// =========================================================================
// 2. PROSES TAMBAH / UBAH / TOGGLE STATUS / HAPUS AKUN ORGANISASI
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_org'])) {
    $aksi = trim($_POST['aksi_org']);

    if ($aksi === 'toggle_status') {
        $idTarget   = intval($_POST['user_id'] ?? 0);
        $statusBaru = ($_POST['status_baru'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';
        if ($idTarget > 0) {
            if (mysqli_query($conn, "UPDATE user SET `status` = '{$statusBaru}' WHERE `{$pkUser}` = {$idTarget}")) {
                $labelSt = ($statusBaru === 'aktif') ? 'Aktif (Mahasiswa dapat login)' : 'Tidak Aktif (Akses login diblokir)';
                $pesanSukses = "Status akun organisasi berhasil diubah menjadi {$labelSt}.";
            } else {
                $pesanError = "Gagal mengubah status akun: " . mysqli_error($conn);
            }
        }
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $idEdit     = intval($_POST['user_id'] ?? 0);
        $namaOrg    = mysqli_real_escape_string($conn, trim($_POST['nama_organisasi'] ?? ''));
        $username   = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
        $email      = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
        $noHp       = mysqli_real_escape_string($conn, trim($_POST['no_hp'] ?? ''));
        $password   = trim($_POST['password'] ?? '');
        $statusIn   = trim($_POST['status'] ?? 'aktif');
        $statusAkun = in_array($statusIn, ['aktif', 'nonaktif', 'belum_aktif']) ? $statusIn : 'aktif';

        if ($namaOrg === '' || $username === '') {
            $pesanError = "Nama organisasi dan username wajib diisi.";
        } else {
            // Cek duplikat username
            $whereDup = "`{$colUserU}` = '{$username}'" . ($aksi === 'ubah' ? " AND `{$pkUser}` != {$idEdit}" : "");
            $qDup = mysqli_query($conn, "SELECT `{$pkUser}` FROM user WHERE {$whereDup} LIMIT 1");
            if ($qDup && mysqli_num_rows($qDup) > 0) {
                $pesanError = "Username '{$username}' sudah digunakan oleh akun lain.";
            } else {
                if ($aksi === 'tambah') {
                    // Jika status 'belum_aktif', password boleh dikosongkan agar mahasiswa aktivasi sendiri lewat aktivasi.php
                    if ($statusAkun !== 'belum_aktif' && $password === '') {
                        $pesanError = "Password wajib diisi jika status akun langsung Aktif atau Nonaktif.";
                    } else {
                        $passHash = ($password !== '') ? mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT)) : '';
                        $fields = ["`{$colNamaU}`", "`{$colUserU}`", "`{$colPassU}`", "`status`"];
                        $values = ["'{$namaOrg}'", "'{$username}'", "'{$passHash}'", "'{$statusAkun}'"];

                        if ($colEmailU) { $fields[] = "`{$colEmailU}`"; $values[] = "'{$email}'"; }
                        if ($colTelpU)  { $fields[] = "`{$colTelpU}`";  $values[] = "'{$noHp}'"; }
                        if ($colRoleU)  { $fields[] = "`{$colRoleU}`";  $values[] = "'pengguna'"; }

                        if (mysqli_query($conn, "INSERT INTO user (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")")) {
                            $pesanSukses = "Akun organisasi '{$namaOrg}' berhasil ditambahkan.";
                        } else {
                            $pesanError = "Gagal menambah akun: " . mysqli_error($conn);
                        }
                    }
                } else {
                    $sets = [
                        "`{$colNamaU}` = '{$namaOrg}'",
                        "`{$colUserU}` = '{$username}'",
                        "`status` = '{$statusAkun}'"
                    ];
                    if ($colEmailU) { $sets[] = "`{$colEmailU}` = '{$email}'"; }
                    if ($colTelpU)  { $sets[] = "`{$colTelpU}` = '{$noHp}'"; }
                    if ($password !== '') {
                        $passHash = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));
                        $sets[] = "`{$colPassU}` = '{$passHash}'";
                    }

                    if (mysqli_query($conn, "UPDATE user SET " . implode(', ', $sets) . " WHERE `{$pkUser}` = {$idEdit}")) {
                        $pesanSukses = "Data akun organisasi '{$namaOrg}' berhasil diperbarui.";
                    } else {
                        $pesanError = "Gagal memperbarui akun: " . mysqli_error($conn);
                    }
                }
            }
        }
    } elseif ($aksi === 'hapus') {
        $idHapus = intval($_POST['user_id'] ?? 0);
        if ($idHapus > 0) {
            if (mysqli_query($conn, "DELETE FROM user WHERE `{$pkUser}` = {$idHapus}")) {
                $pesanSukses = "Akun organisasi berhasil dihapus.";
            } else {
                $pesanError = "Gagal menghapus akun (akun masih memiliki riwayat transaksi): " . mysqli_error($conn);
            }
        }
    }
}

// =========================================================================
// 3. FILTER & AMBIL DATA ORGANISASI MAHASISWA
// =========================================================================
$cari = trim($_GET['q'] ?? '');
$conds = [];
if ($colRoleU) {
    $conds[] = "LOWER(TRIM(`{$colRoleU}`)) NOT IN ('admin', 'administrator', 'sarpras')";
}
if ($cari !== '') {
    $cariEsc = mysqli_real_escape_string($conn, $cari);
    $sub = ["`{$colNamaU}` LIKE '%{$cariEsc}%'", "`{$colUserU}` LIKE '%{$cariEsc}%'"];
    if ($colEmailU) $sub[] = "`{$colEmailU}` LIKE '%{$cariEsc}%'";
    $conds[] = "(" . implode(" OR ", $sub) . ")";
}

$whereOrg = count($conds) > 0 ? "WHERE " . implode(" AND ", $conds) : "";
$qOrg = mysqli_query($conn, "SELECT * FROM user {$whereOrg} ORDER BY `{$pkUser}` DESC");

// Hitung statistik akun aktif vs tidak aktif / belum aktif
$whereRoleOnly = $colRoleU ? "WHERE LOWER(TRIM(`{$colRoleU}`)) NOT IN ('admin', 'administrator', 'sarpras')" : "WHERE 1=1";
$qStatAktif = mysqli_query($conn, "
    SELECT 
        SUM(CASE WHEN `status` = 'aktif' THEN 1 ELSE 0 END) AS jml_aktif,
        SUM(CASE WHEN `status` != 'aktif' THEN 1 ELSE 0 END) AS jml_nonaktif
    FROM user {$whereRoleOnly}
");
$statRow = $qStatAktif ? mysqli_fetch_assoc($qStatAktif) : ['jml_aktif' => 0, 'jml_nonaktif' => 0];
$totalAktif    = intval($statRow['jml_aktif'] ?? 0);
$totalNonaktif = intval($statRow['jml_nonaktif'] ?? 0);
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

    <!-- Banner Halaman -->
    <div class="welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <h1 class="h5 mb-1 font-weight-bold banner-title-calm">
                Kelola Akun Organisasi Mahasiswa
            </h1>
            <p class="mb-0 banner-sub-calm">
                Atur hak akses login organisasi (BEM, HIMA, UKM). Hanya akun berstatus <b>Aktif</b> yang dapat masuk ke sistem SIPEKA.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" class="btn btn-calm-primary px-3 py-2" data-toggle="modal" data-target="#modalTambahOrg">
                <i class="fas fa-user-plus mr-1"></i> Tambah Akun Organisasi
            </button>
        </div>
    </div>

    <!-- Ringkasan Status Akun -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card stat-card-blue h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted font-weight-semibold stat-label-sm">Akun Organisasi Aktif</div>
                        <div class="font-weight-bold stat-number-lg mt-1" style="color: #0d9488;"><?= $totalAktif ?> Organisasi</div>
                        <div class="text-muted stat-hint-xs mt-1">Dapat login dan mengajukan peminjaman alat</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background: #ccfbf1; color: #0f766e;">
                        <i class="fas fa-toggle-on fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card stat-card-blue h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted font-weight-semibold stat-label-sm">Akun Tidak Aktif / Belum Aktivasi</div>
                        <div class="font-weight-bold stat-number-lg mt-1" style="color: #dc2626;"><?= $totalNonaktif ?> Organisasi</div>
                        <div class="text-muted stat-hint-xs mt-1">Akses login diblokir atau menunggu aktivasi password</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background: #fee2e2; color: #b91c1c;">
                        <i class="fas fa-toggle-off fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Organisasi -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
            <h6 class="m-0 font-weight-bold card-title-calm">
                <i class="fas fa-users mr-2 text-primary"></i>Daftar Akun Organisasi &amp; Status Akses
            </h6>
            <form method="GET" class="d-flex" style="gap: 6px;">
                <input type="text" name="q" value="<?= htmlspecialchars($cari) ?>" class="form-control form-control-sm search-input-calm"
                       placeholder="Cari nama organisasi / akun...">
                <button type="submit" class="btn btn-sm btn-primary px-3 btn-rounded-9">
                    <i class="fas fa-search"></i>
                </button>
                <?php if ($cari !== ''): ?>
                    <a href="organisasi.php" class="btn btn-sm btn-light border btn-rounded-9">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-modern table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px;" class="text-center">No</th>
                        <th>Nama Organisasi</th>
                        <th>Username / Akun</th>
                        <?php if ($colEmailU): ?><th>Email</th><?php endif; ?>
                        <th class="text-center">Status Akun</th>
                        <th class="text-center" style="width: 190px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($qOrg && mysqli_num_rows($qOrg) > 0):
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($qOrg)):
                            $idU      = intval($row[$pkUser]);
                            $namaU    = $row[$colNamaU] ?? '-';
                            $userU    = $row[$colUserU] ?? '-';
                            $emailU   = $colEmailU ? ($row[$colEmailU] ?? '-') : '';
                            $telpU    = $colTelpU ? ($row[$colTelpU] ?? '') : '';
                            $stAkun   = strtolower(trim($row['status'] ?? 'aktif'));
                            $isAktif  = ($stAkun === 'aktif');

                            $payloadEdit = [
                                'id'              => $idU,
                                'nama_organisasi' => $namaU,
                                'username'        => $userU,
                                'email'           => $emailU !== '-' ? $emailU : '',
                                'no_hp'           => $telpU,
                                'status'          => in_array($stAkun, ['aktif', 'nonaktif', 'belum_aktif']) ? $stAkun : 'aktif'
                            ];
                    ?>
                        <tr>
                            <td class="text-center text-muted"><?= $no++ ?></td>
                            <td>
                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($namaU) ?></div>
                                <?php if ($telpU !== ''): ?>
                                    <div class="text-muted table-sub-xs"><i class="fab fa-whatsapp mr-1 text-success"></i><?= htmlspecialchars($telpU) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="font-weight-semibold text-dark"><?= htmlspecialchars($userU) ?></td>
                            <?php if ($colEmailU): ?>
                                <td class="text-muted small"><?= htmlspecialchars($emailU) ?></td>
                            <?php endif; ?>
                            <td class="text-center">
                                <?php if ($stAkun === 'aktif'): ?>
                                    <span class="badge px-3 py-1" style="background-color: #d1fae5; color: #065f46; border-radius: 999px; font-size: 0.75rem; font-weight: 700;">
                                        <i class="fas fa-circle mr-1" style="font-size: 0.5rem; vertical-align: middle;"></i> Aktif
                                    </span>
                                <?php elseif ($stAkun === 'belum_aktif'): ?>
                                    <span class="badge px-3 py-1" style="background-color: #fef3c7; color: #92400e; border-radius: 999px; font-size: 0.75rem; font-weight: 700;">
                                        <i class="fas fa-clock mr-1" style="font-size: 0.65rem;"></i> Belum Aktivasi
                                    </span>
                                <?php else: ?>
                                    <span class="badge px-3 py-1" style="background-color: #fee2e2; color: #991b1b; border-radius: 999px; font-size: 0.75rem; font-weight: 700;">
                                        <i class="fas fa-ban mr-1" style="font-size: 0.65rem;"></i> Tidak Aktif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" style="white-space: nowrap;">
                                <!-- 1. Tombol Sakelar Aktif / Nonaktif Akun -->
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="aksi_org" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?= $idU ?>">
                                    <input type="hidden" name="status_baru" value="<?= $isAktif ? 'nonaktif' : 'aktif' ?>">
                                    <?php if ($isAktif): ?>
                                        <button type="submit" class="btn btn-sm btn-outline-success mr-1 btn-rounded-8"
                                                title="Akun Aktif — Klik untuk Menonaktifkan"
                                                onclick="return confirm('Nonaktifkan akun <?= htmlspecialchars(addslashes($namaU)) ?>? Mahasiswa tidak akan bisa login selama status Tidak Aktif.');">
                                            <i class="fas fa-toggle-on"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-sm btn-outline-warning mr-1 btn-rounded-8"
                                                title="Akun Tidak Aktif — Klik untuk Mengaktifkan">
                                            <i class="fas fa-toggle-off"></i>
                                        </button>
                                    <?php endif; ?>
                                </form>

                                <!-- 2. Tombol Edit Data Organisasi (Ikon Pensil Murni) -->
                                <button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-rounded-8"
                                        title="Edit Data Organisasi"
                                        onclick='bukaModalEditOrg(<?= json_encode($payloadEdit) ?>)'>
                                    <i class="fas fa-pen"></i>
                                </button>

                                <!-- 3. Tombol Hapus Akun -->
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus akun organisasi <?= htmlspecialchars(addslashes($namaU)) ?>?');">
                                    <input type="hidden" name="aksi_org" value="hapus">
                                    <input type="hidden" name="user_id" value="<?= $idU ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-rounded-8" title="Hapus Akun">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr>
                            <td colspan="<?= $colEmailU ? 6 : 5 ?>" class="text-center text-muted py-5">
                                Belum ada data akun organisasi yang ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH AKUN ORGANISASI -->
<div class="modal fade" id="modalTambahOrg" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-calm-content">
            <form method="POST">
                <div class="modal-header text-white modal-calm-header">
                    <h6 class="modal-title font-weight-bold"><i class="fas fa-user-plus mr-2"></i>Tambah Akun Organisasi</h6>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi_org" value="tambah">

                    <div class="form-group">
                        <label class="small font-weight-bold text-dark">Nama Organisasi <span class="text-danger">*</span></label>
                        <input type="text" name="nama_organisasi" class="form-control input-calm" placeholder="Contoh: BEM Universitas BTH / HIMA SI" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">Username Login <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control input-calm" placeholder="Contoh: bem_bth" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">Status Akun <span class="text-danger">*</span></label>
                            <select name="status" class="form-control input-calm">
                                <option value="aktif">Aktif (Langsung Bisa Login)</option>
                                <option value="belum_aktif">Belum Aktivasi (Aktivasi Mandiri)</option>
                                <option value="nonaktif">Tidak Aktif (Diblokir)</option>
                            </select>
                        </div>
                    </div>

                    <?php if ($colEmailU || $colTelpU): ?>
                    <div class="row">
                        <?php if ($colEmailU): ?>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">Email Organisasi</label>
                            <input type="email" name="email" class="form-control input-calm" placeholder="organisasi@bth.ac.id">
                        </div>
                        <?php endif; ?>
                        <?php if ($colTelpU): ?>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">No. WhatsApp PJ</label>
                            <input type="text" name="no_hp" class="form-control input-calm" placeholder="0812xxxxxxxx">
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold text-dark">Password Awal <span class="text-muted font-weight-normal">(Kosongkan jika status Belum Aktivasi)</span></label>
                        <input type="password" name="password" class="form-control input-calm" placeholder="Masukkan password login">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary px-3 btn-rounded-8" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-calm-primary px-4 py-2">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL UBAH AKUN ORGANISASI -->
<div class="modal fade" id="modalEditOrg" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-calm-content">
            <form method="POST">
                <div class="modal-header text-white modal-calm-header">
                    <h6 class="modal-title font-weight-bold"><i class="fas fa-pen mr-2"></i>Edit Data &amp; Status Akun Organisasi</h6>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi_org" value="ubah">
                    <input type="hidden" name="user_id" id="edit_org_id">

                    <div class="form-group">
                        <label class="small font-weight-bold text-dark">Nama Organisasi <span class="text-danger">*</span></label>
                        <input type="text" name="nama_organisasi" id="edit_org_nama" class="form-control input-calm" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">Username Login <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="edit_org_username" class="form-control input-calm" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">Status Akun <span class="text-danger">*</span></label>
                            <select name="status" id="edit_org_status" class="form-control input-calm">
                                <option value="aktif">Aktif (Bisa Login)</option>
                                <option value="belum_aktif">Belum Aktivasi (Aktivasi Mandiri)</option>
                                <option value="nonaktif">Tidak Aktif (Tidak Bisa Login)</option>
                            </select>
                        </div>
                    </div>

                    <?php if ($colEmailU || $colTelpU): ?>
                    <div class="row">
                        <?php if ($colEmailU): ?>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">Email Organisasi</label>
                            <input type="email" name="email" id="edit_org_email" class="form-control input-calm">
                        </div>
                        <?php endif; ?>
                        <?php if ($colTelpU): ?>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold text-dark">No. WhatsApp PJ</label>
                            <input type="text" name="no_hp" id="edit_org_hp" class="form-control input-calm">
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold text-dark">Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" class="form-control input-calm" placeholder="Isi hanya jika ingin mengganti password">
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
function bukaModalEditOrg(data) {
    document.getElementById('edit_org_id').value       = data.id;
    document.getElementById('edit_org_nama').value     = data.nama_organisasi;
    document.getElementById('edit_org_username').value = data.username;
    document.getElementById('edit_org_status').value   = data.status || 'aktif';

    const elEmail = document.getElementById('edit_org_email');
    if (elEmail) elEmail.value = data.email || '';

    const elHp = document.getElementById('edit_org_hp');
    if (elHp) elHp.value = data.no_hp || '';

    $('#modalEditOrg').modal('show');
}
</script>

<?php include '../includes_admin/footer.php'; ?>