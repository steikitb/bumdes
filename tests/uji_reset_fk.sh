#!/usr/bin/env bash
# Uji regresi R-11: reset data transaksi tetap aman setelah FK fisik dipasang.
# Membuktikan urutan hapus anak-dulu + PRAGMA foreign_keys OFF tidak lagi gagal
# pada self-reference produk maupun relasi induk-anak lainnya.
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-reset-fk-XXXXXX)
DB="$TMP/database/koperasi.sqlite"
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database"

lapor() { printf '  %-46s %s\n' "$1" "$2"; }
cek_sama() { if [ "$2" = "$3" ]; then lapor "$1" "OK ($2)"; else lapor "$1" "GAGAL (dapat=$2 harap=$3)"; gagal=$((gagal+1)); fi; }
cek_nol()  { if [ "$2" = "0" ]; then lapor "$1" "OK"; else lapor "$1" "GAGAL ($2)"; gagal=$((gagal+1)); fi; }

echo "== Uji reset database setelah FK (R-11) =="

DATABASE_DIR="$TMP/database" APP_ENV=production php -r 'require $argv[1]."/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL: inisialisasi"; exit 1; }

sqlite3 "$DB" <<'SQL'
INSERT INTO anggota (id,nama_lengkap,status_keanggotaan) VALUES (1,'Anggota A','Aktif');
INSERT INTO produk (id,kode_produk,nama_produk,jenis_barang,id_produk_induk) VALUES (1,'P1','Induk','Barang Dagangan',NULL);
INSERT INTO produk (id,kode_produk,nama_produk,jenis_barang,id_produk_induk) VALUES (2,'P2','Anak','Barang Dagangan',1);
INSERT INTO pemasok (id,nama_pemasok) VALUES (1,'Pemasok A');
INSERT INTO penjualan (id,nomor_faktur,tanggal_penjualan,anggota_id,total) VALUES (1,'F-1','2026-01-01',1,1000);
INSERT INTO detail_penjualan (id,penjualan_id,produk_id,kuantitas,harga_saat_transaksi,subtotal) VALUES (1,1,2,1,1000,1000);
INSERT INTO pembelian (id,nomor_faktur_pemasok,tanggal_pembelian,pemasok_id,total) VALUES (1,'B-1','2026-01-01',1,500);
INSERT INTO detail_pembelian (id,pembelian_id,produk_id,kuantitas,harga_saat_transaksi,subtotal) VALUES (1,1,1,1,500,500);
INSERT INTO simpanan (id,anggota_id,jenis_simpanan,jumlah,tanggal_setor) VALUES (1,1,'Pokok',10000,'2026-01-01');
INSERT INTO simpanan_sukarela_transaksi (id,anggota_id,jenis_transaksi,jumlah,tanggal_transaksi) VALUES (1,1,'Setor',5000,'2026-01-01');
INSERT INTO pinjaman_anggota (id,anggota_id,tanggal_pinjaman,jumlah_pokok,jangka_waktu_bulan,bunga_persen_tahun) VALUES (1,1,'2026-01-01',100000,10,12);
INSERT INTO pembayaran_angsuran (id,pinjaman_anggota_id,tanggal_bayar,pokok_dibayar,bunga_dibayar) VALUES (1,1,'2026-02-01',10000,1000);
INSERT INTO pinjaman_diterima (id,nama_kreditur,tanggal_pinjaman,jumlah_pokok) VALUES (1,'Bank','2026-01-01',500000);
INSERT INTO pembayaran_pinjaman (id,pinjaman_id,tanggal_bayar,pokok_dibayar,bunga_dibayar) VALUES (1,1,'2026-02-01',50000,5000);
INSERT INTO jadwal_angsuran_pinjaman (pinjaman_id,angsuran_ke,tanggal_jatuh_tempo,pokok,bunga,total) VALUES (1,1,'2026-03-01',50000,5000,55000);
INSERT INTO aset_tetap (id,nama_aset,tanggal_perolehan,harga_perolehan,masa_manfaat_tahun,nilai_residu) VALUES (1,'Meja','2026-01-01',100000,5,0);
INSERT INTO aset_tetap_penyusutan (id,aset_id,beban,tanggal) VALUES (1,1,1000,'2026-01-31');
INSERT INTO kategori_beban (id,nama_kategori,kode_akun_terkait) VALUES (1,'Listrik','6.1.04.01');
INSERT INTO beban_operasional (id,tanggal_beban,keterangan,kategori_beban_id,jumlah) VALUES (1,'2026-01-01','Listrik',1,10000);
INSERT INTO mst_jabatan (id,nama_jabatan) VALUES (1,'Kasir');
INSERT INTO mst_karyawan (id,nama_karyawan,jabatan_id,anggota_id) VALUES (1,'Karyawan A',1,1);
INSERT INTO trx_penggajian (id,karyawan_id,tanggal_pembayaran,gaji_pokok,total_bersih) VALUES (1,1,'2026-01-31',1000000,1000000);
INSERT INTO jurnal_umum (id,tanggal,nomor_bukti,kode_akun,keterangan,debit,kredit) VALUES (1,'2026-01-01','J-1','1.1.01.01','Kas',1000,0);
INSERT INTO histori_shu (id,tahun,total_shu) VALUES (1,2026,5000);
INSERT INTO histori_shu_anggota (id,histori_shu_id,anggota_id,tahun,total_diterima) VALUES (1,1,1,2026,1000);
INSERT INTO histori_poin_ppa (id,anggota_id,jenis_poin,jumlah_poin,tanggal_perolehan) VALUES (1,1,'modal',10,'2026-01-01');
INSERT INTO adm_saran_anggota (id,tanggal,anggota_id,isi_saran) VALUES (1,'2026-01-01',1,'Saran');
INSERT INTO adm_catatan_pengawas (id,tanggal,pengawas_id,isi_catatan) VALUES (1,'2026-01-01',1,'Catatan');
SQL

