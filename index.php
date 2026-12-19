<?php
session_start();
error_reporting(0);

if (isset($_POST['clogin'])) {
    $tuser = trim($_POST['tuser']); // bisa pake nim/email
    $tpass = $_POST['tpass'];

    require_once 'config/config.php';
    $db = new Database();

    // cek user dri nim/email di tabel users
    $users = $db->sql("SELECT * FROM users WHERE nim = '$tuser' OR email = '$tuser' LIMIT 1");

    if (count($users) > 0) {
        $d = $users[0];
        // verifikasi password
        if (password_verify($tpass, $d['password']) || md5($tpass) == $d['password']) {
            $role = $d['role'];
            $_SESSION['user_id'] = $d['id'];
            $_SESSION['nama'] = $d['full_name'];
            $_SESSION['role'] = $role;

            // arahin ke folder role masing-masing
            if ($role == 'admin') {
                $_SESSION['admin'] = true;
                header("location: ./admin/");
            } elseif ($role == 'tutor') {
                $_SESSION['tutor'] = true;
                header("location: ./tutor/");
            } else {
                $_SESSION['student'] = true;
                header("location: ./student/");
            }
            exit;
        } else {
            echo "<script>alert('Password salah!');</script>";
        }
    } else {
        echo "<script>alert('NIM / Email tidak ditemukan!');</script>";
    }
}
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="icon" type="image/png" href="assets/img/studyuk.png">
    <title>studYUK | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <link rel="stylesheet" href="./assets/css/adminlte.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
  </head>
  <body class="login-page bg-body-secondary py-4 px-3">
    <main class="login-box w-100" style="max-width: 380px;">
      <h1 class="login-logo fs-2 mb-3">
        <a href="./" class="d-inline-flex align-items-center justify-content-center gap-2 text-decoration-none">
          <img src="./assets/img/studyuk.png" alt="studYUK Logo" height="36" />
          <span><b>stud</b>YUK</span>
        </a>
      </h1>
      <div class="card shadow-sm border-0">
        <div class="card-body login-card-body p-3 p-sm-4">
          <p class="login-box-msg small mb-3">Silakan masuk menggunakan NIM / Email Kampus</p>
          <form action="" method="post">
            <div class="input-group mb-3">
              <input type="text" class="form-control" placeholder="NIM atau Email Kampus" name="tuser" required />
              <div class="input-group-text">
                <span class="bi bi-person-badge"></span>
              </div>
            </div>
            <div class="input-group mb-3">
              <input type="password" class="form-control" placeholder="Password" name="tpass" required />
              <div class="input-group-text">
                <span class="bi bi-lock-fill"></span>
              </div>
            </div>
            <div class="row g-2 align-items-center mb-2">
              <div class="col-5 col-sm-4">
                <div class="d-grid">
                  <input type="submit" class="btn btn-primary btn-sm py-2" name="clogin" value="Masuk">
                </div>
              </div>
              <div class="col-7 col-sm-8 d-flex justify-content-end">
                <div class="form-check mb-0">
                  <input class="form-check-input" type="checkbox" value="" id="flexCheckDefault" />
                  <label class="form-check-label small" for="flexCheckDefault"> Ingat saya</label>
                </div>
              </div>
            </div>
          </form>
          <p class="mt-3 mb-0 small text-start">
            Belum punya akun? <a href="register.php" class="text-decoration-none fw-semibold">Daftar sekarang</a>
          </p>
          <hr class="my-3">
          <div class="d-flex align-items-center justify-content-center gap-2 text-muted small">
            <img src="./assets/img/logo-uin.png" alt="Logo UIN Saizu" height="26" />
            <span>UIN Saizu Kampus 2</span>
          </div>
        </div>
      </div>
    </main>
    <script src="./assets/js/adminlte.js"></script>
  </body>
</html>