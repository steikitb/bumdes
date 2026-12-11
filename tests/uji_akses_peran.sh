#!/usr/bin/env bash
# Uji regresi matriks akses peran (A-03).
# Menjalankan aplikasi pada salinan basis data sementara, membuat akun uji,
# lalu memeriksa kode HTTP dan tujuan pengalihan setiap peran.
set -u

ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-akses-XXXXXX)
PORT=${PORT:-18099}
BASE="http://127.0.0.1:$PORT"
SANDI='Uji#2026'
gagal=0
jumlah=0

cleanup() {
    kill "$SERVER_PID" 2>/dev/null || true
    wait "$SERVER_PID" 2>/dev/null || true
    rm -rf "$TMP"
}
trap cleanup EXIT

mkdir -p "$TMP/database"
APP_ENV=development DATABASE_DIR="$TMP/database" php -S "127.0.0.1:$PORT" -t "$ROOT/publik" "$ROOT/publik/router.php" >"$TMP/server.log" 2>&1 &
SERVER_PID=$!

for _ in $(seq 1 50); do
    curl -s -o /dev/null "$BASE/index.php?halaman=login" && break
    sleep 0.1
done

php -r '
$db = new PDO("sqlite:" . $argv[1]);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$hash = password_hash($argv[2], PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO pengguna (id, nama_pengguna, nama_lengkap, kata_sandi, role, wajib_ganti_sandi) VALUES (?, ?, ?, ?, ?, 0)");
$akun = [
    [201, "uji_admin", "Uji Admin", "admin"],
    [202, "uji_pengurus", "Uji Pengurus", "pengurus"],
    [203, "uji_pengawas", "Uji Pengawas", "pengawas"],
    [204, "uji_kasir", "Uji Kasir", "transaksi_penjualan"],
];
foreach ($akun as $a) {
    $stmt->execute([$a[0], $a[1], $a[2], $hash, $a[3]]);
}
' "$TMP/database/koperasi.sqlite" "$SANDI"

csrf() {
    curl -s -c "$2" "$BASE/index.php?halaman=login" \
        | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1
}

login() {
    local user=$1 jar=$2 token tujuan
    token=$(csrf "$user" "$jar")
    tujuan=$(curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{redirect_url}' -X POST \
        --data-urlencode "csrf_token=$token" \
        --data-urlencode "nama_pengguna=$user" \
        --data-urlencode "kata_sandi=$SANDI" \
        "$BASE/sistem/proses/proses_login.php")
    case "$tujuan" in
        *halaman=dasbor*) return 0 ;;
        *) echo "GAGAL login $user (tujuan: $tujuan)"; return 1 ;;
    esac
}

periksa() {
    local jar=$1 halaman=$2 harap=$3 wajib=$4 kode
    jumlah=$((jumlah + 1))
    kode=$(curl -s -b "$jar" -o /dev/null -w '%{http_code}:%{redirect_url}' \
        "$BASE/index.php?halaman=$halaman")
    if [ "${kode%%:*}" != "$harap" ]; then
        echo "GAGAL $halaman: harap $harap, dapat $kode"
        gagal=$((gagal + 1))
        return
    fi
    if [ -n "$wajib" ]; then
        case "${kode#*:}" in
            *"$wajib"*) ;;
            *) echo "GAGAL $halaman: pengalihan tanpa '$wajib' ($kode)"; gagal=$((gagal + 1)) ;;
        esac
    fi
}

LOGIN_ADMIN="$TMP/ck_admin"; LOGIN_PENGURUS="$TMP/ck_pengurus"
LOGIN_PENGAWAS="$TMP/ck_pengawas"; LOGIN_KASIR="$TMP/ck_kasir"

login uji_admin "$LOGIN_ADMIN" || gagal=$((gagal + 1))
login uji_pengurus "$LOGIN_PENGURUS" || gagal=$((gagal + 1))
login uji_pengawas "$LOGIN_PENGAWAS" || gagal=$((gagal + 1))
login uji_kasir "$LOGIN_KASIR" || gagal=$((gagal + 1))

BACA="dasbor laporan/laporan_arus_kas jurnal/lihat_jurnal administrasi/lihat_log_aktivitas administrasi_laporan/lihat_catatan_pengawas tutup_buku/lihat_histori calk/lihat_calk tutup_buku/laporan_distribusi_shu laporan/laporan_anggota_keluar"

for halaman in $BACA; do
    periksa "$LOGIN_PENGURUS" "$halaman" 200 ""
    periksa "$LOGIN_PENGAWAS" "$halaman" 200 ""
done

periksa "$LOGIN_PENGURUS" "administrasi_laporan/form_catatan_pengawas" 302 "akses_ditolak"
periksa "$LOGIN_PENGURUS" "pengaturan/form_pengaturan" 302 "akses_ditolak"
periksa "$LOGIN_PENGURUS" "penjualan/lihat_penjualan" 302 "akses_ditolak"
periksa "$LOGIN_PENGAWAS" "administrasi_laporan/form_catatan_pengawas" 200 ""
periksa "$LOGIN_PENGAWAS" "pengaturan/pemeliharaan" 302 "akses_ditolak"

periksa "$LOGIN_KASIR" "dasbor" 200 ""
periksa "$LOGIN_KASIR" "penjualan/lihat_penjualan" 200 ""
for halaman in "laporan/laporan_arus_kas" "jurnal/lihat_jurnal" "administrasi/lihat_log_aktivitas" "administrasi_laporan/lihat_catatan_pengawas" "pengaturan/form_pengaturan"; do
    periksa "$LOGIN_KASIR" "$halaman" 302 "akses_ditolak"
done

periksa "$LOGIN_ADMIN" "pengaturan/form_pengaturan" 200 ""
periksa "$LOGIN_ADMIN" "pengaturan/pemeliharaan" 200 ""

kode=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/index.php?halaman=dasbor")
jumlah=$((jumlah + 1))
[ "$kode" = "302" ] || { echo "GAGAL tanpa sesi: harap 302, dapat $kode"; gagal=$((gagal + 1)); }
kode=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/index.php?halaman=dasbor&ajax=1")
jumlah=$((jumlah + 1))
[ "$kode" = "401" ] || { echo "GAGAL AJAX tanpa sesi: harap 401, dapat $kode"; gagal=$((gagal + 1)); }

tipe=$(curl -s -b "$LOGIN_ADMIN" -o /dev/null -w '%{content_type}' "$BASE/sistem/proses/pengaturan/audit_nomor_faktur.php?export=csv")
jumlah=$((jumlah + 1))
case "$tipe" in
    text/csv*) ;;
    *) echo "GAGAL ekspor audit: content-type $tipe"; gagal=$((gagal + 1)) ;;
esac
periksa "$LOGIN_PENGURUS" "pengaturan/pemeliharaan" 302 "akses_ditolak"

if grep -qiE "fatal error|uncaught" "$TMP/server.log"; then
    echo "GAGAL: ada fatal error pada log server"
    sed -n '/fatal\|uncaught/Ip' "$TMP/server.log" | head -5
    gagal=$((gagal + 1))
fi

if [ "$gagal" -eq 0 ]; then
    echo "LULUS: $jumlah pemeriksaan akses peran."
    exit 0
fi
echo "GAGAL: $gagal dari $jumlah pemeriksaan."
exit 1
