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
    $pinjaman = query("SELECT * FROM pinjaman_diterima WHERE id = ?", [$pinjaman_id]);
    if (empty($pinjaman)) {
        throw new Exception('Data pinjaman tidak ditemukan.');
    }
    $pinjaman = $pinjaman[0];
    if (!empty(ambilJadwalPinjaman($pinjaman_id))) {
        throw new Exception('Jadwal angsuran untuk pinjaman ini sudah ada.');
    }

    $kontrak = validasiKontrakPinjaman([
        'jumlah_pokok' => $pinjaman['jumlah_pokok'],
        'tanggal_pinjaman' => $pinjaman['tanggal_pinjaman'],
        'bunga_persen_tahun' => $_POST['bunga_persen_tahun'] ?? 0,
        'jangka_waktu_bulan' => $_POST['jangka_waktu_bulan'] ?? 0,
        'metode_bunga' => $_POST['metode_bunga'] ?? 'flat',
        'grace_periode_bulan' => $_POST['grace_periode_bulan'] ?? 0,
        'biaya_admin' => $pinjaman['biaya_admin'] ?? 0,
    ]);
    $nomor_kontrak = trim((string)($_POST['nomor_kontrak'] ?? ''));

    eksekusi(
        "UPDATE pinjaman_diterima
            SET nomor_kontrak = ?, bunga_persen_tahun = ?, jangka_waktu_bulan = ?,
                metode_bunga = ?, grace_periode_bulan = ?
          WHERE id = ?",
        [
            $nomor_kontrak !== '' ? $nomor_kontrak : ($pinjaman['nomor_kontrak'] ?? null),
            $kontrak['bunga_persen_tahun'],
            $kontrak['jangka_waktu_bulan'],
            $kontrak['metode_bunga'],
            $kontrak['grace_periode_bulan'],
            $pinjaman_id,
        ]
    );
    buatJadwalPinjaman($pinjaman_id, $kontrak);

    db_commit($koneksi);
    catatLog('Kontrak Pinjaman', 'Melengkapi kontrak pinjaman ID ' . $pinjaman_id . ' dan menyusun jadwal angsuran.');
    header('Location: ' . $tujuan . '&status=kontrak_sukses');
} catch (Exception $e) {
    db_rollback($koneksi);
    header('Location: ' . $tujuan . '&status=kontrak_gagal&error=' . urlencode($e->getMessage()));
}
exit;
