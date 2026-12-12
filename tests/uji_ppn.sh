#!/usr/bin/env bash
# Uji regresi T-03 fase A: mesin PPN + administrasi (keluaran, masukan, rekap).
# Tarif/DPP/ambang berasal dari parameter_pajak; kode faktur dari ppn.php.
# Tidak ada posting jurnal: PPN Masukan berstatus blocked sampai G-2.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-ppn-XXXXXX)
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
export DATABASE_DIR="$TMP/database" APP_ENV=development

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL bootstrap"; exit 1; }
php -l "$ROOT/sistem/fungsi/ppn_fungsi.php" >/dev/null || { echo "GAGAL sintaks ppn_fungsi.php"; exit 1; }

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

// Ambang PKP.
cek('batas PKP', rp(batasPkp('2026-06-01')), '4800000000.00');
cek('omzet 4,7 M', statusPkpDariOmzet(4700000000, '2026-06-01')['status'], 'belum_wajib');
cek('omzet 4,9 M', statusPkpDariOmzet(4900000000, '2026-06-01')['status'], 'wajib');

// Contoh B: PKP toko non-mewah 11 jt -> kode 04.
$b = hitungPpnKeluaran(11000000, '2026-06-01', 'terutang');
cek('B dpp', rp($b['dpp']), '10083333.33');
cek('B ppn', rp($b['ppn']), '1210000.00');
cek('B kode', $b['kode_faktur'], '04');

// Contoh C: mewah 500 jt -> 12% penuh, kode 01.
$c = hitungPpnKeluaran(500000000, '2026-06-01', 'mewah');
cek('C ppn', rp($c['ppn']), '60000000.00');
cek('C kode', $c['kode_faktur'], '01');

// Contoh D/E: bebas (sembako, jasa simpan pinjam) -> 0, kode 08.
$d = hitungPpnKeluaran(5000000, '2026-06-01', 'dibebaskan');
cek('D ppn', rp($d['ppn']), '0.00');
cek('D kode', $d['kode_faktur'], '08');
$e = hitungPpnKeluaran(2000000, '2026-06-01', 'dibebaskan');
cek('E ppn', rp($e['ppn']), '0.00');

// Non-PKP: tidak memungut.
$n = hitungPpnKeluaran(11000000, '2026-06-01', 'non_pkp');
cek('non-PKP status', $n['status'], 'tidak_memungut');
cek('non-PKP ppn', rp($n['ppn']), '0.00');

// Tarif bertanggal: sebelum baris pertama memakai baris paling awal (12%).
cek('tarif 2024', rp(tarifPpnFormal('2024-06-01')), '0.12');

// Contoh F/G: PM toko boleh dikreditkan, PM USP tidak; keduanya belum dijurnal.
$f = hitungPpnMasukan(5000000, '2026-06-01', 'toko');
cek('PM toko ppn', rp($f['ppn']), '550000.00');
cek('PM toko kredit', $f['dapat_dikreditkan'] ? 'ya' : 'tidak', 'ya');
cek('PM akun blocked', $f['status_akun'], 'blocked');
$g = hitungPpnMasukan(5000000, '2026-06-01', 'usp');
cek('PM usp kredit', $g['dapat_dikreditkan'] ? 'ya' : 'tidak', 'tidak');

// Validasi field.
$v1 = validasiFakturPajak(['jenis' => 'keluaran', 'nomor' => '010.000-26.00000001', 'masa_pajak' => '2026-06', 'lawan_nama' => 'Pembeli Umum', 'lawan_npwp' => '01.234.567.8-901.000', 'dpp' => 10083333.33, 'ppn' => 1210000, 'kode_faktur' => '04']);
cek('validasi lengkap', $v1['ok'] ? 'ya' : 'tidak', 'ya');
$v2 = validasiFakturPajak(['jenis' => 'keluaran', 'nomor' => '', 'masa_pajak' => '2026', 'lawan_nama' => '', 'dpp' => 1, 'ppn' => -1, 'kode_faktur' => '04']);
cek('validasi rusak', $v2['ok'] ? 'ya' : 'tidak', 'tidak');
cek('validasi galat', count($v2['galat']), 4);
$v3 = validasiFakturPajak(['jenis' => 'keluaran', 'nomor' => 'X', 'masa_pajak' => '2026-06', 'lawan_nama' => 'A', 'dpp' => 1, 'ppn' => 1, 'kode_faktur' => '99']);
cek('kode asing ditolak', $v3['ok'] ? 'ya' : 'tidak', 'tidak');
$v4 = validasiFakturPajak(['jenis' => 'keluaran', 'nomor' => '010.000-26.00000002', 'masa_pajak' => '2026-06', 'lawan_nama' => 'A', 'dpp' => 1000, 'ppn' => 120, 'kode_faktur' => '08']);
cek('kode 08 ppn>0 diperingatkan', count($v4['peringatan']) >= 1 ? 'ya' : 'tidak', 'ya');

