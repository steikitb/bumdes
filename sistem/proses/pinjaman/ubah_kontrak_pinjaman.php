<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('kelola_pinjaman');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'index.php?halaman=pinjaman/lihat_pinjaman');
    exit;
}
verifyCsrfToken();

$koneksi = getKoneksi();
$pinjaman_id = (int)($_POST['pinjaman_id'] ?? 0);
$tujuan = BASE_URL . 'index.php?halaman=pinjaman/detail_pinjaman&id=' . $pinjaman_id;

try {
    db_begin_transaction($koneksi);
    $alasan = trim((string)($_POST['alasan'] ?? ''));
    if ($alasan === '') {
        throw new Exception('Alasan perubahan kontrak wajib diisi untuk jejak audit.');
    }
    ubahKontrakPinjaman($pinjaman_id, [
        'bunga_persen_tahun' => $_POST['bunga_persen_tahun'] ?? 0,
        'jangka_waktu_bulan' => $_POST['jangka_waktu_bulan'] ?? 0,
        'metode_bunga' => $_POST['metode_bunga'] ?? 'flat',
        'grace_periode_bulan' => $_POST['grace_periode_bulan'] ?? 0,
        'nomor_kontrak' => $_POST['nomor_kontrak'] ?? '',
    ], $_POST['tanggal_perubahan'] ?? '', $alasan);
    db_commit($koneksi);
    catatLog('Ubah Kontrak Pinjaman', 'Mengubah kontrak pinjaman ID ' . $pinjaman_id . ': ' . $alasan);
    header('Location: ' . $tujuan . '&status=ubah_sukses');
} catch (Exception $e) {
    db_rollback($koneksi);
    header('Location: ' . $tujuan . '&status=ubah_gagal&error=' . urlencode($e->getMessage()));
}
exit;
