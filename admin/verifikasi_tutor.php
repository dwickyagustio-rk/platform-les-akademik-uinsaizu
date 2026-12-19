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

$pesan = '';
$tipePesan = 'success';

// proses approve atau reject pengajuan tutor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_verifikasi'])) {
    $profileId = (int) ($_POST['profile_id'] ?? 0);
    $userId    = (int) ($_POST['user_id'] ?? 0);
    $aksi      = $_POST['aksi'] ?? '';
    $alasan    = trim($_POST['rejection_reason'] ?? '');

    if ($profileId <= 0 || $userId <= 0 || !in_array($aksi, ['approve', 'reject'])) {
        $pesan = 'Data verifikasi tidak valid.';
        $tipePesan = 'danger';
    } elseif ($aksi === 'reject' && $alasan === '') {
        $pesan = 'Alasan penolakan wajib diisi jika menolak pengajuan.';
        $tipePesan = 'danger';
    } else {
        if ($aksi === 'approve') {
          $okProfile = $db->save('tutor_profiles', [
              'approval_status'  => 'approved',
              'rejection_reason' => null,
          ], ['id' => $profileId]);

          $okUser = $db->save('users', [
              'role' => 'tutor',
          ], ['id' => $userId]);

          if ($okProfile && $okUser) {
              $pesan = 'Pengajuan disetujui dan role pengguna berhasil diubah menjadi tutor.';
              $tipePesan = 'success';
          } else {
              $pesan = 'Gagal memperbarui status verifikasi tutor.';
              $tipePesan = 'danger';
          }
      } else {
          $amanAlasan = addslashes($alasan);
          $okProfile = $db->save('tutor_profiles', [
              'approval_status'  => 'rejected',
              'rejection_reason' => $amanAlasan,
          ], ['id' => $profileId]);

          $okUser = $db->save('users', [
              'role' => 'student',
          ], ['id' => $userId]);

          if ($okProfile && $okUser) {
              $pesan = 'Pengajuan tutor ditolak dan role pengguna tetap/kembali menjadi mahasiswa.';
              $tipePesan = 'warning';
          } else {
              $pesan = 'Gagal menyimpan status penolakan.';
              $tipePesan = 'danger';
          }
      }
    }
}

$jmlPending  = (int) $db->countWhere('tutor_profiles', ['approval_status' => 'pending']);
$jmlApproved = (int) $db->countWhere('tutor_profiles', ['approval_status' => 'approved']);
$jmlRejected = (int) $db->countWhere('tutor_profiles', ['approval_status' => 'rejected']);
$jmlSemua    = $jmlPending + $jmlApproved + $jmlRejected;

$filterStatus = $_GET['status'] ?? 'pending';
$allowedFilter = ['pending', 'approved', 'rejected', 'semua'];
if (!in_array($filterStatus, $allowedFilter)) {
    $filterStatus = 'pending';
}

$sql = "
    SELECT tp.*, u.full_name, u.nim, u.angkatan, u.faculty, u.major, u.email, u.avatar
    FROM tutor_profiles tp
    JOIN users u ON tp.user_id = u.id
";
if ($filterStatus !== 'semua') {
    $amanStatus = addslashes($filterStatus);
    $sql .= " WHERE tp.approval_status = '{$amanStatus}'";
}
$sql .= " ORDER BY tp.id DESC";

