<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['id']) or $_SESSION['role'] !== 'pengguna') {
    header("Location: ../index.php?pesan=belum_login");
    exit;
}

$id           = intval($_SESSION['id']);
$namaLogin    = $_SESSION['nama'] ?? 'Organisasi';
$gambarOrg    = $_SESSION['gambar'] ?? '';
$halamanAktif = basename($_SERVER['PHP_SELF']);

// Ambil nama & foto profil terbaru langsung dari tabel user
$qUserHdr = mysqli_query($conn, "SELECT * FROM user WHERE id = {$id} LIMIT 1");
if (!$qUserHdr || mysqli_num_rows($qUserHdr) === 0) {
    $qUserHdr = mysqli_query($conn, "SELECT * FROM user WHERE user_id = {$id} LIMIT 1");
}
if ($qUserHdr && $rowUserHdr = mysqli_fetch_assoc($qUserHdr)) {
    foreach (['nama', 'nama_organisasi', 'nama_lengkap', 'name'] as $colN) {
        if (!empty($rowUserHdr[$colN])) {
            $namaLogin = $rowUserHdr[$colN];
            $_SESSION['nama'] = $namaLogin;
            break;
        }
    }
    foreach (['gambar', 'foto', 'logo', 'avatar', 'foto_profil'] as $colG) {
        if (array_key_exists($colG, $rowUserHdr)) {
            $gambarOrg = $rowUserHdr[$colG] ?? '';
            $_SESSION['gambar'] = $gambarOrg;
            break;
        }
    }
}

$pathGambar = "../gambar/" . $gambarOrg . "?v=" . time();
$adaFoto    = (!empty($gambarOrg) && file_exists(__DIR__ . "/../gambar/" . $gambarOrg));

$qNotifCount = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM notifikasi WHERE user_id = '$id' AND status = 'belum_dibaca'");
$jmlNotif    = $qNotifCount ? mysqli_fetch_assoc($qNotifCount)['jml'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link href="../gambar/logoBTH.png" rel="icon">
  <title>SIPEKA — Portal Organisasi Universitas BTH</title>

  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/gh/indrijunanda/RuangAdmin@master/css/ruang-admin.min.css" rel="stylesheet">
  <link href="../assets/css/kalender.css?v=3" rel="stylesheet">

  <style>
    .avatar-inisial {
      width: 36px; height: 36px; border-radius: 10px;
      background: #1e3a5f; color: #ffffff; font-weight: 700;
      display: inline-flex; align-items: center; justify-content: center;
      font-size: 13px;
    }
    .topbar-profile-link {
      text-decoration: none !important;
      padding: 4px 8px;
      border-radius: 10px;
      transition: background-color 0.18s ease;
    }
    .topbar-profile-link:hover {
      background-color: #f1f5f9;
    }
  </style>
</head>

<body id="page-top">
  <div id="wrapper">
    
    <!-- Sidebar -->
    <ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">
      <a class="sidebar-brand" href="index.php">
        <div class="sidebar-brand-icon">
          <img src="../gambar/logoBTH.png" alt="Logo BTH">
        </div>
        <div class="sidebar-brand-text">SIPEKA <span>BTH</span></div>
      </a>

      <div class="sidebar-heading mt-3">Navigasi</div>

      <li class="nav-item <?= ($halamanAktif == 'index.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="index.php">
          <i class="fas fa-fw fa-th-large"></i>
          <span>Dashboard</span>
        </a>
      </li>

      <li class="nav-item <?= ($halamanAktif == 'peralatan.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="peralatan.php">
          <i class="fas fa-fw fa-box-open"></i>
          <span>Daftar Peralatan</span>
        </a>
      </li>

      <li class="nav-item <?= ($halamanAktif == 'profil.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="profil.php">
          <i class="fas fa-fw fa-user-circle"></i>
          <span>Profil Organisasi</span>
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
            <span class="font-weight-bold text-dark" style="font-size: 0.85rem;">Portal Peminjaman Sarpras Kampus</span>
            <span class="text-muted" style="font-size: 0.72rem;">Universitas Bakti Tunas Husada</span>
          </div>

          <ul class="navbar-nav ml-auto align-items-center">
            <li class="nav-item mx-2">
              <a class="nav-link position-relative" href="index.php#sectionNotifikasi" title="Notifikasi">
                <i class="far fa-bell fa-fw" style="font-size: 1.05rem;"></i>
                <?php if ($jmlNotif > 0): ?>
                  <span class="badge badge-danger badge-counter" style="font-size: 9px;"><?= $jmlNotif; ?></span>
                <?php endif; ?>
              </a>
            </li>

            <div class="topbar-divider d-none d-sm-block mx-2"></div>

            <li class="nav-item pr-2">
              <a href="profil.php" class="d-flex align-items-center topbar-profile-link" title="Buka Profil Organisasi">
                <div class="text-right mr-2">
                  <div class="font-weight-bold text-dark" style="font-size: 0.78rem; line-height: 1.2; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($namaLogin); ?></div>
                  <div class="text-muted" style="font-size: 0.68rem;">Organisasi Mahasiswa</div>
                </div>
                <?php if ($adaFoto): ?>
                  <img class="rounded-circle border" src="<?= htmlspecialchars($pathGambar); ?>" style="width: 36px; height: 36px; object-fit: cover; border-color: #cbd5e1 !important;" alt="Avatar">
                <?php else: ?>
                  <div class="avatar-inisial">
                    <?= strtoupper(substr($namaLogin, 0, 1)); ?>
                  </div>
                <?php endif; ?>
              </a>
            </li>
          </ul>
        </nav>