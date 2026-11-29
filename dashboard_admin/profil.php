<?php
include '../includes_admin/header.php';

// =========================================================================
// 1. SIAPKAN TABEL PENGATURAN_SISTEM, KOLOM PROFIL & FOLDER FOTO
// =========================================================================
$folderFoto = __DIR__ . '/../gambar/profil';
if (!is_dir($folderFoto)) {
    @mkdir($folderFoto, 0777, true);
}

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS pengaturan_sistem (
        id INT PRIMARY KEY DEFAULT 1,
        status_layanan VARCHAR(20) NOT NULL DEFAULT 'buka',
        pesan_tutup TEXT NULL,
        maks_hari_pinjam INT NOT NULL DEFAULT 3,
        min_hari_sebelum INT NOT NULL DEFAULT 1,
        maks_unit_per_alat INT NOT NULL DEFAULT 10,
        wa_admin VARCHAR(30) NULL,
        jam_operasional VARCHAR(100) NULL DEFAULT 'Senin - Jumat, 08.00 - 16.00 WIB',
        tata_tertib TEXT NULL
    )
");

$kolomSet = [];
$qCs = mysqli_query($conn, "SHOW COLUMNS FROM pengaturan_sistem");
while ($r = mysqli_fetch_assoc($qCs)) {
    $kolomSet[] = $r['Field'];
}
$kolomProfilSet = [
    'nama_admin'       => "ALTER TABLE pengaturan_sistem ADD COLUMN nama_admin VARCHAR(150) NULL",
    'nip_admin'        => "ALTER TABLE pengaturan_sistem ADD COLUMN nip_admin VARCHAR(60) NULL",
    'jabatan_admin'    => "ALTER TABLE pengaturan_sistem ADD COLUMN jabatan_admin VARCHAR(150) NULL",
    'email_admin'      => "ALTER TABLE pengaturan_sistem ADD COLUMN email_admin VARCHAR(150) NULL",
    'wa_pribadi_admin' => "ALTER TABLE pengaturan_sistem ADD COLUMN wa_pribadi_admin VARCHAR(40) NULL",
    'foto_admin'       => "ALTER TABLE pengaturan_sistem ADD COLUMN foto_admin VARCHAR(255) NULL"
];
foreach ($kolomProfilSet as $k => $sqlAlt) {
    if (!in_array($k, $kolomSet)) {
        mysqli_query($conn, $sqlAlt);
    }
}

