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

$filterStatus = strtolower(trim($_GET['status'] ?? 'semua'));
if (!in_array($filterStatus, ['semua', 'aktif', 'selesai'], true)) {
    $filterStatus = 'semua';
}

$kataKunci = trim($_GET['q'] ?? '');
$lihatSesiId = (int) ($_GET['sesi_id'] ?? 0);

$totalSesi   = 0;
$sesiAktif   = 0;
$sesiSelesai = 0;
$daftarSesi  = [];
$infoSesi    = null;
$pesertaSesi = [];

try {
    $totalSesi = (int) ($db->sql("SELECT COUNT(*) AS total FROM tutor_schedules")[0]['total'] ?? 0);
    $sesiAktif = (int) ($db->sql("
        SELECT COUNT(*) AS total
        FROM tutor_schedules
        WHERE status IN ('available', 'booked')
    ")[0]['total'] ?? 0);
    $sesiSelesai = (int) ($db->sql("
        SELECT COUNT(*) AS total
        FROM tutor_schedules
        WHERE status = 'completed'
    ")[0]['total'] ?? 0);

    $sql = "
        SELECT
            ts.id,
            ts.tutor_id,
            ts.subject_name,
            ts.topic,
            ts.quota,
            ts.price,
            ts.session_date,
            ts.start_time,
            ts.end_time,
            ts.meeting_link,
            ts.status,
            u.full_name AS nama_tutor,
            u.nim AS nim_tutor,
            COALESCE(p.jml_pendaftar, 0) AS jml_pendaftar
        FROM tutor_schedules ts
        LEFT JOIN users u ON ts.tutor_id = u.id
        LEFT JOIN (
            SELECT b.schedule_id, COUNT(*) AS jml_pendaftar
            FROM bookings b
            INNER JOIN payments p ON p.booking_id = b.id
            WHERE b.status != 'rejected'
              AND p.status = 'verified'
            GROUP BY b.schedule_id
        ) p ON ts.id = p.schedule_id
        WHERE 1=1
    ";

    if ($filterStatus === 'aktif') {
        $sql .= " AND ts.status IN ('available', 'booked')";
    } elseif ($filterStatus === 'selesai') {
        $sql .= " AND ts.status = 'completed'";
    }

    if ($kataKunci !== '') {
        $aman = addslashes($kataKunci);
        $sql .= " AND (ts.subject_name LIKE '%{$aman}%' OR ts.topic LIKE '%{$aman}%' OR u.full_name LIKE '%{$aman}%' OR u.nim LIKE '%{$aman}%')";
    }

    $sql .= " ORDER BY ts.session_date DESC, ts.start_time DESC, ts.id DESC";
    $daftarSesi = $db->sql($sql);

    if ($lihatSesiId > 0) {
        $rowsInfo = $db->sql("
            SELECT ts.*, u.full_name AS nama_tutor, u.nim AS nim_tutor
            FROM tutor_schedules ts
            LEFT JOIN users u ON ts.tutor_id = u.id
            WHERE ts.id = {$lihatSesiId}
            LIMIT 1
        ");
        $infoSesi = $rowsInfo[0] ?? null;

        if ($infoSesi) {
            $pesertaSesi = $db->sql("
                SELECT
                    b.id,
                    b.booking_code,
                    b.created_at,
                    m.full_name AS nama_mahasiswa,
                    m.nim AS nim_mahasiswa,
                    p.status AS payment_status
                FROM bookings b
                INNER JOIN payments p ON p.booking_id = b.id
                LEFT JOIN users m ON b.student_id = m.id
                WHERE b.schedule_id = {$lihatSesiId}
                  AND b.status != 'rejected'
                  AND p.status = 'verified'
                ORDER BY b.id DESC
            ");
        }
    }
} catch (Exception $e) {
    $daftarSesi = [];
    $pesertaSesi = [];
}

$baseFilterUrl = './?page=lihat_kelas&status=' . urlencode($filterStatus) . '&q=' . urlencode($kataKunci);
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Lihat Kelas</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Lihat Kelas</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">

    <!-- ringkasan sesi kelas -->
    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <div class="small-box text-bg-primary shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $totalSesi; ?></h3>
            <p>Total Seluruh Sesi</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-collection-fill"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $sesiAktif; ?></h3>
            <p>Sesi Aktif</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-journal-check"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $sesiSelesai; ?></h3>
            <p>Sesi Selesai</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-patch-check-fill"></i></div>
        </div>
      </div>
    </div>

    <?php if ($infoSesi): ?>
      <?php
        $tglDetail = !empty($infoSesi['session_date']) ? date('d M Y', strtotime($infoSesi['session_date'])) : '-';
        $jamDetail = (!empty($infoSesi['start_time']) && !empty($infoSesi['end_time']))
            ? substr($infoSesi['start_time'], 0, 5) . ' - ' . substr($infoSesi['end_time'], 0, 5) . ' WIB'
            : '-';
        $stDetail = strtolower((string) ($infoSesi['status'] ?? 'available'));
        $isDoneDetail = ($stDetail === 'completed');
      ?>
      <!-- daftar peserta terverifikasi di sesi terpilih -->
      <div class="card border-0 shadow-sm mb-3 border-start border-primary border-4">
        <div class="card-header bg-white py-3">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
              <div class="fw-bold fs-5 mb-1">
                <?= htmlspecialchars($infoSesi['subject_name'] ?? '-'); ?> - <?= htmlspecialchars($infoSesi['topic'] ?? '-'); ?>
              </div>
              <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                <span>
                  Status Kelas:
                  <span class="badge text-bg-<?= $isDoneDetail ? 'secondary' : 'info'; ?>">
                    <?= $isDoneDetail ? 'Selesai' : 'Aktif'; ?>
                  </span>
                </span>
                <span>|</span>
                <span>Jadwal: <strong><?= htmlspecialchars($tglDetail); ?> (<?= htmlspecialchars($jamDetail); ?>)</strong></span>
                <span>|</span>
                <span>Tutor: <strong><?= htmlspecialchars($infoSesi['nama_tutor'] ?? '-'); ?></strong></span>
              </div>
            </div>
            <a href="<?= $baseFilterUrl; ?>" class="btn btn-sm btn-outline-secondary">Tutup Daftar Peserta</a>
          </div>
        </div>
        <div class="card-body">
          <?php if (empty($pesertaSesi)): ?>
            <div class="text-center py-3 text-muted">Belum ada peserta yang pembayarannya terverifikasi pada sesi ini.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-bordered table-striped align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th style="width: 50px;">No</th>
                    <th>Kode Booking</th>
                    <th>Mahasiswa</th>
                    <th class="text-center">Pembayaran</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($pesertaSesi as $idx => $ps): ?>
                    <tr>
                      <td><?= $idx + 1; ?></td>
                      <td><code><?= htmlspecialchars($ps['booking_code'] ?? '-'); ?></code></td>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars($ps['nama_mahasiswa'] ?? '-'); ?></div>
                        <small class="text-muted"><?= htmlspecialchars($ps['nim_mahasiswa'] ?? '-'); ?></small>
                      </td>
                      <td class="text-center">
                        <span class="badge text-bg-success">Terverifikasi</span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- filter & pencarian -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="get" action="./" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="lihat_kelas">
          <div class="col-md-4">
            <label for="status" class="form-label">Status Sesi</label>
            <select name="status" id="status" class="form-select">
              <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : ''; ?>>Semua</option>
              <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
              <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
            </select>
          </div>
          <div class="col-md-5">
            <label for="q" class="form-label">Cari Mata Kuliah / Materi / Tutor</label>
            <input type="text" name="q" id="q" class="form-control" placeholder="Mata kuliah, materi, atau nama tutor..." value="<?= htmlspecialchars($kataKunci); ?>">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Filter</button>
            <a href="./?page=lihat_kelas" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- tabel daftar sesi kelas -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3">
        <h5 class="card-title fw-bold mb-0">Daftar Sesi Kelas Bimbingan</h5>
      </div>
      <div class="card-body">
        <?php if (empty($daftarSesi)): ?>
          <div class="text-center py-4 text-muted">Belum ada data sesi kelas.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px;">No</th>
                  <th>Mata Kuliah & Materi</th>
                  <th>Tutor</th>
                  <th>Jadwal & Link</th>
                  <th>Kuota & Tarif</th>
                  <th class="text-center" style="width: 110px;">Status</th>
                  <th class="text-center" style="width: 130px;">Peserta</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarSesi as $no => $sesi): ?>
                  <?php
                    $stSesi = strtolower((string) ($sesi['status'] ?? 'available'));
                    $isDone = ($stSesi === 'completed');
                    $tglSesi = !empty($sesi['session_date']) ? date('d M Y', strtotime($sesi['session_date'])) : '-';
                    $jamSesi = (!empty($sesi['start_time']) && !empty($sesi['end_time']))
                        ? substr($sesi['start_time'], 0, 5) . ' - ' . substr($sesi['end_time'], 0, 5) . ' WIB'
                        : '-';
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td>
                      <strong><?= htmlspecialchars($sesi['subject_name'] ?? '-'); ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($sesi['topic'] ?? '-'); ?></small>
                    </td>
                    <td>
                      <div class="fw-semibold"><?= htmlspecialchars($sesi['nama_tutor'] ?? '-'); ?></div>
                      <small class="text-muted"><?= htmlspecialchars($sesi['nim_tutor'] ?? ''); ?></small>
                    </td>
                    <td>
                      <div class="small mb-1"><?= htmlspecialchars($tglSesi); ?> | <?= htmlspecialchars($jamSesi); ?></div>
                      <?php if (!empty($sesi['meeting_link'])): ?>
                        <a href="<?= htmlspecialchars($sesi['meeting_link']); ?>" target="_blank" rel="noopener noreferrer" class="small text-decoration-none text-break">
                          <?= htmlspecialchars($sesi['meeting_link']); ?>
                        </a>
                      <?php else: ?>
                        <small class="text-muted">Belum ada link</small>
                      <?php endif; ?>
                    </td>
                    <td>
                      Pendaftar: <strong><?= (int) ($sesi['jml_pendaftar'] ?? 0); ?> / <?= (int) ($sesi['quota'] ?? 0); ?></strong><br>
                      <small class="text-success fw-semibold">Rp <?= number_format((float) ($sesi['price'] ?? 0), 0, ',', '.'); ?></small>
                    </td>
                    <td class="text-center">
                      <?php if ($isDone): ?>
                        <span class="badge text-bg-success">Selesai</span>
                      <?php else: ?>
                        <span class="badge text-bg-info">Aktif</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <a href="<?= $baseFilterUrl . '&sesi_id=' . (int) ($sesi['id'] ?? 0); ?>" class="btn btn-sm btn-outline-primary">
                        Lihat Peserta
                      </a>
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