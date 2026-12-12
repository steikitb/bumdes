#!/usr/bin/env bash
# Uji regresi T-01: parameter pajak bertanggal + kalkulator rezim PPh.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-pajak-XXXXXX)
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
export DATABASE_DIR="$TMP/database" APP_ENV=development
DB="$TMP/database/koperasi.sqlite"

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL bootstrap"; exit 1; }

php -l "$ROOT/sistem/fungsi/pajak_fungsi.php" >/dev/null || { echo "GAGAL sintaks pajak_fungsi.php"; exit 1; }

cat > "$TMP/uji.php" <<'PHP'
<?php
require $argv[1] . '/sistem/inti/inisialisasi.php';

$gagal = 0;
function cek($label, $dapat, $harap) {
    global $gagal;
    if ((string)$dapat !== (string)$harap) {
        fwrite(STDERR, "GAGAL $label: harap " . var_export($harap, true) . ", dapat " . var_export($dapat, true) . "\n");
        $gagal++;
    }
}
function rp($n) { return number_format((float)$n, 2, '.', ''); }

$jumlah = (int)query("SELECT COUNT(*) AS n FROM parameter_pajak")[0]['n'];
cek('jumlah parameter awal', $jumlah, 25);

cek('tarif sebelum 2020', rp(parameterPajakBerlaku('pph_badan_tarif', '2008-12-31')), '0.25');
cek('tarif 2019', rp(parameterPajakBerlaku('pph_badan_tarif', '2019-12-31')), '0.25');
cek('tarif 2021', rp(parameterPajakBerlaku('pph_badan_tarif', '2021-12-31')), '0.22');
cek('tarif 2022', rp(parameterPajakBerlaku('pph_badan_tarif', '2022-01-01')), '0.22');
cek('batas PKP', rp(parameterPajakBerlaku('ppn_batas_pkp', '2026-06-01')), '4800000000.00');

$semua = parameterPajakSemua('2026-06-01');
cek('jenis parameter terkumpul', count($semua), 23);
cek('parameter tanpa nilai null', count(array_filter($semua, function ($v) { return $v !== null; })), 23);

// Contoh A: omzet 3,6 M; PKP 500 jt.
$a = hitungPphBadan31e(3600000000, 500000000, '2026-06-01');
cek('A pkp fasilitas', rp($a['pkp_fasilitas']), '500000000.00');
cek('A pph umum', rp($a['pph']), '55000000.00');
cek('A dapat fasilitas', $a['memperoleh_fasilitas'] ? 'ya' : 'tidak', 'ya');

// Contoh B: omzet 5,2 M; PKP 800 jt.
$b = hitungPphBadan31e(5200000000, 800000000, '2026-06-01');
cek('B pkp fasilitas', rp($b['pkp_fasilitas']), '738461538.46');
cek('B pph umum', rp($b['pph']), '94769230.77');

// Contoh C: omzet 4 M; PKP 60 jt.
$c = hitungPphBadan31e(4000000000, 60000000, '2026-06-01');
cek('C pph umum', rp($c['pph']), '6600000.00');

// Contoh D: omzet 4,9 M; PKP 200 jt.
$d = hitungPphBadan31e(4900000000, 200000000, '2026-06-01');
cek('D pph umum', rp($d['pph']), '22448979.59');

// Batas 31E: tepat 50 M masih fasilitas, di atas 50 M tidak.
$tepat = hitungPphBadan31e(50000000000, 1000000000, '2026-06-01');
cek('31E tepat 50M', rp($tepat['pph']), '209440000.00');
$lewat = hitungPphBadan31e(50000000001, 1000000000, '2026-06-01');
cek('31E di atas 50M', rp($lewat['pph']), '220000000.00');
cek('31E di atas 50M tanpa fasilitas', $lewat['memperoleh_fasilitas'] ? 'ya' : 'tidak', 'tidak');

// Simulasi A: final 18 jt vs umum 55 jt -> final.
$profilA = [
    'bentuk_badan' => 'koperasi',
    'tahun_terdaftar' => 2026,
    'omzet_tahun_lalu' => 3600000000,
    'omzet_tahun_ini' => 3600000000,
    'pkp' => 500000000,
];
$sa = simulasiRezimPph($profilA, '2026-06-01');
cek('A status data', $sa['status_data'], 'lengkap');
cek('A final layak', $sa['final']['layak'] ? 'ya' : 'tidak', 'ya');
cek('A final sampai', $sa['final']['sampai_tahun'], 2029);
cek('A final pph', rp($sa['final']['pph']), '18000000.00');
cek('A rekomendasi', $sa['rekomendasi'], 'final');

// Simulasi C: final 20 jt vs umum 6,6 jt -> umum.
$profilC = [
    'bentuk_badan' => 'koperasi',
    'tahun_pajak' => 2026,
    'tahun_terdaftar' => 2026,
    'omzet_tahun_lalu' => 4000000000,
    'omzet_tahun_ini' => 4000000000,
    'pkp' => 60000000,
];
$sc = simulasiRezimPph($profilC, '2026-06-01');
cek('C final pph', rp($sc['final']['pph']), '20000000.00');
cek('C rekomendasi', $sc['rekomendasi'], 'umum');

