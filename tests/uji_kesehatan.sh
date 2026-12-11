#!/usr/bin/env bash
# Uji regresi A-14: fungsi skor kesehatan koperasi vs contoh manual.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
export ROOT

php <<'PHP'
<?php
require getenv('ROOT') . '/sistem/fungsi/kesehatan_fungsi.php';

$gagal = 0;
function cek($label, $dapat, $harap) {
    global $gagal;
    if ($dapat !== $harap) {
        fwrite(STDERR, "GAGAL $label: harap " . var_export($harap, true) . ", dapat " . var_export($dapat, true) . "\n");
        $gagal++;
    }
}
function cekAngka($label, $dapat, $harap, $toleransi = 0.01) {
    global $gagal;
    if (abs((float)$dapat - (float)$harap) > $toleransi) {
        fwrite(STDERR, "GAGAL $label: harap $harap, dapat $dapat\n");
        $gagal++;
    }
}

// 1. Perdep 06/2016: contoh manual dari neraca dan kuesioner terpilih.
$input = [
    'modal_sendiri' => 300000000,
    'total_aset' => 1000000000,
    'pinjaman_berisiko' => 300000000,
    'modal_tertimbang' => 90000000,
    'atmr' => 900000000,
    'pinjaman_anggota' => 700000000,
    'volume_pinjaman' => 800000000,
    'pinjaman_kurang_lancar' => 40000000,
    'pinjaman_diragukan' => 30000000,
    'pinjaman_macet' => 20000000,
    'pinjaman_bermasalah' => 90000000,
    'pinjaman_diberikan' => 800000000,
    'cadangan_risiko' => 50000000,
    'pinjaman_berisiko_total' => 90000000,
    'beban_operasi_anggota' => 45000000,
    'partisipasi_bruto' => 60000000,
    'beban_usaha' => 18000000,
    'beban_perkoperasian' => 2000000,
    'shu_kotor' => 40000000,
    'biaya_karyawan' => 8000000,
    'kas' => 25000000,
    'bank' => 15000000,
    'kewajiban_lancar' => 300000000,
    'dana_diterima' => 900000000,
    'shu_sebelum_pajak' => 60000000,
    'shu_bagian_anggota' => 25000000,
    'total_modal_sendiri' => 300000000,
    'partisipasi_neto' => 15000000,
    'pendapatan' => 40000000,
    'meppp' => 10000000,
    'simpanan_pokok' => 50000000,
    'simpanan_wajib' => 150000000,
];
$jawaban = ['umum' => 9, 'kelembagaan' => 5, 'permodalan' => 3, 'aktiva' => 8, 'likuiditas' => 4];
$perdep = skorKesehatanPerdep2016($input, $jawaban);

cekAngka('perdep: rasio modal/total aset', $perdep['komponen']['1.1']['rasio'], 30);
cek('perdep: nilai modal/total aset', $perdep['komponen']['1.1']['nilai'], 50);
cekAngka('perdep: skor modal/total aset', $perdep['komponen']['1.1']['skor'], 3.00);
cekAngka('perdep: rasio RPM', $perdep['komponen']['2.2']['rasio'], 7.81);
cek('perdep: nilai RPM', $perdep['komponen']['2.2']['nilai'], 80);
cekAngka('perdep: skor manajemen', $perdep['aspek']['manajemen']['skor'], 11.35);
cekAngka('perdep: skor permodalan', $perdep['aspek']['permodalan']['skor'], 12.00);
cekAngka('perdep: skor kualitas aktiva produktif', $perdep['aspek']['kualitas_aktiva_produktif']['skor'], 22.00);
cekAngka('perdep: skor total', $perdep['skor'], 82.10);
cek('perdep: predikat', $perdep['predikat'], 'Sehat');

