#!/usr/bin/env bash
# Uji regresi R-11: migrasi foreign key fisik SQLite (A-04).
# Membuat basis data uji, menyemai data valid + baris yatim, menjalankan migrasi,
# lalu memeriksa foreign_key_check, aksi ON DELETE, idempotensi, dan backup/restore.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-fk-XXXXXX)
DB="$TMP/database/koperasi.sqlite"
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"

lapor() { printf '  %-46s %s\n' "$1" "$2"; }
cek_sama() {
    if [ "$2" = "$3" ]; then lapor "$1" "OK ($2)"; else lapor "$1" "GAGAL (dapat=$2 harap=$3)"; gagal=$((gagal+1)); fi
}
cek_nol() {
    if [ "$2" = "0" ]; then lapor "$1" "OK"; else lapor "$1" "GAGAL ($2)"; gagal=$((gagal+1)); fi
}

echo "== Uji migrasi FK SQLite (R-11) =="

# 1. Skema dibuat oleh aplikasi sendiri (auto_migrate_database).
DATABASE_DIR="$TMP/database" APP_ENV=production php -r 'require $argv[1]."/sistem/inti/inisialisasi.php";' "$ROOT" || {
    echo "GAGAL: inisialisasi basis data"; exit 1;
}
[ -f "$DB" ] || { echo "GAGAL: basis data tidak terbentuk"; exit 1; }

# 2. Semai data valid + baris yatim.
sqlite3 "$DB" <<'SQL'
INSERT INTO anggota (id,nama_lengkap,status_keanggotaan) VALUES (1,'Anggota A','Aktif');
INSERT INTO produk (id,kode_produk,nama_produk,jenis_barang) VALUES (1,'P1','Produk 1','Barang Dagangan');
INSERT INTO produk (id,kode_produk,nama_produk,jenis_barang,id_produk_induk) VALUES (2,'P2','Produk 2','Barang Dagangan',1);
INSERT INTO produk (id,kode_produk,nama_produk,jenis_barang,id_produk_induk) VALUES (3,'P3','Produk Orphan','Barang Dagangan',999);
INSERT INTO pemasok (id,nama_pemasok) VALUES (1,'Pemasok A');
INSERT INTO penjualan (id,nomor_faktur,tanggal_penjualan,anggota_id,total) VALUES (1,'F-1','2026-01-01',1,1000);
INSERT INTO penjualan (id,nomor_faktur,tanggal_penjualan,anggota_id,total) VALUES (2,'F-2','2026-01-02',999,2000);
INSERT INTO detail_penjualan (id,penjualan_id,produk_id,kuantitas,harga_saat_transaksi,subtotal) VALUES (1,1,1,1,1000,1000);
INSERT INTO detail_penjualan (id,penjualan_id,produk_id,kuantitas,harga_saat_transaksi,subtotal) VALUES (2,999,1,1,1000,1000);
INSERT INTO pembelian (id,nomor_faktur_pemasok,tanggal_pembelian,pemasok_id,total) VALUES (1,'B-1','2026-01-01',1,500);
INSERT INTO detail_pembelian (id,pembelian_id,produk_id,kuantitas,harga_saat_transaksi,subtotal) VALUES (1,1,1,1,500,500);
INSERT INTO simpanan (id,anggota_id,jenis_simpanan,jumlah,tanggal_setor) VALUES (1,1,'Pokok',10000,'2026-01-01');
INSERT INTO simpanan_sukarela_transaksi (id,anggota_id,jenis_transaksi,jumlah,tanggal_transaksi) VALUES (1,1,'Setor',5000,'2026-01-01');
INSERT INTO pinjaman_anggota (id,anggota_id,tanggal_pinjaman,jumlah_pokok,jangka_waktu_bulan,bunga_persen_tahun) VALUES (1,1,'2026-01-01',100000,10,12);
INSERT INTO pembayaran_angsuran (id,pinjaman_anggota_id,tanggal_bayar,pokok_dibayar,bunga_dibayar) VALUES (1,1,'2026-02-01',10000,1000);
INSERT INTO pinjaman_diterima (id,nama_kreditur,tanggal_pinjaman,jumlah_pokok) VALUES (1,'Bank','2026-01-01',500000);
INSERT INTO pembayaran_pinjaman (id,pinjaman_id,tanggal_bayar,pokok_dibayar,bunga_dibayar) VALUES (1,1,'2026-02-01',50000,5000);
INSERT INTO aset_tetap (id,nama_aset,tanggal_perolehan,harga_perolehan,masa_manfaat_tahun,nilai_residu) VALUES (1,'Meja','2026-01-01',100000,5,0);
INSERT INTO aset_tetap_penyusutan (id,aset_id,beban,tanggal) VALUES (1,1,1000,'2026-01-31');
INSERT INTO kategori_beban (id,nama_kategori,kode_akun_terkait) VALUES (1,'Listrik','6.1.04.01');
INSERT INTO kategori_beban (id,nama_kategori,kode_akun_terkait) VALUES (2,'Orphan','ZZZ');
INSERT INTO beban_operasional (id,tanggal_beban,keterangan,kategori_beban_id,jumlah) VALUES (1,'2026-01-01','Listrik',1,10000);
INSERT INTO beban_operasional (id,tanggal_beban,keterangan,kategori_beban_id,jumlah) VALUES (2,'2026-01-02','Yatim',999,20000);
INSERT INTO mst_jabatan (id,nama_jabatan) VALUES (1,'Kasir');
INSERT INTO mst_karyawan (id,nama_karyawan,jabatan_id) VALUES (1,'Karyawan A',1);
INSERT INTO trx_penggajian (id,karyawan_id,tanggal_pembayaran,gaji_pokok,total_bersih) VALUES (1,1,'2026-01-31',1000000,1000000);
INSERT INTO jurnal_umum (id,tanggal,nomor_bukti,kode_akun,keterangan,debit,kredit) VALUES (1,'2026-01-01','J-1','1.1.01.01','Kas',1000,0);
INSERT INTO jurnal_umum (id,tanggal,nomor_bukti,kode_akun,keterangan,debit,kredit) VALUES (2,'2026-01-01','J-1','1.1.01.01','Kas',0,1000);
INSERT INTO histori_shu (id,tahun,total_shu) VALUES (1,2026,5000);
INSERT INTO histori_shu_anggota (id,histori_shu_id,anggota_id,tahun,total_diterima) VALUES (1,1,1,2026,1000);
INSERT INTO histori_poin_ppa (id,anggota_id,jenis_poin,jumlah_poin,tanggal_perolehan) VALUES (1,1,'modal',10,'2026-01-01');
INSERT INTO adm_catatan_pengawas (id,tanggal,pengawas_id,isi_catatan) VALUES (1,'2026-01-01',1,'Catatan');
SQL