$cekSet = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
if (!$cekSet || mysqli_num_rows($cekSet) === 0) {
    $defaultAturan = "1. Pengambilan dan pengembalian alat dilakukan sesuai jam operasional Bagian Sarpras.\n2. Peminjam wajib menjaga keutuhan dan kebersihan peralatan selama kegiatan berlangsung.\n3. Kerusakan atau kehilangan alat akibat kelalaian menjadi tanggung jawab organisasi peminjam.";
    $defaultEsc = mysqli_real_escape_string($conn, $defaultAturan);
    $namaAwalEsc = mysqli_real_escape_string($conn, $namaLogin);
    mysqli_query($conn, "
        INSERT INTO pengaturan_sistem (id, status_layanan, pesan_tutup, maks_hari_pinjam, min_hari_sebelum, maks_unit_per_alat, wa_admin, jam_operasional, tata_tertib, nama_admin)
        VALUES (1, 'buka', 'Layanan peminjaman sarpras sedang ditutup sementara untuk inventarisasi.', 3, 1, 10, '', 'Senin - Jumat, 08.00 - 16.00 WIB', '{$defaultEsc}', '{$namaAwalEsc}')
    ");
}

// Deteksi struktur tabel user
$kolomUser = [];
$pkUser    = 'id';
$qCu = mysqli_query($conn, "SHOW COLUMNS FROM user");
while ($r = mysqli_fetch_assoc($qCu)) {
    $kolomUser[] = $r['Field'];
    if ($r['Key'] === 'PRI') {
        $pkUser = $r['Field'];
    }
}
$colNamaU = in_array('nama', $kolomUser) ? 'nama' : (in_array('nama_lengkap', $kolomUser) ? 'nama_lengkap' : 'username');

$pesanSukses = '';
$pesanError  = '';
$tabAktif    = 'profil';

// Ambil pengaturan saat ini untuk mengecek foto lama
$qAturanAwal = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
$aturanAwal  = $qAturanAwal ? mysqli_fetch_assoc($qAturanAwal) : [];
$fotoLama    = $aturanAwal['foto_admin'] ?? '';

// =========================================================================
// 2. PROSES SIMPAN IDENTITAS & FOTO PROFIL ADMIN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $tabAktif    = 'profil';
    $namaBaru    = trim($_POST['nama'] ?? '');
    $nipBaru     = trim($_POST['nip'] ?? '');
    $jabatanBaru = trim($_POST['jabatan'] ?? '');
    $emailBaru   = trim($_POST['email'] ?? '');
    $telpBaru    = trim($_POST['no_hp'] ?? '');
    $namaFileFoto = $fotoLama;

    if ($namaBaru === '') {
        $pesanError = "Nama lengkap admin tidak boleh kosong.";
    } else {
        // Cek jika user memilih hapus foto
        if (isset($_POST['hapus_foto']) && $_POST['hapus_foto'] === '1') {
            if ($fotoLama !== '' && file_exists($folderFoto . '/' . $fotoLama)) {
                @unlink($folderFoto . '/' . $fotoLama);
            }
            $namaFileFoto = '';
        }

        // Cek jika ada unggahan foto baru
        if (isset($_FILES['foto_admin']) && $_FILES['foto_admin']['error'] === UPLOAD_ERR_OK) {
            $tmpFile  = $_FILES['foto_admin']['tmp_name'];
            $sizeFile = $_FILES['foto_admin']['size'];
            $extFile  = strtolower(pathinfo($_FILES['foto_admin']['name'], PATHINFO_EXTENSION));
            $allowed  = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($extFile, $allowed)) {
                $pesanError = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
            } elseif ($sizeFile > 2 * 1024 * 1024) {
                $pesanError = "Ukuran foto maksimal 2 MB.";
            } else {
                $namaBaruFoto = 'admin_' . $admin_id . '_' . time() . '.' . $extFile;
                if (move_uploaded_file($tmpFile, $folderFoto . '/' . $namaBaruFoto)) {
                    if ($fotoLama !== '' && file_exists($folderFoto . '/' . $fotoLama)) {
                        @unlink($folderFoto . '/' . $fotoLama);
                    }
                    $namaFileFoto = $namaBaruFoto;
                } else {
                    $pesanError = "Gagal mengunggah foto ke folder gambar/profil.";
                }
            }
        }

        if ($pesanError === '') {
            $namaEsc    = mysqli_real_escape_string($conn, $namaBaru);
            $nipEsc     = mysqli_real_escape_string($conn, $nipBaru);
            $jabatanEsc = mysqli_real_escape_string($conn, $jabatanBaru);
            $emailEsc   = mysqli_real_escape_string($conn, $emailBaru);
            $telpEsc    = mysqli_real_escape_string($conn, $telpBaru);
            $fotoEsc    = mysqli_real_escape_string($conn, $namaFileFoto);

            $updSet = mysqli_query($conn, "
                UPDATE pengaturan_sistem SET
                    nama_admin       = '{$namaEsc}',
                    nip_admin        = '{$nipEsc}',
                    jabatan_admin    = '{$jabatanEsc}',
                    email_admin      = '{$emailEsc}',
                    wa_pribadi_admin = '{$telpEsc}',
                    foto_admin       = '{$fotoEsc}'
                WHERE id = 1
            ");

            // Sinkronkan juga ke tabel user
            $setUser = ["`{$colNamaU}` = '{$namaEsc}'"];
            if (in_array('email', $kolomUser) && $emailBaru !== '') {
                $setUser[] = "email = '{$emailEsc}'";
            }
            if (in_array('no_hp', $kolomUser)) {
                $setUser[] = "no_hp = '{$telpEsc}'";
            }
            mysqli_query($conn, "UPDATE user SET " . implode(', ', $setUser) . " WHERE `{$pkUser}` = {$admin_id}");

            if ($updSet) {
                $_SESSION['nama'] = $namaBaru;
                $namaLogin = $namaBaru;
                $pesanSukses = "Foto dan identitas profil admin berhasil diperbarui!";
            } else {
                $pesanError = "Gagal menyimpan profil: " . mysqli_error($conn);
            }
        }
    }
}

