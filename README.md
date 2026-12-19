# studYUK - Platform Jasa Les Akademik Internal Kampus

Aplikasi web berbasis PHP yang memfasilitasi mahasiswa untuk mencari dan mengikuti sesi bimbingan atau les akademik bersama tutor internal kampus.

## Peran & Fitur Utama
- **Mahasiswa**: Pendaftaran akun dengan validasi email kampus (`@mhs.uinsaizu.ac.id`), pembacaan pengumuman, pencarian serta pemesanan sesi kelas, pemantauan status pembayaran, pendaftaran pengajuan menjadi tutor, serta pengelolaan profil dan password.
- **Tutor**: Pengelolaan jadwal/sesi bimbingan (mata kuliah, materi, kuota, tarif, jadwal, dan tautan pertemuan daring), pemantauan pendaftar terverifikasi, pengelolaan saldo dan pengajuan penarikan dana, pembacaan pengumuman, serta pengelolaan biodata.
- **Admin**: Publikasi dan pengelolaan pengumuman, verifikasi pengajuan tutor dan pembaruan *role* pengguna, pengelolaan biodata dan *role* pengguna (termasuk penggantian/reset password), verifikasi bukti pembayaran beserta pembaruan status pemesanan dan saldo tutor, pemantauan sesi kelas beserta peserta terverifikasi, serta pengelolaan penarikan saldo dan pendapatan platform.

## Teknologi yang Digunakan
- **Backend**: PHP (PDO) & MySQL
- **Frontend**: AdminLTE, Bootstrap, Bootstrap Icons, HTML5, CSS3, JavaScript

## Panduan Instalasi Lokal
1. Salin seluruh berkas proyek ke folder server lokal (misalnya `htdocs/studyuk`).
2. Buka **phpMyAdmin**, buat database baru, lalu **Import** berkas `studyuk.sql` struktur database yang ada di repository.
3. Periksa dan sesuaikan pengaturan koneksi database (`host`, `dbname`, `username`, `password`, `port`) pada `config/config.php` apabila diperlukan.
4. Jalankan aplikasi melalui browser (contoh: `localhost/studyuk/`).

## Catatan
- Berkas basis data di repository ini telah dibersihkan dari data pribadi pengguna asli untuk menjaga privasi. Untuk keperluan pengujian, silakan gunakan kredensial akun admin yang tercantum pada berkas admin-akun.txt di repository.
- Pada panel pengguna tersedia pilihan tema (*Light*, *Dark*, *Auto*), dan disarankan menggunakan tema **Light** agar tampilan tetap konsisten.
