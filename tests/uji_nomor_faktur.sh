#!/usr/bin/env bash
# Uji regresi pengamanan nomor faktur (D-10).
# Memastikan data lama yang memuat nomor ganda tidak diubah, transaksi baru
# dilindungi indeks unik bertahap + trigger, dan basis data bersih memakai
# indeks unik penuh.
set -u

ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-faktur-XXXXXX)
PORT=${PORT:-18100}
BASE="http://127.0.0.1:$PORT"
gagal=0
jumlah=0

cleanup() {
    [ -n "${SERVER_PID:-}" ] && kill "$SERVER_PID" 2>/dev/null || true
    wait "$SERVER_PID" 2>/dev/null || true
    rm -rf "$TMP"
}
trap cleanup EXIT

start_server() {
    APP_ENV=development DATABASE_DIR="$1" php -S "127.0.0.1:$PORT" -t "$ROOT/publik" "$ROOT/publik/router.php" >"$TMP/server.log" 2>&1 &
    SERVER_PID=$!
    for _ in $(seq 1 50); do
        curl -s -o /dev/null "$BASE/index.php?halaman=login" && return 0
        sleep 0.1
    done
    return 1
}

cek() {
    local label=$1 dapat=$2 harap=$3
    jumlah=$((jumlah + 1))
    if [ "$dapat" != "$harap" ]; then
        echo "GAGAL $label: harap '$harap', dapat '$dapat'"
        gagal=$((gagal + 1))
    fi
}

LEGACY="$TMP/legacy"; mkdir -p "$LEGACY/database"
start_server "$LEGACY/database" || { echo "GAGAL: server tidak siap"; exit 1; }
kill "$SERVER_PID" 2>/dev/null; wait "$SERVER_PID" 2>/dev/null || true
unset SERVER_PID

DB="$LEGACY/database/koperasi.sqlite"
sqlite3 "$DB" <<'SQL'
DROP INDEX IF EXISTS ux_penjualan_nomor_faktur;
DROP TRIGGER IF EXISTS trg_penjualan_nomor_unik_ins;
DROP TRIGGER IF EXISTS trg_penjualan_nomor_unik_upd;
INSERT INTO penjualan (id, nomor_faktur, tanggal_penjualan, total, diskon) VALUES
 (1, 'INV/2024/000001', '2024-01-02', 100000, 0),
 (2, 'INV/2024/000001', '2024-01-02', 200000, 0),
 (3, 'INV/2024/000001', '2024-01-02', 300000, 0),
 (4, 'INV/2024/000002', '2024-01-03', 400000, 0);
INSERT INTO jurnal_umum (tanggal, nomor_bukti, kode_akun, keterangan, debit, kredit)
 VALUES ('2024-01-02', 'INV/2024/000001', '1.1.01.01', 'Penjualan Faktur: INV/2024/000001', 100000, 0);
SQL

start_server "$LEGACY/database" || { echo "GAGAL: server tidak siap (migrasi)"; exit 1; }

cutover=$(sqlite3 "$DB" "SELECT pengaturan_value FROM pengaturan WHERE pengaturan_key = 'nomor_faktur_cutover_id';")
cek "titik potong" "$cutover" "4"

idx=$(sqlite3 "$DB" "SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name = 'ux_penjualan_nomor_faktur_baru';")
cek "indeks bertahap" "$idx" "1"

trg=$(sqlite3 "$DB" "SELECT COUNT(*) FROM sqlite_master WHERE type = 'trigger' AND name LIKE 'trg_penjualan_nomor_unik%';")
cek "trigger nomor faktur" "$trg" "2"

nomor_lama=$(sqlite3 "$DB" "SELECT COUNT(*) FROM penjualan WHERE nomor_faktur = 'INV/2024/000001';")
cek "data lama utuh" "$nomor_lama" "3"

if sqlite3 "$DB" "INSERT INTO penjualan (nomor_faktur, tanggal_penjualan, total) VALUES ('INV/2024/000001', '2024-02-01', 50000);" >/dev/null 2>&1; then
    echo "GAGAL memakai ulang nomor lama: insert diterima"
    gagal=$((gagal + 1))
fi
jumlah=$((jumlah + 1))

if sqlite3 "$DB" "INSERT INTO penjualan (nomor_faktur, tanggal_penjualan, total) VALUES ('INV/2024/000003', '2024-02-01', 50000);" >/dev/null 2>&1; then
    jumlah=$((jumlah + 1))
else
    echo "GAGAL nomor baru: insert ditolak"
    jumlah=$((jumlah + 1)); gagal=$((gagal + 1))
fi

kill "$SERVER_PID" 2>/dev/null; wait "$SERVER_PID" 2>/dev/null || true
unset SERVER_PID

BERSIH="$TMP/bersih"; mkdir -p "$BERSIH/database"
start_server "$BERSIH/database" || { echo "GAGAL: server tidak siap (bersih)"; exit 1; }
kode=$(sqlite3 "$BERSIH/database/koperasi.sqlite" "SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name = 'ux_penjualan_nomor_faktur';")
cek "indeks unik penuh" "$kode" "1"

if grep -qiE "fatal error|uncaught" "$TMP/server.log"; then
    echo "GAGAL: ada fatal error pada log server"
    gagal=$((gagal + 1))
fi

if [ "$gagal" -eq 0 ]; then
    echo "LULUS: pengamanan nomor faktur ($jumlah pemeriksaan)."
    exit 0
fi
echo "GAGAL: $gagal dari $jumlah pemeriksaan."
exit 1
