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

$userId = $_SESSION['user_id'] ?? 0;
$defaultAvatar = '../assets/img/profile.png';
$uploadDir = '../assets/img/uploads/';

$pesanSukses = [];
$pesanError = [];

// ambil data mahasiswa dri tabel users
$row = $db->get('users', ['id' => (int)$userId]);

$genderRaw = strtolower(trim((string)($row['gender'] ?? '')));
$genderLabel = '-';
if ($genderRaw === 'male') {
    $genderLabel = 'Laki-laki';
} elseif ($genderRaw === 'female') {
    $genderLabel = 'Perempuan';
}

$tglDaftar = '-';
if (!empty($row['created_at'])) {
    $tsDaftar = strtotime($row['created_at']);
    if ($tsDaftar !== false) {
        $tglDaftar = date('d M Y, H:i', $tsDaftar) . ' WIB';
    }
}

$profil = [
    'nama'       => $row['full_name'] ?? ($_SESSION['nama'] ?? 'Mahasiswa'),
    'nim'        => $row['nim'] ?? '-',
    'gender'     => $genderLabel,
    'fakultas'   => $row['faculty'] ?? '-',
    'prodi'      => $row['major'] ?? '-',
    'angkatan'   => $row['angkatan'] ?? '-',
    'email'      => $row['email'] ?? '-',
    'created_at' => $tglDaftar,
    'avatar'     => $row['avatar'] ?? 'default.png',
    'password'   => $row['password'] ?? ''
];

if (!empty($profil['nama'])) {
    $_SESSION['nama'] = $profil['nama'];
}

// 1. proses upload foto profil (`avatar`)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_foto'])) {
    if (!$userId) {
        $pesanError[] = "Sesi pengguna tidak ditemukan.";
    } elseif (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] === UPLOAD_ERR_NO_FILE) {
        $pesanError[] = "Silakan pilih file foto terlebih dahulu.";
    } elseif ($_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
        $pesanError[] = "Terjadi kesalahan saat mengunggah file.";
    } else {
        $fileTmp  = $_FILES['foto_profil']['tmp_name'];
        $fileSize = $_FILES['foto_profil']['size'];
        $extAsli  = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $imageInfo  = @getimagesize($fileTmp);
        $mimeType   = $imageInfo['mime'] ?? '';

        $allowedMime = [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png'  => ['png'],
            'image/webp' => ['webp']
        ];

        if (!in_array($extAsli, $allowedExt) || !array_key_exists($mimeType, $allowedMime) || !in_array($extAsli, $allowedMime[$mimeType])) {
            $pesanError[] = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $pesanError[] = "Ukuran foto maksimal 2 MB.";
        } else {
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $extSimpan = ($extAsli === 'jpeg') ? 'jpg' : $extAsli;
            $namaFileBaru = 'mhs_' . (int)$userId . '_' . time() . '.' . $extSimpan;
            $targetPath = $uploadDir . $namaFileBaru;

            if (move_uploaded_file($fileTmp, $targetPath)) {
                if (!empty($profil['avatar']) && !in_array($profil['avatar'], ['default.png', 'profile.png'])) {
                    $fotoLama = $uploadDir . basename($profil['avatar']);
                    if (file_exists($fotoLama)) {
                        @unlink($fotoLama);
                    }
                }

                $updated = $db->save('users', ['avatar' => $namaFileBaru], ['id' => (int)$userId]);
                if ($updated) {
                    $profil['avatar'] = $namaFileBaru;
                    $pesanSukses[] = "Foto profil berhasil diperbarui.";
                } else {
                    $pesanError[] = "Foto terunggah, tetapi gagal menyimpan ke database.";
                }
            } else {
                $pesanError[] = "Gagal memindahkan file ke folder uploads.";
            }
        }
    }
}

// 2. proses apus foto profil (balik ke default.png -> tampil ../assets/img/profile.png)
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus_foto') {
    if (!empty($profil['avatar']) && !in_array($profil['avatar'], ['default.png', 'profile.png'])) {
        $fotoLama = $uploadDir . basename($profil['avatar']);
        if (file_exists($fotoLama)) {
            @unlink($fotoLama);
        }
    }

    if ($userId) {
        $updated = $db->save('users', ['avatar' => 'default.png'], ['id' => (int)$userId]);
        if ($updated) {
            $profil['avatar'] = 'default.png';
            $pesanSukses[] = "Foto profil berhasil dihapus dan dikembalikan ke default.";
        } else {
            $pesanError[] = "Gagal mereset foto profil di database.";
        }
    }
}

