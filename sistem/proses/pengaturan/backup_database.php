<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('admin');

$db_path = defined('DB_PATH') ? DB_PATH : SISTEM_PATH . '/database/koperasi.sqlite';

if (file_exists($db_path)) {
    // [PERBAIKAN D-07] Cadangan dibuat dengan VACUUM INTO, bukan menyalin berkas utama.
    // Dengan mode WAL, transaksi terbaru dapat masih berada di berkas -wal sehingga salinan
    // berkas utama tidak lengkap. VACUUM INTO menulis basis data yang konsisten dan utuh
    // (termasuk isi WAL) ke berkas baru tanpa menghentikan aplikasi.
    $temp_path = sys_get_temp_dir() . '/koperasi_backup_' . bin2hex(random_bytes(6)) . '.sqlite';
    $berhasil = false;
    try {
        $koneksi = getKoneksi();
        $stmt = $koneksi->prepare('VACUUM INTO ?');
        $stmt->execute([$temp_path]);
        // Verifikasi hasil cadangan sebelum diserahkan kepada pengguna
        $uji = new PDO('sqlite:' . $temp_path);
        $berhasil = ($uji->query('PRAGMA integrity_check')->fetchColumn() === 'ok');
        $uji = null;
    } catch (Exception $e) {
        error_log('Backup gagal: ' . $e->getMessage());
        $berhasil = false;
    }

    if ($berhasil) {
        catatLog('Backup Database', 'Admin mengunduh file database offline (.sqlite).');
        
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="backup_koperasi_offline_'.date('Ymd_His').'.sqlite"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($temp_path));
        
        if (ob_get_length()) {
            ob_clean();
        }
        
        readfile($temp_path);
        unlink($temp_path); // Hapus file temporer setelah diunduh
        exit;
    } else {
        header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/pemeliharaan&status=gagal&error=Gagal+membuat+salinan+backup');
        exit;
    }
} else {
    header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/pemeliharaan&status=gagal&error=File+Database+Tidak+Ditemukan');
    exit;
}
