#!/usr/bin/env bash
# Uji regresi A-15: jejak audit before/after pada tambah dan hapus data master.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-audit-XXXXXX)
PORT=${PORT:-18207}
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
log_ada() { sqlite3 "$DB" "SELECT count(*) FROM log_aktivitas WHERE aksi='$1' AND keterangan LIKE '%$2%';"; }

php -r '
$db = new PDO("sqlite:" . $argv[1]);
$db->prepare("INSERT INTO pengguna (nama_pengguna,nama_lengkap,kata_sandi,role,wajib_ganti_sandi) VALUES (?,?,?,?,0)")->execute(["uji_admin","Uji",password_hash($argv[2], PASSWORD_DEFAULT),"admin"]);
' "$DB" 'Uji#2026'

J="$TMP/jar"
tok=$(curl -s -c "$J" "$BASE/index.php?halaman=login" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1)
curl -s -b "$J" -c "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "nama_pengguna=uji_admin" --data-urlencode "kata_sandi=Uji#2026" "$BASE/sistem/proses/proses_login.php"
csrf() { curl -s -b "$J" "$BASE/index.php?halaman=$1" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | head -1; }

# 1. Anggota: tambah lalu proses keluar.
tok=$(csrf anggota/form_anggota)
curl -s -b "$J" -o /dev/null -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "jenis_entitas=Individu" \
    --data-urlencode "nama_lengkap=Anggota Uji" --data-urlencode "alamat=Jl. Uji 1" \
    --data-urlencode "telepon=081200000001" --data-urlencode "tanggal_bergabung=2026-01-01" \
    --data-urlencode "pekerjaan=Petani" \
    "$BASE/sistem/proses/anggota/tambah_anggota.php"
cek "log tambah anggota" "$(log_ada 'Tambah anggota' 'sebelum=null')" "1"
AID=$(sqlite3 "$DB" "SELECT id FROM anggota WHERE nama_lengkap='Anggota Uji';")
tok=$(csrf anggota/lihat_anggota)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "id=$AID" "$BASE/sistem/proses/anggota/hapus_anggota.php"
cek "log anggota keluar" "$(log_ada 'Proses anggota keluar' 'sesudah=')" "1"
cek "status anggota keluar" "$(sqlite3 "$DB" "SELECT status_keanggotaan FROM anggota WHERE id=$AID;")" "Keluar"

# 2. Produk: tambah lalu hapus permanen.
tok=$(csrf produk_stok/form_produk)
curl -s -b "$J" -o /dev/null -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "kode_produk=UJI-01" \
    --data-urlencode "nama_produk=Barang Uji" --data-urlencode "satuan=pcs" \
    --data-urlencode "harga_beli=1000" --data-urlencode "harga_jual=1500" \
    --data-urlencode "stok=0" --data-urlencode "stok_minimum=1" --data-urlencode "jenis_barang=Barang Dagangan" \
    "$BASE/sistem/proses/produk_stok/tambah_produk.php"
cek "log tambah produk" "$(log_ada 'Tambah barang' 'sebelum=null')" "1"
PRID=$(sqlite3 "$DB" "SELECT id FROM produk WHERE kode_produk='UJI-01';")
tok=$(csrf produk_stok/lihat_stok)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "id=$PRID" "$BASE/sistem/proses/produk_stok/hapus_produk.php"
cek "log hapus produk" "$(log_ada 'Hapus produk' 'sesudah=null')" "1"
cek "produk terhapus" "$(sqlite3 "$DB" "SELECT count(*) FROM produk WHERE id=$PRID;")" "0"

# 3. Pengguna: tambah lalu hapus; kata sandi harus tersamar.
tok=$(csrf pengguna/form_pengguna)
curl -s -b "$J" -o /dev/null -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "nama_pengguna=uji_kasir2" \
    --data-urlencode "nama_lengkap=Kasir Uji" --data-urlencode "role=transaksi_penjualan" \
    --data-urlencode "kata_sandi=Rahasia#2026" --data-urlencode "konfirmasi_kata_sandi=Rahasia#2026" \
    "$BASE/sistem/proses/pengguna/tambah_pengguna.php"
cek "log tambah pengguna" "$(log_ada 'Tambah pengguna' 'sebelum=null')" "1"
cek "sandi tersamar" "$(sqlite3 "$DB" "SELECT count(*) FROM log_aktivitas WHERE aksi='Tambah pengguna' AND keterangan LIKE '%[disembunyikan]%' AND keterangan NOT LIKE '%\$2y\$%';")" "1"
UID2=$(sqlite3 "$DB" "SELECT id FROM pengguna WHERE nama_pengguna='uji_kasir2';")
tok=$(csrf pengguna/lihat_pengguna)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "id=$UID2" "$BASE/sistem/proses/pengguna/hapus_pengguna.php"
cek "log hapus pengguna" "$(log_ada 'Hapus pengguna' 'sesudah=null')" "1"

# 4. Akun, jabatan, dan kategori beban.
tok=$(csrf pengaturan/form_akun)
curl -s -b "$J" -o /dev/null -X POST \
    --data-urlencode "csrf_token=$tok" --data-urlencode "kode_akun=6.1.99.01" \
    --data-urlencode "nama_akun=Akun Uji" --data-urlencode "kelompok_akun=Beban" \
    --data-urlencode "unit_usaha=Konsolidasi" --data-urlencode "saldo_normal=Debit" \
    "$BASE/sistem/proses/pengaturan/tambah_akun.php"
