#!/usr/bin/env bash
# Uji R-07/B-5: integrasi tampilan kesehatan.
# Mode Koperasi: analisis rasio internal + instrumen Juknis 15/2021 (fungsi resmi),
# tanpa klaim predikat resmi. Mode BUMDes: skor internal lama tetap.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-kesehatan-tampilan-XXXXXX)
PORT=${PORT:-18203}
BASE="http://127.0.0.1:$PORT"
SANDI='Uji#2026'
gagal=0

cleanup() { if [ -n "${SERVER_PID:-}" ]; then kill "$SERVER_PID" 2>/dev/null || true; wait "$SERVER_PID" 2>/dev/null || true; fi; rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
APP_ENV=development DATABASE_DIR="$TMP/database" php -S "127.0.0.1:$PORT" -t "$ROOT/publik" "$ROOT/publik/router.php" >"$TMP/server.log" 2>&1 &
SERVER_PID=$!
for _ in $(seq 1 50); do curl -s -o /dev/null "$BASE/index.php?halaman=login" && break; sleep 0.1; done
DB="$TMP/database/koperasi.sqlite"

php -r '
$db = new PDO("sqlite:" . $argv[1]);
$db->exec("INSERT INTO pengguna (id, nama_pengguna, nama_lengkap, kata_sandi, role, wajib_ganti_sandi) VALUES (301, \"uji_admin\", \"Uji Admin\", " . $db->quote(password_hash($argv[2], PASSWORD_DEFAULT)) . ", \"admin\", 0)");
' "$DB" "$SANDI" || { echo "GAGAL menyiapkan pengguna uji"; exit 1; }

JAR="$TMP/jar.txt"
TOKEN=$(curl -s -c "$JAR" "$BASE/index.php?halaman=login" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
curl -s -b "$JAR" -c "$JAR" -o /dev/null -X POST \
    --data-urlencode "csrf_token=$TOKEN" \
    --data-urlencode "nama_pengguna=uji_admin" \
    --data-urlencode "kata_sandi=$SANDI" \
    "$BASE/sistem/proses/proses_login.php"
curl -s -b "$JAR" -c "$JAR" -o /dev/null "$BASE/index.php?halaman=dasbor"

HALAMAN="$BASE/index.php?halaman=laporan/laporan_tingkat_kesehatan&tahun=2026"
periksa() {
    local label=$1 berkas=$2 pola=$3 harus=$4
    if grep -q "$pola" "$berkas"; then ada=1; else ada=0; fi
    if [ "$ada" != "$harus" ]; then
        echo "GAGAL $label: pola '$pola' ${harus:+1}${harus:-0}"
        gagal=$((gagal+1))
    fi
}

# 1. Mode Koperasi (default): 200, instrumen tampil, tanpa klaim predikat resmi.
KODE=$(curl -s -b "$JAR" -o "$TMP/koperasi.html" -w '%{http_code}' "$HALAMAN")
[ "$KODE" = "200" ] || { echo "GAGAL halaman koperasi: HTTP $KODE"; gagal=$((gagal+1)); }
grep -q 'Fatal error\|Uncaught' "$TMP/koperasi.html" && { echo "GAGAL halaman koperasi memuat fatal error"; gagal=$((gagal+1)); }
periksa 'koperasi judul analisis' "$TMP/koperasi.html" 'ANALISIS RASIO KEUANGAN INTERNAL' 1
periksa 'koperasi instrumen' "$TMP/koperasi.html" 'Instrumen Penilaian Kesehatan — Juknis Deputi 15/2021' 1
periksa 'koperasi sumber fungsi resmi' "$TMP/koperasi.html" 'Petunjuk Teknis Deputi Bidang Perkoperasian' 1
periksa 'koperasi tanpa klaim resmi' "$TMP/koperasi.html" 'Bukan penilaian resmi tingkat kesehatan koperasi' 1
periksa 'koperasi tanpa verdict SEHAT' "$TMP/koperasi.html" 'HASIL: SEHAT' 0

# 2. Hitung instrumen (semua nilai 4) -> skor 100, label hasil hitung internal.
DATA=$(php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$c = konfigurasiKesehatan()["juknis_2021"]["indikator"];
$p = [];
foreach ($c as $aspek => $grup) { $i = 0; foreach ($grup as $daftar) { foreach ($daftar as $_) { $p[] = "nilai[" . $aspek . "][" . $i . "]=4"; $i++; } } }
echo implode("&", $p);
' "$ROOT")
KODE=$(curl -s -b "$JAR" -o "$TMP/hitung.html" -w '%{http_code}' -X POST --data-binary "$DATA&hitung_instrumen=1&tahun=2026" "$HALAMAN")
[ "$KODE" = "200" ] || { echo "GAGAL hitung instrumen: HTTP $KODE"; gagal=$((gagal+1)); }
periksa 'hitung skor instrumen' "$TMP/hitung.html" 'Skor Instrumen (hasil hitung internal)' 1
periksa 'hitung skor 100' "$TMP/hitung.html" 'text-lg">100<' 1
periksa 'hitung predikat internal' "$TMP/hitung.html" 'Kategori hasil hitung' 1

# 3. Submit tidak lengkap -> peringatan, bukan skor.
KODE=$(curl -s -b "$JAR" -o "$TMP/kurang.html" -w '%{http_code}' -X POST --data-binary "hitung_instrumen=1&tahun=2026" "$HALAMAN")
[ "$KODE" = "200" ] || { echo "GAGAL submit tidak lengkap: HTTP $KODE"; gagal=$((gagal+1)); }
periksa 'peringatan tidak lengkap' "$TMP/kurang.html" 'Lengkapi seluruh indikator' 1
periksa 'tidak ada skor saat tidak lengkap' "$TMP/kurang.html" 'Skor Instrumen (hasil hitung internal)' 0

# 4. Mode BUMDes: judul lama, tanpa instrumen, skor internal tetap.
sqlite3 "$DB" "INSERT INTO pengaturan (pengaturan_key, pengaturan_value) VALUES ('mode_entitas', 'BUMDes') ON CONFLICT(pengaturan_key) DO UPDATE SET pengaturan_value = 'BUMDes';"
KODE=$(curl -s -b "$JAR" -o "$TMP/bumdes.html" -w '%{http_code}' "$HALAMAN")
[ "$KODE" = "200" ] || { echo "GAGAL halaman BUMDes: HTTP $KODE"; gagal=$((gagal+1)); }
periksa 'bumdes judul lama' "$TMP/bumdes.html" 'HASIL PENILAIAN TINGKAT KESEHATAN ASPEK KEUANGAN' 1
periksa 'bumdes verdict lama' "$TMP/bumdes.html" 'HASIL: ' 1
periksa 'bumdes tanpa instrumen' "$TMP/bumdes.html" 'Instrumen Penilaian Kesehatan' 0

if [ "$gagal" -eq 0 ]; then
    echo "LULUS: integrasi tampilan kesehatan (R-07/B-5) — koperasi pakai instrumen Juknis tanpa klaim resmi; BUMDes tidak berubah."
    exit 0
fi
echo "GAGAL: $gagal pemeriksaan."
exit 1
