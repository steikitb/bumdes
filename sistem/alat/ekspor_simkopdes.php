<?php
// [A-13 / R-08] Ekspor CSV generik untuk SIMKOPDES/ODS.
//
// Pakai:
//   php sistem/alat/ekspor_simkopdes.php --tahun=2026 --periode=TW3
//   php sistem/alat/ekspor_simkopdes.php --tahun=2026 --periode=SEM1 --keluaran=/tmp/ekspor --json
//
// Format impor resmi SIMKOPDES belum dipublikasikan; berkas ini untuk lampiran
// sementara dan catatan pemetaan (docs/riset/R-08-simkopdes.md).

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Alat ini hanya untuk CLI.\n");
}

require_once dirname(__DIR__) . '/inti/inisialisasi.php';
require_once dirname(__DIR__) . '/fungsi/simkopdes_fungsi.php';

$opsi = [];
foreach ($argv as $arg) {
    if (preg_match('/^--([a-z]+)=(.*)$/', $arg, $m)) {
        $opsi[$m[1]] = $m[2];
    }
}
$tahun = (int)($opsi['tahun'] ?? date('Y'));
$periode = strtoupper($opsi['periode'] ?? 'TAHUN');
$keluaran = $opsi['keluaran'] ?? (dirname(__DIR__, 2) . '/database/ekspor');

try {
    $hasil = tulisEksporSimkopdes($keluaran, $tahun, $periode);
} catch (Throwable $e) {
    fwrite(STDERR, "GAGAL: " . $e->getMessage() . "\n");
    exit(1);
}

if (in_array('--json', $argv, true)) {
    echo json_encode($hasil, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit(0);
}

echo "== Ekspor SIMKOPDES (R-08) ==\n";
echo "Periode : " . $hasil['periode']['label'] . " (" . $hasil['periode']['mulai'] . " s.d. " . $hasil['periode']['selesai'] . ")\n";
echo "Profil  : " . $hasil['profil'] . "\n";
echo "Keragaan: " . $hasil['keragaan'] . "\n";
echo "Catatan : format resmi belum publik; verifikasi ke Dinas sebelum dipakai.\n";
