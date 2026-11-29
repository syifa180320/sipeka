<?php
include 'koneksi.php';
$token = buat_token();

// Ambil Nomor HP Admin dari database
$q_admin = mysqli_query($conn, "SELECT nama, tlp FROM user WHERE role = 'admin' AND tlp IS NOT NULL LIMIT 1");
$admin   = mysqli_fetch_assoc($q_admin);
$nama_admin = $admin['nama'] ?? 'Admin Sarpras';
$hp_admin   = $admin['tlp'] ?? '081234567890';

$wa_admin = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $hp_admin));
$pesan_wa = urlencode("Halo $nama_admin, saya ingin mengajukan pendaftaran akun organisasi/HIMA kami di aplikasi SIPEKA Universitas BTH.");

// Cek Pencarian Organisasi
$kata_kunci = trim($_GET['cari'] ?? '');
$hasil_cari = [];
if ($kata_kunci !== '') {
    $like = "%" . $kata_kunci . "%";
    $stmt_cari = mysqli_prepare($conn, "SELECT id, nama, username, gmail, tlp, status FROM user WHERE role = 'pengguna' AND nama LIKE ?");
    mysqli_stmt_bind_param($stmt_cari, "s", $like);
    mysqli_stmt_execute($stmt_cari);
    $res = mysqli_stmt_get_result($stmt_cari);
    while ($row = mysqli_fetch_assoc($res)) {
        $hasil_cari[] = $row;
    }
    mysqli_stmt_close($stmt_cari);
}

