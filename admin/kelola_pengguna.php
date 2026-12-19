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
$tipe  = 'success';

// proses simpen prubahan biodata (tnpa apus)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_biodata_user'])) {
    $editId   = (int) ($_POST['user_id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $nim      = trim($_POST['nim'] ?? '');
    $gender   = strtolower(trim($_POST['gender'] ?? ''));
    $faculty  = trim($_POST['faculty'] ?? '');
    $major    = trim($_POST['major'] ?? '');
    $angkatan = trim($_POST['angkatan'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $roleBaru = strtolower(trim($_POST['role'] ?? 'student'));

    $genderValid = in_array($gender, ['male', 'female'], true) ? $gender : null;

    if ($editId <= 0 || $fullName === '' || $nim === '' || $email === '' || !in_array($roleBaru, ['student', 'tutor'], true)) {
        $pesan = 'Nama lengkap, NIM, email, dan role wajib diisi dengan benar.';
        $tipe  = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
        $tipe  = 'danger';
    } else {
        $dataUpdate = [
            'full_name' => addslashes($fullName),
            'nim'       => addslashes($nim),
            'faculty'   => addslashes($faculty),
            'major'     => addslashes($major),
            'angkatan'  => addslashes($angkatan),
            'email'     => addslashes($email),
            'role'      => addslashes($roleBaru),
        ];

        if ($genderValid !== null) {
            $dataUpdate['gender'] = $genderValid;
        }

        $ok = $db->save('users', $dataUpdate, ['id' => $editId]);

        $pesan = $ok ? 'Biodata pengguna berhasil diperbarui.' : 'Gagal memperbarui biodata pengguna.';
        $tipe  = $ok ? 'success' : 'danger';
    }
}

$filterRole = strtolower(trim($_GET['role'] ?? 'semua'));
if (!in_array($filterRole, ['semua', 'tutor', 'student'], true)) {
    $filterRole = 'semua';
}
$kataKunci = trim($_GET['q'] ?? '');
$editIdParam = (int) ($_GET['edit'] ?? 0);

$totalPengguna = 0;
$totalTutor    = 0;
$totalMhs      = 0;
$daftarUser    = [];
$userEdit      = null;

try {
    $totalPengguna = (int) ($db->sql("SELECT COUNT(*) AS total FROM users WHERE role != 'admin'")[0]['total'] ?? 0);
    $totalTutor    = (int) ($db->sql("SELECT COUNT(*) AS total FROM users WHERE role = 'tutor'")[0]['total'] ?? 0);
    $totalMhs      = (int) ($db->sql("SELECT COUNT(*) AS total FROM users WHERE role = 'student'")[0]['total'] ?? 0);

    $sql = "SELECT id, nim, full_name, gender, angkatan, faculty, major, email, role FROM users WHERE role != 'admin'";
    if ($filterRole !== 'semua') {
        $sql .= " AND role = '" . addslashes($filterRole) . "'";
    }
    if ($kataKunci !== '') {
        $q = addslashes($kataKunci);
        $sql .= " AND (full_name LIKE '%{$q}%' OR nim LIKE '%{$q}%')";
    }
    $sql .= " ORDER BY id DESC";
    $daftarUser = $db->sql($sql);

    if ($editIdParam > 0) {
        $rowEdit = $db->get('users', ['id' => $editIdParam]);
        if ($rowEdit && ($rowEdit['role'] ?? '') !== 'admin') {
            $userEdit = $rowEdit;
        }
    }
} catch (Exception $e) {
    $daftarUser = [];
}

$queryUrl = './?page=kelola_pengguna&role=' . urlencode($filterRole) . '&q=' . urlencode($kataKunci);
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Kelola Pengguna</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Kelola Pengguna</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<div class="app-content">
  <div class="container-fluid">
    <?php if ($pesan !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($tipe); ?> alert-dismissible fade show">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <!-- statistik pengguna (non-admin) -->
    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <div class="small-box text-bg-primary shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $totalPengguna; ?></h3>
            <p>Total Pengguna</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-person-badge-fill"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $totalTutor; ?></h3>
            <p>Total Tutor</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-mortarboard-fill"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $totalMhs; ?></h3>
            <p>Total Mahasiswa</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-people-fill"></i></div>
        </div>
      </div>
    </div>
    <?php if ($userEdit): ?>
      <?php $genderEdit = strtolower(trim((string) ($userEdit['gender'] ?? ''))); ?>
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3">
          <h5 class="card-title fw-bold mb-0">Edit Biodata: <?= htmlspecialchars($userEdit['full_name']); ?></h5>
        </div>
        <div class="card-body">
          <form method="post" action="<?= $queryUrl; ?>">
            <input type="hidden" name="user_id" value="<?= (int) $userEdit['id']; ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($userEdit['full_name'] ?? ''); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">NIM</label>
                <input type="text" name="nim" class="form-control" value="<?= htmlspecialchars($userEdit['nim'] ?? ''); ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($userEdit['email'] ?? ''); ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Jenis Kelamin</label>
                <select name="gender" class="form-select">
                  <option value="">-- Pilih Jenis Kelamin --</option>
                  <option value="male" <?= ($genderEdit === 'male') ? 'selected' : ''; ?>>Laki-laki</option>
                  <option value="female" <?= ($genderEdit === 'female') ? 'selected' : ''; ?>>Perempuan</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Role</label>
                <select name="role" class="form-select" required>
                  <option value="student" <?= (($userEdit['role'] ?? '') === 'student') ? 'selected' : ''; ?>>Mahasiswa</option>
                  <option value="tutor" <?= (($userEdit['role'] ?? '') === 'tutor') ? 'selected' : ''; ?>>Tutor</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Fakultas</label>
                <input type="text" name="faculty" class="form-control" value="<?= htmlspecialchars($userEdit['faculty'] ?? ''); ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label">Program Studi</label>
                <input type="text" name="major" class="form-control" value="<?= htmlspecialchars($userEdit['major'] ?? ''); ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label">Angkatan</label>
                <input type="text" name="angkatan" maxlength="4" class="form-control" value="<?= htmlspecialchars($userEdit['angkatan'] ?? ''); ?>">
              </div>
            </div>
            <div class="mt-3 d-flex gap-2">
              <button type="submit" name="simpan_biodata_user" class="btn btn-primary">Simpan</button>
              <a href="<?= $queryUrl; ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="get" action="./" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="kelola_pengguna">
          <div class="col-md-4">
            <label for="role" class="form-label">Kategori Role</label>
            <select name="role" id="role" class="form-select">
              <option value="semua" <?= $filterRole === 'semua' ? 'selected' : ''; ?>>Semua Pengguna</option>
              <option value="tutor" <?= $filterRole === 'tutor' ? 'selected' : ''; ?>>Tutor</option>
              <option value="student" <?= $filterRole === 'student' ? 'selected' : ''; ?>>Mahasiswa</option>
            </select>
          </div>
          <div class="col-md-5">
            <label for="q" class="form-label">Cari Nama / NIM</label>
            <input type="text" name="q" id="q" class="form-control" placeholder="Nama atau NIM..." value="<?= htmlspecialchars($kataKunci); ?>">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
            <a href="./?page=kelola_pengguna" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3">
        <h5 class="card-title fw-bold mb-0">Daftar Pengguna</h5>
      </div>
      <div class="card-body">
        <?php if (empty($daftarUser)): ?>
          <div class="text-center py-4 text-muted">Data pengguna tidak ditemukan.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px;">No</th>
                  <th>NIM</th>
                  <th>Nama Lengkap</th>
                  <th style="width: 120px;">Gender</th>
                  <th>Fakultas / Prodi</th>
                  <th>Email</th>
                  <th style="width: 120px;">Role</th>
                  <th style="width: 90px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarUser as $no => $usr): ?>
                  <?php
                    $isTutor = (($usr['role'] ?? '') === 'tutor');
                    $gRaw = strtolower(trim((string) ($usr['gender'] ?? '')));
                    $gLabel = $gRaw === 'male' ? 'Laki-laki' : ($gRaw === 'female' ? 'Perempuan' : '-');
                    $fakultasProdi = trim(($usr['faculty'] ?? '') . (!empty($usr['major']) ? ' - ' . $usr['major'] : ''));
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td><code><?= htmlspecialchars($usr['nim'] ?? '-'); ?></code></td>
                    <td><?= htmlspecialchars($usr['full_name'] ?? '-'); ?></td>
                    <td><?= htmlspecialchars($gLabel); ?></td>
                    <td><?= htmlspecialchars($fakultasProdi !== '' ? $fakultasProdi : '-'); ?></td>
                    <td><?= htmlspecialchars($usr['email'] ?? '-'); ?></td>
                    <td class="text-center">
                      <span class="badge text-bg-<?= $isTutor ? 'success' : 'info'; ?>">
                        <?= $isTutor ? 'Tutor' : 'Mahasiswa'; ?>
                      </span>
                    </td>
                    <td class="text-center">
                      <a href="<?= $queryUrl . '&edit=' . (int) $usr['id']; ?>" class="btn btn-sm btn-outline-warning">Edit</a>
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