// 3. proses reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password'])) {
    $passwordLama       = $_POST['password_lama'] ?? '';
    $passwordBaru       = $_POST['password_baru'] ?? '';
    $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

    if (empty($passwordLama) || empty($passwordBaru) || empty($konfirmasiPassword)) {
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
            $updated = $db->save('users', ['password' => $hashBaru], ['id' => (int)$userId]);
            if ($updated) {
                $profil['password'] = $hashBaru;
                $pesanSukses[] = "Password berhasil diperbarui.";
            } else {
                $pesanError[] = "Gagal memperbarui password.";
            }
        }
    }
}

$fotoTampil = $defaultAvatar;
if (!empty($profil['avatar']) && !in_array($profil['avatar'], ['default.png', 'profile.png'])) {
    $cekFile = $uploadDir . basename($profil['avatar']);
    if (file_exists($cekFile)) {
        $fotoTampil = $cekFile . '?v=' . filemtime($cekFile);
    }
}
?>

<script>
function konfirmasiHapusFoto() {
  if (confirm("Yakin foto profil akan dihapus dan dikembalikan ke bawaan?") == true) {
    window.location.assign("./?page=biodata&aksi=hapus_foto");
  }
}
</script>

<!--begin::App Content Header-->
<div class="app-content-header">
  <!--begin::Container-->
  <div class="container-fluid">
    <!--begin::Row-->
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
    <!--end::Row-->
  </div>
  <!--end::Container-->
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <!--begin::Container-->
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

    <!--begin::Row-->
    <div class="row g-4">
      <!-- kolom kiri: foto profil (upload & apus) -->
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
              src="<?= htmlspecialchars($fotoTampil); ?>"
              alt="Foto Profil Mahasiswa"
              class="rounded-circle shadow mb-3"
              style="width: 140px; height: 140px; object-fit: cover;"
            />
            <h5 class="mb-1"><?= htmlspecialchars($profil['nama']); ?></h5>
            <p class="text-muted small mb-3"><?= htmlspecialchars($profil['nim']); ?></p>

            <form method="post" action="./?page=biodata" enctype="multipart/form-data">
              <div class="mb-3 text-start">
                <label for="foto_profil" class="form-label">Unggah Foto Baru</label>
                <input
                  type="file"
                  name="foto_profil"
                  id="foto_profil"
                  class="form-control"
                  accept=".jpg,.jpeg,.png,.webp"
                  required
                />
                <div class="form-text">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
              </div>
              <div class="d-grid gap-2">
                <button type="submit" name="upload_foto" class="btn btn-primary">
                  <i class="bi bi-upload me-1"></i> Upload Foto
                </button>
                <?php if (!empty($profil['avatar']) && !in_array($profil['avatar'], ['default.png', 'profile.png'])): ?>
                  <a href="javascript:konfirmasiHapusFoto()" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-1"></i> Hapus Foto Profil
                  </a>
                <?php endif; ?>
              </div>
            </form>
          </div>
          <div class="card-footer text-muted small">
            Default: <code>profile.png</code>
          </div>
        </div>
      </div>

      <!-- kolom kanan: data diri (read only) & ganti/reset Password -->
      <div class="col-md-8">
        <!-- card data diri (read only) -->
        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title">Informasi Data Diri (Read Only)</h3>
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
                <label class="form-label">Nama Panjang</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['nama']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">NIM</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['nim']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Jenis Kelamin</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['gender']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Angkatan</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['angkatan']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Fakultas</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['fakultas']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Prodi</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['prodi']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" value="<?= htmlspecialchars($profil['email']); ?>" readonly />
              </div>
              <div class="col-md-6">
                <label class="form-label">Tanggal Daftar</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['created_at']); ?>" readonly />
              </div>
            </div>
          </div>
          <div class="card-footer text-muted small">
            Data akademik bersifat <strong>Read Only</strong>. Hubungi admin jika ada kesalahan data.
          </div>
        </div>

        <!-- card ganti/reset password -->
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
    <!--end::Row-->
  </div>
  <!--end::Container-->
</div>
<!--end::App Content-->