// Contoh E: dasar kelayakan tahun sebelumnya; omzet berjalan 5,2 M tetap final.
$profilE = [
    'bentuk_badan' => 'koperasi',
    'tahun_terdaftar' => 2026,
    'omzet_tahun_lalu' => 4500000000,
    'omzet_tahun_ini' => 5200000000,
    'pkp' => 800000000,
];
$se = simulasiRezimPph($profilE, '2026-06-01');
cek('E final layak', $se['final']['layak'] ? 'ya' : 'tidak', 'ya');
cek('E final pph', rp($se['final']['pph']), '26000000.00');
cek('E peringatan ambang', count($se['peringatan']), 1);
cek('E rekomendasi', $se['rekomendasi'], 'final');

// Tahun berikutnya memakai omzet 2026 (5,2 M) -> tidak layak final.
$profilE2 = array_merge($profilE, ['tahun_pajak' => 2027, 'omzet_tahun_lalu' => 5200000000]);
$se2 = simulasiRezimPph($profilE2, '2027-06-01');
cek('E2 final tidak layak', $se2['final']['layak'] ? 'ya' : 'tidak', 'tidak');

// Contoh F: jendela 4 tahun + transisi koperasi lama.
$profilF = ['bentuk_badan' => 'koperasi', 'omzet_tahun_lalu' => 1000000000, 'omzet_tahun_ini' => 1000000000, 'pkp' => 100000000];
$f2026 = simulasiRezimPph($profilF + ['tahun_pajak' => 2026, 'tahun_terdaftar' => 2026], '2026-06-01');
cek('F daftar 2026 sampai', $f2026['final']['sampai_tahun'], 2029);
$f2030 = simulasiRezimPph($profilF + ['tahun_pajak' => 2030, 'tahun_terdaftar' => 2026], '2030-06-01');
cek('F daftar 2026 umum 2030', $f2030['final']['layak'] ? 'ya' : 'tidak', 'tidak');
$f2027 = simulasiRezimPph($profilF + ['tahun_pajak' => 2027, 'tahun_terdaftar' => 2027], '2027-06-01');
cek('F daftar 2027 sampai', $f2027['final']['sampai_tahun'], 2030);
$fLama = simulasiRezimPph($profilF + ['tahun_pajak' => 2026, 'tahun_terdaftar' => 2023], '2026-06-01');
cek('F transisi sampai', $fLama['final']['sampai_tahun'], 2029);

// Data kurang: jangan menyimpulkan.
$kurang = simulasiRezimPph(['bentuk_badan' => 'koperasi'], '2026-06-01');
cek('kurang status', $kurang['status_data'], 'kurang');
cek('kurang rekomendasi', $kurang['rekomendasi'], 'tidak_dapat_disimpulkan');
cek('kurang daftar', implode(',', $kurang['kekurangan']), 'omzet_tahun_lalu,omzet_tahun_ini,pkp,tahun_terdaftar');

// BUMDes bukan subjek baru final.
$bumdes = simulasiRezimPph(['bentuk_badan' => 'bumdes', 'tahun_terdaftar' => 2026, 'omzet_tahun_lalu' => 1000000000, 'omzet_tahun_ini' => 1000000000, 'pkp' => 100000000], '2026-06-01');
cek('BUMDes tidak final', $bumdes['final']['layak'] ? 'ya' : 'tidak', 'tidak');

// Validasi simpanParameterPajak.
function tolak($label, $fn) {
    global $gagal;
    try { $fn(); fwrite(STDERR, "GAGAL $label: tidak ditolak\n"); $gagal++; }
    catch (Exception $e) { /* diharapkan */ }
}
tolak('jenis asing', function () { simpanParameterPajak('tidak_ada', 1, 'persen', '2026-01-01', 'uji'); });
tolak('tanggal salah', function () { simpanParameterPajak('pph_badan_tarif', 0.2, 'persen', '2026-02-30', 'uji'); });
tolak('dasar hukum kosong', function () { simpanParameterPajak('pph_badan_tarif', 0.2, 'persen', '2026-01-01', ' '); });
tolak('persen di atas 1', function () { simpanParameterPajak('pph_badan_tarif', 22, 'persen', '2026-01-01', 'uji'); });
tolak('nilai negatif', function () { simpanParameterPajak('pph_badan_tarif', -0.1, 'persen', '2026-01-01', 'uji'); });
tolak('tahun pecahan', function () { simpanParameterPajak('pph_final_koperasi_jangka_tahun', 4.5, 'tahun', '2026-01-01', 'uji'); });

simpanParameterPajak('pph_badan_tarif', 0.2, 'persen', '2027-01-01', 'uji');
cek('simpan nilai baru', rp(parameterPajakBerlaku('pph_badan_tarif', '2027-01-01')), '0.20');
simpanParameterPajak('pph_badan_tarif', 0.21, 'persen', '2027-01-01', 'uji revisi');
cek('upsert tanggal sama', rp(parameterPajakBerlaku('pph_badan_tarif', '2027-01-01')), '0.21');
cek('riwayat tarif', count(riwayatParameterPajak('pph_badan_tarif')), 4);

exit($gagal === 0 ? 0 : 1);
PHP

if ! php "$TMP/uji.php" "$ROOT"; then gagal=$((gagal+1)); fi

if grep -qiE "fatal error|uncaught" "$TMP/database/php_error.log" 2>/dev/null; then
    echo "GAGAL: fatal error pada log"; gagal=$((gagal+1))
fi

if [ "$gagal" -eq 0 ]; then echo "LULUS: parameter pajak bertanggal + rezim PPh (T-01)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