// 2. Juknis 15/2021: reproduksi kasus publik KSP Dharma Sari Bumi 2022 (77,61).
$nilaiJuknis = [
    'tata_kelola' => [4,4,3,1,3,4,3, 4,4,4,4,4, 4,4,4,4,2],
    'profil_risiko' => [2,4,4,4,4,4,4,4,4, 4,4,3, 4,4,3, 4,4,2, 4,4,2],
    'kinerja_keuangan' => [1,4,4,3,2, 4,1,1,4,1,3, 1,1,1,1,4,4,4],
    'permodalan' => [2,4,4,4],
];
$juknis = skorKesehatanJuknis2021($nilaiJuknis);
cekAngka('juknis: tata kelola', $juknis['aspek']['tata_kelola']['skor'], 88.24);
cekAngka('juknis: profil risiko', $juknis['aspek']['profil_risiko']['skor'], 90.48);
cekAngka('juknis: kinerja keuangan', $juknis['aspek']['kinerja_keuangan']['skor'], 61.11);
cekAngka('juknis: permodalan', $juknis['aspek']['permodalan']['skor'], 87.50);
cekAngka('juknis: skor total', $juknis['skor'], 77.61);
cek('juknis: predikat', $juknis['predikat'], 'Cukup Sehat');

$semuaEmpat = [];
foreach (konfigurasiKesehatan()['juknis_2021']['aspek'] as $kode => $aspek) {
    $jumlah = 0;
    foreach (konfigurasiKesehatan()['juknis_2021']['indikator'][$kode] as $daftar) {
        $jumlah += count($daftar);
    }
    $semuaEmpat[$kode] = array_fill(0, $jumlah, 4);
}
$maksimal = skorKesehatanJuknis2021($semuaEmpat);
cekAngka('juknis: skor maksimum', $maksimal['skor'], 100.00);
cek('juknis: predikat maksimum', $maksimal['predikat'], 'Sehat');

$semuaSatu = [];
foreach ($semuaEmpat as $kode => $daftar) {
    $semuaSatu[$kode] = array_fill(0, count($daftar), 1);
}
$minimum = skorKesehatanJuknis2021($semuaSatu);
cekAngka('juknis: skor minimum', $minimum['skor'], 25.00);
cek('juknis: predikat minimum', $minimum['predikat'], 'Dalam Pengawasan Khusus');

// 3. Batas predikat.
cek('predikat 80', predikatKesehatan(80), 'Sehat');
cek('predikat 79,99', predikatKesehatan(79.99), 'Cukup Sehat');
cek('predikat 66', predikatKesehatan(66), 'Cukup Sehat');
cek('predikat 65,99', predikatKesehatan(65.99), 'Dalam Pengawasan');
cek('predikat 51', predikatKesehatan(51), 'Dalam Pengawasan');
cek('predikat 50,99', predikatKesehatan(50.99), 'Dalam Pengawasan Khusus');

// 4. Kuesioner persen -> nilai 1-4.
cek('kepatuhan 100', nilaiKepatuhanKeSkala4(100), 4);
cek('kepatuhan 80', nilaiKepatuhanKeSkala4(80), 4);
cek('kepatuhan 79,9', nilaiKepatuhanKeSkala4(79.9), 3);
cek('kepatuhan 60', nilaiKepatuhanKeSkala4(60), 3);
cek('kepatuhan 59,9', nilaiKepatuhanKeSkala4(59.9), 2);
cek('kepatuhan 40', nilaiKepatuhanKeSkala4(40), 2);
cek('kepatuhan 39,9', nilaiKepatuhanKeSkala4(39.9), 1);

// 5. Masukan tidak sah harus ditolak.
try {
    $rusak = $nilaiJuknis;
    $rusak['permodalan'] = [4,4,4];
    skorKesehatanJuknis2021($rusak);
    cek('juknis: jumlah indikator kurang ditolak', false, true);
} catch (InvalidArgumentException $e) {
    cek('juknis: jumlah indikator kurang ditolak', true, true);
}
try {
    skorKesehatanPerdep2016($input, ['umum' => 13] + $jawaban);
    cek('perdep: jawaban manajemen berlebih ditolak', false, true);
} catch (InvalidArgumentException $e) {
    cek('perdep: jawaban manajemen berlebih ditolak', true, true);
}

if ($gagal === 0) {
    echo "LULUS: skor kesehatan Perdep 2016 dan Juknis 15/2021 (A-14).\n";
    exit(0);
}
fwrite(STDERR, "GAGAL: $gagal pemeriksaan.\n");
exit(1);
PHP