// Cek Organisasi Terpilih
$id_pilih = intval($_GET['pilih'] ?? 0);
$org_terpilih = null;
if ($id_pilih > 0) {
    $stmt_pilih = mysqli_prepare($conn, "SELECT id, nama, username, gmail, tlp, status FROM user WHERE id = ? AND role = 'pengguna' LIMIT 1");
    mysqli_stmt_bind_param($stmt_pilih, "i", $id_pilih);
    mysqli_stmt_execute($stmt_pilih);
    $res_pilih = mysqli_stmt_get_result($stmt_pilih);
    $org_terpilih = mysqli_fetch_assoc($res_pilih);
    mysqli_stmt_close($stmt_pilih);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="gambar/logoBTH.png" rel="icon">
  <title>Aktivasi Akun - SIPEKA Universitas BTH</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="assets/css/style.css" rel="stylesheet">
</head>

<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">

<div class="w-full max-w-3xl mx-auto bg-white shadow-xl overflow-hidden flex flex-col md:flex-row rounded-2xl border border-slate-200">

  <!-- Kiri (50%): Gambar -->
  <div class="md:w-1/2 relative h-44 md:h-auto min-h-[440px] bg-blue-950">
    <img src="gambar/bsc.jpg" alt="Gedung BTH" class="w-full h-full object-cover">
    <div class="absolute inset-0 bg-gradient-to-t from-blue-950/85 via-black/25 to-transparent"></div>

    <div class="absolute top-4 left-4 bg-white/95 px-3 py-1.5 rounded-lg shadow">
      <img src="gambar/logoBTH.png" alt="Logo BTH" class="h-7">
    </div>

    <div class="absolute bottom-6 left-6 right-6 text-white hidden md:block">
      <span class="bg-emerald-600 text-[10px] font-semibold px-2.5 py-0.5 rounded-full uppercase tracking-wider">Verifikasi Organisasi</span>
      <h3 class="text-base font-bold mt-1.5">Aktivasi Akun Organisasi</h3>
      <p class="text-xs text-slate-200 mt-1 leading-relaxed">Cek nama organisasi Anda di kampus, lalu lengkapi data dan buat password baru.</p>
    </div>
  </div>

  <!-- Kanan (50%): Form Sebanding -->
  <div class="md:w-1/2 p-6 md:p-7 flex flex-col justify-center">
    <div class="flex justify-center mb-1.5">
      <img src="gambar/logoBTH.png" alt="Logo BTH" class="h-12">
    </div>

    <div class="text-center mb-4">
      <h1 class="text-lg font-bold text-slate-800">AKTIVASI AKUN</h1>
      <p class="text-slate-500 text-xs mt-0.5">
        <?= $org_terpilih ? 'Lengkapi data & buat password baru' : 'Cek apakah HIMA / UKM Anda sudah terdaftar' ?>
      </p>
    </div>

    <!-- Notifikasi Error -->
    <?php if (isset($_GET['pesan'])): ?>
      <?php
        $p = $_GET['pesan'];
        $msg = "";
        if ($p == 'tidak_ditemukan') $msg = "Data organisasi tidak valid atau sudah aktif.";
        elseif ($p == 'password_pendek') $msg = "Password minimal harus 8 karakter.";
        elseif ($p == 'password_beda') $msg = "Konfirmasi password tidak cocok.";
        elseif ($p == 'username_dipakai') $msg = "Username sudah digunakan organisasi lain.";
        elseif ($p == 'blokir') $msg = "Terlalu banyak percobaan gagal. Coba lagi 15 menit.";
      ?>
      <?php if ($msg): ?>
        <div class="mb-3 p-2 bg-red-50 border-l-4 border-red-500 text-red-700 text-xs rounded-r-lg fade-in auto-dismiss">
          <i class="fa-solid fa-circle-exclamation mr-1"></i> <?= aman($msg) ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <!-- TAHAP 1: CARI ORGANISASI -->
    <?php if (!$org_terpilih): ?>
      <form action="aktivasi.php" method="GET" class="mb-3">
        <label class="block text-xs font-medium text-slate-700 mb-1">Cari Nama Organisasi / HIMA / UKM</label>
        <div class="flex gap-1.5">
          <input type="text" name="cari" value="<?= aman($kata_kunci) ?>"
                 placeholder="Ketik nama HIMA (misal: Farmasi)"
                 class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:border-blue-500" required>
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2 rounded-xl text-xs font-medium shrink-0 transition">
            <i class="fa-solid fa-magnifying-glass"></i> Cek
          </button>
        </div>
      </form>

      <?php if ($kata_kunci !== ''): ?>
        <?php if (count($hasil_cari) > 0): ?>
          <div class="space-y-2 max-h-48 overflow-y-auto pr-1 mb-2">
            <?php foreach ($hasil_cari as $org): ?>
              <div class="p-2.5 border border-slate-200 rounded-xl bg-slate-50 flex items-center justify-between gap-2">
                <div>
                  <h4 class="text-xs font-bold text-slate-800"><?= aman($org['nama']) ?></h4>
                  <p class="text-[11px] text-slate-500">
                    <?= $org['status'] == 'belum_aktif' ? '<span class="text-amber-600 font-semibold">Belum Aktivasi</span>' : '<span class="text-emerald-600 font-semibold">Sudah Aktif</span>' ?>
                  </p>
                </div>

                <?php if ($org['status'] == 'belum_aktif'): ?>
                  <a href="aktivasi.php?pilih=<?= $org['id'] ?>" 
                     class="bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold px-2.5 py-1.5 rounded-lg shrink-0 transition">
                    Aktivasi <i class="fa-solid fa-arrow-right ml-0.5"></i>
                  </a>
                <?php else: ?>
                  <a href="index.php" 
                     class="bg-slate-200 hover:bg-slate-300 text-slate-700 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg shrink-0 transition">
                    Login
                  </a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-center space-y-1.5 fade-in">
            <i class="fa-solid fa-circle-question text-amber-500 text-xl"></i>
            <h4 class="text-xs font-bold text-slate-800">"<?= aman($kata_kunci) ?>" Belum Terdaftar</h4>
            <p class="text-[11px] text-slate-600 leading-relaxed">
              Silakan ajukan pendaftaran organisasi melalui WhatsApp Admin:
            </p>
            <a href="https://wa.me/<?= $wa_admin ?>?text=<?= $pesan_wa ?>" target="_blank"
               class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold px-3 py-2 rounded-lg shadow transition">
              <i class="fa-brands fa-whatsapp text-sm"></i> Hubungi Admin (<?= aman($hp_admin) ?>)
            </a>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="p-3 bg-blue-50/70 border border-blue-100 rounded-xl text-[11px] text-slate-600 space-y-1">
          <p class="font-semibold text-blue-800"><i class="fa-solid fa-circle-info mr-1"></i> Petunjuk:</p>
          <p>1. Cari nama HIMA/UKM Anda di atas.</p>
          <p>2. Klik <b>Aktivasi</b> untuk mengisi data & password.</p>
          <p>3. Jika belum terdaftar, hubungi WA Admin.</p>
        </div>
      <?php endif; ?>

    <!-- TAHAP 2: FORM LENGKAPI DATA & PASSWORD -->
    <?php elseif ($org_terpilih && $org_terpilih['status'] == 'belum_aktif'): ?>
      <div class="mb-2.5 p-2 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between">
        <div>
          <span class="text-[10px] text-emerald-700 font-medium block">Organisasi Terpilih:</span>
          <span class="text-xs font-bold text-slate-800"><?= aman($org_terpilih['nama']) ?></span>
        </div>
        <a href="aktivasi.php" class="text-[11px] text-blue-600 hover:underline font-medium">Ganti</a>
      </div>

      <form action="proses_aktivasi.php" method="POST" class="space-y-2.5">
        <input type="hidden" name="token" value="<?= aman($token); ?>">
        <input type="hidden" name="id" value="<?= $org_terpilih['id']; ?>">

        <div class="grid grid-cols-2 gap-2">
          <div>
            <label class="block text-[11px] font-medium text-slate-700 mb-0.5">Username</label>
            <input type="text" name="username" value="<?= aman($org_terpilih['username']) ?>"
                   class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-blue-500" required>
          </div>
          <div>
            <label class="block text-[11px] font-medium text-slate-700 mb-0.5">No. WhatsApp</label>
            <input type="text" name="tlp" value="<?= aman($org_terpilih['tlp']) ?>" placeholder="08xxxxxxxxxx"
                   class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-blue-500" required>
          </div>
        </div>

        <div>
          <label class="block text-[11px] font-medium text-slate-700 mb-0.5">Gmail Resmi Organisasi</label>
          <input type="email" name="gmail" value="<?= aman($org_terpilih['gmail']) ?>" placeholder="organisasi@gmail.com"
                 class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-blue-500" required>
        </div>

        <div class="grid grid-cols-2 gap-2">
          <div>
            <label class="block text-[11px] font-medium text-slate-700 mb-0.5">Password Baru</label>
            <div class="relative">
              <input type="password" name="password" id="passBaru" minlength="8" placeholder="Min. 8 karakter"
                     class="w-full px-2.5 py-1.5 pr-7 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-blue-500" required>
              <button type="button" onclick="togglePassword('passBaru', 'ikon1')" class="absolute right-2 top-2 text-slate-400 text-[11px]">
                <i class="fa-solid fa-eye" id="ikon1"></i>
              </button>
            </div>
          </div>
          <div>
            <label class="block text-[11px] font-medium text-slate-700 mb-0.5">Ulangi Password</label>
            <div class="relative">
              <input type="password" name="konfirmasi_password" id="passKonfirm" minlength="8" placeholder="Ulangi"
                     class="w-full px-2.5 py-1.5 pr-7 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-blue-500" required>
              <button type="button" onclick="togglePassword('passKonfirm', 'ikon2')" class="absolute right-2 top-2 text-slate-400 text-[11px]">
                <i class="fa-solid fa-eye" id="ikon2"></i>
              </button>
            </div>
          </div>
        </div>

        <button type="submit"
                class="w-full bg-blue-600 text-white font-semibold py-2 rounded-xl hover:bg-blue-700 transition text-xs shadow mt-1">
          <i class="fa-solid fa-check-circle mr-1"></i> Simpan & Aktifkan Akun
        </button>
      </form>
    <?php else: ?>
      <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-center text-xs text-amber-800">
        Akun sudah aktif atau tidak ditemukan. <a href="index.php" class="font-bold underline">Silakan Login</a>.
      </div>
    <?php endif; ?>

    <div class="text-center mt-4 pt-2.5 border-t border-slate-100 text-[11px] text-slate-600">
      Sudah memiliki akun aktif?
      <a href="index.php" class="text-blue-600 font-semibold hover:underline">Kembali ke Login</a>
    </div>
  </div>
</div>

<script src="assets/js/script.js"></script>
</body>
</html>