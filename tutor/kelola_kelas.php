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
$pesan = '';
$tipePesan = 'success';

$profilTutor = $userId > 0 ? $db->get('tutor_profiles', ['user_id' => $userId]) : null;
$tarifBawaan = (int) ($profilTutor['hourly_rate'] ?? 25000);

// buat sesi baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_sesi']) && $userId > 0) {
    $subjectName = trim($_POST['subject_name'] ?? '');
    $topic       = trim($_POST['topic'] ?? '');
    $quota       = (int) ($_POST['quota'] ?? 0);
    $price       = (int) ($_POST['price'] ?? $tarifBawaan);
    $sessionDate = trim($_POST['session_date'] ?? '');
    $startTime   = trim($_POST['start_time'] ?? '');
    $endTime     = trim($_POST['end_time'] ?? '');
    $meetingLink = trim($_POST['meeting_link'] ?? '');

    if ($subjectName === '' || $topic === '' || $quota <= 0 || $sessionDate === '' || $startTime === '' || $endTime === '') {
        $pesan = 'Semua kolom wajib diisi (kecuali link meet/zoom opsional).';
        $tipePesan = 'danger';
    } elseif ($endTime <= $startTime) {
        $pesan = 'Jam selesai harus lebih besar dari jam mulai.';
        $tipePesan = 'danger';
    } else {
        $ok = $db->insert('tutor_schedules', [
            'tutor_id'     => $userId,
            'subject_name' => $subjectName,
            'topic'        => $topic,
            'quota'        => $quota,
            'price'        => max(0, $price),
            'session_date' => $sessionDate,
            'start_time'   => $startTime,
            'end_time'     => $endTime,
            'meeting_link' => $meetingLink,
            'status'       => 'available',
        ]);
        $pesan = $ok ? 'Sesi bimbingan les berhasil disimpan.' : 'Gagal menyimpan sesi bimbingan les.';
        $tipePesan = $ok ? 'success' : 'danger';
    }
}

// edit sesi yg udah ada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_sesi']) && $userId > 0) {
    $sesiId      = (int) ($_POST['sesi_id'] ?? 0);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $topic       = trim($_POST['topic'] ?? '');
    $quota       = (int) ($_POST['quota'] ?? 0);
    $price       = (int) ($_POST['price'] ?? $tarifBawaan);
    $sessionDate = trim($_POST['session_date'] ?? '');
    $startTime   = trim($_POST['start_time'] ?? '');
    $endTime     = trim($_POST['end_time'] ?? '');
    $meetingLink = trim($_POST['meeting_link'] ?? '');

    if ($sesiId <= 0 || $subjectName === '' || $topic === '' || $quota <= 0 || $sessionDate === '' || $startTime === '' || $endTime === '') {
        $pesan = 'Semua kolom wajib diisi (kecuali link meet/zoom opsional).';
        $tipePesan = 'danger';
    } elseif ($endTime <= $startTime) {
        $pesan = 'Jam selesai harus lebih besar dari jam mulai.';
        $tipePesan = 'danger';
    } else {
        $okEdit = $db->save('tutor_schedules', [
            'subject_name' => $subjectName,
            'topic'        => $topic,
            'quota'        => $quota,
            'price'        => max(0, $price),
            'session_date' => $sessionDate,
            'start_time'   => $startTime,
            'end_time'     => $endTime,
            'meeting_link' => $meetingLink,
        ], ['id' => $sesiId, 'tutor_id' => $userId]);

        $pesan = $okEdit ? 'Perubahan sesi bimbingan berhasil disimpan.' : 'Gagal memperbarui sesi bimbingan.';
        $tipePesan = $okEdit ? 'success' : 'danger';
    }
}

// ubah status sesi jadi completed & ikut selesaikan booking mahasiswa di sesi tersebut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status']) && $userId > 0) {
  $sesiId = (int) ($_POST['sesi_id'] ?? 0);

  if ($sesiId > 0) {
      $okStatus = $db->save('tutor_schedules', ['status' => 'completed'], ['id' => $sesiId, 'tutor_id' => $userId]);
      if ($okStatus) {
          $db->sql("
              UPDATE bookings
              SET status = 'completed'
              WHERE schedule_id = {$sesiId}
                AND status != 'rejected'
          ");
      }
      $pesan = $okStatus ? 'Sesi bimbingan telah ditandai selesai.' : 'Gagal memperbarui status sesi.';
      $tipePesan = $okStatus ? 'success' : 'danger';
  }
}

$filterStatus = $_GET['status'] ?? 'semua';
$kataKunci    = trim($_GET['q'] ?? '');
$editId       = (int) ($_GET['edit'] ?? 0);

$sesiEdit = null;
if ($editId > 0 && $userId > 0) {
    $cekSesi = $db->get('tutor_schedules', ['id' => $editId]);
    if ($cekSesi && (int) ($cekSesi['tutor_id'] ?? 0) === $userId) {
        $sesiEdit = $cekSesi;
    }
}

