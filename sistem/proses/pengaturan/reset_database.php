<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('admin');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    
    if (trim($konfirmasi) !== 'RESET DATA') {
        header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/pemeliharaan&status=gagal&error=' . urlencode('Gagal memproses. Teks konfirmasi harus persis: RESET DATA'));
        exit;
    }

    $koneksi = getKoneksi();
    try {
        // [A-04/R-11] Urutan hapus anak-dulu + PRAGMA foreign_keys OFF selama reset
        // agar tetap aman saat FK fisik aktif (lihat pemeliharaan_fungsi.php).
        $hasil = resetDatabaseTransaksi($koneksi);
        catatLog('Reset Database', 'PENTING: Admin telah melakukan RESET / Pengosongan seluruh data transaksi ke titik Nol (Factory Reset). ' . $hasil['tabel'] . ' tabel dikosongkan, ' . $hasil['pengguna_dihapus'] . ' pengguna non-admin dihapus.');
        header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/pemeliharaan&status=sukses');
    } catch (Throwable $e) {
        header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/pemeliharaan&status=gagal&error=' . urlencode('Terjadi kesalahan saat menghapus tabel: ' . $e->getMessage()));
    }
    exit;
}