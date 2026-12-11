#!/usr/bin/env bash
# Uji regresi A-07: kontrak pinjaman pihak luar, jadwal angsuran, dan reklasifikasi.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-pihakluar-XXXXXX)
PORT=${PORT:-18206}
BASE="http://127.0.0.1:$PORT"
gagal=0

cleanup() { if [ -n "${SERVER_PID:-}" ]; then kill "$SERVER_PID" 2>/dev/null || true; wait "$SERVER_PID" 2>/dev/null || true; fi; rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"
APP_ENV=development DATABASE_DIR="$TMP/database" php -S "127.0.0.1:$PORT" -t "$ROOT/publik" "$ROOT/publik/router.php" >"$TMP/server.log" 2>&1 &
SERVER_PID=$!
for _ in $(seq 1 50); do curl -s -o /dev/null "$BASE/index.php?halaman=login" && break; sleep 0.1; done

DB="$TMP/database/koperasi.sqlite"
cek() { local label=$1 dapat=$2 harap=$3; if [ "$dapat" != "$harap" ]; then echo "GAGAL $label: harap '$harap', dapat '$dapat'"; gagal=$((gagal+1)); fi; }

# 1. Perhitungan murni: jadwal flat, efektif, masa tenggang, dan tanggal akhir bulan.
hasil=$(DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$f = susunJadwalPinjaman(12000000, 12, 12, "flat", 0, "2026-01-15");
$e = susunJadwalPinjaman(12000000, 12, 12, "efektif", 0, "2026-01-15");
$g = susunJadwalPinjaman(12000000, 12, 12, "efektif", 3, "2026-01-15");
$j = susunJadwalPinjaman(1000000, 0, 3, "flat", 0, "2026-01-31");
printf("flat:%s/%s/%s ", array_sum(array_column($f, "pokok")), count($f), $f[0]["total"]);
printf("eff:%s/%s/%s ", array_sum(array_column($e, "pokok")), $e[0]["pokok"], $e[11]["pokok"]);
printf("grace:%s,%s,%s ", $g[0]["pokok"], $g[2]["pokok"], $g[3]["pokok"]);
printf("tgl:%s,%s,%s", $j[0]["tanggal_jatuh_tempo"], $j[1]["tanggal_jatuh_tempo"], $j[2]["tanggal_jatuh_tempo"]);
' "$ROOT")
# flat 12.000.000 tepat, 12 baris, total angsuran 1.120.000; efektif pokok naik; tenggang 3 bulan pokok 0;
# tanggal 31 Januari dipotong ke akhir bulan.
cek "jadwal flat/efektif/tenggang/tanggal" "$hasil" "flat:12000000/12/1120000 eff:12000000/946185.46/1055629.23 grace:0,0,1280884.35 tgl:2026-02-28,2026-03-31,2026-04-30"

# 2. Akses HTTP: masuk sebagai admin, catat pinjaman berkontrak, periksa jurnal & jadwal.
php -r '
$db = new PDO("sqlite:" . $argv[1]);
$h = password_hash($argv[2], PASSWORD_DEFAULT);
$db->prepare("INSERT INTO pengguna (nama_pengguna,nama_lengkap,kata_sandi,role,wajib_ganti_sandi) VALUES (?,?,?,?,0)")->execute(["uji_admin","Uji",$h,"admin"]);
' "$DB" 'Uji#2026'

JA="$TMP/a"
tok=$(curl -s -c "$JA" "$BASE/index.php?halaman=login" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
curl -s -b "$JA" -c "$JA" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "nama_pengguna=uji_admin" --data-urlencode "kata_sandi=Uji#2026" "$BASE/sistem/proses/proses_login.php"

kode=$(curl -s -b "$JA" -o /dev/null -w '%{http_code}' "$BASE/index.php?halaman=pinjaman/form_pinjaman")
cek "form pinjaman" "$kode" "200"

tok=$(curl -s -b "$JA" "$BASE/index.php?halaman=pinjaman/form_pinjaman" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
tujuan=$(curl -s -b "$JA" -o /dev/null -w '%{redirect_url}' -X POST \
    --data-urlencode "csrf_token=$tok" \
    --data-urlencode "nama_kreditur=Bank Uji" \
    --data-urlencode "nomor_kontrak=001/UJI/2026" \
    --data-urlencode "tanggal_pinjaman=2026-01-15" \
    --data-urlencode "jumlah_pokok=12.000.000" \
    --data-urlencode "bunga_persen_tahun=12" \
    --data-urlencode "jangka_waktu_bulan=24" \
    --data-urlencode "metode_bunga=flat" \
    --data-urlencode "grace_periode_bulan=0" \
    --data-urlencode "biaya_admin=120.000" \
    --data-urlencode "keterangan=uji" \
    "$BASE/sistem/proses/pinjaman/tambah_pinjaman.php")
cek "simpan pinjaman" "${tujuan##*status=}" "sukses"

PID=$(sqlite3 "$DB" "SELECT id FROM pinjaman_diterima WHERE nama_kreditur='Bank Uji';")
cek "jangka tersimpan" "$(sqlite3 "$DB" "SELECT jangka_waktu_bulan||'/'||metode_bunga FROM pinjaman_diterima WHERE id=$PID;")" "24/flat"
cek "jumlah jadwal" "$(sqlite3 "$DB" "SELECT count(*) FROM jadwal_angsuran_pinjaman WHERE pinjaman_id=$PID;")" "24"
cek "total pokok jadwal" "$(sqlite3 "$DB" "SELECT printf('%.2f', SUM(pokok)) FROM jadwal_angsuran_pinjaman WHERE pinjaman_id=$PID;")" "12000000.00"
cek "jurnal seimbang" "$(sqlite3 "$DB" "SELECT printf('%.2f',SUM(debit))||'/'||printf('%.2f',SUM(kredit))||'/'||count(*) FROM jurnal_umum WHERE nomor_bukti='PD-$PID';")" "12000000.00/12000000.00/3"
cek "kas bersih & beban admin" "$(sqlite3 "$DB" "SELECT printf('%.2f',SUM(CASE WHEN kode_akun='1.1.01.01' THEN debit ELSE 0 END))||'/'||printf('%.2f',SUM(CASE WHEN kode_akun='7.2.01.01' THEN debit ELSE 0 END)) FROM jurnal_umum WHERE nomor_bukti='PD-$PID';")" "11880000.00/120000.00"

kode=$(curl -s -b "$JA" -o /dev/null -w '%{http_code}' "$BASE/index.php?halaman=pinjaman/detail_pinjaman&id=$PID")
cek "detail pinjaman" "$kode" "200"
curl -s -b "$JA" "$BASE/index.php?halaman=pinjaman/detail_pinjaman&id=$PID" | grep -q "Reklasifikasi Bagian Lancar"
cek "kartu reklasifikasi tampil" "$?" "0"

halaman=$(curl -s -b "$JA" "$BASE/index.php?halaman=dasbor")
case "$halaman" in *"Angsuran Pinjaman Jatuh Tempo"*) punya_ingat="ada";; *) punya_ingat="tidak";; esac
cek "pengingat angsuran dasbor" "$punya_ingat" "ada"

# 3. Reklasifikasi: 24 bulan -> 12 bulan lancar, 12 bulan panjang; pembayaran 1.000.000 dialokasikan FIFO.
reklas=$(DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$r = ringkasanReklasifikasiPinjaman((int)$argv[2], "2026-01-15");
printf("%.2f/%.2f/%.2f", $r["bagian_lancar"], $r["bagian_jangka_panjang"], $r["total"]);
' "$ROOT" "$PID")
cek "reklasifikasi awal" "$reklas" "6000000.00/6000000.00/12000000.00"

sqlite3 "$DB" "INSERT INTO pembayaran_pinjaman (pinjaman_id,tanggal_bayar,pokok_dibayar,bunga_dibayar,keterangan) VALUES ($PID,'2026-03-01',1000000,0,'uji alokasi');"
reklas=$(DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$r = ringkasanReklasifikasiPinjaman((int)$argv[2], "2026-01-15");
$b = alokasiPokokJadwal((int)$argv[2]);
printf("%.2f/%.2f/%.2f/%.2f", $r["bagian_lancar"], $r["bagian_jangka_panjang"], $r["total"], $b[1]["sisa_pokok"]);
' "$ROOT" "$PID")
cek "reklasifikasi setelah bayar" "$reklas" "5000000.00/6000000.00/11000000.00/0.00"

# 4. Pinjaman lama tanpa kontrak dapat dilengkapi lewat halaman detail.
sqlite3 "$DB" "INSERT INTO pinjaman_diterima (nama_kreditur,tanggal_pinjaman,jumlah_pokok,keterangan) VALUES ('Koperasi Lama','2026-02-01',5000000,'lama');"
LID=$(sqlite3 "$DB" "SELECT id FROM pinjaman_diterima WHERE nama_kreditur='Koperasi Lama';")
tok=$(curl -s -b "$JA" "$BASE/index.php?halaman=pinjaman/detail_pinjaman&id=$LID" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
tujuan=$(curl -s -b "$JA" -o /dev/null -w '%{redirect_url}' -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "pinjaman_id=$LID" \
    --data-urlencode "bunga_persen_tahun=6" --data-urlencode "jangka_waktu_bulan=10" \
    --data-urlencode "metode_bunga=efektif" --data-urlencode "grace_periode_bulan=2" \
    --data-urlencode "nomor_kontrak=LEGACY-1" \
    "$BASE/sistem/proses/pinjaman/simpan_kontrak_pinjaman.php")
cek "lengkapi kontrak" "${tujuan##*status=}" "kontrak_sukses"
cek "jadwal pinjaman lama" "$(sqlite3 "$DB" "SELECT count(*)||'/'||printf('%.2f',SUM(pokok)) FROM jadwal_angsuran_pinjaman WHERE pinjaman_id=$LID;")" "10/5000000.00"

# 5. Kontrak tidak valid (jangka 0) ditolak tanpa menyisakan baris.
tok=$(curl -s -b "$JA" "$BASE/index.php?halaman=pinjaman/form_pinjaman" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
tujuan=$(curl -s -b "$JA" -o /dev/null -w '%{redirect_url}' -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "nama_kreditur=Bank Tolak" \
    --data-urlencode "tanggal_pinjaman=2026-01-15" --data-urlencode "jumlah_pokok=1.000.000" \
    --data-urlencode "bunga_persen_tahun=10" --data-urlencode "jangka_waktu_bulan=0" \
    --data-urlencode "metode_bunga=flat" --data-urlencode "grace_periode_bulan=0" \
    "$BASE/sistem/proses/pinjaman/tambah_pinjaman.php")
cek "tolak jangka nol" "${tujuan##*status=}" "gagal&error=Jangka+waktu+kontrak+harus+1+sampai+600+bulan."
cek "tidak ada baris tersisa" "$(sqlite3 "$DB" "SELECT count(*) FROM pinjaman_diterima WHERE nama_kreditur='Bank Tolak';")" "0"

# 6. Perubahan kontrak: sisa pokok dihitung ulang, jadwal lama diarsipkan, angsuran lama tetap.
tok=$(curl -s -b "$JA" "$BASE/index.php?halaman=pinjaman/detail_pinjaman&id=$PID" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
tujuan=$(curl -s -b "$JA" -o /dev/null -w '%{redirect_url}' -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "pinjaman_id=$PID" \
    --data-urlencode "tanggal_perubahan=2026-03-01" --data-urlencode "bunga_persen_tahun=18" \
    --data-urlencode "jangka_waktu_bulan=18" --data-urlencode "metode_bunga=flat" \
    --data-urlencode "grace_periode_bulan=0" --data-urlencode "alasan=addendum uji" \
    "$BASE/sistem/proses/pinjaman/ubah_kontrak_pinjaman.php")
cek "ubah kontrak" "${tujuan##*status=}" "ubah_sukses"
cek "jadwal setelah ubah" "$(sqlite3 "$DB" "SELECT count(*)||'/'||printf('%.2f',SUM(pokok)) FROM jadwal_angsuran_pinjaman WHERE pinjaman_id=$PID;")" "20/12000000.00"
cek "angsuran lama utuh" "$(sqlite3 "$DB" "SELECT printf('%.2f',SUM(pokok)) FROM jadwal_angsuran_pinjaman WHERE pinjaman_id=$PID AND angsuran_ke<=2;")" "1000000.00"
cek "header kontrak" "$(sqlite3 "$DB" "SELECT jangka_waktu_bulan||'/'||printf('%.2f',bunga_persen_tahun) FROM pinjaman_diterima WHERE id=$PID;")" "20/18.00"
cek "arsip kontrak" "$(sqlite3 "$DB" "SELECT count(*) FROM riwayat_kontrak_pinjaman WHERE pinjaman_id=$PID;")" "1"
reklas=$(DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$r = ringkasanReklasifikasiPinjaman((int)$argv[2], "2026-01-15");
$b = alokasiPokokJadwal((int)$argv[2]);
printf("%.2f/%.2f/%.2f/%d", $r["bagian_lancar"], $r["bagian_jangka_panjang"], $r["total"], $b[2]["angsuran_ke"]);
' "$ROOT" "$PID")
cek "reklasifikasi setelah ubah" "$reklas" "6111111.10/4888888.90/11000000.00/3"

# 7. Pembayaran sebagian menghalangi perubahan kontrak; pelunasan dipercepat menutup jadwal.
sqlite3 "$DB" "INSERT INTO pinjaman_diterima (nama_kreditur,tanggal_pinjaman,jumlah_pokok,keterangan,bunga_persen_tahun,jangka_waktu_bulan,metode_bunga,grace_periode_bulan,biaya_admin) VALUES ('Bank Sebagian','2026-01-15',500000,'uji',0,6,'flat',0,0);"
SID=$(sqlite3 "$DB" "SELECT id FROM pinjaman_diterima WHERE nama_kreditur='Bank Sebagian';")
DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
buatJadwalPinjaman((int)$argv[2], ["jumlah_pokok"=>500000,"tanggal_pinjaman"=>"2026-01-15","bunga_persen_tahun"=>0,"jangka_waktu_bulan"=>6,"metode_bunga"=>"flat","grace_periode_bulan"=>0,"biaya_admin"=>0]);
' "$ROOT" "$SID"
sqlite3 "$DB" "INSERT INTO pembayaran_pinjaman (pinjaman_id,tanggal_bayar,pokok_dibayar,bunga_dibayar,keterangan) VALUES ($SID,'2026-02-01',100000,0,'sebagian');"
tok=$(curl -s -b "$JA" "$BASE/index.php?halaman=pinjaman/detail_pinjaman&id=$SID" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
tujuan=$(curl -s -b "$JA" -o /dev/null -w '%{redirect_url}' -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "pinjaman_id=$SID" \
    --data-urlencode "tanggal_perubahan=2026-03-01" --data-urlencode "bunga_persen_tahun=10" \
    --data-urlencode "jangka_waktu_bulan=6" --data-urlencode "metode_bunga=flat" \
    --data-urlencode "grace_periode_bulan=0" --data-urlencode "alasan=uji blokir" \
    "$BASE/sistem/proses/pinjaman/ubah_kontrak_pinjaman.php")
case "$tujuan" in *status=ubah_gagal*) hasil_blokir="gagal";; *) hasil_blokir="$tujuan";; esac
cek "blokir angsuran sebagian" "$hasil_blokir" "gagal"
case "$tujuan" in *sebagian*) pesan_blokir="sebagian";; *) pesan_blokir="lain";; esac
cek "pesan angsuran sebagian" "$pesan_blokir" "sebagian"
cek "jadwal tidak berubah" "$(sqlite3 "$DB" "SELECT count(*) FROM jadwal_angsuran_pinjaman WHERE pinjaman_id=$SID;")" "6"

tok=$(curl -s -b "$JA" "$BASE/index.php?halaman=pinjaman/detail_pinjaman&id=$SID" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
curl -s -b "$JA" -o /dev/null -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "pinjaman_id=$SID" \
    --data-urlencode "tanggal_bayar=2026-03-01" --data-urlencode "pokok_dibayar=400000" \
    --data-urlencode "bunga_dibayar=0" --data-urlencode "keterangan=Pelunasan dipercepat" \
    "$BASE/sistem/proses/pinjaman/proses_pembayaran.php"
sisa=$(DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$t = 0.0;
foreach (alokasiPokokJadwal((int)$argv[2]) as $r) { $t += $r["sisa_pokok"]; }
printf("%.2f", $t);
' "$ROOT" "$SID")
cek "pelunasan dipercepat" "$sisa" "0.00"
reklas=$(DATABASE_DIR="$TMP/database" APP_ENV=development php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$r = ringkasanReklasifikasiPinjaman((int)$argv[2], "2026-01-15");
printf("%.2f", $r["total"]);
' "$ROOT" "$SID")
cek "reklasifikasi nol setelah lunas" "$reklas" "0.00"

if grep -qiE "fatal error|uncaught" "$TMP/server.log"; then echo "GAGAL: fatal error pada log"; gagal=$((gagal+1)); fi
if [ "$gagal" -eq 0 ]; then echo "LULUS: kontrak dan jadwal pinjaman pihak luar (A-07)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
