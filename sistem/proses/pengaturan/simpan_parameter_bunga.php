<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('kelola_pengaturan');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/parameter_bunga');
    exit;
}

verifyCsrfToken();

try {
    $jenis = $_POST['jenis'] ?? '';
    $nilai = $_POST['nilai_persen'] ?? '';
    $tanggal = $_POST['tanggal_efektif'] ?? '';
    $keterangan = $_POST['keterangan'] ?? '';
    simpanParameterBunga($jenis, $nilai, $tanggal, $keterangan);
    $label = $jenis === 'imbalan_simpanan' ? 'imbalan simpanan' : 'bunga pinjaman anggota';
    catatLog('Parameter Bunga', 'Menyimpan ' . $label . ' ' . $nilai . '% efektif ' . $tanggal . '.');
    header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/parameter_bunga&status=sukses');
} catch (Exception $e) {
    header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/parameter_bunga&status=gagal&error=' . urlencode($e->getMessage()));
}
exit;
