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

$studentId  = (int) ($_SESSION['user_id'] ?? 0);
$scheduleId = (int) ($_GET['id'] ?? 0);
$pesan      = '';
$tipePesan  = 'success';

$defaultAvatar = '../assets/img/profile.png';
$uploadDir     = '../assets/img/uploads/';

$rekeningAdmin = [
    ['metode' => 'DANA', 'tujuan' => '0812-3456-7890', 'atas_nama' => 'Admin studYUK'],
    ['metode' => 'GoPay', 'tujuan' => '089-0876-5432', 'atas_nama' => 'Admin studYUK'],
    ['metode' => 'Bank BRI', 'tujuan' => '2242-01-364100-50-9', 'atas_nama' => 'Admin studYUK'],
    ['metode' => 'Bank BCA', 'tujuan' => '3375-20-351202-11-2', 'atas_nama' => 'Admin studYUK'],
];

$sesi    = $scheduleId > 0 ? $db->get('tutor_schedules', ['id' => $scheduleId]) : null;
$tutor   = $sesi ? $db->get('users', ['id' => (int) $sesi['tutor_id']]) : null;
$tutorId = (int) ($sesi['tutor_id'] ?? 0);

$fotoTutor = $defaultAvatar;
if (!empty($tutor['avatar']) && !in_array($tutor['avatar'], ['default.png', 'profile.png'])) {
    $cekAvatar = $uploadDir . basename($tutor['avatar']);
    if (file_exists($cekAvatar)) {
        $fotoTutor = $cekAvatar;
    }
}

