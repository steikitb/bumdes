#!/usr/bin/env bash
# Uji regresi T-02 fase A: mesin potongan PPh 21 TER / 23 / 26 / 4(2).
# Tabel TER dan lapisan Pasal 17 diisi sintetis di sini: yang diuji adalah
# mekanisme lookup, DPP, faktor tanpa NPWP, batas bunga simpanan, bukti potong,
# dan perilaku data_belum_lengkap — bukan angka resmi lampiran.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-potongan-XXXXXX)
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
export DATABASE_DIR="$TMP/database" APP_ENV=development

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL bootstrap"; exit 1; }
php -l "$ROOT/sistem/fungsi/potongan_fungsi.php" >/dev/null || { echo "GAGAL sintaks potongan_fungsi.php"; exit 1; }
php -l "$ROOT/sistem/konfigurasi/potongan_pph.php" >/dev/null || { echo "GAGAL sintaks potongan_pph.php"; exit 1; }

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

// Data tarif sintetis: kategori A 0-10jt 2,25% dan >=10jt 9%; Pasal 17 lapisan.
foreach ([
    ['A', 0, 10000000, 2.25, '2023-01-01'],
    ['A', 10000000, null, 9.0, '2023-01-01'],
] as $r) {
    eksekusi("INSERT INTO tarif_ter_pph21 (kategori,batas_bawah,batas_atas,tarif_persen,berlaku_sejak,dasar_hukum) VALUES (?,?,?,?,?,?)",
        [$r[0], $r[1], $r[2], $r[3], $r[4], 'PP 58/2023 (sintetis uji)']);
}
foreach ([
    [0, 60000000, 5.0],
    [60000000, 250000000, 15.0],
    [250000000, null, 25.0],
] as $r) {
    eksekusi("INSERT INTO tarif_pph21_pasal17 (batas_bawah,batas_atas,tarif_persen,berlaku_sejak,dasar_hukum) VALUES (?,?,?,?,?)",
        [$r[0], $r[1], $r[2], '2021-01-01', 'UU HPP Pasal 17 (sintetis uji)']);
}

// Parameter seed baru ikut terpasang.
cek('batas bunga simpanan', rp(parameterPajakBerlaku('pph4_2_bunga_simpanan_bebas_rupiah', '2026-06-01')), '240000.00');
cek('faktor tanpa NPWP', rp(parameterPajakBerlaku('pph23_tanpa_npwp_faktor', '2026-06-01')), '2.00');

// PPh 21 TER.
$a = hitungPph21Ter('A', 10000000, '2026-06-01');
cek('TER 10jt status', $a['status'], 'ok');
cek('TER 10jt nilai', rp($a['nilai']), '225000.00');
$b = hitungPph21Ter('A', 20080000, '2026-06-01');
cek('TER THR 20,08jt', rp($b['nilai']), '1807200.00');
$c = hitungPph21Ter('A', 5000000, '2022-12-31');
cek('TER sebelum tabel', $c['status'], 'data_belum_lengkap');
cek('TER sebelum tabel nilai', rp($c['nilai']), '0.00');
$d = hitungPph21Ter('C', 1000000, '2026-06-01');
cek('TER kategori kosong', $d['status'], 'data_belum_lengkap');

// PPh 21 bukan pegawai: DPP 50%, lapisan Pasal 17.
$e = hitungPotonganPembayaran(['jenis_pembayaran' => 'honor_nonpegawai', 'bruto' => 5000000], '2026-06-01');
cek('honor nonpegawai DPP', rp($e['dpp']), '2500000.00');
cek('honor nonpegawai nilai', rp($e['nilai']), '125000.00');

