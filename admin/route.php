<?php
$p = $_GET['page'] ?? 'dashboard';

switch ($p) {
    case 'dashboard':
        require_once 'dashboard.php';
        break;

    case 'kelola_pengumuman':
        require_once 'kelola_pengumuman.php';
        break;

    case 'verifikasi_tutor':
        require_once 'verifikasi_tutor.php';
        break;

    case 'kelola_pengguna':
        require_once 'kelola_pengguna.php';
        break;

    case 'verifikasi_pembayaran':
        require_once 'verifikasi_pembayaran.php';
        break;

    case 'lihat_kelas':
        require_once 'lihat_kelas.php';
        break;
    
    case 'kelola_keuangan':
        require_once 'kelola_keuangan.php';
        break;

    case 'biodata':
        require_once 'biodata.php';
        break;

    default:
        require_once 'dashboard.php';
        break;
}
?>