<?php
// [A-04 / R-11] Alat CLI migrasi foreign key SQLite.
//
// Pakai:
//   php sistem/alat/migrasi_fk_sqlite.php                  # laporan orphan saja (dry-run)
//   php sistem/alat/migrasi_fk_sqlite.php --terapkan       # bersihkan orphan + pasang FK
//   php sistem/alat/migrasi_fk_sqlite.php --terapkan --abaikan-tolak
//   php sistem/alat/migrasi_fk_sqlite.php --json
//
// Selalu jalankan pada SALINAN basis data lebih dulu. Alat ini tidak dipanggil
// aplikasi; keputusan memasang FK tetap milik pemilik (R-11 / T-10).

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Alat ini hanya untuk CLI.\n");
}

require_once dirname(__DIR__) . '/inti/inisialisasi.php';
require_once dirname(__DIR__) . '/fungsi/migrasi_fk_fungsi.php';

$opsi = [
    'terapkan' => in_array('--terapkan', $argv, true),
    'abaikan_tolak' => in_array('--abaikan-tolak', $argv, true),
];
$json = in_array('--json', $argv, true);

try {
    $laporan = fkMigrasi(getKoneksi(), $opsi);
} catch (Throwable $e) {
    fwrite(STDERR, "GAGAL: " . $e->getMessage() . "\n");
    exit(1);
}

if ($json) {
    echo json_encode($laporan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit($laporan['ok'] ? 0 : 1);
}

echo "== Migrasi FK SQLite (R-11) ==\n";
echo "Mode: " . ($opsi['terapkan'] ? 'TERAPKAN' : 'dry-run') . "\n\n";

echo "Orphan terukur (sebelum constraint):\n";
$totalOrphan = 0;
foreach ($laporan['orphan'] as $kode => $jumlah) {
    $totalOrphan += $jumlah;
    printf("  %-34s %d\n", $kode, $jumlah);
}
echo "  " . str_repeat('-', 40) . "\n";
printf("  %-34s %d\n\n", 'TOTAL', $totalOrphan);

if (!empty($laporan['dibersihkan'])) {
    echo "Pembersihan orphan:\n";
    foreach ($laporan['dibersihkan'] as $kode => $info) {
        printf("  %-34s %s %s\n", $kode, $info['strategi'], $info['terdampak'] ?? $info['jumlah']);
    }
    echo "\n";
}

if (!empty($laporan['dibangun'])) {
    echo "Tabel dibangun ulang (" . count($laporan['dibangun']) . "):\n  " . implode(', ', $laporan['dibangun']) . "\n\n";
}
if (!empty($laporan['dilewati'])) {
    echo "Tabel dilewati sudah sesuai (" . count($laporan['dilewati']) . "):\n  " . implode(', ', $laporan['dilewati']) . "\n\n";
}
if (!empty($laporan['pelanggaran'])) {
    echo "Pelanggaran foreign_key_check:\n";
    foreach ($laporan['pelanggaran'] as $p) {
        echo "  " . json_encode($p) . "\n";
    }
}

echo $laporan['ok'] ? "OK: foreign_key_check bersih.\n" : "GAGAL: migrasi tidak selesai.\n";
exit($laporan['ok'] ? 0 : 1);