# 3. Dry-run: melaporkan 5 orphan, TIDAK mengubah skema.
OUT=$(DATABASE_DIR="$TMP/database" APP_ENV=production php "$ROOT/sistem/alat/migrasi_fk_sqlite.php" 2>&1)
cek_nol  "dry-run tidak membangun FK" "$(sqlite3 "$DB" "SELECT COUNT(*) FROM pragma_foreign_key_list('detail_penjualan')")"
echo "$OUT" | grep -q "TOTAL                              5" && lapor "dry-run mengukur 5 orphan" "OK" || { lapor "dry-run mengukur 5 orphan" "GAGAL"; gagal=$((gagal+1)); }

# 4. Terapkan: migrasi harus sukses dan foreign_key_check bersih.
DATABASE_DIR="$TMP/database" APP_ENV=production php "$ROOT/sistem/alat/migrasi_fk_sqlite.php" --terapkan >"$TMP/apply.log" 2>&1
cek_sama "migrasi --terapkan keluar 0" "$?" "0"
cek_nol  "PRAGMA foreign_key_check" "$(sqlite3 "$DB" "PRAGMA foreign_key_check;" | wc -l | tr -d ' ')"

# 5. Semua 23 relasi kartu punya constraint fisik.
total_fk=0
for t in detail_penjualan detail_pembelian penjualan pembelian simpanan simpanan_sukarela_transaksi pinjaman_anggota pembayaran_angsuran pembayaran_pinjaman aset_tetap_penyusutan beban_operasional trx_penggajian jurnal_umum histori_shu_anggota histori_poin_ppa pengguna produk kategori_beban adm_catatan_pengawas; do
    n=$(sqlite3 "$DB" "SELECT COUNT(*) FROM pragma_foreign_key_list('$t')")
    total_fk=$((total_fk + n))
done
cek_sama "total FK fisik = 23 (relasi kartu)" "$total_fk" "23"