# Pasang FK fisik (data valid, tanpa orphan).
DATABASE_DIR="$TMP/database" APP_ENV=production php "$ROOT/sistem/alat/migrasi_fk_sqlite.php" --terapkan >"$TMP/apply.log" 2>&1
cek_sama "migrasi FK keluar 0" "$?" "0"
cek_sama "23 FK terpasang" "$(for t in detail_penjualan detail_pembelian penjualan pembelian simpanan simpanan_sukarela_transaksi pinjaman_anggota pembayaran_angsuran pembayaran_pinjaman aset_tetap_penyusutan beban_operasional trx_penggajian jurnal_umum histori_shu_anggota histori_poin_ppa pengguna produk kategori_beban adm_catatan_pengawas; do sqlite3 "$DB" "SELECT COUNT(*) FROM pragma_foreign_key_list('$t')"; done | awk '{s+=$1} END {print s+0}')" "23"

# Jalankan reset lewat fungsi aplikasi (jalur yang dipakai endpoint).
OUT=$(DATABASE_DIR="$TMP/database" APP_ENV=production php -r '
require $argv[1] . "/sistem/inti/inisialisasi.php";
$h = resetDatabaseTransaksi(getKoneksi());
echo json_encode($h);
' "$ROOT" 2>"$TMP/reset.err")
cek_sama "resetDatabaseTransaksi keluar 0" "$?" "0"
cek_sama "reset melaporkan FK aktif" "$(echo "$OUT" | grep -c '"foreign_key_aktif":true')" "1"
cek_sama "laporan tabel = 37" "$(echo "$OUT" | sed -E 's/.*"tabel":([0-9]+).*/\1/')" "37"

# Semua tabel transaksi harus kosong.
kosong=$(for t in detail_penjualan detail_pembelian pembayaran_angsuran pembayaran_pinjaman jadwal_angsuran_pinjaman aset_tetap_penyusutan histori_shu_anggota histori_poin_ppa simpanan_sukarela_transaksi simpanan pinjaman_anggota trx_penggajian mst_karyawan beban_operasional kategori_beban jurnal_umum adm_saran_anggota adm_catatan_pengawas adm_anjuran_pejabat penjualan pembelian aset_tetap pinjaman_diterima histori_shu produk pemasok hibah_pemerintah anggota mst_jabatan adm_surat_masuk adm_surat_keluar adm_buku_tamu adm_kejadian_penting adm_rapat_anggota adm_rapat_pengurus adm_rapat_pengawas log_aktivitas; do sqlite3 "$DB" "SELECT COUNT(*) FROM $t"; done | awk '{s+=$1} END {print s+0}')
cek_nol "semua tabel transaksi kosong" "$kosong"

cek_sama "admin tetap ada" "$(sqlite3 "$DB" "SELECT COUNT(*) FROM pengguna")" "1"
cek_sama "pengguna non-admin terhapus" "$(sqlite3 "$DB" "SELECT COUNT(*) FROM pengguna WHERE id != 1")" "0"
cek_nol "foreign_key_check setelah reset" "$(sqlite3 "$DB" "PRAGMA foreign_key_check;" | wc -l | tr -d ' ')"
cek_sama "FK masih terpasang setelah reset" "$(sqlite3 "$DB" "SELECT COUNT(*) FROM pragma_foreign_key_list('produk')")" "1"

# Reset kedua idempoten.
DATABASE_DIR="$TMP/database" APP_ENV=production php -r 'require $argv[1]."/sistem/inti/inisialisasi.php"; resetDatabaseTransaksi(getKoneksi());' "$ROOT" >/dev/null 2>&1
cek_sama "reset kedua keluar 0" "$?" "0"

if [ "$gagal" -eq 0 ]; then echo "LULUS: reset database aman setelah FK (R-11/A-04)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
