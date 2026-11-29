<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'pengguna') {
    header("Location: ../index.php?pesan=belum_login");
    exit;
}

$user_id     = intval($_SESSION['id']);
$pesanSukses = '';
$detailUbah  = [];
$pesanError  = '';

// 1. Deteksi Primary Key asli tabel `user`
$kolomId = 'id';
$qPk = mysqli_query($conn, "SHOW KEYS FROM user WHERE Key_name = 'PRIMARY'");
if ($qPk && $rowPk = mysqli_fetch_assoc($qPk)) {
    $kolomId = $rowPk['Column_name'];
}

// 2. Deteksi seluruh kolom pada tabel `user`
$kolomUser = [];
$qCols = mysqli_query($conn, "SHOW COLUMNS FROM user");
if ($qCols) {
    while ($c = mysqli_fetch_assoc($qCols)) {
        $kolomUser[] = $c['Field'];
    }
}

$kolomNama = 'nama';
foreach (['nama', 'nama_organisasi', 'nama_lengkap', 'name'] as $k) {
    if (in_array($k, $kolomUser)) {
        $kolomNama = $k;
        break;
    }
}

$kolomKontakAkun = null;
foreach (['email', 'username'] as $k) {
    if (in_array($k, $kolomUser)) {
        $kolomKontakAkun = $k;
        break;
    }
}

$kolomTelp = null;
foreach (['no_hp', 'no_telp', 'telepon', 'hp', 'no_wa', 'kontak'] as $k) {
    if (in_array($k, $kolomUser)) {
        $kolomTelp = $k;
        break;
    }
}

$kolomGambar = null;
foreach (['gambar', 'foto', 'logo', 'avatar', 'foto_profil'] as $k) {
    if (in_array($k, $kolomUser)) {
        $kolomGambar = $k;
        break;
    }
}

// Pastikan kolom gambar tersedia di tabel user
if (!$kolomGambar) {
    if (mysqli_query($conn, "ALTER TABLE user ADD COLUMN gambar VARCHAR(255) NULL")) {
        $kolomGambar = 'gambar';
    }
}

