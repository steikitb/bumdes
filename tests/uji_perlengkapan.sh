#!/usr/bin/env bash
# Uji regresi RK-02: pemakaian perlengkapan per barang (D-22/A-10).
# Memastikan stok register berkurang, jurnal seimbang, dan selisih lebih ditolak.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-rk02-XXXXXX)
PORT=${PORT:-18200}
BASE="http://127.0.0.1:$PORT"
SANDI='Uji#2026'
gagal=0

cleanup() { kill "${SERVER_PID:-0}" 2>/dev/null || true; rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"

APP_ENV=development DATABASE_DIR="$TMP/database" php -S "127.0.0.1:$PORT" -t "$ROOT/publik" "$ROOT/publik/router.php" >"$TMP/server.log" 2>&1 &
SERVER_PID=$!
for _ in $(seq 1 50); do curl -s -o /dev/null "$BASE/index.php?halaman=login" && break; sleep 0.1; done

php -r '
$db = new PDO("sqlite:" . $argv[1]);
$db->exec("INSERT INTO pengguna (nama_pengguna, nama_lengkap, kata_sandi, role, wajib_ganti_sandi) VALUES (\"uji_adj\", \"Uji\", " . var_export(password_hash($argv[2], PASSWORD_DEFAULT), true) . ", \"proses_penyesuaian_jurnal\", 0)");
$db->exec("INSERT INTO produk (kode_produk, nama_produk, satuan, harga_beli, harga_rata_rata, harga_jual, stok, stok_minimum, jenis_barang, status_aktif) VALUES (\"PL-1\", \"Kertas A4\", \"rim\", 5000, 5000, 0, 10, 0, \"Perlengkapan\", 1)");
' "$TMP/database/koperasi.sqlite" "$SANDI"
PID_PRODUK=$(sqlite3 "$TMP/database/koperasi.sqlite" "SELECT id FROM produk LIMIT 1;")

JAR="$TMP/ck"; TOK=$(curl -s -c "$JAR" "$BASE/index.php?halaman=login" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
curl -s -b "$JAR" -c "$JAR" -o /dev/null -X POST --data-urlencode "csrf_token=$TOK" --data-urlencode "nama_pengguna=uji_adj" --data-urlencode "kata_sandi=$SANDI" "$BASE/sistem/proses/proses_login.php"

kirim() {
    TOK=$(curl -s -b "$JAR" "$BASE/index.php?halaman=jurnal/form_penyesuaian" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
    curl -s -b "$JAR" -o /dev/null -w '%{redirect_url}' -X POST \
        --data-urlencode "csrf_token=$TOK" --data-urlencode "tanggal_jurnal=2026-12-11" \
        --data-urlencode "item_id[]=$PID_PRODUK" --data-urlencode "item_fisik[]=$1" \
        "$BASE/sistem/proses/jurnal/proses_penyesuaian_perlengkapan.php"
}

cek() {
    local label=$1 dapat=$2 harap=$3
    if [ "$dapat" != "$harap" ]; then echo "GAGAL $label: harap '$harap', dapat '$dapat'"; gagal=$((gagal+1)); fi
}

satu=$(kirim 7)
cek "status pemakaian" "${satu#*status=}" "sukses"
cek "stok setelah pemakaian" "$(sqlite3 "$TMP/database/koperasi.sqlite" "SELECT stok FROM produk WHERE id=$PID_PRODUK;")" "7"
cek "total debit" "$(sqlite3 "$TMP/database/koperasi.sqlite" "SELECT printf('%.0f', SUM(debit)) FROM jurnal_umum;")" "15000"
cek "total kredit" "$(sqlite3 "$TMP/database/koperasi.sqlite" "SELECT printf('%.0f', SUM(kredit)) FROM jurnal_umum;")" "15000"

dua=$(kirim 20)
cek "penolakan selisih lebih" "$(echo "$dua" | sed -n 's/.*status=\([a-z_]*\).*/\1/p')" "gagal"
cek "stok tetap setelah penolakan" "$(sqlite3 "$TMP/database/koperasi.sqlite" "SELECT stok FROM produk WHERE id=$PID_PRODUK;")" "7"
cek "jurnal tidak bertambah" "$(sqlite3 "$TMP/database/koperasi.sqlite" "SELECT COUNT(*) FROM jurnal_umum;")" "2"

tiga=$(kirim 7)
cek "penolakan tanpa selisih" "$(echo "$tiga" | sed -n 's/.*status=\([a-z_]*\).*/\1/p')" "gagal"

if grep -qiE "fatal error|uncaught" "$TMP/server.log"; then echo "GAGAL: fatal error pada log"; gagal=$((gagal+1)); fi
if [ "$gagal" -eq 0 ]; then echo "LULUS: RK-02 pemakaian perlengkapan per barang."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