// PPh 23.
$f = hitungPph23(10000000, true, 'jasa', '2026-06-01');
cek('PPh23 jasa NPWP', rp($f['nilai']), '200000.00');
$g = hitungPph23(10000000, false, 'jasa', '2026-06-01');
cek('PPh23 jasa tanpa NPWP', rp($g['nilai']), '400000.00');
$h = hitungPph23(12000000, true, 'bunga_koperasi_lain', '2026-06-01');
cek('PPh23 bunga koperasi lain', rp($h['nilai']), '1800000.00');
$i = hitungPph23(12000000, true, 'bunga_bank', '2026-06-01');
cek('PPh23 bunga bank', $i['status'], 'tidak_dipotong');
cek('PPh23 bunga bank nilai', rp($i['nilai']), '0.00');

// PPh 4(2).
$j = hitungPph4setorDua('sewa_tanah_bangunan', 55000000, '2026-06-01');
cek('PPh4(2) sewa', rp($j['nilai']), '5500000.00');
$k = hitungPph4setorDua('bunga_simpanan', 240000, '2026-06-01');
cek('bunga pas batas', rp($k['nilai']), '0.00');
cek('bunga pas batas bukti', $k['bukti_diwajibkan'] ? 'ya' : 'tidak', 'ya');
$l = hitungPph4setorDua('bunga_simpanan', 245000, '2026-06-01');
cek('bunga di atas batas', rp($l['nilai']), '24500.00');

// PPh 26.
$m = hitungPph26(50000000, '2026-06-01');
cek('PPh26', rp($m['nilai']), '10000000.00');

// Dispatcher gaji memakai TER kategori A.
$n = hitungPotonganPembayaran(['jenis_pembayaran' => 'gaji', 'bruto' => 10000000, 'ter_kategori' => 'A'], '2026-06-01');
cek('dispatcher gaji', rp($n['nilai']), '225000.00');

// Validasi & penyimpanan bukti potong.
$v1 = validasiBuktiPotong(['jenis' => 'pph23', 'masa_pajak' => '2026-06', 'lawan_nama' => 'PT Uji', 'dpp' => 10000000, 'tarif_persen' => 2, 'nilai' => 200000]);
cek('validasi lengkap', $v1['ok'] ? 'ya' : 'tidak', 'ya');
$v2 = validasiBuktiPotong(['jenis' => 'pph23', 'masa_pajak' => '2026', 'lawan_nama' => '', 'dpp' => -1, 'tarif_persen' => 2, 'nilai' => 200000]);
cek('validasi salah', $v2['ok'] ? 'ya' : 'tidak', 'tidak');
cek('validasi galat jumlah', count($v2['galat']), 3);

$id = simpanBuktiPotong(['jenis' => 'pph23', 'masa_pajak' => '2026-06', 'tanggal' => '2026-06-10', 'lawan_nama' => 'PT Uji', 'lawan_npwp' => '01.234.567.8-901.000', 'dpp' => 10000000, 'tarif_persen' => 2, 'nilai' => 200000]);
cek('simpan bukti id', $id > 0 ? 'ya' : 'tidak', 'ya');
simpanBuktiPotong(['jenis' => 'pph4_2', 'masa_pajak' => '2026-06', 'tanggal' => '2026-06-11', 'lawan_nama' => 'Anggota A', 'dpp' => 240000, 'tarif_persen' => 0, 'nilai' => 0]);
cek('daftar bukti semua', count(daftarBuktiPotong()), 2);
cek('filter masa', count(daftarBuktiPotong(['masa_pajak' => '2026-06'])), 2);
cek('filter pph4', count(daftarBuktiPotong(['jenis' => 'pph4_2'])), 1);

// Penolakan jenis tak dikenal.
try { hitungPph21Ter('Z', 1000, '2026-06-01'); cek('kategori salah ditolak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('kategori salah ditolak', 'ya', 'ya'); }
try { hitungPotonganPembayaran(['jenis_pembayaran' => 'entah', 'bruto' => 1000], '2026-06-01'); cek('jenis salah ditolak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('jenis salah ditolak', 'ya', 'ya'); }

if ($gagal === 0) { echo "LULUS: potongan PPh fase A.\n"; exit(0); }
fwrite(STDERR, "GAGAL total: $gagal pemeriksaan.\n");
exit(1);
PHP

php "$TMP/uji.php" "$ROOT"