// 3. PROSES SIMPAN PERUBAHAN PROFIL & LOGO ORGANISASI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama_baru  = trim($_POST['nama'] ?? '');
    $akun_baru  = trim($_POST['email'] ?? '');
    $no_hp_baru = trim($_POST['no_hp'] ?? '');
    $hapus_foto = ($_POST['hapus_foto'] ?? '0') === '1';

    if ($nama_baru === '') {
        $pesanError = "Nama organisasi wajib diisi.";
    } else {
        $qLama    = mysqli_query($conn, "SELECT * FROM user WHERE `{$kolomId}` = {$user_id} LIMIT 1");
        $dataLama = $qLama ? mysqli_fetch_assoc($qLama) : null;

        if (!$dataLama) {
            $pesanError = "Data akun pengguna tidak ditemukan di database.";
        } else {
            // Cek duplikasi email / username
            if ($kolomKontakAkun && $akun_baru !== '') {
                $akunEsc = mysqli_real_escape_string($conn, $akun_baru);
                $qCekDup = mysqli_query($conn, "SELECT `{$kolomId}` FROM user WHERE `{$kolomKontakAkun}` = '{$akunEsc}' AND `{$kolomId}` != {$user_id}");
                if ($qCekDup && mysqli_num_rows($qCekDup) > 0) {
                    $pesanError = ucfirst($kolomKontakAkun) . " '{$akun_baru}' sudah digunakan oleh akun lain.";
                }
            }

            $folderGambar = __DIR__ . '/../gambar/';
            if (!is_dir($folderGambar)) {
                @mkdir($folderGambar, 0777, true);
            }

            $namaFileBaru = $kolomGambar ? ($dataLama[$kolomGambar] ?? '') : '';
            $fotoDiganti  = false;

            // Hapus foto lama jika tombol hapus ditekan
            if (empty($pesanError) && $hapus_foto && $namaFileBaru !== '') {
                if (file_exists($folderGambar . $namaFileBaru)) {
                    @unlink($folderGambar . $namaFileBaru);
                }
                $namaFileBaru = '';
                $fotoDiganti  = true;
            }

            // Unggah logo/foto baru jika dipilih
            if (empty($pesanError) && isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
                    $pesanError = "Gagal mengunggah foto (Kode Error: " . $_FILES['gambar']['error'] . ").";
                } else {
                    $ext        = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];

                    if (!in_array($ext, $allowedExt)) {
                        $pesanError = "Format logo/foto harus JPG, JPEG, PNG, atau WEBP.";
                    } elseif ($_FILES['gambar']['size'] > 2 * 1024 * 1024) {
                        $pesanError = "Ukuran file logo maksimal 2 MB.";
                    } else {
                        $namaFileUpload = 'org_' . $user_id . '_' . time() . '.' . $ext;
                        $tujuanUpload   = $folderGambar . $namaFileUpload;

                        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuanUpload)) {
                            if ($namaFileBaru !== '' && file_exists($folderGambar . $namaFileBaru)) {
                                @unlink($folderGambar . $namaFileBaru);
                            }
                            $namaFileBaru = $namaFileUpload;
                            $fotoDiganti  = true;
                        } else {
                            $pesanError = "Gagal menyimpan file ke folder gambar/.";
                        }
                    }
                }
            }

            // Eksekusi UPDATE ke database
            if (empty($pesanError)) {
                $setParts   = [];
                $setParts[] = "`{$kolomNama}` = '" . mysqli_real_escape_string($conn, $nama_baru) . "'";
                if (($dataLama[$kolomNama] ?? '') !== $nama_baru) {
                    $detailUbah[] = "Nama Organisasi";
                }

                if ($kolomKontakAkun && $akun_baru !== '') {
                    $setParts[] = "`{$kolomKontakAkun}` = '" . mysqli_real_escape_string($conn, $akun_baru) . "'";
                    if (($dataLama[$kolomKontakAkun] ?? '') !== $akun_baru) {
                        $detailUbah[] = ucfirst($kolomKontakAkun);
                    }
                }

                if ($kolomTelp) {
                    $setParts[] = "`{$kolomTelp}` = '" . mysqli_real_escape_string($conn, $no_hp_baru) . "'";
                    if (($dataLama[$kolomTelp] ?? '') !== $no_hp_baru) {
                        $detailUbah[] = "Nomor WhatsApp";
                    }
                }

                if ($kolomGambar) {
                    $setParts[] = "`{$kolomGambar}` = '" . mysqli_real_escape_string($conn, $namaFileBaru) . "'";
                    if ($fotoDiganti) {
                        $detailUbah[] = "Logo Organisasi";
                    }
                }

                $sqlUpdate = "UPDATE user SET " . implode(', ', $setParts) . " WHERE `{$kolomId}` = {$user_id}";
                if (mysqli_query($conn, $sqlUpdate)) {
                    $_SESSION['nama']   = $nama_baru;
                    $_SESSION['gambar'] = $namaFileBaru;

                    if (count($detailUbah) > 0) {
                        $pesanSukses = "Profil berhasil diperbarui! Perubahan disimpan pada: " . implode(", ", $detailUbah) . ".";
                    } else {
                        $pesanSukses = "Data profil telah disimpan.";
                    }
                } else {
                    $pesanError = "Gagal memperbarui profil: " . mysqli_error($conn);
                }
            }
        }
    }
}

// 4. PROSES UBAH KATA SANDI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_password'])) {
    $pass_lama = $_POST['password_lama'] ?? '';
    $pass_baru = $_POST['password_baru'] ?? '';
    $pass_konf = $_POST['konfirmasi_password'] ?? '';

    $qUser    = mysqli_query($conn, "SELECT password FROM user WHERE `{$kolomId}` = {$user_id} LIMIT 1");
    $dataPass = $qUser ? mysqli_fetch_assoc($qUser) : null;

    $hashDb    = $dataPass['password'] ?? '';
    $cocokLama = password_verify($pass_lama, $hashDb) || ($pass_lama === $hashDb) || (md5($pass_lama) === $hashDb);

    if (!$cocokLama) {
        $pesanError = "Kata sandi saat ini tidak sesuai.";
    } elseif (strlen($pass_baru) < 6) {
        $pesanError = "Kata sandi baru minimal harus terdiri dari 6 karakter.";
    } elseif ($pass_baru !== $pass_konf) {
        $pesanError = "Konfirmasi kata sandi baru tidak cocok.";
    } else {
        $hashBaru = mysqli_real_escape_string($conn, password_hash($pass_baru, PASSWORD_DEFAULT));
        if (mysqli_query($conn, "UPDATE user SET password = '{$hashBaru}' WHERE `{$kolomId}` = {$user_id}")) {
            $pesanSukses = "Kata sandi akun berhasil diganti! Gunakan kata sandi baru pada login berikutnya.";
        } else {
            $pesanError = "Gagal mengganti kata sandi: " . mysqli_error($conn);
        }
    }
}

