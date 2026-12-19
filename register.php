<?php
session_start();
error_reporting(0);

require_once 'config/config.php';
$db = new Database();

$success = "";
$error = "";

$full_name = "";
$nim = "";
$angkatan = "";
$gender = "";
$faculty = "";
$major = "";
$email = "";

if (isset($_POST['cregister'])) {
    $nim = trim($_POST['nim'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $angkatan = trim($_POST['angkatan'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $faculty = trim($_POST['faculty'] ?? '');
    $major = trim($_POST['major'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!in_array($gender, ['male', 'female'], true)) {
        $error = "Pendaftaran gagal! Silakan pilih jenis kelamin yang valid.";
    } elseif (!str_ends_with($email, '@mhs.uinsaizu.ac.id')) {
        $error = "Pendaftaran gagal! Wajib menggunakan email kampus berakhiran @mhs.uinsaizu.ac.id";
    } else {
        $cek = $db->countWhere('users', ['nim' => $nim]);
        $cek_email = $db->countWhere('users', ['email' => $email]);

        if ($cek > 0) {
            $error = "NIM tersebut sudah terdaftar!";
        } elseif ($cek_email > 0) {
            $error = "Email kampus tersebut sudah terdaftar!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $data_user = [
                'nim' => $nim,
                'full_name' => $full_name,
                'angkatan' => $angkatan,
                'gender' => $gender,
                'faculty' => $faculty,
                'major' => $major,
                'email' => $email,
                'password' => $hashed_password,
                'role' => 'student',
                'avatar' => 'default.png'
            ];

            $insert = $db->insert('users', $data_user);
            if ($insert) {
                $success = "Pendaftaran berhasil! Silakan login.";
                $full_name = $nim = $angkatan = $gender = $faculty = $major = $email = "";
            } else {
                $error = "Terjadi kesalahan pada sistem saat menyimpan data.";
            }
        }
    }
}
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="icon" type="image/png" href="assets/img/studyuk.png">
    <title>studYUK | Pendaftaran Mahasiswa</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <link rel="stylesheet" href="./assets/css/adminlte.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
  </head>
  <body class="login-page bg-body-secondary py-4 px-3">
    <main class="login-box w-100" style="max-width: 500px;">
      <h1 class="login-logo fs-2 mb-3">
        <a href="./" class="d-inline-flex align-items-center justify-content-center gap-2 text-decoration-none">
          <img src="./assets/img/studyuk.png" alt="studYUK Logo" height="36" />
          <span><b>stud</b>YUK</span>
        </a>
      </h1>
      <div class="card shadow-sm border-0">
        <div class="card-body login-card-body p-3 p-sm-4">
          <p class="login-box-msg small mb-3">Pendaftaran Akun Mahasiswa</p>

          <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error); ?></div>
          <?php endif; ?>
          <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2 small"><?= htmlspecialchars($success); ?> <a href="index.php">Login di sini</a></div>
          <?php endif; ?>

          <form action="" method="post">
            <div class="mb-2 mb-sm-3">
              <label class="form-label small mb-1">Nama Lengkap</label>
              <input type="text" class="form-control form-control-sm" name="full_name" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($full_name); ?>" required />
            </div>

            <div class="row g-2 mb-2 mb-sm-3">
              <div class="col-12 col-sm-6">
                <label class="form-label small mb-1">NIM</label>
                <input type="text" class="form-control form-control-sm" name="nim" placeholder="Contoh: 2320301001" value="<?= htmlspecialchars($nim); ?>" required />
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label small mb-1">Angkatan</label>
                <input type="text" class="form-control form-control-sm" name="angkatan" placeholder="Contoh: 2023" value="<?= htmlspecialchars($angkatan); ?>" required />
              </div>
            </div>

            <div class="mb-2 mb-sm-3">
              <label class="form-label small mb-1">Jenis Kelamin</label>
              <select class="form-select form-select-sm" name="gender" required>
                <option value="">-- Pilih Jenis Kelamin --</option>
                <option value="male" <?= $gender === 'male' ? 'selected' : ''; ?>>Laki-laki</option>
                <option value="female" <?= $gender === 'female' ? 'selected' : ''; ?>>Perempuan</option>
              </select>
            </div>

            <div class="row g-2 mb-2 mb-sm-3">
              <div class="col-12 col-sm-6">
                <label class="form-label small mb-1">Fakultas</label>
                <select class="form-select form-select-sm" name="faculty" id="facultySelect" required onchange="updateMajors()">
                  <option value="">-- Pilih Fakultas --</option>
                  <option value="Fakultas Saintek" <?= $faculty === 'Fakultas Saintek' ? 'selected' : ''; ?>>Fakultas Saintek</option>
                  <option value="Fakultas Dakwah" <?= $faculty === 'Fakultas Dakwah' ? 'selected' : ''; ?>>Fakultas Dakwah</option>
                </select>
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label small mb-1">Program Studi</label>
                <select class="form-select form-select-sm" name="major" id="majorSelect" required disabled>
                  <option value="">-- Pilih Fakultas Dulu --</option>
                </select>
              </div>
            </div>

            <div class="mb-2 mb-sm-3">
              <label class="form-label small mb-1">Email Kampus</label>
              <input type="email" class="form-control form-control-sm" name="email" placeholder="nimanda@mhs.uinsaizu.ac.id" value="<?= htmlspecialchars($email); ?>" required />
            </div>

            <div class="mb-3">
              <label class="form-label small mb-1">Password</label>
              <input type="password" class="form-control form-control-sm" name="password" placeholder="Masukkan password" required />
            </div>

            <div class="d-grid">
              <input type="submit" class="btn btn-primary" name="cregister" value="Daftar Sekarang">
            </div>
          </form>

          <p class="mt-3 mb-0 small text-start">
            Sudah punya akun? <a href="index.php" class="text-decoration-none fw-semibold">Login di sini</a>
          </p>

          <hr class="my-3">

          <div class="d-flex align-items-center justify-content-center gap-2 text-muted small">
            <img src="./assets/img/logo-uin.png" alt="Logo UIN Saizu" height="26" />
            <span>UIN Saizu Kampus 2</span>
          </div>
        </div>
      </div>
    </main>

    <!-- script dinamis dropdown prodi -->
    <script>
      const selectedMajor = <?= json_encode($major); ?>;

      function updateMajors() {
        const faculty = document.getElementById('facultySelect').value;
        const majorSelect = document.getElementById('majorSelect');

        majorSelect.innerHTML = '<option value="">-- Pilih Program Studi --</option>';

        if (faculty === "") {
          majorSelect.disabled = true;
          return;
        }

        majorSelect.disabled = false;
        let majors = [];
        if (faculty === 'Fakultas Saintek') {
          majors = ['Informatika', 'Ilmu Lingkungan', 'Arsitektur', 'Perpustakaan dan Sains Informasi'];
        } else if (faculty === 'Fakultas Dakwah') {
          majors = ['Komunikasi dan Penyiaran Islam', 'Bimbingan dan Konseling Islam', 'Manajemen Dakwah', 'Pengembangan Masyarakat Islam'];
        }

        majors.forEach(function(major) {
          let opt = document.createElement('option');
          opt.value = major;
          opt.textContent = major;
          if (major === selectedMajor) {
            opt.selected = true;
          }
          majorSelect.appendChild(opt);
        });
      }

      document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('facultySelect').value !== '') {
          updateMajors();
        }
      });
    </script>
    <script src="./assets/js/adminlte.js"></script>
  </body>
</html>