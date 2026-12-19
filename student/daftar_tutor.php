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

$userId = (int) ($_SESSION['user_id'] ?? 0);
$pesan = '';
$tipePesan = 'success';

$pengajuan = $userId ? $db->get('tutor_profiles', ['user_id' => $userId]) : null;
$status = $pengajuan['approval_status'] ?? null;

// proses simpen pengajuan baru/kirim ulang klo ditolak
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['daftar_tutor']) && $userId > 0) {
    $subjects   = trim($_POST['subjects'] ?? '');
    $hourlyRate = (int) ($_POST['hourly_rate'] ?? 0);
    $bio        = trim($_POST['bio'] ?? '');

    if ($subjects === '' || $hourlyRate <= 0 || $bio === '') {
        $pesan = 'Semua kolom wajib diisi dengan benar.';
        $tipePesan = 'danger';
    } elseif ($status === 'pending' || $status === 'approved') {
        $pesan = 'Pengajuan Anda sudah diproses atau telah disetujui.';
        $tipePesan = 'warning';
    } else {
        $data = [
            'subjects'         => $subjects,
            'hourly_rate'      => $hourlyRate,
            'bio'              => $bio,
            'approval_status'  => 'pending',
            'rejection_reason' => null,
        ];

        if ($status === 'rejected') {
            $ok = $db->save('tutor_profiles', $data, ['user_id' => $userId]);
        } else {
            $data['user_id'] = $userId;
            $ok = $db->insert('tutor_profiles', $data);
        }

        if ($ok) {
            $pengajuan = $db->get('tutor_profiles', ['user_id' => $userId]);
            $status = $pengajuan['approval_status'] ?? 'pending';
            $pesan = 'Pengajuan tutor berhasil dikirim. Silakan tunggu verifikasi admin.';
            $tipePesan = 'success';
        } else {
            $pesan = 'Gagal menyimpan pengajuan tutor.';
            $tipePesan = 'danger';
        }
    }
}
?>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0">Daftar Jadi Tutor</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Daftar Jadi Tutor</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <div class="container-fluid">

    <?php if ($pesan !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($tipePesan); ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- status pengajuan -->
    <?php if ($status === 'pending'): ?>
      <div class="alert alert-warning shadow-sm" role="alert">
        <h5 class="alert-heading mb-1"><i class="bi bi-hourglass-split me-1"></i> Status: Pending (Menunggu Verifikasi)</h5>
        <p class="mb-0">Pengajuan Anda sedang ditinjau oleh admin studYUK.</p>
      </div>
    <?php elseif ($status === 'approved'): ?>
      <div class="alert alert-success shadow-sm" role="alert">
        <h5 class="alert-heading mb-1"><i class="bi bi-check-circle-fill me-1"></i> Status: Approved (Disetujui)</h5>
        <p class="mb-0">Selamat! Pengajuan Anda sudah disetujui. Silakan logout dan login kembali untuk masuk ke halaman Tutor.</p>
      </div>
    <?php elseif ($status === 'rejected'): ?>
      <div class="alert alert-danger shadow-sm" role="alert">
        <h5 class="alert-heading mb-1"><i class="bi bi-x-circle-fill me-1"></i> Status: Rejected (Ditolak)</h5>
        <p class="mb-1">Pengajuan sebelumnya belum disetujui. Anda dapat memperbaiki data di bawah lalu mengirim ulang.</p>
        <?php if (!empty($pengajuan['rejection_reason'])): ?>
          <div class="mt-2 p-2 bg-white text-dark rounded border">
            <strong>Alasan Penolakan:</strong> <?= htmlspecialchars($pengajuan['rejection_reason']); ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- form pengajuan (tampil klo blm dftar/ditolak) -->
    <?php if ($status !== 'pending' && $status !== 'approved'): ?>
      <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
          <h5 class="card-title fw-bold mb-0">Form Pengajuan Tutor</h5>
        </div>
        <div class="card-body">
          <form method="post" action="./?page=daftar_tutor">
            <div class="mb-3">
              <label for="subjects" class="form-label">Mata Kuliah yang Dikuasai</label>
              <input
                type="text"
                name="subjects"
                id="subjects"
                class="form-control"
                placeholder="Contoh: Pemrograman Web, Basis Data, Kalkulus"
                value="<?= htmlspecialchars($pengajuan['subjects'] ?? ''); ?>"
                required
              >
              <div class="form-text">Pisahkan dengan tanda koma jika lebih dari satu mata kuliah.</div>
            </div>

            <div class="mb-3">
              <label for="hourly_rate" class="form-label">Tarif Les per Jam (Rp)</label>
              <input
                type="number"
                name="hourly_rate"
                id="hourly_rate"
                class="form-control"
                min="1000"
                step="500"
                placeholder="Contoh: 25000"
                value="<?= htmlspecialchars($pengajuan['hourly_rate'] ?? ''); ?>"
                required
              >
            </div>

            <div class="mb-3">
              <label for="bio" class="form-label">Bio, Pengalaman & Link Berkas Pendukung</label>
              <textarea
                name="bio"
                id="bio"
                rows="4"
                class="form-control"
                placeholder="Tuliskan pengalaman mengajar, IPK/nilai mata kuliah terkait, daftar sertifikat, atau link Google Drive (Transkrip & Sertifikat)..."
                required
              ><?= htmlspecialchars($pengajuan['bio'] ?? ''); ?></textarea>
            </div>

            <button type="submit" name="daftar_tutor" class="btn btn-primary">
              <i class="bi bi-send me-1"></i> <?= $status === 'rejected' ? 'Kirim Ulang Pengajuan' : 'Kirim Pengajuan'; ?>
            </button>
          </form>
        </div>
      </div>
    <?php endif; ?>

  </div>
</div>
<!--end::App Content-->