// Muat Header SETELAH proses POST selesai agar Topbar langsung menampilkan foto & nama terbaru
include '../includes_pengguna/header.php';

// Ambil data terbaru untuk ditampilkan pada form
$qProfil = mysqli_query($conn, "SELECT * FROM user WHERE `{$kolomId}` = {$user_id} LIMIT 1");
$profil  = $qProfil ? mysqli_fetch_assoc($qProfil) : [];

$namaUser  = $profil[$kolomNama] ?? $_SESSION['nama'];
$akunUser  = $kolomKontakAkun ? ($profil[$kolomKontakAkun] ?? '-') : '-';
$noHpUser  = $kolomTelp ? ($profil[$kolomTelp] ?? '') : '';
$fotoUser  = $kolomGambar ? ($profil[$kolomGambar] ?? '') : '';
$adaFotoPr = ($fotoUser !== '' && file_exists(__DIR__ . "/../gambar/" . $fotoUser));
$urlFotoPr = $adaFotoPr ? ('../gambar/' . htmlspecialchars($fotoUser) . '?v=' . time()) : '';

$_SESSION['gambar'] = $fotoUser;

$kataNama = preg_split('/\s+/', trim($namaUser));
$inisial  = strtoupper(substr($kataNama[0], 0, 1) . (isset($kataNama[1]) ? substr($kataNama[1], 0, 1) : substr($kataNama[0], 1, 1)));

// 5. Hitung ringkasan statistik peminjaman organisasi
$kolomPinjam = [];
$qColsP = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman");
if ($qColsP) {
    while ($cp = mysqli_fetch_assoc($qColsP)) {
        $kolomPinjam[] = $cp['Field'];
    }
}
$fkUserPinjam = in_array('user_id', $kolomPinjam) ? 'user_id' : (in_array('id_user', $kolomPinjam) ? 'id_user' : 'user_id');

$qRingkas = mysqli_query($conn, "
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN LOWER(TRIM(status)) IN ('diterima', 'disetujui', 'dipinjam', 'aktif', 'approved', 'dikembalikan', 'selesai') THEN 1 ELSE 0 END) AS disetujui,
        SUM(CASE WHEN LOWER(TRIM(status)) IN ('menunggu', 'pending', '') THEN 1 ELSE 0 END) AS menunggu
    FROM peminjaman 
    WHERE `{$fkUserPinjam}` = {$user_id}
");
$ringkas = $qRingkas ? mysqli_fetch_assoc($qRingkas) : ['total' => 0, 'disetujui' => 0, 'menunggu' => 0];
$ringkas['total']     = intval($ringkas['total'] ?? 0);
$ringkas['disetujui'] = intval($ringkas['disetujui'] ?? 0);
$ringkas['menunggu']  = intval($ringkas['menunggu'] ?? 0);

// 6. Ambil pengaturan sistem dinamis dari Admin (jika ada)
$aturanSistem = [
    'min_hari_sebelum' => 1,
    'maks_hari_pinjam' => 3,
    'jam_operasional'  => 'Senin - Jumat, 08.00 - 16.00 WIB',
    'wa_admin'         => ''
];
$cekTblSet = mysqli_query($conn, "SHOW TABLES LIKE 'pengaturan_sistem'");
if ($cekTblSet && mysqli_num_rows($cekTblSet) > 0) {
    $qSet = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
    if ($qSet && $rowSet = mysqli_fetch_assoc($qSet)) {
        $aturanSistem = array_merge($aturanSistem, $rowSet);
    }
}
?>

<link href="../assets/css/profil.css?v=4" rel="stylesheet">

<!-- Toast Pemberitahuan Melayang -->
<?php if ($pesanSukses !== ''): ?>
<div id="profileToastNotif" class="profile-toast-notif shadow-lg">
    <div class="d-flex align-items-start">
        <div class="toast-icon-success mr-3">
            <i class="fas fa-check"></i>
        </div>
        <div class="flex-grow-1">
            <div class="font-weight-bold" style="color: #1e3a5f; font-size: 0.84rem;">Perubahan Berhasil Disimpan</div>
            <div style="color: #475569; font-size: 0.75rem; line-height: 1.4; margin-top: 2px;">
                <?= htmlspecialchars($pesanSukses); ?>
            </div>
        </div>
        <button type="button" class="btn-close-toast ml-2" onclick="tutupToastProfil()" aria-label="Tutup">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>
