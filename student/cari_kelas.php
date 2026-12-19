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

$studentId = (int) ($_SESSION['user_id'] ?? 0);
$pesan = '';
$tipePesan = 'success';

$defaultAvatar = '../assets/img/profile.png';
$uploadDir     = '../assets/img/uploads/';

$kataKunci = trim($_GET['q'] ?? '');
$urutan    = $_GET['sort'] ?? 'terdekat';

$allowedSort = ['terdekat', 'terbaru', 'terlama', 'waktu_terlama'];
if (!in_array($urutan, $allowedSort, true)) {
    $urutan = 'terdekat';
}

// proses pendaftaran/booking sesi bimbingan oleh mahasiswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['daftar_sesi']) && $studentId > 0) {
    $scheduleId = (int) ($_POST['schedule_id'] ?? 0);

    if ($scheduleId <= 0) {
        $pesan = 'Sesi bimbingan tidak valid.';
        $tipePesan = 'danger';
    } else {
        try {
            $sesiRows = $db->sql("
                SELECT *
                FROM tutor_schedules
                WHERE id = {$scheduleId}
                LIMIT 1
            ");
            $sesi = $sesiRows[0] ?? null;

            if (!$sesi) {
                $pesan = 'Data sesi bimbingan tidak ditemukan.';
                $tipePesan = 'danger';
            } elseif (strtolower($sesi['status'] ?? '') === 'completed') {
                $pesan = 'Sesi bimbingan ini sudah selesai.';
                $tipePesan = 'warning';
            } else {
                $sudahDaftarRows = $db->sql("
                    SELECT id
                    FROM bookings
                    WHERE schedule_id = {$scheduleId}
                      AND student_id = {$studentId}
                      AND status != 'rejected'
                    LIMIT 1
                ");

                $terdaftarRows = $db->sql("
                    SELECT COUNT(*) AS total
                    FROM bookings
                    WHERE schedule_id = {$scheduleId}
                      AND status != 'rejected'
                ");
                $jmlTerdaftar = (int) ($terdaftarRows[0]['total'] ?? 0);
                $kuotaMax     = (int) ($sesi['quota'] ?? 0);

                if (!empty($sudahDaftarRows)) {
                    $pesan = 'Anda sudah terdaftar pada sesi bimbingan ini.';
                    $tipePesan = 'warning';
                } elseif ($kuotaMax > 0 && $jmlTerdaftar >= $kuotaMax) {
                    $pesan = 'Kuota pendaftar untuk sesi ini sudah penuh.';
                    $tipePesan = 'danger';
                } else {
                    $kodeBooking = 'BK-' . date('ymd') . '-' . $studentId . rand(10, 99);
                    $topikGabungan = trim(($sesi['subject_name'] ?? '') . ' - ' . ($sesi['topic'] ?? ''), ' -');

                    $okBooking = $db->insert('bookings', [
                        'booking_code'  => $kodeBooking,
                        'student_id'    => $studentId,
                        'tutor_id'      => (int) ($sesi['tutor_id'] ?? 0),
                        'schedule_id'   => $scheduleId,
                        'subject_topic' => $topikGabungan,
                        'meeting_link'  => $sesi['meeting_link'] ?? '',
                        'status'        => 'pending_payment',
                    ]);

                    if ($okBooking) {
                        $pesan = 'Berhasil mendaftar sesi bimbingan dengan kode ' . $kodeBooking . '.';
                        $tipePesan = 'success';
                    } else {
                        $pesan = 'Gagal mendaftar sesi bimbingan.';
                        $tipePesan = 'danger';
                    }
                }
            }
        } catch (Exception $e) {
            $pesan = 'Terjadi kesalahan saat memproses pendaftaran.';
            $tipePesan = 'danger';
        }
    }
}

$daftarKelas = [];
try {
    $sql = "
        SELECT ts.*,
               u.full_name AS nama_tutor,
               u.avatar AS avatar_tutor,
               COUNT(CASE WHEN b.status != 'rejected' THEN b.id END) AS jumlah_pendaftar,
               MAX(CASE WHEN b.student_id = {$studentId} AND b.status != 'rejected' THEN 1 ELSE 0 END) AS sudah_daftar
        FROM tutor_schedules ts
        LEFT JOIN users u ON ts.tutor_id = u.id
        LEFT JOIN bookings b ON b.schedule_id = ts.id
        WHERE ts.status IN ('available', 'booked')
    ";

    if ($kataKunci !== '') {
        $aman = addslashes($kataKunci);
        $sql .= " AND (ts.subject_name LIKE '%{$aman}%' OR ts.topic LIKE '%{$aman}%' OR u.full_name LIKE '%{$aman}%')";
    }

    $sql .= " GROUP BY ts.id ";

    switch ($urutan) {
        case 'terbaru':
            $sql .= " ORDER BY ts.id DESC";
            break;
        case 'terlama':
            $sql .= " ORDER BY ts.id ASC";
            break;
        case 'waktu_terlama':
            $sql .= " ORDER BY ts.session_date DESC, ts.start_time DESC, ts.id DESC";
            break;
        case 'terdekat':
        default:
            $sql .= " ORDER BY ts.session_date ASC, ts.start_time ASC, ts.id ASC";
            break;
    }

    $daftarKelas = $db->sql($sql);
} catch (Exception $e) {
    $daftarKelas = [];
}
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Cari Kelas</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Cari Kelas</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">

    <?php if ($pesan !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($tipePesan); ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- filter & pencarian sesi bimbingan -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="get" action="./" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="cari_kelas">

          <div class="col-md-5">
            <label for="q" class="form-label">Cari Mata Kuliah / Materi / Tutor</label>
            <input
              type="text"
              name="q"
              id="q"
              class="form-control"
              placeholder="Contoh: Pemrograman Web, PHP PDO..."
              value="<?= htmlspecialchars($kataKunci); ?>"
            >
          </div>

          <div class="col-md-4">
            <label for="sort" class="form-label">Urutkan Berdasarkan</label>
            <select name="sort" id="sort" class="form-select">
              <option value="terdekat" <?= $urutan === 'terdekat' ? 'selected' : ''; ?>>Kelas Waktu Terdekat</option>
              <option value="terbaru" <?= $urutan === 'terbaru' ? 'selected' : ''; ?>>Paling Terbaru</option>
              <option value="terlama" <?= $urutan === 'terlama' ? 'selected' : ''; ?>>Paling Terlama</option>
              <option value="waktu_terlama" <?= $urutan === 'waktu_terlama' ? 'selected' : ''; ?>>Kelas Waktu Terlama / Terjauh</option>
            </select>
          </div>

          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-search me-1"></i> Terapkan
            </button>
            <a href="./?page=cari_kelas" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- daftar sesi bimbingan tersedia -->
    <?php if (empty($daftarKelas)): ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-4 text-muted">
          Belum ada sesi bimbingan les yang sesuai dengan pencarian.
        </div>
      </div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($daftarKelas as $kls): ?>
          <?php
            $kuotaMax    = (int) ($kls['quota'] ?? 0);
            $pendaftar   = (int) ($kls['jumlah_pendaftar'] ?? 0);
            $penuh       = ($kuotaMax > 0 && $pendaftar >= $kuotaMax);
            $sudahDaftar = ((int) ($kls['sudah_daftar'] ?? 0)) === 1;
            $tgl         = !empty($kls['session_date']) ? date('d M Y', strtotime($kls['session_date'])) : '-';
            $jam         = substr($kls['start_time'] ?? '00:00', 0, 5) . ' - ' . substr($kls['end_time'] ?? '00:00', 0, 5);

            $fotoTutor = $defaultAvatar;
            if (!empty($kls['avatar_tutor']) && !in_array($kls['avatar_tutor'], ['default.png', 'profile.png'])) {
                $cekAvatar = $uploadDir . basename($kls['avatar_tutor']);
                if (file_exists($cekAvatar)) {
                    $fotoTutor = $cekAvatar;
                }
            }
          ?>
          <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <span class="badge text-bg-info"><?= htmlspecialchars($kls['subject_name'] ?? '-'); ?></span>
                  <span class="fw-bold text-success">Rp <?= number_format((float) ($kls['price'] ?? 0), 0, ',', '.'); ?></span>
                </div>

                <h5 class="card-title fw-bold mb-2"><?= htmlspecialchars($kls['topic'] ?? '-'); ?></h5>

                <div class="d-flex align-items-center gap-2 mb-3">
                  <img
                    src="<?= htmlspecialchars($fotoTutor); ?>"
                    alt="Foto <?= htmlspecialchars($kls['nama_tutor'] ?? 'Tutor'); ?>"
                    class="rounded-circle border"
                    style="width: 36px; height: 36px; object-fit: cover;"
                  >
                  <div class="small text-muted">
                    Tutor: <strong class="text-dark"><?= htmlspecialchars($kls['nama_tutor'] ?? 'Tutor'); ?></strong>
                  </div>
                </div>

                <div class="small mb-2">
                  <i class="bi bi-calendar-event me-1"></i><?= htmlspecialchars($tgl); ?> | <?= htmlspecialchars($jam); ?> WIB
                </div>

                <div class="small mb-3">
                  <i class="bi bi-people me-1"></i>Pendaftar: <strong><?= $pendaftar; ?> / <?= $kuotaMax; ?></strong>
                  <?php if ($penuh): ?>
                    <span class="badge text-bg-danger ms-1">Penuh</span>
                  <?php else: ?>
                    <span class="badge text-bg-light text-dark border ms-1">Tersedia</span>
                  <?php endif; ?>
                </div>

                <div class="mt-auto">
                  <?php if ($sudahDaftar): ?>
                    <button type="button" class="btn btn-secondary w-100" disabled>Sudah Terdaftar</button>
                  <?php elseif ($penuh): ?>
                    <button type="button" class="btn btn-outline-danger w-100" disabled>Kuota Penuh</button>
                  <?php else: ?>
                    <a href="./?page=daftar_kelas&id=<?= (int) ($kls['id'] ?? 0); ?>" class="btn btn-primary w-100">
                      Lihat Lebih Detail
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>