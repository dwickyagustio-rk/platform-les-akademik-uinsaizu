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

$tutorId = (int) ($_SESSION['user_id'] ?? 0);

$defaultAvatar = '../assets/img/profile.png';
$uploadDir     = '../assets/img/uploads/';

$filterStatus = strtolower(trim($_GET['status'] ?? 'semua'));
if (!in_array($filterStatus, ['semua', 'aktif', 'selesai'], true)) {
    $filterStatus = 'semua';
}

$kataKunci = trim($_GET['q'] ?? '');
$detailId  = (int) ($_GET['detail_id'] ?? 0);

$daftarKelas = [];
$sesiDetail  = null;
$daftarMhs   = [];
$jmlAktif    = 0;
$jmlSelesai  = 0;
$jmlSemua    = 0;

if ($tutorId > 0) {
    try {
        $rekapRows = $db->sql("
            SELECT
                COUNT(*) AS jml_semua,
                SUM(CASE WHEN status != 'completed' THEN 1 ELSE 0 END) AS jml_aktif,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS jml_selesai
            FROM tutor_schedules
            WHERE tutor_id = {$tutorId}
        ");
        $jmlSemua   = (int) ($rekapRows[0]['jml_semua'] ?? 0);
        $jmlAktif   = (int) ($rekapRows[0]['jml_aktif'] ?? 0);
        $jmlSelesai = (int) ($rekapRows[0]['jml_selesai'] ?? 0);

        $sql = "
            SELECT
                ts.id,
                ts.subject_name,
                ts.topic,
                ts.quota,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status AS class_status,
                COUNT(
                    CASE
                        WHEN b.id IS NOT NULL
                         AND b.status != 'rejected'
                         AND p.status = 'verified'
                        THEN b.id
                    END
                ) AS jml_terverifikasi
            FROM tutor_schedules ts
            LEFT JOIN bookings b ON b.schedule_id = ts.id
            LEFT JOIN payments p ON p.booking_id = b.id
            WHERE ts.tutor_id = {$tutorId}
        ";

        if ($filterStatus === 'aktif') {
            $sql .= " AND ts.status != 'completed'";
        } elseif ($filterStatus === 'selesai') {
            $sql .= " AND ts.status = 'completed'";
        }

        if ($kataKunci !== '') {
            $q = addslashes($kataKunci);
            $sql .= " AND (ts.subject_name LIKE '%{$q}%' OR ts.topic LIKE '%{$q}%')";
        }

        $sql .= " GROUP BY ts.id ORDER BY ts.session_date DESC, ts.start_time DESC, ts.id DESC";
        $daftarKelas = $db->sql($sql);

        if ($detailId > 0) {
            foreach ($daftarKelas as $kls) {
                if ((int) ($kls['id'] ?? 0) === $detailId) {
                    $sesiDetail = $kls;
                    break;
                }
            }

            if ($sesiDetail) {
                $daftarMhs = $db->sql("
                    SELECT
                        b.booking_code,
                        u.full_name AS nama_mahasiswa,
                        u.nim AS nim_mahasiswa,
                        u.avatar AS avatar_mahasiswa,
                        p.status AS payment_status
                    FROM bookings b
                    INNER JOIN payments p ON p.booking_id = b.id
                    LEFT JOIN users u ON b.student_id = u.id
                    WHERE b.schedule_id = {$detailId}
                      AND b.tutor_id = {$tutorId}
                      AND b.status != 'rejected'
                      AND p.status = 'verified'
                    ORDER BY b.id ASC
                ");
            }
        }
    } catch (Exception $e) {
        $daftarKelas = [];
        $daftarMhs   = [];
    }
}

$baseUrl = './?page=lihat_pendaftar&status=' . urlencode($filterStatus) . '&q=' . urlencode($kataKunci);
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Lihat Pendaftar</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Lihat Pendaftar</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">

    <!-- filter & pencarian kelas -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="get" action="./" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="lihat_pendaftar">
          <div class="col-md-3">
            <label for="status" class="form-label">Kategori Kelas</label>
            <select name="status" id="status" class="form-select">
              <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : ''; ?>>Semua</option>
              <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
              <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
            </select>
          </div>
          <div class="col-md-6">
            <label for="q" class="form-label">Cari Mata Kuliah atau Materi</label>
            <input type="text" name="q" id="q" class="form-control" placeholder="Contoh: Pemrograman Web atau PHP PDO..." value="<?= htmlspecialchars($kataKunci); ?>">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
            <a href="./?page=lihat_pendaftar" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>

    <?php if ($sesiDetail): ?>
      <?php
        $tglDetail = !empty($sesiDetail['session_date']) ? date('d M Y', strtotime($sesiDetail['session_date'])) : '-';
        $jamDetail = (!empty($sesiDetail['start_time']) && !empty($sesiDetail['end_time']))
            ? substr($sesiDetail['start_time'], 0, 5) . ' - ' . substr($sesiDetail['end_time'], 0, 5) . ' WIB'
            : '-';
        $stDetail = strtolower((string) ($sesiDetail['class_status'] ?? 'available'));
        $isDoneDetail = ($stDetail === 'completed');
      ?>
      <!-- detail kelas & daftar mahasiswa terverifikasi -->
      <div class="card border-0 shadow-sm mb-3 border-start border-primary border-4">
        <div class="card-header bg-white py-3">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
              <div class="fw-bold fs-5 mb-1">
                <?= htmlspecialchars($sesiDetail['subject_name'] ?? '-'); ?> - <?= htmlspecialchars($sesiDetail['topic'] ?? '-'); ?>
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
              </div>
            </div>
            <a href="<?= $baseUrl; ?>" class="btn btn-sm btn-outline-secondary">Tutup Detail</a>
          </div>
        </div>
        <div class="card-body">
          <?php if (empty($daftarMhs)): ?>
            <div class="text-center py-3 text-muted">Belum ada pendaftar yang pembayarannya terverifikasi pada kelas ini.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-bordered table-striped align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th style="width: 45px;">No</th>
                    <th>Kode Booking</th>
                    <th>Mahasiswa</th>
                    <th class="text-center">Pembayaran</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($daftarMhs as $idx => $mhs): ?>
                    <?php
                      $fotoMhs = $defaultAvatar;
                      if (!empty($mhs['avatar_mahasiswa']) && !in_array($mhs['avatar_mahasiswa'], ['default.png', 'profile.png'], true)) {
                          $cekFoto = $uploadDir . basename($mhs['avatar_mahasiswa']);
                          if (file_exists($cekFoto)) {
                              $fotoMhs = $cekFoto;
                          }
                      }
                      $namaMhs = $mhs['nama_mahasiswa'] ?? 'Mahasiswa';
                      $nimMhs  = $mhs['nim_mahasiswa'] ?? '-';
                      $judulModalMhs = $namaMhs . ' (' . $nimMhs . ')';
                    ?>
                    <tr>
                      <td><?= $idx + 1; ?></td>
                      <td><code><?= htmlspecialchars($mhs['booking_code'] ?? '-'); ?></code></td>
                      <td>
                        <div class="d-flex align-items-center gap-2">
                          <button
                            type="button"
                            class="btn btn-link p-0 border-0 rounded-circle flex-shrink-0"
                            data-bs-toggle="modal"
                            data-bs-target="#modalProfilMhs"
                            data-img="<?= htmlspecialchars($fotoMhs); ?>"
                            data-judul="<?= htmlspecialchars($judulModalMhs); ?>"
                            title="Lihat Foto Profil Mahasiswa"
                          >
                            <img
                              src="<?= htmlspecialchars($fotoMhs); ?>"
                              alt="Foto <?= htmlspecialchars($namaMhs); ?>"
                              class="rounded-circle border"
                              style="width: 40px; height: 40px; object-fit: cover;"
                            >
                          </button>
                          <div>
                            <div class="fw-semibold"><?= htmlspecialchars($namaMhs); ?></div>
                            <small class="text-muted"><?= htmlspecialchars($nimMhs); ?></small>
                          </div>
                        </div>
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

    <!-- daftar kelas / les -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center gap-3">
        <h5 class="card-title fw-bold mb-0">Daftar Kelas Bimbingan</h5>
        <div class="small text-muted">
          Aktif: <strong><?= $jmlAktif; ?></strong> |
          Selesai: <strong><?= $jmlSelesai; ?></strong> |
          Semua: <strong><?= $jmlSemua; ?></strong>
        </div>
      </div>
      <div class="card-body">
        <?php if (empty($daftarKelas)): ?>
          <div class="text-center py-4 text-muted">Belum ada sesi kelas bimbingan.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Mata Kuliah & Materi</th>
                  <th>Jadwal</th>
                  <th class="text-center">Terverifikasi / Kuota</th>
                  <th class="text-center" style="width: 120px;">Status Kelas</th>
                  <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarKelas as $no => $kls): ?>
                  <?php
                    $tgl = !empty($kls['session_date']) ? date('d M Y', strtotime($kls['session_date'])) : '-';
                    $jam = (!empty($kls['start_time']) && !empty($kls['end_time']))
                        ? substr($kls['start_time'], 0, 5) . ' - ' . substr($kls['end_time'], 0, 5) . ' WIB'
                        : '-';
                    $stKls = strtolower((string) ($kls['class_status'] ?? 'available'));
                    $isDone = ($stKls === 'completed');
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td>
                      <strong><?= htmlspecialchars($kls['subject_name'] ?? '-'); ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($kls['topic'] ?? '-'); ?></small>
                    </td>
                    <td class="small">
                      <?= htmlspecialchars($tgl); ?><br>
                      <span class="text-muted"><?= htmlspecialchars($jam); ?></span>
                    </td>
                    <td class="text-center">
                      <strong><?= (int) ($kls['jml_terverifikasi'] ?? 0); ?> / <?= (int) ($kls['quota'] ?? 0); ?></strong>
                    </td>
                    <td class="text-center">
                      <?php if ($isDone): ?>
                        <span class="badge text-bg-secondary">Selesai</span>
                      <?php else: ?>
                        <span class="badge text-bg-info">Aktif</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <a href="<?= $baseUrl . '&detail_id=' . (int) ($kls['id'] ?? 0); ?>" class="btn btn-sm btn-outline-primary">
                        Lihat Lebih Detail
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

<!-- modal foto profil mahasiswa di page yg sm -->
<div class="modal fade" id="modalProfilMhs" tabindex="-1" aria-labelledby="modalProfilMhsLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="modalProfilMhsLabel">Profil Mahasiswa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body text-center bg-light">
        <img
          id="imgProfilMhs"
          src=""
          alt="Foto Profil Mahasiswa"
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

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('modalProfilMhs');
  var imgEl = document.getElementById('imgProfilMhs');
  var titleEl = document.getElementById('modalProfilMhsLabel');

  if (modalEl && imgEl && titleEl) {
    modalEl.addEventListener('show.bs.modal', function (event) {
      var trigger = event.relatedTarget;
      if (!trigger) return;
      imgEl.src = trigger.getAttribute('data-img') || '';
      titleEl.textContent = trigger.getAttribute('data-judul') || 'Profil Mahasiswa';
    });
  }
});
</script>