#!/usr/bin/env bash
# Uji regresi A-04: deteksi baris yatim (relasi logis) pada basis data sementara.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-integritas-XXXXXX)
PORT=${PORT:-18202}
BASE="http://127.0.0.1:$PORT"
gagal=0

cleanup() { if [ -n "${SERVER_PID:-}" ]; then kill "$SERVER_PID" 2>/dev/null || true; wait "$SERVER_PID" 2>/dev/null || true; fi; rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"

APP_ENV=development DATABASE_DIR="$TMP/database" php -S "127.0.0.1:$PORT" -t "$ROOT/publik" "$ROOT/publik/router.php" >"$TMP/server.log" 2>&1 &
SERVER_PID=$!
for _ in $(seq 1 50); do curl -s -o /dev/null "$BASE/index.php?halaman=login" && break; sleep 0.1; done
kill "$SERVER_PID" 2>/dev/null; wait "$SERVER_PID" 2>/dev/null || true; unset SERVER_PID

DB="$TMP/database/koperasi.sqlite"
sqlite3 "$DB" "INSERT INTO detail_penjualan (penjualan_id, produk_id, kuantitas, harga_saat_transaksi, subtotal) VALUES (999, 999, 1, 1000, 1000);"

periksa() {
    DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
require $argv[1] . "/sistem/fungsi/integritas_fungsi.php";
$harap = (int)$argv[2];
$h = jalankanPemeriksaanIntegritas();
$total = 0;
foreach ($h as $r) { $total += $r["jumlah"]; }
if ($total !== $harap) { fwrite(STDERR, "total yatim $total, harap $harap\n"); exit(1); }
' "$ROOT" "$1"
}

periksa 2 || { echo "GAGAL mendeteksi baris yatim"; gagal=$((gagal+1)); }
sqlite3 "$DB" "DELETE FROM detail_penjualan WHERE penjualan_id = 999;"
periksa 0 || { echo "GAGAL setelah pembersihan"; gagal=$((gagal+1)); }

if [ "$gagal" -eq 0 ]; then echo "LULUS: pemeriksaan integritas relasi (A-04)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
