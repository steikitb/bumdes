<?php
// [PERBAIKAN A-04] Pemeriksaan integritas relasi logis. Skema belum memakai
// constraint foreign key fisik, sehingga orphan dideteksi secara berkala dari sini.
function daftarPemeriksaanIntegritas() {
    return [
        ['kode' => 'detail_penjualan.penjualan', 'label' => 'Detail penjualan → penjualan', 'sql' => "SELECT COUNT(*) AS c FROM detail_penjualan d LEFT JOIN penjualan p ON p.id = d.penjualan_id WHERE p.id IS NULL"],
        ['kode' => 'detail_penjualan.produk', 'label' => 'Detail penjualan → produk', 'sql' => "SELECT COUNT(*) AS c FROM detail_penjualan d LEFT JOIN produk pr ON pr.id = d.produk_id WHERE d.produk_id IS NOT NULL AND pr.id IS NULL"],
        ['kode' => 'detail_pembelian.pembelian', 'label' => 'Detail pembelian → pembelian', 'sql' => "SELECT COUNT(*) AS c FROM detail_pembelian d LEFT JOIN pembelian p ON p.id = d.pembelian_id WHERE p.id IS NULL"],
        ['kode' => 'detail_pembelian.produk', 'label' => 'Detail pembelian → produk', 'sql' => "SELECT COUNT(*) AS c FROM detail_pembelian d LEFT JOIN produk pr ON pr.id = d.produk_id WHERE d.produk_id IS NOT NULL AND pr.id IS NULL"],
        ['kode' => 'penjualan.anggota', 'label' => 'Penjualan → anggota', 'sql' => "SELECT COUNT(*) AS c FROM penjualan p LEFT JOIN anggota a ON a.id = p.anggota_id WHERE p.anggota_id IS NOT NULL AND a.id IS NULL"],
        ['kode' => 'pembelian.pemasok', 'label' => 'Pembelian → pemasok', 'sql' => "SELECT COUNT(*) AS c FROM pembelian p LEFT JOIN pemasok s ON s.id = p.pemasok_id WHERE p.pemasok_id IS NOT NULL AND s.id IS NULL"],
        ['kode' => 'simpanan.anggota', 'label' => 'Simpanan → anggota', 'sql' => "SELECT COUNT(*) AS c FROM simpanan s LEFT JOIN anggota a ON a.id = s.anggota_id WHERE s.anggota_id IS NOT NULL AND a.id IS NULL"],
        ['kode' => 'simpanan_sukarela.anggota', 'label' => 'Simpanan sukarela → anggota', 'sql' => "SELECT COUNT(*) AS c FROM simpanan_sukarela_transaksi s LEFT JOIN anggota a ON a.id = s.anggota_id WHERE s.anggota_id IS NOT NULL AND a.id IS NULL"],
        ['kode' => 'pinjaman_anggota.anggota', 'label' => 'Pinjaman anggota → anggota', 'sql' => "SELECT COUNT(*) AS c FROM pinjaman_anggota p LEFT JOIN anggota a ON a.id = p.anggota_id WHERE p.anggota_id IS NOT NULL AND a.id IS NULL"],
        ['kode' => 'angsuran.pinjaman', 'label' => 'Angsuran → pinjaman anggota', 'sql' => "SELECT COUNT(*) AS c FROM pembayaran_angsuran b LEFT JOIN pinjaman_anggota p ON p.id = b.pinjaman_anggota_id WHERE p.id IS NULL"],
        ['kode' => 'pembayaran_pinjaman.pinjaman', 'label' => 'Pembayaran → pinjaman pihak luar', 'sql' => "SELECT COUNT(*) AS c FROM pembayaran_pinjaman b LEFT JOIN pinjaman_diterima p ON p.id = b.pinjaman_id WHERE p.id IS NULL"],
        ['kode' => 'penyusutan.aset', 'label' => 'Penyusutan → aset tetap', 'sql' => "SELECT COUNT(*) AS c FROM aset_tetap_penyusutan s LEFT JOIN aset_tetap a ON a.id = s.aset_id WHERE a.id IS NULL"],
        ['kode' => 'beban.kategori', 'label' => 'Beban → kategori beban', 'sql' => "SELECT COUNT(*) AS c FROM beban_operasional b LEFT JOIN kategori_beban k ON k.id = b.kategori_beban_id WHERE b.kategori_beban_id IS NOT NULL AND k.id IS NULL"],
        ['kode' => 'penggajian.karyawan', 'label' => 'Penggajian → karyawan', 'sql' => "SELECT COUNT(*) AS c FROM trx_penggajian t LEFT JOIN mst_karyawan k ON k.id = t.karyawan_id WHERE t.karyawan_id IS NOT NULL AND k.id IS NULL"],
        ['kode' => 'jurnal.akun', 'label' => 'Jurnal → daftar akun', 'sql' => "SELECT COUNT(*) AS c FROM jurnal_umum j LEFT JOIN daftar_akun a ON a.kode_akun = j.kode_akun WHERE j.kode_akun IS NOT NULL AND a.kode_akun IS NULL"],
        ['kode' => 'shu.anggota', 'label' => 'SHU anggota → anggota', 'sql' => "SELECT COUNT(*) AS c FROM histori_shu_anggota s LEFT JOIN anggota a ON a.id = s.anggota_id WHERE s.anggota_id IS NOT NULL AND a.id IS NULL"],
        ['kode' => 'shu.histori', 'label' => 'SHU anggota → histori SHU', 'sql' => "SELECT COUNT(*) AS c FROM histori_shu_anggota s LEFT JOIN histori_shu h ON h.id = s.histori_shu_id WHERE s.histori_shu_id IS NOT NULL AND h.id IS NULL"],
        ['kode' => 'poin.anggota', 'label' => 'Poin PPA → anggota', 'sql' => "SELECT COUNT(*) AS c FROM histori_poin_ppa p LEFT JOIN anggota a ON a.id = p.anggota_id WHERE p.anggota_id IS NOT NULL AND a.id IS NULL"],
        ['kode' => 'pengguna.anggota', 'label' => 'Pengguna → anggota', 'sql' => "SELECT COUNT(*) AS c FROM pengguna p LEFT JOIN anggota a ON a.id = p.anggota_id WHERE p.anggota_id IS NOT NULL AND a.id IS NULL"],
        ['kode' => 'produk.induk', 'label' => 'Produk → produk induk', 'sql' => "SELECT COUNT(*) AS c FROM produk p LEFT JOIN produk i ON i.id = p.id_produk_induk WHERE p.id_produk_induk IS NOT NULL AND i.id IS NULL"],
        ['kode' => 'kategori.akun', 'label' => 'Kategori beban → daftar akun', 'sql' => "SELECT COUNT(*) AS c FROM kategori_beban k LEFT JOIN daftar_akun a ON a.kode_akun = k.kode_akun_terkait WHERE k.kode_akun_terkait IS NOT NULL AND a.kode_akun IS NULL"],
        ['kode' => 'catatan.pengawas', 'label' => 'Catatan pengawas → pengguna', 'sql' => "SELECT COUNT(*) AS c FROM adm_catatan_pengawas c LEFT JOIN pengguna p ON p.id = c.pengawas_id WHERE c.pengawas_id IS NOT NULL AND p.id IS NULL"],
        ['kode' => 'catatan.penanggap', 'label' => 'Penanggap catatan → pengguna', 'sql' => "SELECT COUNT(*) AS c FROM adm_catatan_pengawas c LEFT JOIN pengguna p ON p.id = c.ditanggapi_oleh WHERE c.ditanggapi_oleh IS NOT NULL AND p.id IS NULL"],
    ];
}

function jalankanPemeriksaanIntegritas() {
    $hasil = [];
    foreach (daftarPemeriksaanIntegritas() as $periksa) {
        $baris = query($periksa['sql']);
        $hasil[] = [
            'kode' => $periksa['kode'],
            'label' => $periksa['label'],
            'jumlah' => (int)($baris[0]['c'] ?? 0),
        ];
    }
    return $hasil;
}