// =========================================================================
// 3. PROSES GANTI PASSWORD ADMIN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password'])) {
    $tabAktif = 'profil';
    $passLama = $_POST['pass_lama'] ?? '';
    $passBaru = $_POST['pass_baru'] ?? '';
    $passKonf = $_POST['pass_konf'] ?? '';

    $qAdmin = mysqli_query($conn, "SELECT * FROM user WHERE `{$pkUser}` = {$admin_id} LIMIT 1");
    $rowAdm = $qAdmin ? mysqli_fetch_assoc($qAdmin) : null;
    $hashDb = $rowAdm['password'] ?? '';

    $cocok = password_verify($passLama, $hashDb) || ($passLama === $hashDb) || (md5($passLama) === $hashDb);

    if (!$cocok) {
        $pesanError = "Kata sandi lama tidak sesuai.";
    } elseif (strlen($passBaru) < 6) {
        $pesanError = "Kata sandi baru minimal 6 karakter.";
    } elseif ($passBaru !== $passKonf) {
        $pesanError = "Konfirmasi kata sandi baru tidak cocok.";
    } else {
        $hashBaru = password_hash($passBaru, PASSWORD_DEFAULT);
        if (mysqli_query($conn, "UPDATE user SET password = '{$hashBaru}' WHERE `{$pkUser}` = {$admin_id}")) {
            $pesanSukses = "Kata sandi admin berhasil diperbarui.";
        } else {
            $pesanError = "Gagal memperbarui kata sandi: " . mysqli_error($conn);
        }
    }
}

// =========================================================================
// 4. PROSES SIMPAN ATURAN PEMINJAMAN (SINKRON KE DASHBOARD PENGGUNA)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_aturan'])) {
    $tabAktif        = 'aturan';
    $statusLayanan   = ($_POST['status_layanan'] ?? 'buka') === 'tutup' ? 'tutup' : 'buka';
    $pesanTutup      = mysqli_real_escape_string($conn, trim($_POST['pesan_tutup'] ?? ''));
    $maksHariPinjam  = max(1, intval($_POST['maks_hari_pinjam'] ?? 3));
    $minHariSebelum  = max(0, intval($_POST['min_hari_sebelum'] ?? 1));
    $maksUnitPerAlat = max(1, intval($_POST['maks_unit_per_alat'] ?? 10));
    $waAdmin         = mysqli_real_escape_string($conn, trim($_POST['wa_admin'] ?? ''));
    $jamOperasional  = mysqli_real_escape_string($conn, trim($_POST['jam_operasional'] ?? ''));
    $tataTertib      = mysqli_real_escape_string($conn, trim($_POST['tata_tertib'] ?? ''));

    $sqlUpdAturan = "
        UPDATE pengaturan_sistem SET
            status_layanan     = '{$statusLayanan}',
            pesan_tutup        = '{$pesanTutup}',
            maks_hari_pinjam   = {$maksHariPinjam},
            min_hari_sebelum   = {$minHariSebelum},
            maks_unit_per_alat = {$maksUnitPerAlat},
            wa_admin           = '{$waAdmin}',
            jam_operasional    = '{$jamOperasional}',
            tata_tertib        = '{$tataTertib}'
        WHERE id = 1
    ";

    if (mysqli_query($conn, $sqlUpdAturan)) {
        $pesanSukses = "Aturan peminjaman berhasil diperbarui dan langsung aktif di form checkout organisasi.";
    } else {
        $pesanError = "Gagal menyimpan pengaturan aturan: " . mysqli_error($conn);
    }
}

// Ambil data terbaru
$qDataAdmin = mysqli_query($conn, "SELECT * FROM user WHERE `{$pkUser}` = {$admin_id} LIMIT 1");
$adminData  = $qDataAdmin ? mysqli_fetch_assoc($qDataAdmin) : [];

$qAturan = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
$aturan  = $qAturan ? mysqli_fetch_assoc($qAturan) : [];

$nilaiNama    = !empty($aturan['nama_admin']) ? $aturan['nama_admin'] : ($adminData[$colNamaU] ?? $namaLogin);
$nilaiNip     = $aturan['nip_admin'] ?? '';
$nilaiJabatan = $aturan['jabatan_admin'] ?? '';
$nilaiEmail   = !empty($aturan['email_admin']) ? $aturan['email_admin'] : ($adminData['email'] ?? '');
$nilaiTelp    = !empty($aturan['wa_pribadi_admin']) ? $aturan['wa_pribadi_admin'] : ($adminData['no_hp'] ?? '');
$fotoAktif    = $aturan['foto_admin'] ?? '';
$adaFotoFisik = ($fotoAktif !== '' && file_exists($folderFoto . '/' . $fotoAktif));
$urlFotoAktif = $adaFotoFisik ? ('../gambar/profil/' . htmlspecialchars($fotoAktif) . '?v=' . time()) : '';
?>

