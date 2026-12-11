<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('kelola_pemasok');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    verifyCsrfToken();
    $id = (int)$_POST['id'];
    
    $sebelum_pemasok = query("SELECT * FROM pemasok WHERE id = ?", [$id])[0] ?? null;
    $cek_pembelian = query("SELECT id FROM pembelian WHERE pemasok_id = ? LIMIT 1", [$id]);
    if (!empty($cek_pembelian)) {
        // A6. Soft Delete Pemasok
        eksekusi("UPDATE pemasok SET status_aktif = 0 WHERE id = ?", [$id]);
        catatLogPerubahan('Nonaktif pemasok', 'pemasok', $id, $sebelum_pemasok, query("SELECT * FROM pemasok WHERE id = ?", [$id])[0] ?? null);
        header('Location: ' . BASE_URL . 'index.php?halaman=pemasok/lihat_pemasok&status=hapus_sukses');
        exit;
    }
    
    $sql = "DELETE FROM pemasok WHERE id = ?";
    $affected_rows = eksekusi($sql, [$id]);
    
    if ($affected_rows > 0) {
        catatLogPerubahan('Hapus pemasok', 'pemasok', $id, $sebelum_pemasok, null);
        header('Location: ' . BASE_URL . 'index.php?halaman=pemasok/lihat_pemasok&status=hapus_sukses');
    } else {
        header('Location: ' . BASE_URL . 'index.php?halaman=pemasok/lihat_pemasok&status=hapus_gagal&error=' . urlencode('Pemasok tidak ditemukan atau sudah dihapus.'));
    }
    exit;
}