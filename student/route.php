<?php

$p = $_GET['page'] ?? 'dashboard';

switch ($p) {
    case 'dashboard':
        require_once 'dashboard.php';
        break;

    case 'pengumuman':
        require_once 'pengumuman.php';
        break;

    case 'cari_kelas':
        require_once 'cari_kelas.php';
        break;

    case 'daftar_kelas':
        require_once 'daftar_kelas.php';
        break;

    case 'kelola_kelas':
        require_once 'kelola_kelas.php';
        break;

    case 'daftar_tutor':
        require_once 'daftar_tutor.php';
        break;

    case 'biodata':
        require_once 'biodata.php';
        break;

    default:
        require_once 'dashboard.php';
        break;
}

?>