<style>
    .profil-hero-avatar {
        width: 72px;
        height: 72px;
        border-radius: 18px;
        background: linear-gradient(135deg, #1e3a5f 0%, #2b6cb0 100%);
        color: #ffffff;
        font-size: 1.65rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px rgba(30, 58, 95, 0.22);
        flex-shrink: 0;
        overflow: hidden;
        position: relative;
        cursor: pointer;
    }
    .profil-hero-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .profil-hero-avatar .avatar-hover-badge {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(15, 23, 42, 0.72);
        color: #fff;
        font-size: 0.62rem;
        text-align: center;
        padding: 2px 0;
        font-weight: 600;
    }
    .nav-pills-calm .nav-link {
        color: #475569;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.84rem;
        padding: 10px 18px;
        margin-right: 10px;
        transition: all 0.2s ease;
    }
    .nav-pills-calm .nav-link:hover {
        background-color: #f1f5f9;
        color: #1e3a5f;
    }
    .nav-pills-calm .nav-link.active {
        background-color: #1e3a5f;
        border-color: #1e3a5f;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(30, 58, 95, 0.2);
    }
    .section-box-soft {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px;
    }
    .label-calm {
        font-size: 0.78rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 5px;
    }
</style>

<div class="container-fluid px-4 pb-5" id="container-wrapper">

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

    <!-- Kartu Ringkasan Profil Atas -->
    <div class="card mb-4 border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between">
            <div class="d-flex align-items-center">
                <div class="profil-hero-avatar mr-3" onclick="document.getElementById('inputFotoAdmin').click()" title="Klik untuk ganti foto profil">
                    <?php if ($adaFotoFisik): ?>
                        <img id="previewHeroFoto" src="<?= $urlFotoAktif ?>" alt="Foto Profil Admin">
                    <?php else: ?>
                        <span id="previewHeroInisial"><?= strtoupper(substr($nilaiNama, 0, 1)); ?></span>
                        <img id="previewHeroFoto" src="" alt="Foto Profil Admin" style="display: none;">
                    <?php endif; ?>
                    <span class="avatar-hover-badge"><i class="fas fa-camera"></i> Ubah</span>
                </div>
                <div>
                    <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 8px;">
                        <h4 class="mb-0 font-weight-bold" style="color: #1e3a5f; font-size: 1.18rem;">
                            <?= htmlspecialchars($nilaiNama) ?>
                        </h4>
                        <span class="badge badge-primary px-2 py-1" style="border-radius: 6px; font-size: 0.72rem;">
                            <?= htmlspecialchars($nilaiJabatan !== '' ? $nilaiJabatan : 'Administrator Sarpras') ?>
                        </span>
                    </div>
                    <div class="text-muted" style="font-size: 0.8rem;">
                        <?php if ($nilaiNip !== ''): ?>
                            <span class="mr-3"><i class="far fa-id-card mr-1"></i> NIP/NIDN: <?= htmlspecialchars($nilaiNip) ?></span>
                        <?php endif; ?>
                        <?php if ($nilaiEmail !== ''): ?>
                            <span class="mr-3"><i class="far fa-envelope mr-1"></i> <?= htmlspecialchars($nilaiEmail) ?></span>
                        <?php endif; ?>
                        <?php if ($nilaiTelp !== ''): ?>
                            <span><i class="fab fa-whatsapp mr-1 text-success"></i> <?= htmlspecialchars($nilaiTelp) ?></span>
                        <?php endif; ?>
                        <?php if ($nilaiNip === '' && $nilaiEmail === '' && $nilaiTelp === ''): ?>
                            <span>Klik foto di kiri atau isi formulir di bawah untuk melengkapi profil Anda.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="mt-3 mt-md-0 text-md-right">
                <div class="text-muted mb-1" style="font-size: 0.72rem;">Status Layanan Peminjaman</div>
                <?php if (($aturan['status_layanan'] ?? 'buka') === 'buka'): ?>
                    <span class="badge badge-success px-3 py-2" style="border-radius: 999px; font-size: 0.78rem;">
                        <i class="fas fa-circle-check mr-1"></i> Layanan Dibuka
                    </span>
                <?php else: ?>
                    <span class="badge badge-danger px-3 py-2" style="border-radius: 999px; font-size: 0.78rem;">
                        <i class="fas fa-circle-xmark mr-1"></i> Layanan Ditutup Sementara
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Navigasi Tab -->
    <ul class="nav nav-pills nav-pills-calm mb-4" id="tabProfilAdmin" role="tablist">
        <li class="nav-item">
            <a class="nav-link <?= $tabAktif === 'profil' ? 'active' : '' ?>" id="tab-profil-link" data-toggle="pill" href="#panel-profil" role="tab">
                <i class="fas fa-user-pen mr-1"></i> Foto, Identitas &amp; Keamanan Akun
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tabAktif === 'aturan' ? 'active' : '' ?>" id="tab-aturan-link" data-toggle="pill" href="#panel-aturan" role="tab">
                <i class="fas fa-sliders mr-1"></i> Aturan Peminjaman Organisasi
            </a>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: FOTO, IDENTITAS & KEAMANAN PASSWORD -->
        <div class="tab-pane fade <?= $tabAktif === 'profil' ? 'show active' : '' ?>" id="panel-profil" role="tabpanel">
            <div class="row">
                <div class="col-lg-7 mb-4">
                    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                        <div class="card-header bg-white py-3 px-4 border-bottom">
                            <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.94rem;">
                                <i class="fas fa-id-badge mr-2 text-primary"></i> Foto &amp; Identitas Pengelola Sarpras
                            </h6>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" action="profil.php" enctype="multipart/form-data">
                                <!-- Unggah Foto Profil -->
                                <div class="section-box-soft mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between">
                                    <div class="d-flex align-items-center mb-2 mb-sm-0">
                                        <div class="mr-3">
                                            <?php if ($adaFotoFisik): ?>
                                                <img id="previewFormFoto" src="<?= $urlFotoAktif ?>" alt="Foto" class="rounded-circle border" style="width: 56px; height: 56px; object-fit: cover;">
                                            <?php else: ?>
                                                <div id="previewFormInisial" class="rounded-circle d-flex align-items-center justify-content-center font-weight-bold text-white" style="width: 56px; height: 56px; background: #1e3a5f; font-size: 1.25rem;">
                                                    <?= strtoupper(substr($nilaiNama, 0, 1)); ?>
                                                </div>
                                                <img id="previewFormFoto" src="" alt="Foto" class="rounded-circle border" style="width: 56px; height: 56px; object-fit: cover; display: none;">
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">Foto Profil Admin</div>
                                            <div class="text-muted" style="font-size: 0.74rem;">Format JPG, PNG, atau WEBP (Maksimal 2 MB).</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap: 8px;">
                                        <input type="file" name="foto_admin" id="inputFotoAdmin" accept="image/jpeg,image/png,image/webp" class="d-none" onchange="pratinjauFotoAdmin(this)">
                                        <input type="hidden" name="hapus_foto" id="inputHapusFoto" value="0">
                                        <button type="button" onclick="document.getElementById('inputFotoAdmin').click()" class="btn btn-sm btn-outline-primary font-weight-bold px-3" style="border-radius: 8px;">
                                            <i class="fas fa-upload mr-1"></i> Pilih Foto
                                        </button>
                                        <?php if ($adaFotoFisik): ?>
                                            <button type="button" onclick="hapusFotoAdmin()" class="btn btn-sm btn-outline-danger px-2" style="border-radius: 8px;" title="Hapus Foto">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-7 form-group mb-3">
                                        <label class="label-calm">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                                        <input type="text" name="nama" class="form-control input-calm"
                                               value="<?= htmlspecialchars($nilaiNama) ?>"
                                               placeholder="Masukkan nama lengkap admin" required>
                                    </div>
                                    <div class="col-md-5 form-group mb-3">
                                        <label class="label-calm">NIP / NIDN / ID Pegawai</label>
                                        <input type="text" name="nip" class="form-control input-calm"
                                               value="<?= htmlspecialchars($nilaiNip) ?>"
                                               placeholder="Contoh: 19950812...">
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label class="label-calm">Jabatan / Unit Kerja</label>
                                    <input type="text" name="jabatan" class="form-control input-calm"
                                           value="<?= htmlspecialchars($nilaiJabatan) ?>"
                                           placeholder="Contoh: Staf Sarana & Prasarana Universitas BTH">
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="label-calm">Email Dinas / Akun Login</label>
                                        <input type="email" name="email" class="form-control input-calm"
                                               value="<?= htmlspecialchars($nilaiEmail) ?>"
                                               placeholder="sarpras@universitas-bth.ac.id">
                                    </div>
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="label-calm">Nomor WhatsApp Admin</label>
                                        <input type="text" name="no_hp" class="form-control input-calm"
                                               value="<?= htmlspecialchars($nilaiTelp) ?>"
                                               placeholder="08xxxxxxxxxx">
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end pt-1">
                                    <button type="submit" name="simpan_profil" value="1" class="btn btn-primary px-4 py-2 font-weight-bold btn-rounded-9">
                                        <i class="fas fa-save mr-1"></i> Simpan Foto &amp; Profil
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Keamanan Kata Sandi -->
                <div class="col-lg-5 mb-4">
                    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                        <div class="card-header bg-white py-3 px-4 border-bottom">
                            <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.94rem;">
                                <i class="fas fa-shield-halved mr-2 text-primary"></i> Ubah Kata Sandi Akun
                            </h6>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" action="profil.php">
                                <div class="form-group mb-3">
                                    <label class="label-calm">Kata Sandi Saat Ini</label>
                                    <input type="password" name="pass_lama" class="form-control input-calm" placeholder="Masukkan kata sandi lama" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="label-calm">Kata Sandi Baru</label>
                                    <input type="password" name="pass_baru" class="form-control input-calm" placeholder="Minimal 6 karakter" required>
                                </div>
                                <div class="form-group mb-4">
                                    <label class="label-calm">Konfirmasi Kata Sandi Baru</label>
                                    <input type="password" name="pass_konf" class="form-control input-calm" placeholder="Ketik ulang kata sandi baru" required>
                                </div>

                                <button type="submit" name="ganti_password" value="1" class="btn btn-outline-primary btn-block py-2 font-weight-bold btn-rounded-9">
                                    <i class="fas fa-key mr-1"></i> Perbarui Kata Sandi
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: ATURAN PEMINJAMAN ORGANISASI -->
        <div class="tab-pane fade <?= $tabAktif === 'aturan' ? 'show active' : '' ?>" id="panel-aturan" role="tabpanel">
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <h6 class="m-0 font-weight-bold" style="color: #1e3a5f; font-size: 0.95rem;">
                            <i class="fas fa-cogs mr-2 text-primary"></i> Pengaturan Kebijakan &amp; Batasan Peminjaman
                        </h6>
                        <small class="text-muted">Seluruh perubahan langsung berlaku pada form checkout dan validasi dashboard organisasi.</small>
                    </div>
                    <span class="badge badge-info px-3 py-1 mt-2 mt-md-0" style="border-radius: 999px;">Sinkron Otomatis</span>
                </div>

                <div class="card-body p-4">
                    <form method="POST" action="profil.php">
                        <div class="section-box-soft mb-4">
                            <div class="font-weight-bold mb-3" style="color: #1e3a5f; font-size: 0.85rem;">
                                1. Status Operasional Layanan Peminjaman
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group mb-2 mb-md-0">
                                    <label class="label-calm">Status Layanan</label>
                                    <select name="status_layanan" class="form-control input-calm">
                                        <option value="buka" <?= ($aturan['status_layanan'] ?? 'buka') === 'buka' ? 'selected' : '' ?>>Dibuka (Aktif Menerima Ajuan)</option>
                                        <option value="tutup" <?= ($aturan['status_layanan'] ?? '') === 'tutup' ? 'selected' : '' ?>>Ditutup Sementara (Libur / Opname)</option>
                                    </select>
                                </div>
                                <div class="col-md-8 form-group mb-0">
                                    <label class="label-calm">Pesan Pemberitahuan Saat Layanan Ditutup</label>
                                    <input type="text" name="pesan_tutup" class="form-control input-calm"
                                           value="<?= htmlspecialchars($aturan['pesan_tutup'] ?? '') ?>"
                                           placeholder="Pesan yang muncul di banner dashboard pengguna saat layanan ditutup...">
                                </div>
                            </div>
                        </div>

                        <div class="section-box-soft mb-4">
                            <div class="font-weight-bold mb-3" style="color: #1e3a5f; font-size: 0.85rem;">
                                2. Batasan Durasi, Waktu Pengajuan &amp; Kuota Unit
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group mb-3 mb-md-0">
                                    <label class="label-calm">Maksimal Lama Pinjam (Hari)</label>
                                    <input type="number" min="1" max="30" name="maks_hari_pinjam" class="form-control input-calm"
                                           value="<?= intval($aturan['maks_hari_pinjam'] ?? 3) ?>" required>
                                    <small class="text-muted">Contoh: 3 hari per kegiatan.</small>
                                </div>

                                <div class="col-md-4 form-group mb-3 mb-md-0">
                                    <label class="label-calm">Minimal Jarak Pengajuan (Hari)</label>
                                    <input type="number" min="0" max="14" name="min_hari_sebelum" class="form-control input-calm"
                                           value="<?= intval($aturan['min_hari_sebelum'] ?? 1) ?>" required>
                                    <small class="text-muted">0 = boleh hari-H, 1 = minimal H-1.</small>
                                </div>

                                <div class="col-md-4 form-group mb-0">
                                    <label class="label-calm">Maksimal Unit per Jenis Alat</label>
                                    <input type="number" min="1" max="100" name="maks_unit_per_alat" class="form-control input-calm"
                                           value="<?= intval($aturan['maks_unit_per_alat'] ?? 10) ?>" required>
                                    <small class="text-muted">Batas maksimal per jenis dalam 1 ajuan.</small>
                                </div>
                            </div>
                        </div>

                        <div class="section-box-soft mb-4">
                            <div class="font-weight-bold mb-3" style="color: #1e3a5f; font-size: 0.85rem;">
                                3. Jam Layanan, Kontak Helpdesk &amp; Tata Tertib Checkout
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-5 form-group mb-3 mb-md-0">
                                    <label class="label-calm">Nomor WhatsApp Helpdesk Sarpras</label>
                                    <input type="text" name="wa_admin" class="form-control input-calm"
                                           value="<?= htmlspecialchars($aturan['wa_admin'] ?? '') ?>"
                                           placeholder="081234567890">
                                </div>
                                <div class="col-md-7 form-group mb-0">
                                    <label class="label-calm">Jam Operasional Pengambilan &amp; Pengembalian</label>
                                    <input type="text" name="jam_operasional" class="form-control input-calm"
                                           value="<?= htmlspecialchars($aturan['jam_operasional'] ?? 'Senin - Jumat, 08.00 - 16.00 WIB') ?>">
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <label class="label-calm">Isi Ketentuan &amp; Tata Tertib (Wajib Disetujui Organisasi Saat Checkout)</label>
                                <textarea name="tata_tertib" rows="4" class="form-control input-calm"><?= htmlspecialchars($aturan['tata_tertib'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" name="simpan_aturan" value="1" class="btn btn-primary px-4 py-2 font-weight-bold btn-rounded-9">
                                <i class="fas fa-check-circle mr-1"></i> Simpan &amp; Terapkan Aturan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function pratinjauFotoAdmin(input) {
    if (!input.files || !input.files[0]) return;
    document.getElementById('inputHapusFoto').value = '0';

    const reader = new FileReader();
    reader.onload = function(e) {
        const heroImg  = document.getElementById('previewHeroFoto');
        const heroInit = document.getElementById('previewHeroInisial');
        const formImg  = document.getElementById('previewFormFoto');
        const formInit = document.getElementById('previewFormInisial');

        if (heroImg) {
            heroImg.src = e.target.result;
            heroImg.style.display = 'block';
        }
        if (heroInit) heroInit.style.display = 'none';

        if (formImg) {
            formImg.src = e.target.result;
            formImg.style.display = 'block';
        }
        if (formInit) formInit.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
}

function hapusFotoAdmin() {
    if (!confirm('Hapus foto profil saat ini dan kembali menggunakan inisial nama?')) return;
    document.getElementById('inputHapusFoto').value = '1';
    document.getElementById('inputFotoAdmin').value = '';

    const heroImg  = document.getElementById('previewHeroFoto');
    const heroInit = document.getElementById('previewHeroInisial');
    const formImg  = document.getElementById('previewFormFoto');
    const formInit = document.getElementById('previewFormInisial');

    if (heroImg) heroImg.style.display = 'none';
    if (heroInit) heroInit.style.display = 'inline';
    if (formImg) formImg.style.display = 'none';
    if (formInit) formInit.style.display = 'flex';
}
</script>

<?php include '../includes_admin/footer.php'; ?>