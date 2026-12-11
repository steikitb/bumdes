<?php
// DRAF RISET R-01 — data rezim PPh; belum dipakai runtime.
// Sumber: PP 20/2026, PP 55/2022, UU 7/2021, UU 36/2008, PMK 164/2023.
// Angka final wajib pindah ke tabel parameter_pajak bertanggal setelah G-1.
return [
    'versi' => 'draf-2026-12-12',
    'status' => 'menunggu-g1',
    'pph_badan' => [
        'tarif' => 0.22,
        'dasar_hukum' => 'UU 7/2021 Pasal 17 ayat (1) huruf b',
        'berlaku_sejak' => '2022-01-01',
    ],
    'pasal_31e' => [
        'batas_peredaran_bruto' => 50000000000,
        'bagian_peredaran_difasilitasi' => 4800000000,
        'pengurangan_tarif' => 0.50,
        'dasar_hukum' => 'UU 36/2008 Pasal 31E; SE-02/PJ/2015',
        'sifat' => 'wajib, bukan pilihan',
    ],
    'pph_final_umkm' => [
        'tarif' => 0.005,
        'batas_peredaran_bruto' => 4800000000,
        'dasar_hukum' => 'PP 20/2026 Pasal 56-58',
        'berlaku_sejak' => '2026-04-22',
        'subjek' => ['orang_pribadi', 'perseroan_perorangan', 'koperasi'],
        'koperasi_jangka_tahun' => 4,
        'koperasi_transisi' => [
            'syarat' => 'terdaftar sebelum 2026-04-22; periode final berakhir TP 2024-2029',
            'final_sampai' => 2029,
            'dasar_hukum' => 'PP 20/2026 Pasal II angka 1 huruf b',
        ],
        'setor' => 'tanggal 15 bulan berikutnya',
        'lapor' => 'tanggal 20 bulan berikutnya (SPT Masa PPh Unifikasi)',
        'dasar_hukum_setor_lapor' => 'PMK 164/2023 Pasal 7',
    ],
    'pilihan_tarif_umum' => [
        'pemberitahuan' => 'paling lambat akhir tahun pajak; berlaku tahun pajak berikutnya',
        'wp_baru' => 'saat mendaftar; berlaku tahun pajak terdaftar',
        'dasar_hukum' => 'PMK 164/2023 Pasal 5',
    ],
    // Data awal tabel parameter_pajak. Runtime membaca tabel, bukan array ini.
    'parameter_bawaan' => [
        ['jenis' => 'pph_badan_tarif', 'nilai' => 0.25, 'satuan' => 'persen', 'tanggal_efektif' => '2009-01-01', 'dasar_hukum' => 'UU 36/2008 Pasal 17 ayat (1) huruf b', 'catatan' => 'Tarif lama'],
        ['jenis' => 'pph_badan_tarif', 'nilai' => 0.22, 'satuan' => 'persen', 'tanggal_efektif' => '2020-01-01', 'dasar_hukum' => 'Perppu 1/2020', 'catatan' => 'TP 2020-2021'],
        ['jenis' => 'pph_badan_tarif', 'nilai' => 0.22, 'satuan' => 'persen', 'tanggal_efektif' => '2022-01-01', 'dasar_hukum' => 'UU 7/2021 Pasal 17 ayat (1) huruf b', 'catatan' => 'TP 2022+'],
        ['jenis' => 'pph_31e_batas_peredaran', 'nilai' => 50000000000, 'satuan' => 'rupiah', 'tanggal_efektif' => '2009-01-01', 'dasar_hukum' => 'UU 36/2008 Pasal 31E', 'catatan' => 'Batas maksimal peredaran'],
        ['jenis' => 'pph_31e_bagian_peredaran', 'nilai' => 4800000000, 'satuan' => 'rupiah', 'tanggal_efektif' => '2009-01-01', 'dasar_hukum' => 'UU 36/2008 Pasal 31E', 'catatan' => 'Bagian yang difasilitasi'],
        ['jenis' => 'pph_31e_pengurang_tarif', 'nilai' => 0.50, 'satuan' => 'rasio', 'tanggal_efektif' => '2009-01-01', 'dasar_hukum' => 'UU 36/2008 Pasal 31E', 'catatan' => 'Pengurangan 50%'],
        ['jenis' => 'pph_final_tarif', 'nilai' => 0.005, 'satuan' => 'persen', 'tanggal_efektif' => '2022-01-01', 'dasar_hukum' => 'PP 55/2022 Pasal 56 ayat (2); PP 20/2026', 'catatan' => 'Final UMKM'],
        ['jenis' => 'pph_final_batas_peredaran', 'nilai' => 4800000000, 'satuan' => 'rupiah', 'tanggal_efektif' => '2022-01-01', 'dasar_hukum' => 'PP 20/2026 Pasal 57 ayat (1)', 'catatan' => 'Ambang final'],
        ['jenis' => 'pph_final_koperasi_jangka_tahun', 'nilai' => 4, 'satuan' => 'tahun', 'tanggal_efektif' => '2026-04-22', 'dasar_hukum' => 'PP 20/2026 Pasal 57 ayat (2) huruf f', 'catatan' => '4 tahun pajak'],
        ['jenis' => 'pph_final_pp20_berlaku_tahun', 'nilai' => 2026, 'satuan' => 'tahun', 'tanggal_efektif' => '2026-04-22', 'dasar_hukum' => 'PP 20/2026 Pasal II angka 2', 'catatan' => 'PP berlaku 22 Apr 2026'],
        ['jenis' => 'pph_final_transisi_mulai_tahun', 'nilai' => 2025, 'satuan' => 'tahun', 'tanggal_efektif' => '2026-04-22', 'dasar_hukum' => 'PP 20/2026 Pasal II angka 1 huruf b', 'catatan' => 'Final transisi mulai TP 2025'],
        ['jenis' => 'pph_final_transisi_periode_akhir_min', 'nilai' => 2024, 'satuan' => 'tahun', 'tanggal_efektif' => '2026-04-22', 'dasar_hukum' => 'PP 20/2026 Pasal II angka 1 huruf b', 'catatan' => 'Periode lama berakhir TP 2024-2029'],
        ['jenis' => 'pph_final_transisi_koperasi_sampai', 'nilai' => 2029, 'satuan' => 'tahun', 'tanggal_efektif' => '2026-04-22', 'dasar_hukum' => 'PP 20/2026 Pasal II angka 1 huruf b', 'catatan' => 'Transisi koperasi lama'],
    ],
];
