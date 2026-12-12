#!/usr/bin/env bash
# Uji regresi T-05: bucket penyisihan piutang terkonfigurasi.
# Bucket/tarif diisi sebagai data (kebijakan), bukan literal di logika.
# Tabel kosong harus menolak menghitung; konfigurasi celah harus ditolak.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-penyisihan-XXXXXX)
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
export DATABASE_DIR="$TMP/database" APP_ENV=development

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL bootstrap"; exit 1; }
php -l "$ROOT/sistem/fungsi/penyisihan_fungsi.php" >/dev/null || { echo "GAGAL sintaks penyisihan_fungsi.php"; exit 1; }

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

$koperasi = [
    ['label' => 'Lancar', 'batas_bawah_hari' => 0, 'batas_atas_hari' => 30, 'tarif_persen' => 0],
    ['label' => 'Kurang lancar', 'batas_bawah_hari' => 31, 'batas_atas_hari' => 90, 'tarif_persen' => 5],
    ['label' => 'Diragukan', 'batas_bawah_hari' => 91, 'batas_atas_hari' => 180, 'tarif_persen' => 25],
    ['label' => 'Macet', 'batas_bawah_hari' => 181, 'batas_atas_hari' => null, 'tarif_persen' => 50],
];

// Tabel kosong: menolak menghitung.
$kosong = hitungPenyisihanDariUmur([['saldo' => 1000000, 'hari_tunggak' => 10]], 'BUMDes', '2026-06-30');
cek('kosong status', $kosong['status'], 'kebijakan_belum_ada');
cek('kosong total', rp($kosong['total_penyisihan']), '0.00');
cek('bucket kosong', bucketPenyisihanHari(10, 'BUMDes', '2026-06-30')['status'], 'kebijakan_belum_ada');

// Simpan kebijakan koperasi.
$n = simpanParameterPenyisihan('Koperasi', '2026-01-01', $koperasi, 'kebijakan', 'keputusan pengurus');
cek('jumlah bucket', $n, 4);
cek('parameter berlaku', count(parameterPenyisihanBerlaku('Koperasi', '2026-06-30')), 4);

// Batas bucket inklusif.
cek('hari 0', bucketPenyisihanHari(0, 'Koperasi', '2026-06-30')['bucket']['label'], 'Lancar');
cek('hari 30', bucketPenyisihanHari(30, 'Koperasi', '2026-06-30')['bucket']['label'], 'Lancar');
cek('hari 31', bucketPenyisihanHari(31, 'Koperasi', '2026-06-30')['bucket']['label'], 'Kurang lancar');
cek('hari 180', bucketPenyisihanHari(180, 'Koperasi', '2026-06-30')['bucket']['label'], 'Diragukan');
cek('hari 181', bucketPenyisihanHari(181, 'Koperasi', '2026-06-30')['bucket']['label'], 'Macet');

// Contoh R-05: 100jt lancar, 20jt kurang, 10jt diragukan, 5jt macet.
$h = hitungPenyisihanDariUmur([
    ['saldo' => 100000000, 'hari_tunggak' => 0],
    ['saldo' => 20000000, 'hari_tunggak' => 45],
    ['saldo' => 10000000, 'hari_tunggak' => 100],
    ['saldo' => 5000000, 'hari_tunggak' => 300],
], 'Koperasi', '2026-12-31');
cek('status', $h['status'], 'ok');
cek('total saldo', rp($h['total_saldo']), '135000000.00');
cek('total penyisihan', rp($h['total_penyisihan']), '6000000.00');
foreach ($h['kelompok'] as $grup) {
    if ($grup['label'] === 'Kurang lancar') { cek('penyisihan kurang', rp($grup['penyisihan']), '1000000.00'); }
    if ($grup['label'] === 'Diragukan') { cek('penyisihan diragukan', rp($grup['penyisihan']), '2500000.00'); }
    if ($grup['label'] === 'Macet') { cek('penyisihan macet', rp($grup['penyisihan']), '2500000.00'); }
}

// Pembulatan per kelompok.
$r = hitungPenyisihanDariUmur([['saldo' => 3333, 'hari_tunggak' => 45]], 'Koperasi', '2026-06-30');
cek('pembulatan', rp($r['total_penyisihan']), '166.65');

