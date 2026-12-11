<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('admin');

// [PERBAIKAN D-19] Penghapusan log aktivitas dinonaktifkan. Log aktivitas adalah jejak audit
// (akuntabilitas, ISO/IEC 25010) yang hanya boleh ditambah dan dibaca. Setiap upaya memanggil
// aksi ini dicatat sebagai peristiwa keamanan dan ditolak. Pengarsipan log lama, bila diperlukan,
// dilakukan dengan mengekspor log tanpa menghapusnya dari basis data.
catatLog('Hapus Log Ditolak', 'Upaya menghapus log aktivitas ditolak oleh sistem.');
header('Location: ' . BASE_URL . 'index.php?halaman=administrasi/lihat_log_aktivitas&status=gagal&error=' . urlencode('Log aktivitas tidak dapat dihapus.'));
exit;
