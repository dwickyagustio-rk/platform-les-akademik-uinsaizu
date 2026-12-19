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

$filter_status = strtolower(trim($_GET['status'] ?? 'semua'));
if (!in_array($filter_status, ['semua', 'aktif', 'pending', 'selesai', 'ditolak'], true)) {
    $filter_status = 'semua';
}
$kata_kunci = trim($_GET['q'] ?? '');

$kelas_aktif   = 0;
$kelas_pending = 0;
$kelas_selesai = 0;
$kelas_ditolak = 0;
$kelas_total   = 0;
$daftar_kelas  = [];

if ($user_id > 0) {
    try {
        $row_aktif = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
              AND status IN ('active', 'confirmed', 'paid', 'ongoing')
        ");
        $kelas_aktif = (int) ($row_aktif[0]['total'] ?? 0);

        $row_pending = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
              AND status IN ('waiting_verification', 'pending_payment', 'pending')
        ");
        $kelas_pending = (int) ($row_pending[0]['total'] ?? 0);

        $row_selesai = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
              AND status IN ('completed', 'done', 'finished')
        ");
        $kelas_selesai = (int) ($row_selesai[0]['total'] ?? 0);

        $row_ditolak = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
              AND status = 'rejected'
        ");
        $kelas_ditolak = (int) ($row_ditolak[0]['total'] ?? 0);

        $row_total = $db->sql("
            SELECT COUNT(*) AS total
            FROM bookings
            WHERE student_id = {$user_id}
        ");
        $kelas_total = (int) ($row_total[0]['total'] ?? 0);

        $sql = "
            SELECT b.*, u.full_name AS nama_tutor, s.session_date, s.start_time, s.end_time
            FROM bookings b
            LEFT JOIN users u ON b.tutor_id = u.id
            LEFT JOIN tutor_schedules s ON b.schedule_id = s.id
            WHERE b.student_id = {$user_id}
        ";

        if ($filter_status === 'aktif') {
            $sql .= " AND b.status IN ('active', 'confirmed', 'paid', 'ongoing')";
        } elseif ($filter_status === 'pending') {
            $sql .= " AND b.status IN ('waiting_verification', 'pending_payment', 'pending')";
        } elseif ($filter_status === 'selesai') {
            $sql .= " AND b.status IN ('completed', 'done', 'finished')";
        } elseif ($filter_status === 'ditolak') {
            $sql .= " AND b.status = 'rejected'";
        }

        if ($kata_kunci !== '') {
            $aman = addslashes($kata_kunci);
            $sql .= " AND (b.subject_topic LIKE '%{$aman}%' OR b.booking_code LIKE '%{$aman}%' OR u.full_name LIKE '%{$aman}%')";
        }

        $sql .= " ORDER BY b.id DESC";
        $daftar_kelas = $db->sql($sql);
    } catch (Exception $e) {
        $daftar_kelas = [];
    }
}
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Kelola Kelas</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Kelola Kelas</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">

    <!-- ringkasan status booking -->
    <div class="row g-3 mb-3">
      <div class="col-lg col-md-4 col-6">
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $kelas_aktif; ?></h3>
            <p>Les Aktif</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-journal-check"></i></div>
        </div>
      </div>
      <div class="col-lg col-md-4 col-6">
        <div class="small-box text-bg-warning shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $kelas_pending; ?></h3>
            <p>Menunggu / Pending</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-hourglass-split"></i></div>
        </div>
      </div>
      <div class="col-lg col-md-4 col-6">
        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $kelas_selesai; ?></h3>
            <p>Sudah Selesai</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-patch-check-fill"></i></div>
        </div>
      </div>
      <div class="col-lg col-md-6 col-6">
        <div class="small-box text-bg-danger shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $kelas_ditolak; ?></h3>
            <p>Ditolak</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-x-circle-fill"></i></div>
        </div>
      </div>
      <div class="col-lg col-md-6 col-12">
        <div class="small-box text-bg-primary shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $kelas_total; ?></h3>
            <p>Total Seluruh Sesi</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-collection-fill"></i></div>
        </div>
      </div>
    </div>

    <!-- filter & pencarian -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="get" action="./" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="kelola_kelas">

          <div class="col-md-4">
            <label for="status" class="form-label">Filter Status</label>
            <select name="status" id="status" class="form-select">
              <option value="semua" <?= $filter_status === 'semua' ? 'selected' : ''; ?>>Semua Sesi</option>
              <option value="aktif" <?= $filter_status === 'aktif' ? 'selected' : ''; ?>>Masih Aktif / Diterima</option>
              <option value="pending" <?= $filter_status === 'pending' ? 'selected' : ''; ?>>Menunggu Verifikasi / Pending</option>
              <option value="selesai" <?= $filter_status === 'selesai' ? 'selected' : ''; ?>>Sudah Selesai</option>
              <option value="ditolak" <?= $filter_status === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
            </select>
          </div>

          <div class="col-md-5">
            <label for="q" class="form-label">Cari Mata Kuliah / Tutor</label>
            <input
              type="text"
              name="q"
              id="q"
              class="form-control"
              placeholder="Contoh: Pemrograman Web, Kalkulus, atau nama tutor..."
              value="<?= htmlspecialchars($kata_kunci); ?>"
            >
          </div>

          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-search me-1"></i> Filter
            </button>
            <a href="./?page=kelola_kelas" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- tabel dftar kelas/bimbingan -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3">
        <h5 class="card-title fw-bold mb-0">Daftar Kelas / Bimbingan Anda</h5>
      </div>
      <div class="card-body">
        <?php if (empty($daftar_kelas)): ?>
          <div class="text-center py-4 text-muted">
            Belum ada data kelas atau bimbingan yang sesuai dengan filter.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px;">No</th>
                  <th>Kode</th>
                  <th>Mata Kuliah / Topik</th>
                  <th>Tutor</th>
                  <th>Jadwal (Tanggal & Jam)</th>
                  <th>Pertemuan / Link</th>
                  <th style="width: 160px;">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftar_kelas as $no => $kls): ?>
                  <?php
                    $st = strtolower($kls['status'] ?? '');
                    $isSelesai  = in_array($st, ['completed', 'done', 'finished'], true);
                    $isDiterima = in_array($st, ['active', 'confirmed', 'paid', 'ongoing'], true);
                    $isDitolak  = ($st === 'rejected');
                    $bolehBukaLink = ($isDiterima || $isSelesai);

                    if ($isSelesai) {
                        $badge = 'secondary';
                        $labelStatus = 'Selesai';
                    } elseif ($isDiterima) {
                        $badge = 'success';
                        $labelStatus = 'Diterima';
                    } elseif ($isDitolak) {
                        $badge = 'danger';
                        $labelStatus = 'Ditolak';
                    } else {
                        $badge = 'warning';
                        $labelStatus = 'Menunggu Verifikasi';
                    }

                    $tglTampil = !empty($kls['session_date']) ? date('d M Y', strtotime($kls['session_date'])) : '-';
                    $jamTampil = (!empty($kls['start_time']) && !empty($kls['end_time']))
                        ? substr($kls['start_time'], 0, 5) . ' - ' . substr($kls['end_time'], 0, 5) . ' WIB'
                        : '-';
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td><code><?= htmlspecialchars($kls['booking_code'] ?? '-'); ?></code></td>
                    <td><strong><?= htmlspecialchars($kls['subject_topic'] ?? '-'); ?></strong></td>
                    <td><?= htmlspecialchars($kls['nama_tutor'] ?? 'Tutor'); ?></td>
                    <td>
                      <div><?= htmlspecialchars($tglTampil); ?></div>
                      <div class="small text-muted"><?= htmlspecialchars($jamTampil); ?></div>
                    </td>
                    <td class="text-center">
                      <?php if ($bolehBukaLink && !empty($kls['meeting_link'])): ?>
                        <a href="<?= htmlspecialchars($kls['meeting_link']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                          Buka Link
                        </a>
                      <?php else: ?>
                        <span class="text-muted small">Tersedia Setelah Diverifikasi</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <span class="badge text-bg-<?= $badge; ?>"><?= htmlspecialchars($labelStatus); ?></span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>