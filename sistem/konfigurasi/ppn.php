<?php
// DRAF RISET R-03 — parameter PPN; belum dipakai runtime.
// Sumber: PMK 131/2024, PMK 11/2025 s.t.d.d PMK 53/2025, PMK 197/2013, PMK 164/2023, PP 49/2022.
// Angka final wajib pindah ke tabel parameter_pajak bertanggal setelah K-3/K-4 dan G-1.
return [
    'versi' => 'draf-2026-12-12',
    'status' => 'menunggu-k3-k4',
    'tarif' => [
        'formal' => 0.12,
        'dpp_nilai_lain' => 11 / 12,
        'efektif_non_mewah' => 0.11,
        'mewah' => 0.12,
        'berlaku_sejak' => '2025-01-01',
        'dasar_hukum' => 'PMK 131/2024 Pasal 2-3; PMK 11/2025',
    ],
    'pkp' => [
        'batas_peredaran_bruto' => 4800000000,
        'dasar_hukum' => 'PMK 197/PMK.03/2013 Pasal 1 dan 4',
        'pendaftaran' => 'paling lambat akhir tahun buku saat omzet melewati batas',
        'dasar_hukum_pendaftaran' => 'PMK 164/2023 Pasal 17 ayat (3)',
        'mulai_kewajiban' => 'Masa Pajak pertama tahun buku berikutnya',
        'dasar_hukum_mulai' => 'PMK 164/2023 Pasal 18',
    ],
    'kode_faktur' => [
        'dpp_nilai_lain' => '04',
        'dibebaskan' => '08',
        'mewah' => '01',
        'dasar_hukum' => 'PER-11/PJ/2025; PER-1/PJ/2025',
    ],
    'batas_waktu' => [
        'setor_ppn' => 'akhir bulan berikutnya',
        'lapor_spt_ppn' => 'akhir bulan berikutnya',
        'upload_efaktur' => 'tanggal 20 bulan berikutnya',
        'dasar_hukum' => 'PMK 81/2024 s.t.d.d PMK 1/2026; PER-11/PJ/2025 Pasal 44',
    ],
    // Data awal tabel parameter_pajak. Runtime membaca tabel, bukan array ini.
    'parameter_bawaan' => [
        ['jenis' => 'ppn_tarif', 'nilai' => 0.12, 'satuan' => 'persen', 'tanggal_efektif' => '2025-01-01', 'dasar_hukum' => 'PMK 131/2024 Pasal 2-3', 'catatan' => 'Tarif formal'],
        ['jenis' => 'ppn_dpp_nilai_lain', 'nilai' => 11 / 12, 'satuan' => 'rasio', 'tanggal_efektif' => '2025-01-01', 'dasar_hukum' => 'PMK 131/2024 Pasal 3 ayat (3)', 'catatan' => 'DPP non-mewah'],
        ['jenis' => 'ppn_batas_pkp', 'nilai' => 4800000000, 'satuan' => 'rupiah', 'tanggal_efektif' => '2014-01-01', 'dasar_hukum' => 'PMK 197/PMK.03/2013 Pasal 1 dan 4', 'catatan' => 'Ambang PKP'],
    ],
];
