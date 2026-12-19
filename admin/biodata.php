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

$userId = (int) ($_SESSION['user_id'] ?? 0);
$adminFoto = '../assets/img/admin.png';

$pesanSukses = [];
$pesanError  = [];

// ambil data admin dri tabel users
if ($userId > 0) {
    $row = $db->get('users', ['id' => $userId]);
} else {
    $adminRows = $db->getWhere('users', ['role' => 'admin']);
    $row = $adminRows[0] ?? null;
    if ($row && !empty($row['id'])) {
        $userId = (int) $row['id'];
    }
}

$profil = [
  'nama'       => $row['full_name'] ?? ($_SESSION['nama'] ?? 'Administrator'),
  'kode_admin' => $row['nim'] ?? '-',
  'email'      => $row['email'] ?? '-',
  'created_at' => $row['created_at'] ?? '-',
  'password'   => $row['password'] ?? '',
];

if (!empty($profil['nama'])) {
    $_SESSION['nama'] = $profil['nama'];
}

$tglDibuat = '-';
if (!empty($profil['created_at']) && $profil['created_at'] !== '-') {
    $ts = strtotime($profil['created_at']);
    $tglDibuat = $ts ? date('d M Y H:i', $ts) . ' WIB' : $profil['created_at'];
}

// proses reset pw
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password'])) {
    $passwordLama       = $_POST['password_lama'] ?? '';
    $passwordBaru       = $_POST['password_baru'] ?? '';
    $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

    if ($userId <= 0) {
        $pesanError[] = "Data akun admin tidak ditemukan.";
    } elseif (empty($passwordLama) || empty($passwordBaru) || empty($konfirmasiPassword)) {
        $pesanError[] = "Semua kolom password wajib diisi.";
    } elseif (strlen($passwordBaru) < 6) {
        $pesanError[] = "Password baru minimal 6 karakter.";
    } elseif ($passwordBaru !== $konfirmasiPassword) {
        $pesanError[] = "Konfirmasi password baru tidak cocok.";
    } else {
        $validLama = false;
        if (!empty($profil['password'])) {
            $validLama = password_verify($passwordLama, $profil['password']) || ($passwordLama === $profil['password']);
        }

        if (!$validLama) {
            $pesanError[] = "Password saat ini salah.";
        } else {
            $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
            $updated = $db->save('users', ['password' => $hashBaru], ['id' => $userId]);
            if ($updated) {
                $profil['password'] = $hashBaru;
                $pesanSukses[] = "Password berhasil diperbarui.";
            } else {
                $pesanError[] = "Gagal memperbarui password.";
            }
        }
    }
}
?>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h1 class="mb-0 fs-3">Biodata</h1>
      </div>
      <div class="col-sm-6">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Biodata</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <div class="container-fluid">

    <?php foreach ($pesanSukses as $sukses): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($sukses); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endforeach; ?>

    <?php foreach ($pesanError as $err): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($err); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endforeach; ?>

    <div class="row g-4">
      <!-- kolom Kiri - foto profil admin -->
      <div class="col-md-4">
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Foto Profil</h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
                <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
                <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
              </button>
            </div>
          </div>
          <div class="card-body text-center">
            <img
              src="<?= htmlspecialchars($adminFoto); ?>"
              alt="Foto Profil Admin"
              class="rounded-circle shadow mb-3"
              style="width: 140px; height: 140px; object-fit: cover;"
            />
            <h5 class="mb-1"><?= htmlspecialchars($profil['nama']); ?></h5>
            <p class="text-muted small mb-0"><?= htmlspecialchars($profil['kode_admin']); ?></p>
          </div>
          <div class="card-footer text-muted small">
            Foto sistem: <code>assets/img/admin.png</code>
          </div>
        </div>
      </div>

      <!-- kolom kanan - data akun (read only) & ganti pw -->
      <div class="col-md-8">
        <!-- card data akun (read only) -->
        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title">Informasi Akun Admin (Read Only)</h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
                <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
                <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['nama']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Kode Admin</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['kode_admin']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" value="<?= htmlspecialchars($profil['email']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Tanggal Dibuat</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($tglDibuat); ?>" readonly />
              </div>
            </div>
          </div>
          <div class="card-footer text-muted small">
            Informasi akun admin bersifat <strong>Read Only</strong>.
          </div>
        </div>

        <!-- card reset password -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Ganti / Reset Password</h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
                <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
                <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            <form method="post" action="./?page=biodata">
              <div class="mb-3">
                <label for="password_lama" class="form-label">Password Saat Ini</label>
                <input type="password" name="password_lama" id="password_lama" class="form-control" placeholder="Masukkan Password Saat Ini" required />
              </div>
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label for="password_baru" class="form-label">Password Baru</label>
                  <input type="password" name="password_baru" id="password_baru" class="form-control" minlength="6" placeholder="Masukkan Password Baru" required />
                </div>
                <div class="col-md-6">
                  <label for="konfirmasi_password" class="form-label">Konfirmasi Password Baru</label>
                  <input type="password" name="konfirmasi_password" id="konfirmasi_password" class="form-control" minlength="6" placeholder="Masukkan Konfirmasi Password Baru" required />
                </div>
              </div>
              <button type="submit" name="ganti_password" class="btn btn-warning">
                <i class="bi bi-key me-1"></i> Simpan Password Baru
              </button>
            </form>
          </div>
          <div class="card-footer text-muted small">
            Gunakan minimal 6 karakter untuk keamanan akun.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>