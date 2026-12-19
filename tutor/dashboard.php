<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isTutorSession = isset($_SESSION['tutor']) || (strtolower((string) ($_SESSION['role'] ?? '')) === 'tutor');
if (!isset($_SESSION['user_id']) || !$isTutorSession) {
    header("location: ../index.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

if (!isset($db)) {
    require_once '../config/config.php';
    $db = new Database();
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
$namaTutor = $_SESSION['nama'] ?? 'Tutor';

$sesiAktif = 0;
$totalSesi = 0;
$saldoTutor = 0;
$uangBaruMasuk = 0;

if ($userId > 0) {
    try {
        $profilTutor = $db->get('tutor_profiles', ['user_id' => $userId]);
        $saldoTutor = (float) ($profilTutor['balance'] ?? 0);
    } catch (Exception $e) {
        $saldoTutor = 0;
    }

    try {
        $rowTotal = $db->sql("
            SELECT COUNT(*) AS total
            FROM tutor_schedules
            WHERE tutor_id = {$userId}
        ");
        $totalSesi = (int) ($rowTotal[0]['total'] ?? 0);
    } catch (Exception $e) {
        $totalSesi = 0;
    }

    try {
        $rowAktif = $db->sql("
            SELECT COUNT(*) AS total
            FROM tutor_schedules
            WHERE tutor_id = {$userId}
              AND status IN ('available', 'booked')
        ");
        $sesiAktif = (int) ($rowAktif[0]['total'] ?? 0);
    } catch (Exception $e) {
        $sesiAktif = 0;
    }

    try {
        $rowBaru = $db->sql("
            SELECT COALESCE(SUM(amount), 0) AS total
            FROM balance_mutations
            WHERE tutor_id = {$userId}
              AND type = 'credit'
              AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $uangBaruMasuk = (float) ($rowBaru[0]['total'] ?? 0);
    } catch (Exception $e) {
        $uangBaruMasuk = 0;
    }
}
?>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0">Dashboard Tutor</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <div class="container-fluid">

    <div class="row mb-4">
      <div class="col-12">
        <div class="card border-0 shadow-sm bg-dark text-white">
          <div class="card-body p-4">
            <h4 class="fw-bold">Selamat Datang, <?= htmlspecialchars($namaTutor); ?>! 🎓</h4>
            <p class="mb-0 text-white-50">
              Panel Pengajar studYUK Kampus 2 UIN Saizu Purwokerto. Pantau pengumuman, kelola sesi bimbingan les mahasiswa, lihat pendaftar, dan cek saldo Anda dari sini.
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- kotak statistik bertumpuk atas - bawah -->
    <div class="row g-3">
      <!-- kolom kiri - bimbingan les aktif & total smua sesi les -->
      <div class="col-lg-6 col-md-6">
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-3">
          <div class="inner">
            <h3><?= $sesiAktif; ?></h3>
            <p>Bimbingan Les Aktif</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-journal-check"></i></div>
        </div>

        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $totalSesi; ?></h3>
            <p>Total Seluruh Sesi Les</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-collection-fill"></i></div>
        </div>
      </div>

      <!-- kolom kanan: saldo tutor & uang baru masuk -->
      <div class="col-lg-6 col-md-6">
        <div class="small-box shadow-sm rounded-3 mb-3" style="background-color: #134e4a; color: #fff;">
          <div class="inner">
            <h3>Rp <?= number_format($saldoTutor, 0, ',', '.'); ?></h3>
            <p>Saldo Tutor</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-cash-stack"></i></div>
        </div>

        <div class="small-box shadow-sm rounded-3 mb-0" style="background-color: #0d9488; color: #fff;">
          <div class="inner">
            <h3>Rp <?= number_format($uangBaruMasuk, 0, ',', '.'); ?></h3>
            <p>Uang Baru Masuk (24 Jam)</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-wallet2"></i></div>
        </div>
      </div>
    </div>
    <!--end::Row-->

    <div class="row mt-4">
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white py-3">
            <h5 class="card-title fw-bold mb-0"><i class="bi bi-info-circle me-2 text-dark"></i>Panduan Cepat studYUK</h5>
          </div>
          <div class="card-body">
            <ul>
              <li><b>Pengumuman:</b> Pantau informasi terbaru dari admin, seperti pengingat keamanan akun dan jadwal pemeliharaan sistem.</li>
              <li><b>Kelola Kelas:</b> Buat sesi bimbingan les, perbarui status sesi, dan kelola tautan pertemuan.</li>
              <li><b>Lihat Pendaftar:</b> Pantau daftar mahasiswa yang mendaftar pada sesi Anda, cek status pembayaran dan kelas, serta lihat foto profil pendaftar.</li>
              <li><b>Kelola Keuangan:</b> Pantau pemasukan sesi les dan riwayat mutasi saldo Anda.</li>
              <li><b>Biodata:</b> Pastikan informasi akun, foto profil, dan password Anda selalu diperbarui dengan benar.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!--end::App Content-->