#!/usr/bin/env bash
# Uji regresi A-06: parameter bunga/imbalan bertanggal efektif.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-bunga-XXXXXX)
PORT=${PORT:-18204}
BASE="http://127.0.0.1:$PORT"
gagal=0

cleanup() { if [ -n "${SERVER_PID:-}" ]; then kill "$SERVER_PID" 2>/dev/null || true; wait "$SERVER_PID" 2>/dev/null || true; fi; rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
APP_ENV=development DATABASE_DIR="$TMP/database" php -S "127.0.0.1:$PORT" -t "$ROOT/publik" "$ROOT/publik/router.php" >"$TMP/server.log" 2>&1 &
SERVER_PID=$!
for _ in $(seq 1 50); do curl -s -o /dev/null "$BASE/index.php?halaman=login" && break; sleep 0.1; done

DB="$TMP/database/koperasi.sqlite"
sqlite3 "$DB" "INSERT INTO parameter_bunga (jenis,nilai_persen,tanggal_efektif,keterangan) VALUES ('bunga_pinjaman_anggota',20.0,'2026-01-01','uji'),('bunga_pinjaman_anggota',26.0,'2026-06-01','uji');"

cek() { local label=$1 dapat=$2 harap=$3; if [ "$dapat" != "$harap" ]; then echo "GAGAL $label: harap '$harap', dapat '$dapat'"; gagal=$((gagal+1)); fi; }

hasil=$(DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$u = [
 parameterBungaBerlaku("bunga_pinjaman_anggota", "2025-12-31"),
 parameterBungaBerlaku("bunga_pinjaman_anggota", "2026-03-15"),
 parameterBungaBerlaku("bunga_pinjaman_anggota", "2026-06-15"),
 parameterBungaBerlaku("imbalan_simpanan", "2026-03-15"),
];
echo implode(",", array_map(function ($v) { return rtrim(rtrim(number_format($v, 2, ".", ""), "0"), "."); }, $u));
' "$ROOT")
cek "tarif historis" "$hasil" "24,20,26,9"

php -r '
$db = new PDO("sqlite:" . $argv[1]);
$h = password_hash($argv[2], PASSWORD_DEFAULT);
$db->prepare("INSERT INTO pengguna (nama_pengguna,nama_lengkap,kata_sandi,role,wajib_ganti_sandi) VALUES (?,?,?,?,0)")->execute(["uji_admin","Uji",$h,"admin"]);
$db->prepare("INSERT INTO pengguna (nama_pengguna,nama_lengkap,kata_sandi,role,wajib_ganti_sandi) VALUES (?,?,?,?,0)")->execute(["uji_kasir","Uji",$h,"transaksi_penjualan"]);
' "$DB" 'Uji#2026'

masuk() {
    local user=$1 jar=$2 tok
    tok=$(curl -s -c "$jar" "$BASE/index.php?halaman=login" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
    curl -s -b "$jar" -c "$jar" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "nama_pengguna=$user" --data-urlencode "kata_sandi=Uji#2026" "$BASE/sistem/proses/proses_login.php"
}
JA="$TMP/a"; JK="$TMP/k"; masuk uji_admin "$JA"; masuk uji_kasir "$JK"

kode=$(curl -s -b "$JA" -o /dev/null -w '%{http_code}' "$BASE/index.php?halaman=pengaturan/parameter_bunga")
cek "admin membuka halaman" "$kode" "200"
kode=$(curl -s -b "$JK" -o /dev/null -w '%{http_code}' "$BASE/index.php?halaman=pengaturan/parameter_bunga")
cek "kasir ditolak" "$kode" "302"

tok=$(curl -s -b "$JA" "$BASE/index.php?halaman=pengaturan/parameter_bunga" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
tujuan=$(curl -s -b "$JA" -o /dev/null -w '%{redirect_url}' -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "jenis=bunga_pinjaman_anggota" --data-urlencode "nilai_persen=22" --data-urlencode "tanggal_efektif=2026-07-01" --data-urlencode "keterangan=uji simpan" "$BASE/sistem/proses/pengaturan/simpan_parameter_bunga.php")
cek "simpan parameter" "${tujuan##*status=}" "sukses"
cek "nilai tersimpan" "$(sqlite3 "$DB" "SELECT printf('%.2f', nilai_persen) FROM parameter_bunga WHERE jenis='bunga_pinjaman_anggota' AND tanggal_efektif='2026-07-01';")" "22.00"

if grep -qiE "fatal error|uncaught" "$TMP/server.log"; then echo "GAGAL: fatal error pada log"; gagal=$((gagal+1)); fi
if [ "$gagal" -eq 0 ]; then echo "LULUS: parameter bunga bertanggal efektif (A-06)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