<?php endif; ?>

<div class="container-fluid px-4 pb-5" id="container-wrapper">
    <!-- Banner Header Halaman -->
    <div class="welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <h1 class="h5 mb-1 font-weight-bold" style="color: #1e3a5f; font-size: 1.08rem;">
                Profil Organisasi &amp; Panduan SIPEKA
            </h1>
            <p class="mb-0" style="color: #334155; font-size: 0.78rem;">
                Kelola logo, identitas organisasi, kata sandi akun, serta pelajari alur peminjaman sarana &amp; prasarana Universitas BTH.
            </p>
        </div>
        <div class="mt-2 mt-md-0 d-flex" style="gap: 8px;">
            <a href="#sectionPanduan" class="btn btn-sm font-weight-bold px-3 py-2 shadow-sm" style="background-color: #ffffff; color: #1e3a5f; border: 1px solid #bfdbfe; border-radius: 10px; font-size: 0.76rem;">
                <i class="fas fa-book-open mr-1" style="color: #2b6cb0;"></i> Panduan Penggunaan
            </a>
            <a href="index.php" class="btn btn-sm font-weight-bold px-3 py-2 text-white shadow-sm" style="background-color: #2b6cb0; border-radius: 10px; font-size: 0.76rem;">
                <i class="fas fa-arrow-left mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Alert Banner Konfirmasi -->
    <?php if ($pesanSukses !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" style="background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important; border-radius: 12px; font-size: 0.8rem;" role="alert">
            <i class="fas fa-check-circle mr-2 text-success"></i>
            <strong>Berhasil!</strong> <?= htmlspecialchars($pesanSukses); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if ($pesanError !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" style="background-color: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important; border-radius: 12px; font-size: 0.8rem;" role="alert">
            <i class="fas fa-exclamation-circle mr-2 text-danger"></i>
            <strong>Perhatian!</strong> <?= htmlspecialchars($pesanError); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- BARIS 1: PROFIL & PENGATURAN AKUN -->
    <div class="row">
        <!-- Kolom Kiri: Kartu Ringkasan Organisasi -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="profile-cover"></div>
                <div class="card-body text-center pt-0 px-4 pb-4">
                    <div class="profile-avatar-wrap" style="cursor: pointer;" onclick="document.getElementById('inputFotoProfil').click()" title="Klik untuk ganti logo organisasi">
                        <?php if ($adaFotoPr): ?>
                            <img src="<?= $urlFotoPr ?>"
                                 id="previewAvatarImg"
                                 class="profile-avatar-circle"
                                 style="object-fit: cover;"
                                 alt="Logo Organisasi">
                            <div id="previewAvatarInisial" class="profile-avatar-circle d-none">
                                <?= htmlspecialchars($inisial); ?>
                            </div>
                        <?php else: ?>
                            <img src="" id="previewAvatarImg" class="profile-avatar-circle d-none" style="object-fit: cover;" alt="Logo Organisasi">
                            <div id="previewAvatarInisial" class="profile-avatar-circle">
                                <?= htmlspecialchars($inisial); ?>
                            </div>
                        <?php endif; ?>

                        <button type="button" onclick="event.stopPropagation(); document.getElementById('inputFotoProfil').click();" class="btn-upload-avatar mb-0 border-0" title="Pilih Logo Organisasi Baru">
                            <i class="fas fa-camera"></i>
                        </button>
                    </div>

                    <div id="badgeFotoDipilih" class="mt-2 d-none">
                        <span class="badge badge-info px-2 py-1" style="font-size: 0.68rem;">
                            <i class="fas fa-image mr-1"></i> Foto baru siap disimpan
                        </span>
                    </div>

                    <h5 class="font-weight-bold mt-3 mb-1" style="color: #1e3a5f; font-size: 1rem;">
                        <?= htmlspecialchars($namaUser); ?>
                    </h5>
                    <p class="text-muted mb-2" style="font-size: 0.76rem;">
                        <?= htmlspecialchars($akunUser); ?>
                    </p>
                    <span class="profile-role-badge mb-3">
                        <i class="fas fa-users mr-1"></i> Organisasi Mahasiswa
                    </span>

                    <hr class="my-3" style="border-color: #edf2f7;">

                    <div class="row no-gutters" style="gap: 8px;">
                        <div class="col">
                            <div class="profile-mini-stat">
                                <div class="stat-num"><?= (int)$ringkas['total']; ?></div>
                                <div class="stat-lbl">Total Ajuan</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="profile-mini-stat">
                                <div class="stat-num" style="color: #2b6cb0;"><?= (int)$ringkas['disetujui']; ?></div>
                                <div class="stat-lbl">Disetujui</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="profile-mini-stat">
                                <div class="stat-num" style="color: #d97706;"><?= (int)$ringkas['menunggu']; ?></div>
                                <div class="stat-lbl">Menunggu</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 p-2 text-left" style="background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; font-size: 0.72rem; color: #64748b;">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        Klik foto/ikon kamera atau tombol <b>Pilih Foto</b> di samping, lalu tekan <b>Simpan Perubahan Profil</b>.
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Form Edit Identitas & Keamanan Password -->
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3 px-4 border-bottom" style="border-color: #edf2f7 !important;">
                    <div class="section-card-title">
                        <i class="fas fa-user-edit mr-2" style="color: #2b6cb0;"></i>Logo, Identitas &amp; Kontak Organisasi
                    </div>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="profil.php" enctype="multipart/form-data" id="formEditProfil">
                        <!-- Kotak Unggah Logo Organisasi -->
                        <div class="p-3 mb-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                            <div class="d-flex align-items-center mb-2 mb-sm-0">
                                <div class="mr-3">
                                    <?php if ($adaFotoPr): ?>
                                        <img src="<?= $urlFotoPr ?>" id="previewFormLogo" class="rounded-circle border" style="width: 52px; height: 52px; object-fit: cover;" alt="Logo">
                                        <div id="previewFormInisial" class="rounded-circle d-none align-items-center justify-content-center font-weight-bold text-white" style="width: 52px; height: 52px; background: #1e3a5f; font-size: 1.15rem;"><?= htmlspecialchars($inisial); ?></div>
                                    <?php else: ?>
                                        <img src="" id="previewFormLogo" class="rounded-circle border d-none" style="width: 52px; height: 52px; object-fit: cover;" alt="Logo">
                                        <div id="previewFormInisial" class="rounded-circle d-flex align-items-center justify-content-center font-weight-bold text-white" style="width: 52px; height: 52px; background: #1e3a5f; font-size: 1.15rem;"><?= htmlspecialchars($inisial); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="font-weight-bold" style="color: #1e3a5f; font-size: 0.82rem;">Logo / Foto Profil Organisasi</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Format JPG, PNG, atau WEBP (Maksimal 2 MB).</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <input type="file" name="gambar" id="inputFotoProfil" class="d-none" accept="image/jpeg,image/png,image/webp" onchange="pratinjauLogoOrganisasi(this)">
                                <input type="hidden" name="hapus_foto" id="inputHapusFoto" value="0">
                                <button type="button" onclick="document.getElementById('inputFotoProfil').click()" class="btn btn-sm btn-outline-primary font-weight-bold px-3" style="border-radius: 8px; font-size: 0.75rem;">
                                    <i class="fas fa-camera mr-1"></i> Pilih Foto
                                </button>
                                <?php if ($adaFotoPr): ?>
                                    <button type="button" onclick="hapusLogoOrganisasi()" class="btn btn-sm btn-outline-danger px-2" style="border-radius: 8px; font-size: 0.75rem;" title="Hapus Logo">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row">
                            <div class="<?= $kolomKontakAkun ? 'col-md-6' : 'col-md-12'; ?> mb-3">
                                <label class="form-label-calm" for="nama">Nama Organisasi Mahasiswa <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-calm" id="nama" name="nama"
                                       value="<?= htmlspecialchars($namaUser); ?>" required>
                            </div>

                            <?php if ($kolomKontakAkun): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label-calm" for="email">
                                        <?= ($kolomKontakAkun === 'email') ? 'Alamat Email' : 'Username Login'; ?> <span class="text-danger">*</span>
                                    </label>
                                    <input type="<?= ($kolomKontakAkun === 'email') ? 'email' : 'text'; ?>"
                                           class="form-control form-control-calm" id="email" name="email"
                                           value="<?= htmlspecialchars($akunUser); ?>" required>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="row">
                            <?php if ($kolomTelp): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label-calm" for="no_hp">Nomor WhatsApp Penanggung Jawab</label>
                                    <input type="text" class="form-control form-control-calm" id="no_hp" name="no_hp"
                                           placeholder="Contoh: 081234567890"
                                           value="<?= htmlspecialchars($noHpUser); ?>">
                                </div>
                            <?php endif; ?>
                            <div class="<?= $kolomTelp ? 'col-md-6' : 'col-md-12'; ?> mb-3">
                                <label class="form-label-calm">Status Peran Sistem</label>
                                <input type="text" class="form-control form-control-calm bg-light"
                                       value="Organisasi Mahasiswa (Universitas BTH)" readonly>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-2">
                            <button type="submit" name="simpan_profil" value="1" class="btn btn-sm font-weight-bold px-4 py-2 text-white shadow-sm" style="background-color: #2b6cb0; border-radius: 10px; font-size: 0.78rem;">
                                <i class="fas fa-save mr-1"></i> Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Kartu 2: Ubah Kata Sandi -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3 px-4 border-bottom" style="border-color: #edf2f7 !important;">
                    <div class="section-card-title">
                        <i class="fas fa-lock mr-2" style="color: #2b6cb0;"></i>Keamanan &amp; Ubah Kata Sandi
                    </div>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="profil.php" id="formUbahPassword">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label-calm" for="password_lama">Kata Sandi Saat Ini</label>
                                <div class="input-group input-group-calm">
                                    <input type="password" class="form-control form-control-calm" id="password_lama" name="password_lama" required>
                                    <div class="input-group-append">
                                        <button type="button" class="btn-toggle-pass" onclick="toggleVisibilityPassword('password_lama', this)">
                                            <i class="far fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label-calm" for="password_baru">Kata Sandi Baru</label>
                                <div class="input-group input-group-calm">
                                    <input type="password" class="form-control form-control-calm" id="password_baru" name="password_baru" placeholder="Min. 6 karakter" required>
                                    <div class="input-group-append">
                                        <button type="button" class="btn-toggle-pass" onclick="toggleVisibilityPassword('password_baru', this)">
                                            <i class="far fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label-calm" for="konfirmasi_password">Konfirmasi Sandi Baru</label>
                                <div class="input-group input-group-calm">
                                    <input type="password" class="form-control form-control-calm" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi sandi baru" required>
                                    <div class="input-group-append">
                                        <button type="button" class="btn-toggle-pass" onclick="toggleVisibilityPassword('konfirmasi_password', this)">
                                            <i class="far fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-2">
                            <button type="submit" name="ubah_password" value="1" class="btn btn-sm font-weight-bold px-4 py-2 shadow-sm" style="background-color: #eff6ff; color: #1e3a5f; border: 1px solid #bfdbfe; border-radius: 10px; font-size: 0.78rem;">
                                <i class="fas fa-key mr-1"></i> Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- BARIS 2: PANDUAN PENGGUNAAN SIPEKA -->
    <div id="sectionPanduan" class="card shadow-sm mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #edf2f7 !important;">
            <div class="section-card-title">
                <i class="fas fa-book-open mr-2" style="color: #2b6cb0;"></i>Panduan Penggunaan &amp; Ketentuan Peminjaman SIPEKA
            </div>
            <span class="badge" style="background: #eff6ff; color: #1d4ed8; font-size: 0.68rem; padding: 0.3rem 0.65rem; border-radius: 8px;">
                Sarpras Universitas BTH
            </span>
        </div>

        <div class="card-body p-4">
            <div class="mb-3">
                <div class="font-weight-bold mb-2" style="font-size: 0.82rem; color: #1e3a5f;">
                    Alur Pengajuan Peminjaman Alat
                </div>
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="guide-step-box">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="guide-step-num">01</span>
                                <i class="far fa-calendar-alt" style="color: #93c5fd; font-size: 1.1rem;"></i>
                            </div>
                            <div class="guide-step-title">Pilih Tanggal Kegiatan</div>
                            <p class="guide-step-desc">
                                Buka <b>Dashboard</b>, klik tanggal mulai dan selesai kegiatan pada kalender untuk melihat sisa stok harian yang tersedia.
                            </p>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="guide-step-box">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="guide-step-num">02</span>
                                <i class="fas fa-boxes-stacked" style="color: #93c5fd; font-size: 1.1rem;"></i>
                            </div>
                            <div class="guide-step-title">Pilih Alat &amp; Unggah Surat</div>
                            <p class="guide-step-desc">
                                Tentukan jumlah alat sesuai ketersediaan stok harian, isi detail kegiatan, dan unggah surat permohonan resmi organisasi.
                            </p>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="guide-step-box">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="guide-step-num">03</span>
                                <i class="fas fa-user-check" style="color: #93c5fd; font-size: 1.1rem;"></i>
                            </div>
                            <div class="guide-step-title">Verifikasi Admin Sarpras</div>
                            <p class="guide-step-desc">
                                Pantau status pengajuan pada tabel riwayat atau ikon lonceng notifikasi. Petugas Sarpras akan memverifikasi berkas pengajuan.
                            </p>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="guide-step-box">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="guide-step-num">04</span>
                                <i class="fas fa-print" style="color: #93c5fd; font-size: 1.1rem;"></i>
                            </div>
                            <div class="guide-step-title">Cetak Berita Acara</div>
                            <p class="guide-step-desc">
                                Setelah status <b>Diterima</b>, buka halaman <b>Detail Pengajuan</b> untuk mencetak Berita Acara sebagai bukti serah terima barang.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-3" style="border-color: #edf2f7;">

            <div class="row pt-1">
                <div class="col-lg-6 mb-3 mb-lg-0">
                    <div class="font-weight-bold mb-2" style="font-size: 0.82rem; color: #1e3a5f;">
                        <i class="fas fa-clipboard-check mr-1" style="color: #2b6cb0;"></i> Ketentuan &amp; Tata Tertib
                    </div>

                    <div class="rule-list-item">
                        <span class="rule-icon-box"><i class="fas fa-clock"></i></span>
                        <div>
                            <b>Batas Waktu Pengajuan:</b> Permohonan peminjaman alat diajukan minimal <b>H-<?= intval($aturanSistem['min_hari_sebelum']); ?> sebelum pelaksanaan</b> acara dengan durasi maksimal <b><?= intval($aturanSistem['maks_hari_pinjam']); ?> hari</b>.
                        </div>
                    </div>

                    <div class="rule-list-item">
                        <span class="rule-icon-box"><i class="fas fa-file-signature"></i></span>
                        <div>
                            <b>Surat Permohonan Resmi:</b> Wajib melampirkan surat permohonan peminjaman dari organisasi mahasiswa yang telah disahkan.
                        </div>
                    </div>

                    <div class="rule-list-item">
                        <span class="rule-icon-box"><i class="fas fa-shield-alt"></i></span>
                        <div>
                            <b>Tanggung Jawab Barang:</b> Peminjam bertanggung jawab penuh atas keamanan dan kelengkapan peralatan selama masa peminjaman.
                        </div>
                    </div>

                    <div class="rule-list-item">
                        <span class="rule-icon-box"><i class="fas fa-undo-alt"></i></span>
                        <div>
                            <b>Jam Layanan &amp; Pengembalian:</b> Pengambilan dan pengembalian alat dilayani pada <b><?= htmlspecialchars($aturanSistem['jam_operasional']); ?></b> dalam kondisi bersih dan berfungsi baik.
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="font-weight-bold mb-2" style="font-size: 0.82rem; color: #1e3a5f;">
                        <i class="fas fa-question-circle mr-1" style="color: #2b6cb0;"></i> Pertanyaan yang Sering Diajukan (FAQ)
                    </div>

                    <div class="accordion" id="accordionFaqSipeka">
                        <div class="card mb-2 border" style="border-radius: 10px; border-color: #e2e8f0 !important;">
                            <div class="card-header bg-light py-2 px-3" id="faqHeading1">
                                <button class="btn btn-link btn-block text-left p-0 font-weight-bold text-decoration-none" style="color: #1e3a5f; font-size: 0.78rem;" type="button" data-toggle="collapse" data-target="#faqCollapse1">
                                    Bagaimana jika stok alat di kalender terlihat penuh?
                                </button>
                            </div>
                            <div id="faqCollapse1" class="collapse show" data-parent="#accordionFaqSipeka">
                                <div class="card-body py-2 px-3 text-muted" style="font-size: 0.75rem;">
                                    Pilih rentang tanggal lain atau sesuaikan jumlah unit yang dipinjam agar tidak melebihi sisa stok harian pada katalog alat.
                                </div>
                            </div>
                        </div>

                        <div class="card mb-2 border" style="border-radius: 10px; border-color: #e2e8f0 !important;">
                            <div class="card-header bg-light py-2 px-3" id="faqHeading2">
                                <button class="btn btn-link btn-block text-left p-0 font-weight-bold text-decoration-none collapsed" style="color: #1e3a5f; font-size: 0.78rem;" type="button" data-toggle="collapse" data-target="#faqCollapse2">
                                    Kapan surat Berita Acara peminjaman bisa dicetak?
                                </button>
                            </div>
                            <div id="faqCollapse2" class="collapse" data-parent="#accordionFaqSipeka">
                                <div class="card-body py-2 px-3 text-muted" style="font-size: 0.75rem;">
                                    Berita Acara otomatis tersedia setelah Admin Sarpras mengubah status pengajuan menjadi <b>Diterima / Disetujui</b>.
                                </div>
                            </div>
                        </div>

                        <div class="card mb-0 border" style="border-radius: 10px; border-color: #e2e8f0 !important;">
                            <div class="card-header bg-light py-2 px-3" id="faqHeading3">
                                <button class="btn btn-link btn-block text-left p-0 font-weight-bold text-decoration-none collapsed" style="color: #1e3a5f; font-size: 0.78rem;" type="button" data-toggle="collapse" data-target="#faqCollapse3">
                                    Siapa yang dapat dihubungi jika ada kendala mendesak?
                                </button>
                            </div>
                            <div id="faqCollapse3" class="collapse" data-parent="#accordionFaqSipeka">
                                <div class="card-body py-2 px-3 text-muted" style="font-size: 0.75rem;">
                                    Silakan hubungi petugas Bagian Sarana &amp; Prasarana Universitas BTH pada jam operasional<?= !empty($aturanSistem['wa_admin']) ? ' atau melalui WhatsApp Helpdesk: <b>' . htmlspecialchars($aturanSistem['wa_admin']) . '</b>' : ''; ?>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function pratinjauLogoOrganisasi(input) {
    if (!input.files || !input.files[0]) return;
    document.getElementById('inputHapusFoto').value = '0';

    const reader = new FileReader();
    reader.onload = function(e) {
        const imgCard  = document.getElementById('previewAvatarImg');
        const initCard = document.getElementById('previewAvatarInisial');
        const imgForm  = document.getElementById('previewFormLogo');
        const initForm = document.getElementById('previewFormInisial');
        const badge    = document.getElementById('badgeFotoDipilih');

        if (imgCard) {
            imgCard.src = e.target.result;
            imgCard.classList.remove('d-none');
            imgCard.style.display = 'block';
        }
        if (initCard) {
            initCard.classList.add('d-none');
            initCard.style.display = 'none';
        }
        if (imgForm) {
            imgForm.src = e.target.result;
            imgForm.classList.remove('d-none');
            imgForm.style.display = 'block';
        }
        if (initForm) {
            initForm.classList.remove('d-flex');
            initForm.classList.add('d-none');
        }
        if (badge) {
            badge.classList.remove('d-none');
        }
    };
    reader.readAsDataURL(input.files[0]);
}

function hapusLogoOrganisasi() {
    if (!confirm('Hapus logo organisasi saat ini dan kembali menggunakan inisial?')) return;
    document.getElementById('inputHapusFoto').value = '1';
    document.getElementById('inputFotoProfil').value = '';

    const imgCard  = document.getElementById('previewAvatarImg');
    const initCard = document.getElementById('previewAvatarInisial');
    const imgForm  = document.getElementById('previewFormLogo');
    const initForm = document.getElementById('previewFormInisial');
    const badge    = document.getElementById('badgeFotoDipilih');

    if (imgCard) {
        imgCard.classList.add('d-none');
        imgCard.style.display = 'none';
    }
    if (initCard) {
        initCard.classList.remove('d-none');
        initCard.style.display = 'flex';
    }
    if (imgForm) {
        imgForm.classList.add('d-none');
        imgForm.style.display = 'none';
    }
    if (initForm) {
        initForm.classList.remove('d-none');
        initForm.classList.add('d-flex');
    }
    if (badge) {
        badge.classList.add('d-none');
    }
}

function toggleVisibilityPassword(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        if (icon) {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    } else {
        inp.type = 'password';
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
}

function tutupToastProfil() {
    const toast = document.getElementById('profileToastNotif');
    if (toast) toast.style.display = 'none';
}

setTimeout(tutupToastProfil, 5000);
</script>

<?php include '../includes_pengguna/footer.php'; ?>