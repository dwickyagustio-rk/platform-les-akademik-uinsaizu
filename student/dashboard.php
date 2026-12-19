<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isStudentSession = isset($_SESSION['student']) || (strtolower((string) ($_SESSION['role'] ?? '')) === 'student');
if (!isset($_SESSION['user_id']) || !$isStudentSession) {
    header("location: ../index.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

if (!isset($db)) {
    require_once '../config/config.php';
    $db = new Database();
}

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$nama = $_SESSION['nama'] ?? 'Mahasiswa';

$sesi_aktif   = 0;
$sesi_selesai = 0;
$total_sesi   = 0;

if ($user_id > 0) {
    try {
        $row_total = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
        ");
        $total_sesi = (int) ($row_total[0]['total'] ?? 0);

        $row_aktif = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
              AND status IN ('active', 'confirmed', 'paid', 'ongoing', 'waiting_verification', 'pending_payment')
        ");
        $sesi_aktif = (int) ($row_aktif[0]['total'] ?? 0);

        $row_selesai = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
              AND status IN ('completed', 'done', 'finished')
        ");
        $sesi_selesai = (int) ($row_selesai[0]['total'] ?? 0);
    } catch (Exception $e) {
        $sesi_aktif   = 0;
        $sesi_selesai = 0;
        $total_sesi   = 0;
    }
}
?>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0">Dashboard Mahasiswa</h3>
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

    <!-- Sambutan / Callout -->
    <div class="row mb-4">
      <div class="col-12">
        <div class="card border-0 shadow-sm bg-success text-white">
          <div class="card-body p-4">
            <h4 class="fw-bold">Selamat Datang, <?= htmlspecialchars($nama); ?>! 👋</h4>
            <p class="mb-0 text-white-50">
              Platform Jasa Les Akademik Internal Kampus 2 UIN Saizu Purbalingga (Saintek & Dakwah). Silakan gunakan menu di samping untuk melihat pengumuman, mencari kelas atau mengelola sesi les Anda, serta bergabung menjadi tutor untuk berbagi ilmu sekaligus memperoleh penghasilan tambahan.
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Kotak Informasi / Statistik Ringkas -->
    <div class="row g-3">
      <!-- Sesi Les Aktif -->
      <div class="col-lg-4 col-md-6">
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $sesi_aktif; ?></h3>
            <p>Total Les Aktif</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-journal-bookmark-fill"></i></div>
        </div>
      </div>

      <!-- Sesi Les Sudah Selesai -->
      <div class="col-lg-4 col-md-6">
        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $sesi_selesai; ?></h3>
            <p>Total Les Sudah Selesai</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-patch-check-fill"></i></div>
        </div>
      </div>

      <!-- Total Seluruh Sesi Les -->
      <div class="col-lg-4 col-md-12">
        <div class="small-box text-bg-primary shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $total_sesi; ?></h3>
            <p>Total Seluruh Sesi Les</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-collection-fill"></i></div>
        </div>
      </div>
    </div>
    <!--end::Row-->

    <!-- Petunjuk Singkat -->
    <div class="row mt-2">
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white py-3">
            <h5 class="card-title fw-bold mb-0"><i class="bi bi-info-circle me-2 text-success"></i>Panduan Cepat studYUK</h5>
          </div>
          <div class="card-body">
            <ul>
                <li><b>Pengumuman:</b> Pantau informasi terbaru dari admin, seperti pengingat keamanan akun dan jadwal pemeliharaan sistem.</li>
                <li><b>Cari Kelas:</b> Temukan les yang sesuai dengan mata kuliah, kategori, atau jadwal terdekat dari mahasiswa Fakultas Saintek maupun Fakultas Dakwah Kampus 2.</li>
                <li><b>Kelola Kelas:</b> Pantau sesi les yang Anda ikuti maupun yang Anda kelola.</li>
                <li><b>Daftar Jadi Tutor:</b> Buka sesi les, bantu teman kuliah memahami materi, dan dapatkan penghasilan dari setiap sesi.</li>
                <li><b>Biodata:</b> Pastikan informasi akun, foto profil, dan password Anda selalu diperbarui dengan benar.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!--end::App Content-->