// Tanggal efektif: tarif macet naik 100% mulai 2026-07-01.
$revisi = $koperasi;
foreach ($revisi as $i => $row) {
    if ($row['label'] === 'Macet') { $revisi[$i]['tarif_persen'] = 100; }
}
simpanParameterPenyisihan('Koperasi', '2026-07-01', $revisi, 'kebijakan', 'keputusan pengurus 2026-06');
$lama = hitungPenyisihanDariUmur([['saldo' => 5000000, 'hari_tunggak' => 300]], 'Koperasi', '2026-06-30');
$baru = hitungPenyisihanDariUmur([['saldo' => 5000000, 'hari_tunggak' => 300]], 'Koperasi', '2026-07-01');
cek('tarif lama', rp($lama['total_penyisihan']), '2500000.00');
cek('tarif baru', rp($baru['total_penyisihan']), '5000000.00');

// BUMDes punya kebijakan sendiri.
$bumdes = [
    ['label' => 'Lancar', 'batas_bawah_hari' => 0, 'batas_atas_hari' => 30, 'tarif_persen' => 0.5],
    ['label' => 'Kurang lancar', 'batas_bawah_hari' => 31, 'batas_atas_hari' => 90, 'tarif_persen' => 10],
    ['label' => 'Diragukan', 'batas_bawah_hari' => 91, 'batas_atas_hari' => 180, 'tarif_persen' => 50],
    ['label' => 'Macet', 'batas_bawah_hari' => 181, 'batas_atas_hari' => null, 'tarif_persen' => 100],
];
simpanParameterPenyisihan('BUMDes', '2026-01-01', $bumdes, 'diatur', 'Kepmendesa 136/2022');
$b = hitungPenyisihanDariUmur([['saldo' => 1000000, 'hari_tunggak' => 45]], 'BUMDes', '2026-06-30');
cek('BUMDes kurang 10%', rp($b['total_penyisihan']), '100000.00');

// Konfigurasi tidak valid ditolak saat simpan.
$celah = [
    ['label' => 'A', 'batas_bawah_hari' => 0, 'batas_atas_hari' => 30, 'tarif_persen' => 0],
    ['label' => 'B', 'batas_bawah_hari' => 32, 'batas_atas_hari' => null, 'tarif_persen' => 5],
];
try { simpanParameterPenyisihan('Koperasi', '2025-01-01', $celah); cek('celah ditolak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('celah ditolak', 'ya', 'ya'); }

$tanpaUjung = [
    ['label' => 'A', 'batas_bawah_hari' => 0, 'batas_atas_hari' => null, 'tarif_persen' => 0],
    ['label' => 'B', 'batas_bawah_hari' => 31, 'batas_atas_hari' => null, 'tarif_persen' => 5],
];
try { simpanParameterPenyisihan('Koperasi', '2025-01-01', $tanpaUjung); cek('dua ujung terbuka ditolak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('dua ujung terbuka ditolak', 'ya', 'ya'); }

$tarifSalah = [
    ['label' => 'A', 'batas_bawah_hari' => 0, 'batas_atas_hari' => 30, 'tarif_persen' => 120],
    ['label' => 'B', 'batas_bawah_hari' => 31, 'batas_atas_hari' => null, 'tarif_persen' => 5],
];
try { simpanParameterPenyisihan('Koperasi', '2025-01-01', $tarifSalah); cek('tarif >100 ditolak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('tarif >100 ditolak', 'ya', 'ya'); }

// Baris tidak valid yang lolos langsung ke tabel harus terdeteksi saat hitung.
eksekusi("INSERT INTO parameter_penyisihan (entitas,label,batas_bawah_hari,batas_atas_hari,tarif_persen,tanggal_efektif,dasar) VALUES ('Koperasi','X',0,30,0,'2024-01-01','kebijakan')");
eksekusi("INSERT INTO parameter_penyisihan (entitas,label,batas_bawah_hari,batas_atas_hari,tarif_persen,tanggal_efektif,dasar) VALUES ('Koperasi','Y',32,NULL,5,'2024-01-01','kebijakan')");
$rusak = hitungPenyisihanDariUmur([['saldo' => 1000, 'hari_tunggak' => 10]], 'Koperasi', '2024-06-01');
cek('konfigurasi rusak terdeteksi', $rusak['status'], 'konfigurasi_tidak_valid');
cek('galat konfigurasi', count($rusak['galat']) >= 1 ? 'ya' : 'tidak', 'ya');

if ($gagal === 0) { echo "LULUS: bucket penyisihan terkonfigurasi.\n"; exit(0); }
fwrite(STDERR, "GAGAL total: $gagal pemeriksaan.\n");
exit(1);
PHP

php "$TMP/uji.php" "$ROOT"
