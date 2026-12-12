#!/usr/bin/env bash
# Uji T-06/B-4: pos & porsi SHU terkonfigurasi + validasi 100% + alokasi.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-shu-XXXXXX)
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
export DATABASE_DIR="$TMP/database" APP_ENV=development

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" >/dev/null 2>"$TMP/boot.err" || { echo "GAGAL bootstrap"; cat "$TMP/boot.err"; exit 1; }

php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$gagal = 0;
function cek($label, $dapat, $harap) {
    global $gagal;
    if ($dapat !== $harap) { fwrite(STDERR, "GAGAL $label: harap " . var_export($harap, true) . ", dapat " . var_export($dapat, true) . "\n"); $gagal++; }
}
function cekAngka($label, $dapat, $harap, $toleransi = 0.005) {
    global $gagal;
    if (abs((float)$dapat - (float)$harap) > $toleransi) { fwrite(STDERR, "GAGAL $label: harap $harap, dapat $dapat\n"); $gagal++; }
}
function tolak($label, callable $fn) {
    global $gagal;
    try { $fn(); fwrite(STDERR, "GAGAL $label: seharusnya ditolak\n"); $gagal++; }
    catch (InvalidArgumentException $e) { }
}

// 1. Seed default: 4 pos, total 100, belum final.
$pos = daftarPosShu();
cek("jumlah pos seed", count($pos), 4);
cekAngka("total porsi seed", totalPersenPosShu($pos), 100);
cek("seed belum final", posShuFinal(), false);
cek("urutan pertama", $pos[0]["nama"], "Cadangan");

// 2. Alokasi: jumlah tepat sama (sisa pembulatan ke pos terakhir).
$alokasi = alokasiShu(10000000);
cekAngka("alokasi 10jt cadangan", $alokasi[0]["jumlah"], 2500000);
cekAngka("alokasi 10jt pengurus", $alokasi[1]["jumlah"], 1000000);
cekAngka("alokasi 10jt sosial", $alokasi[2]["jumlah"], 2500000);
cekAngka("alokasi 10jt jasa anggota", $alokasi[3]["jumlah"], 4000000);
cekAngka("alokasi 10jt total", array_sum(array_column($alokasi, "jumlah")), 10000000);

$ganjil = alokasiShu(10000001);
cekAngka("alokasi ganjil total", array_sum(array_column($ganjil, "jumlah")), 10000001);
cekAngka("alokasi ganjil pos terakhir", $ganjil[3]["jumlah"], 4000000.40);

// 3. Validasi total.
tolak("total 99,99 ditolak", function () { validasiPosShu([
    ["nama" => "A", "persen" => 25], ["nama" => "B", "persen" => 25],
    ["nama" => "C", "persen" => 25], ["nama" => "D", "persen" => 24.99],
]); });
tolak("total 100,01 ditolak", function () { validasiPosShu([
    ["nama" => "A", "persen" => 25], ["nama" => "B", "persen" => 25],
    ["nama" => "C", "persen" => 25], ["nama" => "D", "persen" => 25.01],
]); });
cek("total 100 diterima", count(validasiPosShu([
    ["nama" => "A", "persen" => 25], ["nama" => "B", "persen" => 25],
    ["nama" => "C", "persen" => 25], ["nama" => "D", "persen" => 25],
])), 4);
tolak("nama ganda ditolak", function () { validasiPosShu([
    ["nama" => "A", "persen" => 50], ["nama" => "a", "persen" => 50],
]); });
tolak("persen negatif ditolak", function () { validasiPosShu([
    ["nama" => "A", "persen" => -10], ["nama" => "B", "persen" => 110],
]); });

// 4. Simpan tidak sah tidak mengubah data lama.
try { simpanPosShu([["nama" => "X", "persen" => 90]]); } catch (InvalidArgumentException $e) { }
cek("simpan gagal tidak mengubah seed", count(daftarPosShu()), 4);

// 5. Simpan keputusan RAT (final) dan alokasi memakai pos baru.
$baru = simpanPosShu([
    ["nama" => "Cadangan", "persen" => 50, "urutan" => 1],
    ["nama" => "Dana Sosial", "persen" => 30, "urutan" => 2],
    ["nama" => "Jasa Anggota", "persen" => 20, "urutan" => 3],
], 1, "RAT 2026-03-01", "2026-03-01");
cek("jumlah pos baru", count($baru), 3);
cek("final tersimpan", posShuFinal(), true);
cek("dasar tersimpan", $baru[0]["dasar"], "RAT 2026-03-01");
cekAngka("total pos baru", totalPersenPosShu($baru), 100);
$alokasiBaru = alokasiShu(1000.01, $baru);
cekAngka("alokasi pos baru total", array_sum(array_column($alokasiBaru, "jumlah")), 1000.01);
cekAngka("alokasi pos baru terakhir", $alokasiBaru[2]["jumlah"], 200.00);

// 6. Angka porsi tidak hidup di logika fungsi.
$sumber = file_get_contents($argv[1] . "/sistem/fungsi/shu_fungsi.php");
cek("angka default tidak di fungsi", strpos($sumber, "=> 25.0") === false, true);
cek("nama pos default tidak di fungsi", strpos($sumber, "Dana Pengurus") === false, true);

if ($gagal === 0) { echo "OK semua pemeriksaan uji_shu\n"; exit(0); }
fwrite(STDERR, "GAGAL: $gagal pemeriksaan.\n");
exit(1);
' "$ROOT" || gagal=$((gagal+1))

if [ "$gagal" -eq 0 ]; then
    echo "LULUS: pos & porsi SHU terkonfigurasi (T-06/B-4) — validasi 100%, alokasi tetap utuh, default belum final."
    exit 0
fi
echo "GAGAL: $gagal pemeriksaan."
exit 1