$daftarPengajuan = $db->sql($sql);
$defaultAvatar = '../assets/img/profile.png';
?>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0">Verifikasi Tutor</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Verifikasi Tutor</li>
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

    <!-- filter status -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <a href="./?page=verifikasi_tutor&status=pending" class="btn btn-sm <?= $filterStatus === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">Pending</a>
          <a href="./?page=verifikasi_tutor&status=approved" class="btn btn-sm <?= $filterStatus === 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">Approved</a>
          <a href="./?page=verifikasi_tutor&status=rejected" class="btn btn-sm <?= $filterStatus === 'rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">Rejected</a>
          <a href="./?page=verifikasi_tutor&status=semua" class="btn btn-sm <?= $filterStatus === 'semua' ? 'btn-dark' : 'btn-outline-dark'; ?>">Semua</a>
          <span class="text-muted small ms-1">
            Pending: <strong><?= $jmlPending; ?></strong> |
            Approved: <strong><?= $jmlApproved; ?></strong> |
            Rejected: <strong><?= $jmlRejected; ?></strong> |
            Semua: <strong><?= $jmlSemua; ?></strong>
          </span>
        </div>
      </div>
    </div>

    <!-- tabel pngajuan tutor -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3">
        <h5 class="card-title fw-bold mb-0">Daftar Pengajuan Tutor</h5>
      </div>
      <div class="card-body">
        <?php if (empty($daftarPengajuan)): ?>
          <div class="text-center py-4 text-muted">
            Tidak ada data pengajuan tutor untuk status ini.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Mahasiswa</th>
                  <th>Mata Kuliah & Tarif</th>
                  <th>Bio / Berkas</th>
                  <th>Status</th>
                  <th style="min-width: 240px;">Aksi Verifikasi</th>
                  <th style="width: 90px;">Detail</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarPengajuan as $no => $row): ?>
                  <?php
                    $st = $row['approval_status'] ?? 'pending';
                    $badge = 'warning';
                    if ($st === 'approved') {
                        $badge = 'success';
                    } elseif ($st === 'rejected') {
                        $badge = 'danger';
                    }

                    $fotoRow = $defaultAvatar;
                    if (!empty($row['avatar']) && !in_array($row['avatar'], ['default.png', 'profile.png'])) {
                        $cekFoto = '../assets/img/uploads/' . basename($row['avatar']);
                        if (file_exists($cekFoto)) {
                            $fotoRow = $cekFoto . '?v=' . filemtime($cekFoto);
                        }
                    }
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td>
                      <strong><?= htmlspecialchars($row['full_name']); ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($row['nim']); ?></small><br>
                      <small class="text-muted"><?= htmlspecialchars($row['major']); ?></small>
                    </td>
                    <td>
                      <div><strong><?= htmlspecialchars($row['subjects']); ?></strong></div>
                      <small class="text-success fw-semibold">Rp <?= number_format((float) $row['hourly_rate'], 0, ',', '.'); ?> / jam</small>
                    </td>
                    <td>
                      <div style="white-space: pre-line; font-size: 0.9rem;"><?= htmlspecialchars($row['bio']); ?></div>
                      <?php if (!empty($row['rejection_reason'])): ?>
                        <div class="text-danger small mt-1"><strong>Alasan ditolak:</strong> <?= htmlspecialchars($row['rejection_reason']); ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="badge text-bg-<?= $badge; ?>"><?= htmlspecialchars(ucfirst($st)); ?></span>
                    </td>
                    <td>
                      <form method="post" action="./?page=verifikasi_tutor&status=<?= htmlspecialchars($filterStatus); ?>">
                        <input type="hidden" name="profile_id" value="<?= (int) $row['id']; ?>">
                        <input type="hidden" name="user_id" value="<?= (int) $row['user_id']; ?>">

                        <div class="mb-2">
                          <input
                            type="text"
                            name="rejection_reason"
                            class="form-control form-control-sm"
                            placeholder="Alasan jika ditolak..."
                            value="<?= htmlspecialchars($row['rejection_reason'] ?? ''); ?>"
                          >
                        </div>

                        <div class="d-flex gap-2">
                          <button type="submit" name="aksi_verifikasi" value="1" onclick="this.form.aksi.value='approve'" class="btn btn-success btn-sm w-50">
                            Approve
                          </button>
                          <button type="submit" name="aksi_verifikasi" value="1" onclick="this.form.aksi.value='reject'" class="btn btn-danger btn-sm w-50">
                            Reject
                          </button>
                        </div>
                        <input type="hidden" name="aksi" value="">
                      </form>
                    </td>
                    <td class="text-center">
                      <button
                        type="button"
                        class="btn btn-info btn-sm text-white"
                        data-bs-toggle="modal"
                        data-bs-target="#modalDetailTutor<?= (int) $row['id']; ?>"
                      >
                        Detail
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- modal detail pngajuan tutor -->
          <?php foreach ($daftarPengajuan as $row): ?>
            <?php
              $st = $row['approval_status'] ?? 'pending';
              $badge = 'warning';
              if ($st === 'approved') {
                  $badge = 'success';
              } elseif ($st === 'rejected') {
                  $badge = 'danger';
              }

              $fotoModal = $defaultAvatar;
              if (!empty($row['avatar']) && !in_array($row['avatar'], ['default.png', 'profile.png'])) {
                  $cekFotoModal = '../assets/img/uploads/' . basename($row['avatar']);
                  if (file_exists($cekFotoModal)) {
                      $fotoModal = $cekFotoModal . '?v=' . filemtime($cekFotoModal);
                  }
              }
            ?>
            <div class="modal fade" id="modalDetailTutor<?= (int) $row['id']; ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title fw-bold">Detail Pengajuan Tutor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                    <div class="row g-3 align-items-center mb-3 pb-3 border-bottom">
                      <div class="col-sm-3 text-center">
                        <img
                          src="<?= htmlspecialchars($fotoModal); ?>"
                          alt="Foto Profil"
                          class="rounded-circle shadow"
                          style="width: 105px; height: 105px; object-fit: cover;"
                        >
                      </div>
                      <div class="col-sm-9">
                        <h5 class="mb-1 fw-bold"><?= htmlspecialchars($row['full_name']); ?></h5>
                        <div class="text-muted small mb-1">NIM: <strong><?= htmlspecialchars($row['nim']); ?></strong></div>
                        <div class="text-muted small mb-1">Angkatan: <strong><?= htmlspecialchars($row['angkatan'] ?? '-'); ?></strong></div>
                        <div class="text-muted small mb-1">Fakultas: <strong><?= htmlspecialchars($row['faculty'] ?? '-'); ?></strong></div>
                        <div class="text-muted small">Prodi: <strong><?= htmlspecialchars($row['major'] ?? '-'); ?></strong></div>
                      </div>
                    </div>

                    <div class="mb-3">
                      <label class="form-label fw-bold mb-1">Mata Kuliah & Tarif</label>
                      <div><?= htmlspecialchars($row['subjects']); ?></div>
                      <div class="text-success fw-semibold">Rp <?= number_format((float) $row['hourly_rate'], 0, ',', '.'); ?> / jam</div>
                    </div>

                    <div class="mb-3">
                      <label class="form-label fw-bold mb-1">Bio / Berkas</label>
                      <div class="p-2 bg-light rounded border" style="white-space: pre-line;"><?= htmlspecialchars($row['bio']); ?></div>
                    </div>

                    <div class="mb-3">
                      <label class="form-label fw-bold mb-1">Status</label>
                      <div><span class="badge text-bg-<?= $badge; ?>"><?= htmlspecialchars(ucfirst($st)); ?></span></div>
                      <?php if (!empty($row['rejection_reason'])): ?>
                        <div class="text-danger small mt-1"><strong>Alasan penolakan:</strong> <?= htmlspecialchars($row['rejection_reason']); ?></div>
                      <?php endif; ?>
                    </div>

                    <hr>

                    <form method="post" action="./?page=verifikasi_tutor&status=<?= htmlspecialchars($filterStatus); ?>">
                      <input type="hidden" name="profile_id" value="<?= (int) $row['id']; ?>">
                      <input type="hidden" name="user_id" value="<?= (int) $row['user_id']; ?>">

                      <div class="mb-2">
                        <label class="form-label fw-bold">Aksi Verifikasi</label>
                        <input
                          type="text"
                          name="rejection_reason"
                          class="form-control form-control-sm"
                          placeholder="Alasan jika ditolak..."
                          value="<?= htmlspecialchars($row['rejection_reason'] ?? ''); ?>"
                        >
                      </div>

                      <div class="d-flex gap-2">
                        <button type="submit" name="aksi_verifikasi" value="1" onclick="this.form.aksi.value='approve'" class="btn btn-success btn-sm w-50">
                          Approve
                        </button>
                        <button type="submit" name="aksi_verifikasi" value="1" onclick="this.form.aksi.value='reject'" class="btn btn-danger btn-sm w-50">
                          Reject
                        </button>
                      </div>
                      <input type="hidden" name="aksi" value="">
                    </form>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
<!--end::App Content-->