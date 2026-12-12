<?php
// [T-02 fase A] Data tarif potongan PPh. Angka hidup di sini + parameter_pajak
// bertanggal; logika hanya membaca. Tabel tarif resmi yang panjang (TER PPh 21
// per kategori, lapisan Pasal 17) TIDAK disalin di berkas ini — diisi ke tabel
// tarif_ter_pph21 / tarif_pph21_pasal17 dari lampiran resmi saat tersedia.
// Selama tabel itu kosong, mesin mengembalikan status data_belum_lengkap.
// Sumber: UU 36/2008 (PPh), UU 7/2021 (HPP), PP 58/2023, PMK 168/2023,
// PMK 141/2015, PP 34/2017, PP 15/2009, PMK 112/PMK.03/2010.
return [
    'versi' => 'fase-a-2026-12-13',
    'status' => 'mekanisme-siap; tabel-ter-menyusul',
    'parameter_bawaan' => [
        [
            'jenis' => 'pph21_nonpegawai_dpp_rasio',
            'nilai' => 0.5,
            'satuan' => 'rasio',
            'tanggal_efektif' => '2024-01-01',
            'dasar_hukum' => 'PMK 168/2023 Pasal 12 ayat (3)',
            'catatan' => 'DPP PPh 21 honor bukan pegawai = 50% bruto',
        ],
        [
            'jenis' => 'pph23_jasa_persen',
            'nilai' => 2.0,
            'satuan' => 'persen',
            'tanggal_efektif' => '2009-01-01',
            'dasar_hukum' => 'UU PPh Pasal 23 ayat (1) huruf c; PMK 141/2015',
            'catatan' => 'Jasa teknik/management/konsultan dll.',
        ],
        [
            'jenis' => 'pph23_sewa_harta_persen',
            'nilai' => 2.0,
            'satuan' => 'persen',
            'tanggal_efektif' => '2009-01-01',
            'dasar_hukum' => 'UU PPh Pasal 23 ayat (1) huruf c angka 1',
            'catatan' => 'Sewa harta selain tanah/bangunan',
        ],
        [
            'jenis' => 'pph23_bunga_royalti_persen',
            'nilai' => 15.0,
            'satuan' => 'persen',
            'tanggal_efektif' => '2009-01-01',
            'dasar_hukum' => 'UU PPh Pasal 23 ayat (1) huruf a',
            'catatan' => 'Bunga, royalti, hadiah ke badan; bunga ke koperasi lain',
        ],
        [
            'jenis' => 'pph23_tanpa_npwp_faktor',
            'nilai' => 2.0,
            'satuan' => 'rasio',
            'tanggal_efektif' => '2009-01-01',
            'dasar_hukum' => 'UU PPh Pasal 23 ayat (1a)',
            'catatan' => 'Tarif dikali 2 bila lawan tidak ber-NPWP',
        ],
        [
            'jenis' => 'pph4_2_sewa_tanah_bangunan_persen',
            'nilai' => 10.0,
            'satuan' => 'persen',
            'tanggal_efektif' => '2017-03-01',
            'dasar_hukum' => 'PP 34/2017 Pasal 2',
            'catatan' => 'Final 10% dari bruto termasuk service charge',
        ],
        [
            'jenis' => 'pph4_2_bunga_simpanan_persen',
            'nilai' => 10.0,
            'satuan' => 'persen',
            'tanggal_efektif' => '2009-01-01',
            'dasar_hukum' => 'PP 15/2009 Pasal 2; PMK 112/PMK.03/2010',
            'catatan' => 'Bunga simpanan anggota di atas batas bebas',
        ],
        [
            'jenis' => 'pph4_2_bunga_simpanan_bebas_rupiah',
            'nilai' => 240000,
            'satuan' => 'rupiah',
            'tanggal_efektif' => '2009-01-01',
            'dasar_hukum' => 'PP 15/2009 Pasal 2',
            'catatan' => 'Batas bunga simpanan per bulan yang tidak dipotong (bukti 0% tetap dibuat)',
        ],
        [
            'jenis' => 'pph26_persen',
            'nilai' => 20.0,
            'satuan' => 'persen',
            'tanggal_efektif' => '2009-01-01',
            'dasar_hukum' => 'UU PPh Pasal 26 ayat (1)',
            'catatan' => 'Pembayaran ke pihak luar negeri; treaty dapat menurunkan',
        ],
    ],
];