$jmlAktif   = (int) $db->countWhere('tutor_schedules', ['tutor_id' => $userId, 'status' => 'available']);
$jmlSelesai = (int) $db->countWhere('tutor_schedules', ['tutor_id' => $userId, 'status' => 'completed']);
$jmlTotal   = $jmlAktif + $jmlSelesai;

$sql = "
    SELECT ts.*, COALESCE(p.jml_pendaftar, 0) AS jml_pendaftar
    FROM tutor_schedules ts
    LEFT JOIN (
        SELECT b.schedule_id, COUNT(*) AS jml_pendaftar
        FROM bookings b
        INNER JOIN payments p ON p.booking_id = b.id
        WHERE b.status != 'rejected'
          AND p.status = 'verified'
        GROUP BY b.schedule_id
    ) p ON ts.id = p.schedule_id
    WHERE ts.tutor_id = {$userId}
";

if ($filterStatus === 'aktif') {
    $sql .= " AND ts.status = 'available'";
} elseif ($filterStatus === 'selesai') {
    $sql .= " AND ts.status = 'completed'";
}
if ($kataKunci !== '') {
    $aman = addslashes($kataKunci);
    $sql .= " AND (ts.subject_name LIKE '%{$aman}%' OR ts.topic LIKE '%{$aman}%')";
}
$sql .= " ORDER BY ts.session_date DESC, ts.start_time DESC, ts.id DESC";
$daftarSesi = $db->sql($sql);
$urlFilter = './?page=kelola_kelas&status=' . urlencode($filterStatus) . '&q=' . urlencode($kataKunci);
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
    <?php if ($pesan !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($tipePesan); ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- ringkasan aktif, selesai & total -->
    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-0">
          <div class="inner"><h3><?= $jmlAktif; ?></h3><p>Bimbingan Les Aktif</p></div>
          <div class="small-box-icon"><i class="bi bi-journal-check"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner"><h3><?= $jmlSelesai; ?></h3><p>Bimbingan Les Selesai</p></div>
          <div class="small-box-icon"><i class="bi bi-patch-check-fill"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-primary shadow-sm rounded-3 mb-0">
          <div class="inner"><h3><?= $jmlTotal; ?></h3><p>Total Seluruh Sesi Bimbingan</p></div>
          <div class="small-box-icon"><i class="bi bi-collection-fill"></i></div>
        </div>
      </div>
    </div>

    <?php if ($sesiEdit): ?>
      <!-- form edit sesi bimbingan -->
      <div class="card border-0 shadow-sm mb-3 border-start border-warning border-4">
        <div class="card-header bg-white py-3">
          <h5 class="card-title fw-bold mb-0"><i class="bi bi-pencil-square me-1 text-warning"></i> Edit Sesi Bimbingan</h5>
        </div>
        <div class="card-body">
          <form method="post" action="<?= $urlFilter; ?>" class="row g-3">
            <input type="hidden" name="sesi_id" value="<?= (int) $sesiEdit['id']; ?>">
            <div class="col-md-6">
              <label class="form-label">Nama Mata Kuliah</label>
              <input type="text" name="subject_name" class="form-control" value="<?= htmlspecialchars($sesiEdit['subject_name'] ?? ''); ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Materi Bimbingan</label>
              <input type="text" name="topic" class="form-control" value="<?= htmlspecialchars($sesiEdit['topic'] ?? ''); ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Total Pendaftar / Kuota</label>
              <input type="number" name="quota" class="form-control" min="1" value="<?= (int) ($sesiEdit['quota'] ?? 1); ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Tarif Sesi (Rp)</label>
              <input type="number" name="price" class="form-control" min="0" step="500" value="<?= (int) ($sesiEdit['price'] ?? $tarifBawaan); ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Tanggal Sesi</label>
              <input type="date" name="session_date" class="form-control" value="<?= htmlspecialchars($sesiEdit['session_date'] ?? ''); ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Jam Mulai - Selesai</label>
              <div class="d-flex gap-2">
                <input type="time" name="start_time" class="form-control" value="<?= htmlspecialchars(substr($sesiEdit['start_time'] ?? '00:00', 0, 5)); ?>" required>
                <input type="time" name="end_time" class="form-control" value="<?= htmlspecialchars(substr($sesiEdit['end_time'] ?? '00:00', 0, 5)); ?>" required>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label">Link Google Meet / Zoom</label>
              <input type="url" name="meeting_link" class="form-control" value="<?= htmlspecialchars($sesiEdit['meeting_link'] ?? ''); ?>">
            </div>
            <div class="col-12 d-flex gap-2">
              <button type="submit" name="edit_sesi" class="btn btn-warning"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
              <a href="<?= $urlFilter; ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    <?php else: ?>
      <!-- form buat sesi bimbingan -->
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
          <h5 class="card-title fw-bold mb-0"><i class="bi bi-plus-circle me-1 text-primary"></i> Buat Sesi Bimbingan / Les Baru</h5>
          <div class="card-tools ms-auto">
            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
              <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
              <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
            </button>
          </div>
        </div>
        <div class="card-body">
          <form method="post" action="./?page=kelola_kelas" class="row g-3">
            <div class="col-md-6">
              <label for="subject_name" class="form-label">Nama Mata Kuliah</label>
              <input type="text" name="subject_name" id="subject_name" class="form-control" placeholder="Contoh: Pemrograman Web" required>
            </div>
            <div class="col-md-6">
              <label for="topic" class="form-label">Materi Bimbingan</label>
              <input type="text" name="topic" id="topic" class="form-control" placeholder="Contoh: PHP PDO, CRUD & Session" required>
            </div>
            <div class="col-md-3">
              <label for="quota" class="form-label">Total Pendaftar / Kuota</label>
              <input type="number" name="quota" id="quota" class="form-control" min="1" placeholder="Contoh: 10" required>
            </div>
            <div class="col-md-3">
              <label for="price" class="form-label">Tarif Sesi (Rp)</label>
              <input type="number" name="price" id="price" class="form-control" min="0" step="500" value="<?= $tarifBawaan; ?>" required>
            </div>
            <div class="col-md-3">
              <label for="session_date" class="form-label">Tanggal Sesi</label>
              <input type="date" name="session_date" id="session_date" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Jam Mulai - Selesai</label>
              <div class="d-flex gap-2">
                <input type="time" name="start_time" class="form-control" required>
                <input type="time" name="end_time" class="form-control" required>
              </div>
            </div>
            <div class="col-12">
              <label for="meeting_link" class="form-label">Link Google Meet / Zoom</label>
              <input type="url" name="meeting_link" id="meeting_link" class="form-control" placeholder="https://meet.google.com/... atau https://zoom.us/j/...">
            </div>
            <div class="col-12">
              <button type="submit" name="buat_sesi" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Sesi Bimbingan
              </button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- filter & pencarian -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="get" action="./" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="kelola_kelas">
          <div class="col-md-4">
            <label for="status" class="form-label">Filter Sesi Bimbingan</label>
            <select name="status" id="status" class="form-select">
              <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : ''; ?>>Semua</option>
              <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
              <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
            </select>
          </div>
          <div class="col-md-5">
            <label for="q" class="form-label">Cari Mata Kuliah / Materi</label>
            <input type="text" name="q" id="q" class="form-control" placeholder="Cari mata kuliah atau materi..." value="<?= htmlspecialchars($kataKunci); ?>">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Cari</button>
            <a href="./?page=kelola_kelas" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- daftar sesi bimbingan -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3">
        <h5 class="card-title fw-bold mb-0">Daftar Sesi Bimbingan Les</h5>
      </div>
      <div class="card-body">
        <?php if (empty($daftarSesi)): ?>
          <div class="text-center py-4 text-muted">Belum ada sesi bimbingan les.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Mata Kuliah & Materi</th>
                  <th>Kuota & Tarif</th>
                  <th>Jadwal & Link</th>
                  <th class="text-center" style="width: 110px;">Status</th>
                  <th style="width: 150px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarSesi as $no => $sesi): ?>
                  <?php
                    $st = strtolower($sesi['status'] ?? 'available');
                    $isSelesai = ($st === 'completed');
                    $tgl = !empty($sesi['session_date']) ? date('d M Y', strtotime($sesi['session_date'])) : '-';
                    $jam = substr($sesi['start_time'] ?? '00:00', 0, 5) . ' - ' . substr($sesi['end_time'] ?? '00:00', 0, 5);
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td>
                      <strong><?= htmlspecialchars($sesi['subject_name']); ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($sesi['topic']); ?></small>
                    </td>
                    <td>
                      Pendaftar: <strong><?= (int) ($sesi['jml_pendaftar'] ?? 0); ?> / <?= (int) $sesi['quota']; ?></strong><br>
                      <small class="text-success fw-semibold">Rp <?= number_format((float) $sesi['price'], 0, ',', '.'); ?></small>
                    </td>
                    <td>
                      <div class="small mb-1"><?= htmlspecialchars($tgl); ?> | <?= htmlspecialchars($jam); ?> WIB</div>
                      <?php if (!empty($sesi['meeting_link'])): ?>
                        <div class="small text-muted text-break"><?= htmlspecialchars($sesi['meeting_link']); ?></div>
                      <?php else: ?>
                        <small class="text-muted">Belum ada link</small>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <?php if ($isSelesai): ?>
                        <span class="badge text-bg-success">Selesai</span>
                      <?php else: ?>
                        <span class="badge text-bg-info">Aktif</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($isSelesai): ?>
                        <span class="text-muted small"><i class="bi bi-check-circle me-1"></i>Sesi telah selesai</span>
                      <?php else: ?>
                        <div class="d-grid gap-1">
                          <a href="<?= $urlFilter . '&edit=' . (int) $sesi['id']; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                          <form method="post" action="<?= $urlFilter; ?>">
                            <input type="hidden" name="sesi_id" value="<?= (int) $sesi['id']; ?>">
                            <input type="hidden" name="status_baru" value="completed">
                            <button type="submit" name="ubah_status" value="1" class="btn btn-success btn-sm w-100">Tandai Selesai</button>
                          </form>
                        </div>
                      <?php endif; ?>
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