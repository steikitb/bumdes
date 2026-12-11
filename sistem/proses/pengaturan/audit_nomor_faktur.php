<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('admin');

if (($_GET['export'] ?? '') !== 'csv') {
    header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/pemeliharaan');
    exit;
}

$ganda = query("
    SELECT nomor_faktur,
           COUNT(*) AS jumlah,
           MIN(tanggal_penjualan) AS tanggal_awal,
           MAX(tanggal_penjualan) AS tanggal_akhir,
           GROUP_CONCAT(id) AS id_transaksi,
           SUM(total - COALESCE(diskon, 0)) AS nilai_total
    FROM penjualan
    WHERE COALESCE(nomor_faktur, '') <> ''
    GROUP BY nomor_faktur
    HAVING COUNT(*) > 1
    ORDER BY jumlah DESC, nomor_faktur ASC
");

catatLog('Audit Nomor Faktur', 'Admin mengunduh daftar nomor faktur ganda (' . count($ganda) . ' kelompok).');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="audit_nomor_faktur_' . date('Ymd_His') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fputcsv($out, ['nomor_faktur', 'jumlah_transaksi', 'tanggal_awal', 'tanggal_akhir', 'id_transaksi', 'nilai_total']);
foreach ($ganda as $baris) {
    fputcsv($out, [
        $baris['nomor_faktur'],
        (int)$baris['jumlah'],
        $baris['tanggal_awal'],
        $baris['tanggal_akhir'],
        $baris['id_transaksi'],
        (float)$baris['nilai_total'],
    ]);
}
fclose($out);
exit;