# 6. Efek pembersihan orphan sesuai strategi.
cek_sama "detail yatim dihapus"       "$(sqlite3 "$DB" "SELECT COUNT(*) FROM detail_penjualan WHERE penjualan_id=999")" "0"
cek_sama "penjualan.anggota -> NULL"  "$(sqlite3 "$DB" "SELECT COALESCE(anggota_id,-1) FROM penjualan WHERE id=2")" "-1"
cek_sama "beban.kategori -> NULL"     "$(sqlite3 "$DB" "SELECT COALESCE(kategori_beban_id,-1) FROM beban_operasional WHERE id=2")" "-1"
cek_sama "produk.induk -> NULL"       "$(sqlite3 "$DB" "SELECT COALESCE(id_produk_induk,-1) FROM produk WHERE id=3")" "-1"
cek_sama "kategori.akun -> NULL"      "$(sqlite3 "$DB" "SELECT COALESCE(kode_akun_terkait,'-') FROM kategori_beban WHERE id=2")" "-"
cek_sama "baris valid dipertahankan"  "$(sqlite3 "$DB" "SELECT COUNT(*) FROM produk")" "3"

# 7. Constraint menolak FK tidak valid, dan aksi ON DELETE bekerja.
sqlite3 "$DB" "PRAGMA foreign_keys=ON; INSERT INTO detail_penjualan (penjualan_id,produk_id,kuantitas,harga_saat_transaksi,subtotal) VALUES (12345,1,1,1,1);" >/dev/null 2>&1
cek_sama "INSERT FK tidak valid ditolak" "$?" "1"

sqlite3 "$DB" "PRAGMA foreign_keys=ON; DELETE FROM penjualan WHERE id=1;" >/dev/null 2>&1
cek_sama "CASCADE: detail ikut terhapus" "$(sqlite3 "$DB" "SELECT COUNT(*) FROM detail_penjualan WHERE penjualan_id=1")" "0"

sqlite3 "$DB" "PRAGMA foreign_keys=ON; DELETE FROM anggota WHERE id=1;" >/dev/null 2>&1
cek_sama "RESTRICT: hapus anggota ditolak" "$?" "1"

sqlite3 "$DB" "PRAGMA foreign_keys=ON; DELETE FROM kategori_beban WHERE id=1;" >/dev/null 2>&1
cek_sama "SET NULL: kategori beban dikosongkan" "$(sqlite3 "$DB" "SELECT COALESCE(kategori_beban_id,-1) FROM beban_operasional WHERE id=1")" "-1"

# 8. Idempotensi: jalankan ulang tidak mengubah apa pun.
DATABASE_DIR="$TMP/database" APP_ENV=production php "$ROOT/sistem/alat/migrasi_fk_sqlite.php" --terapkan >"$TMP/apply2.log" 2>&1
cek_sama "migrasi kedua keluar 0" "$?" "0"
cek_sama "migrasi kedua melewati 19 tabel" "$(grep -c 'Tabel dilewati sudah sesuai' "$TMP/apply2.log")" "1"

# 9. Boot aplikasi pada basis data ber-FK tidak mengubah skema.
DATABASE_DIR="$TMP/database" APP_ENV=production php -r 'require $argv[1]."/sistem/inti/inisialisasi.php";' "$ROOT" >/dev/null 2>&1
cek_sama "boot aplikasi keluar 0" "$?" "0"
cek_sama "FK bertahan setelah boot" "$(sqlite3 "$DB" "SELECT COUNT(*) FROM pragma_foreign_key_list('penjualan')")" "1"

# 10. Backup & restore: salinan tetap utuh dan lolos foreign_key_check.
sqlite3 "$DB" ".backup '$TMP/backup.sqlite'" >/dev/null 2>&1
cek_nol "backup: foreign_key_check" "$(sqlite3 "$TMP/backup.sqlite" "PRAGMA foreign_key_check;" | wc -l | tr -d ' ')"
cp "$TMP/backup.sqlite" "$TMP/restored.sqlite"
cek_nol "restore: foreign_key_check" "$(sqlite3 "$TMP/restored.sqlite" "PRAGMA foreign_key_check;" | wc -l | tr -d ' ')"
cek_sama "restore: 23 FK utuh" "$(for t in detail_penjualan detail_pembelian penjualan pembelian simpanan simpanan_sukarela_transaksi pinjaman_anggota pembayaran_angsuran pembayaran_pinjaman aset_tetap_penyusutan beban_operasional trx_penggajian jurnal_umum histori_shu_anggota histori_poin_ppa pengguna produk kategori_beban adm_catatan_pengawas; do sqlite3 "$TMP/restored.sqlite" "SELECT COUNT(*) FROM pragma_foreign_key_list('$t')"; done | awk '{s+=$1} END {print s+0}')" "23"

if [ "$gagal" -eq 0 ]; then echo "LULUS: migrasi FK SQLite (R-11/A-04)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
