<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin']) && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
    header("location: ../index.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

if (!isset($db)) {
    require_once '../config/config.php';
    $db = new Database();
}

$nama_admin = $_SESSION['nama'] ?? 'Administrator';

// statistik pengguna & tutor
$total_students  = (int) $db->countWhere('users', ['role' => 'student']);
$total_tutors    = (int) $db->countWhere('users', ['role' => 'tutor']);
$pending_tutors  = (int) $db->countWhere('tutor_profiles', ['approval_status' => 'pending']);
$approved_tutors = (int) $db->countWhere('tutor_profiles', ['approval_status' => 'approved']);

// hitung total pndpatan admin & uang bru msuk (24 jam) dri platform_fee pembayaran terverifikasi
try {
  $row_total = $db->sql("
      SELECT COALESCE(SUM(platform_fee), 0) AS total
      FROM payments
      WHERE status = 'verified'
  ");
  $total_pendapatan = (float) ($row_total[0]['total'] ?? 0);

  $row_baru = $db->sql("
      SELECT COALESCE(SUM(platform_fee), 0) AS total
      FROM payments
      WHERE status = 'verified'
        AND verified_at IS NOT NULL
        AND verified_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
  ");
  $uang_baru_masuk = (float) ($row_baru[0]['total'] ?? 0);
} catch (Exception $e) {
  $total_pendapatan = 0;
  $uang_baru_masuk = 0;
}
?>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0">Dashboard Admin</h3>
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
            <h4 class="fw-bold">Selamat Datang, <?= htmlspecialchars($nama_admin); ?>! 🛠️</h4>
            <p class="mb-0 text-white-50">
            Panel Kontrol Utama studYUK Kampus 2 UIN Saizu Purwokerto. Kelola pengumuman, verifikasi pengajuan tutor, data pengguna, verifikasi pembayaran, sesi kelas, dan keuangan sistem dari sini.
            </p>
          </div>
        </div>
      </div>
    </div>
    <!-- kotak statistik sejajar 3 kolom (atas - bawah) -->
    <div class="row g-3">
      <!-- kolom kiri - mahasiswa & tutor trdaftar -->
      <div class="col-lg-4 col-md-6">
        <div class="small-box text-bg-primary shadow-sm rounded-3 mb-3">
          <div class="inner">
            <h3><?= $total_students; ?></h3>
            <p>Total Mahasiswa Terdaftar</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-people-fill"></i></div>
        </div>
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $total_tutors; ?></h3>
            <p>Total Tutor Terdaftar</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-mortarboard-fill"></i></div>
        </div>
      </div>
      <!-- kolom tngah - pengajuan pending & tutor disetujui -->
      <div class="col-lg-4 col-md-6">
        <div class="small-box text-bg-warning shadow-sm rounded-3 mb-3">
          <div class="inner">
            <h3><?= $pending_tutors; ?></h3>
            <p>Pengajuan Tutor Pending</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-person-exclamation"></i></div>
        </div>

        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $approved_tutors; ?></h3>
            <p>Tutor Disetujui</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-person-check-fill"></i></div>
        </div>
      </div>

      <!-- kolom kanan: total pndapatan & uang bru msuk -->
      <div class="col-lg-4 col-md-12">
        <div class="small-box shadow-sm rounded-3 mb-3" style="background-color: #134e4a; color: #fff;">
          <div class="inner">
            <h3>Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></h3>
            <p>Total Semua Pendapatan</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-cash-stack"></i></div>
        </div>

        <div class="small-box shadow-sm rounded-3 mb-0" style="background-color: #0d9488; color: #fff;">
          <div class="inner">
            <h3>Rp <?= number_format($uang_baru_masuk, 0, ',', '.'); ?></h3>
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
            <h5 class="card-title fw-bold mb-0"><i class="bi bi-shield-lock me-2 text-dark"></i>Tugas Pengelolaan Admin</h5>
          </div>
          <div class="card-body">
            <ul>
              <li><b>Kelola Pengumuman:</b> Publikasikan dan kelola informasi penting terkait operasional maupun pembaruan platform studYUK.</li>
              <li><b>Verifikasi Tutor:</b> Periksa data pengajuan mahasiswa yang ingin menjadi tutor. Jika kompetensinya memadai, klik <i>Approve</i> (role otomatis berubah menjadi tutor). Jika tidak, klik <i>Reject</i> dan berikan alasannya.</li>
              <li><b>Kelola Pengguna:</b> Memantau daftar akun yang terdaftar di sistem dengan validasi email kampus `@mhs.uinsaizu.ac.id`.</li>
              <li><b>Verifikasi Pembayaran:</b> Periksa dan verifikasi bukti transfer mahasiswa untuk mengonfirmasi pendaftaran kelas.</li>
              <li><b>Lihat Kelas:</b> Memantau jadwal dan sesi bimbingan yang berlangsung di platform.</li>
              <li><b>Kelola Keuangan:</b> Memantau transaksi pembayaran masuk, komisi/pendapatan, serta pengajuan penarikan saldo tutor.</li>
              <li><b>Biodata:</b> Pastikan informasi akun, foto profil, dan password Anda selalu diperbarui dengan benar.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!--end::App Content-->