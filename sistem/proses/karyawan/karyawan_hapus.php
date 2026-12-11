<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin(); cekAkses('admin');
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    verifyCsrfToken();
    $id = (int)$_POST['id'];
    
    $sebelum_karyawan = query("SELECT * FROM mst_karyawan WHERE id = ?", [$id])[0] ?? null;
    $affected = eksekusi("UPDATE mst_karyawan SET status_aktif = 0 WHERE id=?", [$id]);
    if ($affected > 0) {
        catatLogPerubahan('Nonaktif karyawan', 'mst_karyawan', $id, $sebelum_karyawan, query("SELECT * FROM mst_karyawan WHERE id = ?", [$id])[0] ?? null);
        header('Location: ' . BASE_URL . 'index.php?halaman=karyawan/lihat_karyawan&status=edit_sukses');
    } else {
        header('Location: ' . BASE_URL . 'index.php?halaman=karyawan/lihat_karyawan&status=gagal');
    }
    exit;
}