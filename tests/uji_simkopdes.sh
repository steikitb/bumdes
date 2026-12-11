#!/usr/bin/env bash
# Uji regresi A-13: ekspor CSV generik SIMKOPDES/ODS (struktur + angka).
set -u
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d /tmp/uji-simkopdes-XXXXXX)
gagal=0

cleanup() { rm -rf "$TMP"; }
trap cleanup EXIT
mkdir -p "$TMP/database" "$TMP/out"
export DATABASE_DIR="$TMP/database" APP_ENV=development
DB="$TMP/database/koperasi.sqlite"

php -r 'require $argv[1] . "/sistem/inti/inisialisasi.php";' "$ROOT" || { echo "GAGAL bootstrap"; exit 1; }

sqlite3 "$DB" <<'SQL'
INSERT INTO pengaturan (pengaturan_key, pengaturan_value) VALUES
    ('nama_koperasi', 'Koperasi "Maju", Sejahtera'),
    ('nomor_badan_hukum', 'AHU-001'),
    ('alamat_koperasi', 'Jl. Uji No. 1')
    ON CONFLICT(pengaturan_key) DO UPDATE SET pengaturan_value = excluded.pengaturan_value;
INSERT INTO anggota (nama_lengkap, status_keanggotaan, tanggal_bergabung, tanggal_keluar) VALUES
    ('A', 'Aktif', '2026-01-10', NULL),
    ('B', 'Aktif', '2026-02-01', NULL),
    ('C', 'Keluar', '2025-05-01', '2026-01-31');
INSERT INTO simpanan (anggota_id, jenis_simpanan, jumlah, tanggal_setor) VALUES
    (1, 'Simpanan Pokok', 100000, '2026-01-10'),
    (2, 'Simpanan Pokok', 100000, '2026-02-01'),
    (1, 'Simpanan Wajib', 100000, '2026-01-10');
INSERT INTO simpanan_sukarela_transaksi (anggota_id, jenis_transaksi, jumlah, tanggal_transaksi) VALUES
    (1, 'Setor', 70000, '2026-02-01'),
    (1, 'Tarik', 20000, '2026-03-01');
INSERT INTO pinjaman_anggota (anggota_id, tanggal_pinjaman, jumlah_pokok, jangka_waktu_bulan, bunga_persen_tahun) VALUES
    (1, '2026-02-01', 1000000, 12, 10);
INSERT INTO pembayaran_angsuran (pinjaman_anggota_id, tanggal_bayar, pokok_dibayar, bunga_dibayar) VALUES
    (1, '2026-03-01', 200000, 8333);
INSERT INTO jurnal_umum (tanggal, nomor_bukti, kode_akun, keterangan, debit, kredit) VALUES
    ('2026-01-10', 'J1', '1.1.01.01', 'setoran', 1000000, 0),
    ('2026-01-10', 'J1', '3.1.01.01', 'setoran', 0, 1000000),
    ('2026-06-01', 'J2', '1.1.01.01', 'pendapatan', 700000, 0),
    ('2026-06-01', 'J2', '4.1.08.01', 'pendapatan', 0, 700000),
    ('2026-06-02', 'J3', '6.1.02.01', 'atk', 100000, 0),
    ('2026-06-02', 'J3', '1.1.01.01', 'atk', 0, 100000);
INSERT INTO pengguna (nama_pengguna, nama_lengkap, kata_sandi, role, wajib_ganti_sandi) VALUES
    ('p1', 'Pengurus', 'x', 'pengurus', 0),
    ('w1', 'Pengawas', 'x', 'pengawas', 0);
SQL

php "$ROOT/sistem/alat/ekspor_simkopdes.php" --tahun=2026 --periode=SEM1 --keluaran="$TMP/out" --json > "$TMP/hasil.json" || { echo "GAGAL menjalankan ekspor"; exit 1; }

PROFIL=$(php -r 'echo json_decode(file_get_contents($argv[1]), true)["profil"];' "$TMP/hasil.json")
KERAGAAN=$(php -r 'echo json_decode(file_get_contents($argv[1]), true)["keragaan"];' "$TMP/hasil.json")

[ -f "$PROFIL" ] || { echo "GAGAL profil tidak dibuat"; gagal=$((gagal+1)); }
[ -f "$KERAGAAN" ] || { echo "GAGAL keragaan tidak dibuat"; gagal=$((gagal+1)); }

php -r '
$profil = array_map("str_getcsv", file($argv[1], FILE_IGNORE_NEW_LINES));
$keragaan = array_map("str_getcsv", file($argv[2], FILE_IGNORE_NEW_LINES));
$gagal = 0;
function cek($label, $dapat, $harap) {
    global $gagal;
    if ((string)$dapat !== (string)$harap) {
        fwrite(STDERR, "GAGAL $label: harap " . var_export($harap, true) . ", dapat " . var_export($dapat, true) . "\n");
        $gagal++;
    }
}
cek("jumlah kolom profil", count($profil[0]), 13);
cek("nama berkoma/berkutip", $profil[1][0], "Koperasi \"Maju\", Sejahtera");
cek("badan hukum", $profil[1][1], "AHU-001");
cek("alamat", $profil[1][2], "Jl. Uji No. 1");
cek("anggota aktif", $profil[1][4], "2");
cek("pengurus", $profil[1][5], "1");
cek("pengawas", $profil[1][6], "1");
cek("unit usaha", $profil[1][7], "0");
cek("aset profil", $profil[1][8], "1600000.00");
cek("liabilitas profil", $profil[1][9], "0.00");
cek("ekuitas profil", $profil[1][10], "1600000.00");
cek("volume usaha", $profil[1][11], "700000.00");
cek("shu profil", $profil[1][12], "600000.00");
cek("jumlah kolom keragaan", count($keragaan[0]), 16);
cek("periode mulai", $keragaan[1][0], "2026-01-01");
cek("periode selesai", $keragaan[1][1], "2026-06-30");
cek("anggota aktif keragaan", $keragaan[1][2], "2");
cek("anggota baru", $keragaan[1][3], "2");
cek("simpanan pokok", $keragaan[1][4], "200000.00");
cek("simpanan wajib", $keragaan[1][5], "100000.00");
cek("simpanan sukarela", $keragaan[1][6], "50000.00");
cek("pinjaman diberikan", $keragaan[1][7], "1000000.00");
cek("pinjaman dibayar", $keragaan[1][8], "200000.00");
cek("outstanding", $keragaan[1][9], "800000.00");
cek("aset", $keragaan[1][10], "1600000.00");
cek("liabilitas", $keragaan[1][11], "0.00");
cek("ekuitas", $keragaan[1][12], "1600000.00");
cek("pendapatan", $keragaan[1][13], "700000.00");
cek("beban", $keragaan[1][14], "100000.00");
cek("shu", $keragaan[1][15], "600000.00");
exit($gagal === 0 ? 0 : 1);
' "$PROFIL" "$KERAGAAN" || gagal=$((gagal+1))

if [ "$gagal" -eq 0 ]; then echo "LULUS: ekspor CSV SIMKOPDES/ODS (A-13)."; exit 0; fi
echo "GAGAL: $gagal pemeriksaan."; exit 1
