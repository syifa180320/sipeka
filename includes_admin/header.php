<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['id']) or$_SESSION['role'] !== 'admin') {
    header("Location: ../index.php?pesan=belum_login");
    exit;
}

$admin_id     = intval($_SESSION['id']);
$namaLogin    =$_SESSION['nama'] ?? 'Admin Sarpras';
$halamanAktif = basename($_SERVER['PHP_SELF']);

// Ambil nama & foto profil terbaru dari pengaturan_sistem / user
$fotoAdminHeader = '';
$cekTblSet = mysqli_query($conn, "SHOW TABLES LIKE 'pengaturan_sistem'");
if ($cekTblSet && mysqli_num_rows($cekTblSet) > 0) {
    $qHdrSet = mysqli_query($conn, "SELECT * FROM pengaturan_sistem WHERE id = 1 LIMIT 1");
    if ($qHdrSet && mysqli_num_rows($qHdrSet) > 0) {
        $rowHdr = mysqli_fetch_assoc($qHdrSet);
        if (!empty($rowHdr['nama_admin'])) {
            $namaLogin =$rowHdr['nama_admin'];
            $_SESSION['nama'] =$namaLogin;
        }
        if (!empty($rowHdr['foto_admin'])) {
            $fotoAdminHeader =$rowHdr['foto_admin'];
        }
    }
}

// Hitung jumlah ajuan menunggu untuk badge lonceng topbar & sidebar
$qPendingCount = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM peminjaman WHERE LOWER(TRIM(status)) IN ('menunggu', 'pending', '')");
$jmlPending    = $qPendingCount ? intval(mysqli_fetch_assoc($qPendingCount)['jml'] ?? 0) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link href="../gambar/logoBTH.png" rel="icon">
  <title>SIPEKA — Admin Sarpras Universitas BTH</title>

  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/gh/indrijunanda/RuangAdmin@master/css/ruang-admin.min.css" rel="stylesheet">
  <link href="../assets/css/kalender.css?v=<?= time(); ?>" rel="stylesheet">
  <link href="../assets/css/admin_sipeka.css?v=<?= time(); ?>" rel="stylesheet">

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body id="page-top">
  <div id="wrapper">
    
    <!-- Sidebar Admin -->
    <ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">
      <a class="sidebar-brand" href="index.php">
        <div class="sidebar-brand-icon">
          <img src="../gambar/logoBTH.png" alt="Logo BTH">
        </div>
        <div class="sidebar-brand-text">SIPEKA <span>ADMIN</span></div>
      </a>

      <div class="sidebar-heading mt-3">Navigasi</div>

      <li class="nav-item <?= ($halamanAktif == 'index.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="index.php">
          <i class="fas fa-fw fa-th-large"></i>
          <span>Dashboard</span>
        </a>
      </li>

      <div class="sidebar-heading">Manajemen Sarpras</div>

      <li class="nav-item <?= ($halamanAktif == 'peralatan.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="peralatan.php">
          <i class="fas fa-fw fa-box-open"></i>
          <span>Data Peralatan</span>
        </a>
      </li>

      <li class="nav-item <?= ($halamanAktif == 'peminjaman.php') ? 'active' : ''; ?>">
        <a class="nav-link d-flex align-items-center justify-content-between" href="peminjaman.php">
          <span>
            <i class="fas fa-fw fa-clipboard-check"></i>
            <span>Kelola Peminjaman</span>
          </span>
          <?php if ($jmlPending > 0): ?>
            <span class="badge badge-warning text-dark badge-sidebar-count"><?= $jmlPending; ?></span>
          <?php endif; ?>
        </a>
      </li>

      <li class="nav-item <?= ($halamanAktif == 'organisasi.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="organisasi.php">
          <i class="fas fa-fw fa-users"></i>
          <span>Akun Organisasi</span>
        </a>
      </li>

      <div class="sidebar-heading mt-2">Akun &amp; Sistem</div>

      <li class="nav-item <?= ($halamanAktif == 'profil.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="profil.php">
          <i class="fas fa-fw fa-user-gear"></i>
          <span>Profil &amp; Pengaturan</span>
        </a>
      </li>

      <hr class="sidebar-divider">

      <li class="nav-item">
        <a class="nav-link text-danger" href="../logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?')">
          <i class="fas fa-fw fa-arrow-right-from-bracket text-danger"></i>
          <span>Keluar</span>
        </a>
      </li>
    </ul>

    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">
        
        <!-- Topbar -->
        <nav class="navbar navbar-expand navbar-light bg-navbar topbar mb-4 static-top">
          <button type="button" id="sidebarToggleTop" class="btn btn-link rounded-circle mr-3" title="Buka / Tutup Menu">
            <i class="fa fa-bars"></i>
          </button>

          <div class="d-none d-md-flex flex-column">
            <span class="font-weight-bold text-dark topbar-title">Panel Admin Sarpras Kampus</span>
            <span class="text-muted topbar-subtitle">Universitas Bakti Tunas Husada</span>
          </div>

          <ul class="navbar-nav ml-auto align-items-center">
            <li class="nav-item mx-2">
              <a class="nav-link position-relative" href="peminjaman.php?status=menunggu" title="Pengajuan Menunggu Verifikasi">
                <i class="far fa-bell fa-fw topbar-bell-icon"></i>
                <?php if ($jmlPending > 0): ?>
                  <span class="badge badge-danger badge-counter topbar-bell-badge"><?= $jmlPending; ?></span>
                <?php endif; ?>
              </a>
            </li>

            <div class="topbar-divider d-none d-sm-block mx-2"></div>

            <li class="nav-item pr-2">
              <a href="profil.php" class="text-decoration-none d-flex align-items-center topbar-profile-box" title="Buka Profil & Pengaturan Sistem">
                <div class="text-right mr-2">
                  <div class="font-weight-bold text-dark topbar-profile-name"><?= htmlspecialchars($namaLogin); ?></div>
                  <div class="text-muted topbar-profile-role">Admin Sarpras</div>
                </div>
                <?php if ($fotoAdminHeader !== '' && file_exists(__DIR__ . '/../gambar/profil/' .$fotoAdminHeader)): ?>
                  <img src="../gambar/profil/<?= htmlspecialchars($fotoAdminHeader) ?>?v=<?= time() ?>"
                       alt="Foto Admin"
                       class="rounded-circle border"
                       style="width: 38px; height: 38px; object-fit: cover; border-color: #cbd5e1 !important;">
                <?php else: ?>
                  <div class="avatar-inisial">
                    <?= strtoupper(substr($namaLogin, 0, 1)); ?>
                  </div>
                <?php endif; ?>
              </a>
            </li>
          </ul>
        </nav>