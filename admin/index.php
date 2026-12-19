<?php
error_reporting(0);
session_start();
if (!isset($_SESSION['admin']) && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
    header("location: ../index.php");
    exit;
}
date_default_timezone_set("Asia/Jakarta");

require_once '../config/config.php';
$db = new Database();
?>

<!doctype html>
<html lang="en">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="icon" type="image/png" href="../assets/img/studyuk.png">
    <title>studYUK | Admin</title>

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
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
      <!--begin::Header-->
      <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
              </a>
            </li>
          </ul>

          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Toggle fullscreen">
                <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
              </a>
            </li>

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

            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <img
                  src="../assets/img/admin.png"
                  class="user-image rounded-circle shadow"
                  alt="Foto Profil"
                />
                <span class="d-none d-xl-inline"><?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator'); ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <li class="user-header text-bg-primary">
                  <img
                    src="../assets/img/admin.png"
                    class="rounded-circle shadow"
                    alt="Foto Profil"
                  />
                  <p>
                    <?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator'); ?>
                    <small>Administrator - studYUK</small>
                  </p>
                </li>
                <li class="user-footer">
                  <a href="./?page=biodata" class="btn btn-outline-secondary mb-2 w-100">Profil / Biodata</a>
                  <a href="../logout.php" class="btn btn-outline-danger w-100">Sign out</a>
                </li>
              </ul>
            </li>
          </ul>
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
                <a href="./?page=kelola_pengumuman" class="nav-link">
                  <i class="nav-icon bi bi-megaphone"></i>
                  <p>Kelola Pengumuman</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=verifikasi_tutor" class="nav-link">
                  <i class="nav-icon bi-mortarboard"></i>
                  <p>Verifikasi Tutor</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=kelola_pengguna" class="nav-link">
                  <i class="nav-icon bi bi-people"></i>
                  <p>Kelola Pengguna</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=verifikasi_pembayaran" class="nav-link">
                  <i class="nav-icon bi bi-receipt-cutoff"></i>
                  <p>Verifikasi Pembayaran</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=lihat_kelas" class="nav-link">
                  <i class="nav-icon bi bi-book"></i>
                  <p>Lihat Kelas</p>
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
              <label style="color: white; font-size: 12px;">Kampus 2 - UIN Saizu</label>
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

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="../assets/js/adminlte.js"></script>
  </body>
</html>