// Simpan & daftar.
$id = simpanFakturPajak(['jenis' => 'keluaran', 'nomor' => '010.000-26.00000001', 'tanggal' => '2026-06-05', 'masa_pajak' => '2026-06', 'lawan_nama' => 'Pembeli Umum', 'lawan_npwp' => '01.234.567.8-901.000', 'dpp' => 10083333.33, 'tarif_persen' => 0.12, 'ppn' => 1210000, 'kode_faktur' => '04']);
cek('simpan faktur', $id > 0 ? 'ya' : 'tidak', 'ya');
cek('daftar faktur', count(daftarFakturPajak()), 1);
try { simpanFakturPajak(['jenis' => 'masukan', 'nomor' => '010.000-26.00000003', 'masa_pajak' => '2026-06', 'lawan_nama' => 'Pemasok', 'dpp' => 1000, 'ppn' => 110, 'kode_faktur' => '04']); cek('masukan ditolak di faktur_pajak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('masukan ditolak di faktur_pajak', 'ya', 'ya'); }

simpanPpnMasukan(['nomor' => '010.000-26.00000010', 'tanggal' => '2026-06-06', 'masa_pajak' => '2026-06', 'lawan_nama' => 'Pemasok Toko', 'lawan_npwp' => '01.111.222.3-401.000', 'dpp' => 6000000, 'tarif_persen' => 0.11, 'ppn' => 660000, 'dapat_dikreditkan' => 1, 'alokasi' => 'toko']);
simpanPpnMasukan(['nomor' => '010.000-26.00000011', 'tanggal' => '2026-06-07', 'masa_pajak' => '2026-06', 'lawan_nama' => 'Pemasok USP', 'lawan_npwp' => '01.222.333.4-501.000', 'dpp' => 5000000, 'tarif_persen' => 0.11, 'ppn' => 550000, 'dapat_dikreditkan' => 0, 'alokasi' => 'usp']);
cek('daftar PM', count(daftarPpnMasukan(['masa_pajak' => '2026-06'])), 2);

// Contoh I: rekap masa -> kurang bayar 550.000.
$rekap = hitungRekapPpn('2026-06');
cek('rekap keluaran', rp($rekap['ppn_keluaran']), '1210000.00');
cek('rekap masukan kredit', rp($rekap['ppn_masukan_kredit']), '660000.00');
cek('rekap kurang bayar', rp($rekap['kurang_lebih_bayar']), '550000.00');
cek('rekap status', $rekap['status'], 'kurang_bayar');
simpanRekapPpnMasa('2026-06', ['ntpn' => '1234567890123456', 'tanggal_setor' => '2026-07-15']);
$baris = query("SELECT * FROM rekap_ppn_masa WHERE masa_pajak = '2026-06'");
cek('rekap tersimpan', count($baris), 1);
cek('rekap ntpn', $baris[0]['ntpn'], '1234567890123456');

// Penolakan kategori asing.
try { hitungPpnKeluaran(1000, '2026-06-01', 'entah'); cek('kategori asing ditolak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('kategori asing ditolak', 'ya', 'ya'); }
try { hitungPpnMasukan(1000, '2026-06-01', 'entah'); cek('alokasi asing ditolak', 'tidak', 'ya'); }
catch (Exception $ex) { cek('alokasi asing ditolak', 'ya', 'ya'); }

if ($gagal === 0) { echo "LULUS: mesin PPN fase A.\n"; exit(0); }
fwrite(STDERR, "GAGAL total: $gagal pemeriksaan.\n");
exit(1);
PHP

php "$TMP/uji.php" "$ROOT"
