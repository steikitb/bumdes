<?php
// [A-04 / R-11] Pengosongan data transaksi yang aman terhadap foreign key.
//
// reset_database.php lama menghapus INDUK sebelum ANAK (anggota, pemasok, produk,
// aset_tetap, pinjaman_anggota, ...) dan memakai DELETE massal pada tabel ber-relasi
// diri (produk.induk). Begitu FK fisik R-11 aktif, urutan itu gagal:
//   - RESTRICT/CASCADE menolak hapus induk yang masih punya anak;
//   - DELETE FROM produk gagal karena produk induk & anak dihapus dalam satu pernyataan.
// Perbaikan: hapus anak dulu (urutan di bawah), dan matikan PRAGMA foreign_keys selama
// transaksi (wajib di luar BEGIN), lalu pulihkan dan verifikasi dengan foreign_key_check.

function daftarTabelResetTransaksi(): array
{
    // Urutan: anak/detail/administrasi dulu, induk terakhir.
    return [
        'detail_penjualan',
        'detail_pembelian',
        'pembayaran_angsuran',
        'pembayaran_pinjaman',
        'jadwal_angsuran_pinjaman',
        'aset_tetap_penyusutan',
        'histori_shu_anggota',
        'histori_poin_ppa',
        'simpanan_sukarela_transaksi',
        'simpanan',
        'pinjaman_anggota',
        'trx_penggajian',
        'mst_karyawan',
        'beban_operasional',
        'kategori_beban',
        'jurnal_umum',
        'adm_saran_anggota',
        'adm_catatan_pengawas',
        'adm_anjuran_pejabat',
        'penjualan',
        'pembelian',
        'aset_tetap',
        'pinjaman_diterima',
        'histori_shu',
        'produk',
        'pemasok',
        'hibah_pemerintah',
        'anggota',
        'mst_jabatan',
        'adm_surat_masuk',
        'adm_surat_keluar',
        'adm_buku_tamu',
        'adm_kejadian_penting',
        'adm_rapat_anggota',
        'adm_rapat_pengurus',
        'adm_rapat_pengawas',
        'log_aktivitas',
    ];
}

/**
 * Kosongkan seluruh data transaksi, pertahankan akun admin (id 1) dan parameter
 * konfigurasi (parameter_bunga, nomor_urut, percobaan_masuk).
 *
 * @return array {tabel:int, pengguna_dihapus:int, foreign_key_aktif:bool}
 */
function resetDatabaseTransaksi(PDO $koneksi): array
{
    $tabel = daftarTabelResetTransaksi();
    $fkAwal = (int)$koneksi->query('PRAGMA foreign_keys')->fetchColumn() === 1;

    // PRAGMA foreign_keys tidak berpengaruh di dalam transaksi; set OFF lebih dulu.
    if ($fkAwal) {
        $koneksi->exec('PRAGMA foreign_keys = OFF');
    }

    $koneksi->beginTransaction();
    try {
        foreach ($tabel as $nama) {
            $koneksi->exec('DELETE FROM "' . $nama . '"');
            $koneksi->exec('DELETE FROM sqlite_sequence WHERE name = ' . $koneksi->quote($nama));
        }
        $penggunaDihapus = $koneksi->exec('DELETE FROM pengguna WHERE id != 1');
        $koneksi->commit();
    } catch (Throwable $e) {
        if ($koneksi->inTransaction()) {
            $koneksi->rollBack();
        }
        if ($fkAwal) {
            $koneksi->exec('PRAGMA foreign_keys = ON');
        }
        throw $e;
    }

    if ($fkAwal) {
        $koneksi->exec('PRAGMA foreign_keys = ON');
        $pelanggaran = $koneksi->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($pelanggaran)) {
            throw new RuntimeException('Reset selesai tetapi foreign_key_check menemukan ' . count($pelanggaran) . ' pelanggaran.');
        }
    }

    $koneksi->exec('PRAGMA optimize');

    return [
        'tabel' => count($tabel),
        'pengguna_dihapus' => (int)$penggunaDihapus,
        'foreign_key_aktif' => $fkAwal,
    ];
}
