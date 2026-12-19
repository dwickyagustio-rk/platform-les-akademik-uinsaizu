<?php

$p = $_GET['page'] ?? 'dashboard';

switch ($p) {
    case 'dashboard':
        require_once 'dashboard.php';
        break;

    case 'pengumuman':
        require_once 'pengumuman.php';
        break;
        
    case 'kelola_kelas':
        require_once 'kelola_kelas.php';
        break;

     case 'lihat_pendaftar':
        require_once 'lihat_pendaftar.php';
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