<?php
include 'koneksi.php';

if (isset($_SESSION['id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: dashboard_admin/index.php");
        exit;
    } else {
        // Cek langsung ke database berdasarkan kolom ENUM ('belum_aktif', 'aktif', 'nonaktif')
        $idSesi = intval($_SESSION['id']);
        $stmtCek = mysqli_prepare($conn, "SELECT status FROM user WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtCek, "i", $idSesi);
        mysqli_stmt_execute($stmtCek);
        $resCek = mysqli_stmt_get_result($stmtCek);
        $rowCek = mysqli_fetch_assoc($resCek);
        mysqli_stmt_close($stmtCek);

        $statusSesi = $rowCek['status'] ?? '';

        if ($statusSesi === 'aktif') {
            header("Location: dashboard_pengguna/index.php");
            exit;
        } else {
            session_unset();
            session_destroy();
            $redirectPesan = ($statusSesi === 'belum_aktif') ? 'belum_aktif' : 'nonaktif';
            header("Location: index.php?pesan=" . $redirectPesan);
            exit;
        }
    }
}

$token = buat_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="gambar/logoBTH.png" rel="icon">
  <title>Login - SIPEKA Universitas BTH</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="assets/css/style.css" rel="stylesheet">
</head>

<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">
  <div class="w-full max-w-3xl mx-auto bg-white shadow-xl overflow-hidden flex flex-col md:flex-row rounded-2xl border border-slate-200">
    
    <!-- Bagian Kiri (50%): Gambar Gedung -->
    <div class="md:w-1/2 relative h-48 md:h-auto min-h-[420px] bg-blue-950">
      <img src="gambar/bsc.jpg" alt="Gedung Universitas BTH" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-blue-950/85 via-black/25 to-transparent"></div>
      
      <div class="absolute top-4 left-4 bg-white/95 px-3 py-1.5 rounded-lg shadow">
        <img src="gambar/logoBTH.png" alt="Logo BTH" class="h-7">
      </div>

      <div class="absolute bottom-6 left-6 right-6 text-white hidden md:block">
        <span class="bg-blue-600 text-[10px] font-semibold px-2.5 py-0.5 rounded-full uppercase tracking-wider">Portal Sarpras</span>
        <h3 class="text-base font-bold mt-1.5">SIPEKA Universitas BTH</h3>
        <p class="text-xs text-slate-200 mt-1 leading-relaxed">Sistem Peminjaman Peralatan Event Kampus secara cepat dan terjadwal.</p>
      </div>
    </div>

    <!-- Bagian Kanan (50%): Form Login -->
    <div class="md:w-1/2 p-6 md:p-7 flex flex-col justify-center">
      <div class="flex justify-center mb-2">
        <img src="gambar/logoBTH.png" alt="Logo Universitas BTH" class="h-14">
      </div>

      <div class="text-center mb-4">
        <h1 class="text-lg font-bold text-slate-800">UNIVERSITAS BTH</h1>
        <p class="text-xs text-blue-600 font-semibold">SIPEKA — Masuk dan Verifikasi</p>
      </div>

      <!-- Alert Pesan -->
      <?php if (isset($_GET['pesan'])): ?>
        <?php
          $pesan = $_GET['pesan'];
          $alert_class = "bg-red-50 border-red-500 text-red-700";
          $icon = "fa-circle-exclamation";
          $teks = "";

          if ($pesan == 'gagal') {
              $teks = "Username atau Password salah!";
          } elseif ($pesan == 'belum_aktif') {
              $alert_class = "bg-amber-50 border-amber-500 text-amber-800";
              $icon = "fa-triangle-exclamation";
              $teks = "Akun belum diaktivasi. Silakan aktivasi di bawah.";
          } elseif ($pesan == 'nonaktif') {
              $alert_class = "bg-red-50 border-red-500 text-red-700";
              $icon = "fa-user-lock";
              $teks = "Akun organisasi Anda dinonaktifkan oleh Admin Sarpras. Silakan hubungi Bagian Sarpras.";
          } elseif ($pesan == 'blokir') {
              $icon = "fa-lock";
              $teks = "Terlalu banyak percobaan gagal. Tunggu 15 menit.";
          } elseif ($pesan == 'aktivasi_sukses') {
              $alert_class = "bg-emerald-50 border-emerald-500 text-emerald-700";
              $icon = "fa-circle-check";
              $teks = "Aktivasi berhasil! Silakan login.";
          } elseif ($pesan == 'logout') {
              $alert_class = "bg-blue-50 border-blue-500 text-blue-700";
              $icon = "fa-circle-info";
              $teks = "Anda telah berhasil keluar.";
          } elseif ($pesan == 'belum_login') {
              $teks = "Silakan login terlebih dahulu.";
          } elseif ($pesan == 'akses_ditolak') {
              $teks = "Akses ditolak.";
          }
        ?>
        <?php if ($teks): ?>
          <div class="mb-3 p-2.5 border-l-4 rounded-r-lg text-xs flex items-center gap-2 fade-in auto-dismiss <?= $alert_class ?>">
            <i class="fa-solid <?= $icon ?>"></i>
            <span><?= aman($teks) ?></span>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <!-- Form Login -->
      <form action="aksi.php" method="POST" class="space-y-3">
        <input type="hidden" name="token" value="<?= aman($token); ?>">

        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Username</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
              <i class="fa-solid fa-user"></i>
            </span>
            <input type="text" name="username"
                   class="w-full pl-9 pr-3 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                   placeholder="Masukkan username" required>
          </div>
        </div>

        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Password</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
              <i class="fa-solid fa-lock"></i>
            </span>
            <input type="password" name="password" id="inputPassword"
                   class="w-full pl-9 pr-9 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                   placeholder="Masukkan password" required>
            <button type="button" onclick="togglePassword('inputPassword', 'ikonMata')" 
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 text-xs">
              <i class="fa-solid fa-eye" id="ikonMata"></i>
            </button>
          </div>
        </div>

        <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl transition text-sm shadow mt-1">
          <i class="fa-solid fa-right-to-bracket mr-1.5"></i> Masuk
        </button>
      </form>

      <!-- Kotak Tombol Aktivasi -->
      <div class="mt-4 p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-center text-[11px] text-slate-600">
        Organisasi sudah didaftarkan Admin tapi belum punya password?
        <a href="aktivasi.php" class="block mt-1 text-blue-600 hover:text-blue-800 font-semibold hover:underline">
          <i class="fa-solid fa-user-check mr-1"></i> Cek & Aktivasi Akun Organisasi
        </a>
      </div>
    </div>
  </div>

  <script src="assets/js/script.js"></script>
</body>
</html>