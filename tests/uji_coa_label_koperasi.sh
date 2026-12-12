#!/usr/bin/env bash
# Uji regresi R-04: label akun mode Koperasi, termasuk 19 akun lama (D-27).
# Memastikan (1) seed 64 akun bebas istilah BUMDes, (2) akun lama di-rename
# persis seperti lampiran/migrasi-akun-lama.csv, (3) artefak dan kode tidak drift.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-coa-label-XXXXXX)
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
export DATABASE_DIR="$TMP/database" APP_ENV=development
DB="$TMP/database/koperasi.sqlite"

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL bootstrap"; exit 1; }

# 1. Basis data baru: 64 akun, tanpa istilah BUMDes.
JUMLAH=$(sqlite3 "$DB" "SELECT COUNT(*) FROM daftar_akun;")
[ "$JUMLAH" = "64" ] || { echo "GAGAL akun seed: $JUMLAH, harap 64"; gagal=$((gagal+1)); }
SISA=$(sqlite3 "$DB" "SELECT COUNT(*) FROM daftar_akun WHERE nama_akun GLOB '*Desa*' OR nama_akun GLOB '*SPP*' OR nama_akun GLOB '*UEP*' OR nama_akun GLOB '*Masyarakat*' OR nama_akun GLOB '*Pendiri*' OR nama_akun GLOB '*Bagi Hasil*';")
[ "$SISA" = "0" ] || { echo "GAGAL seed koperasi masih memuat $SISA nama beristilah BUMDes"; gagal=$((gagal+1)); }

# 2. Sisipkan 19 akun lama dengan nama BUMDes, jalankan migrasi, bandingkan dengan artefak.
php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$berkas = $argv[1] . "/docs/riset/lampiran/migrasi-akun-lama.csv";
$fh = fopen($berkas, "r");
$kepala = fgetcsv($fh, null, ",", "\"", "");
while (($r = fgetcsv($fh, null, ",", "\"", "")) !== false) {
    eksekusi(
        "INSERT OR IGNORE INTO daftar_akun (kode_akun, nama_akun, kelompok_akun, unit_usaha, saldo_normal) VALUES (?, ?, ?, ?, ?)",
        [$r[0], "Penyertaan Modal Desa " . $r[0], "Ekuitas", "Konsolidasi", "Kredit"]
    );
}
fclose($fh);
' "$ROOT" || { echo "GAGAL menyisipkan akun lama"; exit 1; }

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL migrasi"; exit 1; }

php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$berkas = $argv[1] . "/docs/riset/lampiran/migrasi-akun-lama.csv";
$fh = fopen($berkas, "r");
fgetcsv($fh, null, ",", "\"", "");
$gagal = 0; $jumlah = 0;
while (($r = fgetcsv($fh, null, ",", "\"", "")) !== false) {
    $jumlah++;
    $baris = query("SELECT nama_akun FROM daftar_akun WHERE kode_akun = ?", [$r[0]]);
    $nama = $baris[0]["nama_akun"] ?? "(tidak ada)";
    if ($nama !== $r[1]) {
        fwrite(STDERR, "GAGAL {$r[0]}: harap \"{$r[1]}\", dapat \"$nama\"\n");
        $gagal++;
    }
}
fclose($fh);
if ($jumlah !== 19) {
    fwrite(STDERR, "GAGAL jumlah baris artefak: $jumlah, harap 19\n");
    $gagal++;
}
if ($gagal === 0) {
    echo "OK 19 akun lama sesuai migrasi-akun-lama.csv\n";
    exit(0);
}
exit(1);
' "$ROOT" || gagal=$((gagal+1))

# 3. Istilah yang masih tersisa pada akun lama: dicatat, bukan kegagalan
#    (bila G2-11 disetujui dan nama diganti, angka ini turun tanpa memerahkan uji).
SISA_LAMA=$(sqlite3 "$DB" "SELECT COUNT(*) FROM daftar_akun WHERE nama_akun GLOB '*Pendiri*' OR nama_akun GLOB '*Masyarakat*' OR nama_akun GLOB '*Bagi Hasil*';")
echo "CATATAN: $SISA_LAMA dari 19 akun lama masih memakai istilah Pendiri/Masyarakat/Bagi Hasil (lihat R-04 §2 dan G2-11)."

if [ "$gagal" -eq 0 ]; then
    echo "LULUS: label akun mode Koperasi (R-04) — seed bersih, 19 akun lama sesuai artefak, sisa $SISA_LAMA nama beristilah lama dicatat."
    exit 0
fi
echo "GAGAL: $gagal pemeriksaan."
exit 1