$jmlTerdaftar = 0;
if ($scheduleId > 0) {
    $terdaftarRows = $db->sql("
        SELECT COUNT(*) AS total
        FROM bookings
        WHERE schedule_id = {$scheduleId}
          AND status != 'rejected'
    ");
    $jmlTerdaftar = (int) ($terdaftarRows[0]['total'] ?? 0);
}
$kuotaMax = (int) ($sesi['quota'] ?? 0);
$penuh    = ($kuotaMax > 0 && $jmlTerdaftar >= $kuotaMax);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pendaftaran']) && $studentId > 0 && $sesi) {
    $sudahAdaRows = $db->sql("
        SELECT id
        FROM bookings
        WHERE schedule_id = {$scheduleId}
          AND student_id = {$studentId}
          AND status != 'rejected'
        LIMIT 1
    ");
    $sudahAda = !empty($sudahAdaRows);

    if ($sudahAda) {
        $pesan = 'Anda sudah terdaftar pada sesi ini.';
        $tipePesan = 'warning';
    } elseif ($penuh) {
        $pesan = 'Kuota pendaftar untuk sesi ini sudah penuh.';
        $tipePesan = 'danger';
    } elseif (empty($_FILES['payment_proof']['name'])) {
        $pesan = 'Bukti pembayaran wajib diunggah.';
        $tipePesan = 'danger';
    } else {
        $ext = strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
        $namaFile = 'bukti_' . $studentId . '_' . time() . '.' . $ext;
        $folderUpload = '../assets/img/payments/';
        if (!is_dir($folderUpload)) {
            @mkdir($folderUpload, 0775, true);
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && move_uploaded_file($_FILES['payment_proof']['tmp_name'], $folderUpload . $namaFile)) {
            $kodeBooking = 'BK-' . date('ymd') . '-' . $studentId . rand(10, 99);
            $topikGabungan = trim(($sesi['subject_name'] ?? '') . ' - ' . ($sesi['topic'] ?? ''), ' -');

            $db->insert('bookings', [
                'booking_code'  => $kodeBooking,
                'student_id'    => $studentId,
                'tutor_id'      => $tutorId,
                'schedule_id'   => $scheduleId,
                'subject_topic' => $topikGabungan,
                'meeting_link'  => $sesi['meeting_link'] ?? '',
                'status'        => 'waiting_verification',
            ]);

            $bookingBaru = $db->get('bookings', ['booking_code' => $kodeBooking]);
            if ($bookingBaru) {
                $totalBayar  = (float) ($sesi['price'] ?? 0);
                $feePlatform = round($totalBayar * 0.1, 2);
                $netTutor    = $totalBayar - $feePlatform;

                $db->insert('payments', [
                    'booking_id'       => (int) $bookingBaru['id'],
                    'total_amount'     => $totalBayar,
                    'platform_fee'     => $feePlatform,
                    'tutor_net_income' => $netTutor,
                    'payment_proof'    => $namaFile,
                    'status'           => 'pending',
                ]);
            }

            $jmlTerdaftar++;
            $penuh = ($kuotaMax > 0 && $jmlTerdaftar >= $kuotaMax);
            $pesan = 'Pendaftaran & bukti pembayaran berhasil dikirim (' . $kodeBooking . '). Menunggu verifikasi pembayaran oleh admin.';
            $tipePesan = 'success';
        } else {
            $pesan = 'Gagal mengunggah bukti pembayaran (gunakan JPG, JPEG, PNG, atau WEBP).';
            $tipePesan = 'danger';
        }
    }
}
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Daftar Bimbingan Kelas</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Daftar Kelas</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">
    <?php if ($pesan !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($tipePesan); ?> alert-dismissible fade show">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if (!$sesi): ?>
      <div class="alert alert-danger">Data sesi bimbingan tidak ditemukan.</div>
    <?php else: ?>
      <div class="row g-3">
        <!-- info sesi -->
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
              <h5 class="card-title fw-bold mb-0">Detail Sesi Bimbingan</h5>
            </div>
            <div class="card-body">
              <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                <button
                  type="button"
                  class="btn btn-link p-0 border-0 rounded-circle flex-shrink-0"
                  data-bs-toggle="modal"
                  data-bs-target="#modalProfilTutor"
                  title="Perbesar Foto Profil Tutor"
                >
                  <img
                    src="<?= htmlspecialchars($fotoTutor); ?>"
                    alt="Foto <?= htmlspecialchars($tutor['full_name'] ?? 'Tutor'); ?>"
                    class="rounded-circle border"
                    style="width: 56px; height: 56px; object-fit: cover;"
                  >
                </button>
                <div>
                  <div class="fw-bold"><?= htmlspecialchars($tutor['full_name'] ?? 'Tutor'); ?></div>
                  <div class="small text-muted">Tutor</div>
                </div>
              </div>

              <p class="mb-1"><strong>Mata Kuliah:</strong> <?= htmlspecialchars($sesi['subject_name'] ?? '-'); ?></p>
              <p class="mb-1"><strong>Materi:</strong> <?= htmlspecialchars($sesi['topic'] ?? '-'); ?></p>
              <p class="mb-1"><strong>Tanggal & Waktu:</strong> <?= htmlspecialchars(date('d M Y', strtotime($sesi['session_date']))); ?> | <?= htmlspecialchars(substr($sesi['start_time'], 0, 5) . ' - ' . substr($sesi['end_time'], 0, 5)); ?> WIB</p>
              <p class="mb-1"><strong>Pendaftar:</strong> <?= $jmlTerdaftar; ?> / <?= $kuotaMax; ?></p>
              <p class="mb-0"><strong>Tarif:</strong> <span class="text-success fw-bold">Rp <?= number_format((float) ($sesi['price'] ?? 0), 0, ',', '.'); ?></span></p>
            </div>
          </div>
        </div>

        <!-- form upload bukti tf -->
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
              <h5 class="card-title fw-bold mb-0">Form Pendaftaran & Bukti Pembayaran</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-info py-2 small">
                Silakan transfer sebesar <strong>Rp <?= number_format((float) ($sesi['price'] ?? 0), 0, ',', '.'); ?></strong> ke salah satu tujuan pembayaran admin di bawah ini, lalu unggah bukti transfer agar menunggu verifikasi pembayaran oleh admin.
              </div>

              <div class="border rounded-3 p-3 mb-3 bg-light">
                <div class="fw-semibold small mb-2">Tujuan Pembayaran Admin:</div>
                <ul class="list-unstyled mb-0 small">
                  <?php foreach ($rekeningAdmin as $rek): ?>
                    <li class="mb-1">
                      <strong><?= htmlspecialchars($rek['metode']); ?>:</strong>
                      <code><?= htmlspecialchars($rek['tujuan']); ?></code>
                      <span class="text-muted">(a.n. <?= htmlspecialchars($rek['atas_nama']); ?>)</span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>

              <?php if ($penuh): ?>
                <div class="alert alert-danger mb-0">Kuota pendaftar sudah penuh.</div>
              <?php else: ?>
                <form method="post" enctype="multipart/form-data">
                  <div class="mb-3">
                    <label for="payment_proof" class="form-label">Upload Bukti Pembayaran</label>
                    <input type="file" name="payment_proof" id="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                  </div>
                  <button type="submit" name="kirim_pendaftaran" class="btn btn-primary w-100">
                    Kirim Pendaftaran & Bukti Transfer
                  </button>
                  <a href="./?page=cari_kelas" class="btn btn-outline-secondary w-100 mt-2">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                  </a>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- modal preview foto profil tutor -->
      <div class="modal fade" id="modalProfilTutor" tabindex="-1" aria-labelledby="modalProfilTutorLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title fw-bold" id="modalProfilTutorLabel">
                <?= htmlspecialchars($tutor['full_name'] ?? 'Profil Tutor'); ?>
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center bg-light">
              <img
                src="<?= htmlspecialchars($fotoTutor); ?>"
                alt="Foto <?= htmlspecialchars($tutor['full_name'] ?? 'Tutor'); ?>"
                class="img-fluid rounded shadow-sm"
                style="max-height: 60vh; object-fit: contain;"
              >
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>