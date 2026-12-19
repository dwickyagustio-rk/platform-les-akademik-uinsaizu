<?php
error_reporting(0);
session_start();
if (!isset($_SESSION['user_id'])) {
    header("location: ../index.php");
    exit;
}
date_default_timezone_set("Asia/Jakarta");

require_once '../config/config.php';
$db = new Database();

$defaultAvatar = '../assets/img/profile.png';
$fotoProfil = $defaultAvatar;
$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId > 0) {
    $userRow = $db->get('users', ['id' => $userId]);
    if (!$userRow || strtolower($userRow['role'] ?? '') !== 'tutor') {
        header("location: ../index.php");
        exit;
    }

    $_SESSION['role'] = $userRow['role'];
    if (!empty($userRow['full_name'])) {
        $_SESSION['nama'] = $userRow['full_name'];
    }
    if (!empty($userRow['avatar']) && !in_array($userRow['avatar'], ['default.png', 'profile.png'])) {
        $candidatePath = '../assets/img/uploads/' . basename($userRow['avatar']);
        if (file_exists($candidatePath)) {
            $fotoProfil = $candidatePath . '?v=' . filemtime($candidatePath);
        }
    }
}

$namaTutor = $_SESSION['nama'] ?? 'Tutor';
?>
<!doctype html>
<html lang="en">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="icon" type="image/png" href="../assets/img/studyuk.png">
    <title>studYUK | Tutor</title>

    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }

        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {
          // abaikan klo localstorage gaada
        }

        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }

        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>

    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <link rel="stylesheet" href="../assets/css/adminlte.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <!--begin::App Wrapper-->
    <div class="app-wrapper">
      <!--begin::Header-->
      <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
          <!--begin::Start Navbar Links-->
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
              </a>
            </li>
          </ul>
          <!--end::Start Navbar Links-->

          <!--begin::End Navbar Links-->
          <ul class="navbar-nav ms-auto">
            <!--begin::Fullscreen Toggle-->
            <li class="nav-item">
              <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Toggle fullscreen">
                <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
              </a>
            </li>
            <!--end::Fullscreen Toggle-->

            <!--begin::Color Mode Toggle-->
            <li class="nav-item dropdown">
              <a
                class="nav-link"
                href="#"
                id="bd-theme"
                aria-label="Toggle color scheme"
                data-bs-toggle="dropdown"
                aria-expanded="false"
              >
                <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
                <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
                <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
              </a>
              <ul
                class="dropdown-menu dropdown-menu-end"
                aria-labelledby="bd-theme"
                style="--bs-dropdown-min-width: 14rem"
              >
                <li>
                  <button
                    type="button"
                    class="dropdown-item d-flex align-items-center"
                    data-bs-theme-value="light"
                    aria-pressed="false"
                  >
                    <i class="bi bi-sun-fill me-2"></i>
                    Light
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button
                    type="button"
                    class="dropdown-item d-flex align-items-center"
                    data-bs-theme-value="dark"
                    aria-pressed="false"
                  >
                    <i class="bi bi-moon-fill me-2"></i>
                    Dark
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button
                    type="button"
                    class="dropdown-item d-flex align-items-center"
                    data-bs-theme-value="auto"
                    aria-pressed="false"
                  >
                    <i class="bi bi-circle-half me-2"></i>
                    Auto
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li class="px-3 py-1">
                  <small class="text-body-secondary d-block" style="font-size: 0.75rem;">
                    Disarankan memakai tema <strong>Light</strong> karena beberapa elemen tetap cerah saat mode <strong>Dark</strong> aktif.
                  </small>
                </li>
              </ul>
            </li>
            <!--end::Color Mode Toggle-->

            <!--begin::User Menu Dropdown-->
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <img
                  src="<?= htmlspecialchars($fotoProfil); ?>"
                  class="user-image rounded-circle shadow"
                  alt="Foto Profil"
                  style="width: 2rem; height: 2rem; object-fit: cover;"
                />
                <span class="d-none d-xl-inline"><?= htmlspecialchars($namaTutor); ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <li class="user-header text-bg-primary">
                  <img
                    src="<?= htmlspecialchars($fotoProfil); ?>"
                    class="rounded-circle shadow"
                    alt="Foto Profil"
                    style="width: 5.5rem; height: 5.5rem; object-fit: cover;"
                  />
                  <p>
                    <?= htmlspecialchars($namaTutor); ?>
                    <small>Tutor - studYUK</small>
                  </p>
                </li>
                <li class="user-footer">
                  <a href="./?page=biodata" class="btn btn-outline-secondary mb-2 w-100">Profil / Biodata</a>
                  <a href="../logout.php" class="btn btn-outline-danger w-100">Sign out</a>
                </li>
              </ul>
            </li>
            <!--end::User Menu Dropdown-->
          </ul>
          <!--end::End Navbar Links-->
        </div>
      </nav>
      <!--end::Header-->

      <!--begin::Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
          <a href="./" class="brand-link">
            <img
              src="../assets/img/studyuk.png"
              alt="studYUK Logo"
              class="brand-image opacity-75 shadow"
            />
            <span class="brand-text fw-light"><b>stud</b>YUK</span>
          </a>
        </div>

        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
              <li class="nav-item">
                <a href="./?page=dashboard" class="nav-link">
                  <i class="nav-icon bi bi-speedometer"></i>
                  <p>Dashboard</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=pengumuman" class="nav-link">
                  <i class="nav-icon bi bi-megaphone"></i>
                  <p>Pengumuman</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=kelola_kelas" class="nav-link">
                  <i class="nav-icon bi bi-book"></i>
                  <p>Kelola Kelas</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=lihat_pendaftar" class="nav-link">
                  <i class="nav-icon bi bi-people"></i>
                  <p>Lihat Pendaftar</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=kelola_keuangan" class="nav-link">
                  <i class="nav-icon bi bi-cash-coin"></i>
                  <p>Kelola Keuangan</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=biodata" class="nav-link">
                  <i class="nav-icon bi bi-person-circle"></i>
                  <p>Biodata</p>
                </a>
              </li>
            </ul>
            <div class="p-3 mt-3 border-top border-secondary border-opacity-25">
              <div class="d-inline-flex align-items-center gap-2">
                <label class="mb-0" style="color: white; font-size: 12px;">Kampus 2 - UIN Saizu</label>
                <img
                  src="../assets/img/logo-uin.png"
                  alt="Logo UIN Saizu"
                  class="opacity-75 shadow"
                  style="width: 24px; height: 24px; object-fit: contain;"
                />
              </div>
            </div>
          </nav>
        </div>
      </aside>
      <!--end::Sidebar-->

      <!--begin::App Main-->
      <main class="app-main">
        <div class="container-fluid pt-2">
          <div class="small text-body-secondary">
            <i class="bi bi-info-circle me-1"></i>
            Disarankan menggunakan tema <strong>Light</strong>, karena pada mode <strong>Dark</strong> masih belum sempurna.
          </div>
        </div>
        <?php
        require_once 'route.php';
        ?>
      </main>
      <!--end::App Main-->

      <!--begin::Footer-->
      <footer class="app-footer">
        <strong>Copyright &copy; 2026&nbsp; <a href="#" class="text-decoration-none">studYUK</a>.</strong> All rights reserved.
      </footer>
      <!--end::Footer-->
    </div>
    <!--end::App Wrapper-->

    <!--begin::Script-->
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="../assets/js/adminlte.js"></script>
  </body>
</html>