cek "log tambah akun" "$(log_ada 'Tambah daftar akun' 'sebelum=null')" "1"
tok=$(csrf pengaturan/lihat_akun)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "id=6.1.99.01" "$BASE/sistem/proses/pengaturan/hapus_akun.php"
cek "log hapus akun" "$(log_ada 'Hapus daftar akun' 'sesudah=null')" "1"

tok=$(csrf karyawan/form_jabatan)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" \
    --data-urlencode "nama_jabatan=Jabatan Uji" --data-urlencode "gaji_pokok=1000000" \
    --data-urlencode "tunjangan_jabatan=100000" "$BASE/sistem/proses/karyawan/jabatan_tambah.php"
cek "log tambah jabatan" "$(log_ada 'Tambah jabatan' 'sebelum=null')" "1"
JID=$(sqlite3 "$DB" "SELECT id FROM mst_jabatan WHERE nama_jabatan='Jabatan Uji';")
tok=$(csrf karyawan/lihat_jabatan)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "id=$JID" "$BASE/sistem/proses/karyawan/jabatan_hapus.php"
cek "log hapus jabatan" "$(log_ada 'Hapus jabatan' 'sesudah=null')" "1"

tok=$(csrf pengaturan/form_kategori_beban)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" \
    --data-urlencode "nama_kategori=Kategori Uji" --data-urlencode "kode_akun_terkait=6.1.99.01" \
    --data-urlencode "anggaran_tahunan=0" "$BASE/sistem/proses/pengaturan/tambah_kategori_beban.php"
cek "log tambah kategori" "$(log_ada 'Tambah kategori beban' 'sebelum=null')" "1"
KID=$(sqlite3 "$DB" "SELECT id FROM kategori_beban WHERE nama_kategori='Kategori Uji';")
tok=$(csrf pengaturan/lihat_kategori_beban)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "id=$KID" "$BASE/sistem/proses/pengaturan/hapus_kategori_beban.php"
cek "log hapus kategori" "$(log_ada 'Hapus kategori beban' 'sesudah=null')" "1"

# 5. Pembatalan transaksi: beban operasional mencatat status sebelum/sesudah.
sqlite3 "$DB" "INSERT INTO kategori_beban (nama_kategori,kode_akun_terkait,anggaran_tahunan) VALUES ('Beban Uji','6.1.02.01',0);"
BID=$(sqlite3 "$DB" "SELECT id FROM kategori_beban WHERE nama_kategori='Beban Uji';")
sqlite3 "$DB" "INSERT INTO beban_operasional (tanggal_beban,keterangan,kategori_beban_id,jumlah,status_batal) VALUES ('2026-01-10','Beban uji batal',$BID,50000,0);"
OID=$(sqlite3 "$DB" "SELECT id FROM beban_operasional WHERE keterangan='Beban uji batal';")
sqlite3 "$DB" "INSERT INTO jurnal_umum (tanggal,nomor_bukti,kode_akun,keterangan,debit,kredit) VALUES ('2026-01-10','BBN-$OID','6.1.02.01','Beban uji',50000,0),('2026-01-10','BBN-$OID','1.1.01.01','Beban uji',0,50000);"
tok=$(csrf beban/form_beban)
curl -s -b "$J" -o /dev/null -X POST --data-urlencode "csrf_token=$tok" --data-urlencode "id=$OID" --data-urlencode "alasan=Beban salah catat" "$BASE/sistem/proses/beban/hapus_beban.php"
cek "log batal beban" "$(log_ada 'Hapus beban' 'status_batal":1')" "1"
cek "beban dibatalkan" "$(sqlite3 "$DB" "SELECT status_batal FROM beban_operasional WHERE id=$OID;")" "1"
cek "jurnal pembalik" "$(sqlite3 "$DB" "SELECT count(*) FROM jurnal_umum WHERE nomor_bukti='BATAL-BBN-$OID';")" "2"

# 6. [T-09 fase B] Kolom terstruktur + alasan pada pembatalan.
cek "kolom audit lengkap" "$(sqlite3 "$DB" "SELECT count(*) FROM pragma_table_info('log_aktivitas') WHERE name IN ('objek_tabel','objek_id','nilai_lama','nilai_baru','alasan');")" "5"
cek "alasan batal beban" "$(sqlite3 "$DB" "SELECT alasan FROM log_aktivitas WHERE aksi='Hapus beban' AND objek_id=$OID;")" "Beban salah catat"
cek "objek batal beban" "$(sqlite3 "$DB" "SELECT objek_tabel FROM log_aktivitas WHERE aksi='Hapus beban' AND objek_id=$OID;")" "beban_operasional"
cek "json terstruktur batal" "$(sqlite3 "$DB" "SELECT count(*) FROM log_aktivitas WHERE aksi='Hapus beban' AND objek_id=$OID AND substr(nilai_lama,1,1)='{' AND substr(nilai_baru,1,1)='{';")" "1"
cek "keterangan lama tetap" "$(sqlite3 "$DB" "SELECT count(*) FROM log_aktivitas WHERE aksi='Hapus beban' AND objek_id=$OID AND keterangan LIKE '%sebelum=%' AND keterangan LIKE '%alasan=Beban salah catat%';")" "1"
cek "tambah: nilai_lama null" "$(sqlite3 "$DB" "SELECT count(*) FROM log_aktivitas WHERE aksi='Tambah anggota' AND nilai_lama IS NULL AND substr(nilai_baru,1,1)='{';")" "1"

if grep -qiE "fatal error|uncaught" "$TMP/server.log"; then echo "GAGAL: fatal error pada log"; gagal=$((gagal+1)); fi
if [ "$gagal" -eq 0 ]; then echo "LULUS: jejak audit before/after data master (A-15)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
