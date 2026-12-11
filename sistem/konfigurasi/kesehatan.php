<?php
// Parameter penilaian kesehatan koperasi. Angka dan ambang hanya boleh hidup di
// berkas ini, bukan di fungsi atau tampilan.
// Sumber utama:
// - Peraturan Deputi Bidang Pengawasan Kemenkop UKM No. 06/Per/Dep.6/IV/2016
//   (pedoman kuantitatif 7 aspek, Lampiran I tabel 1-23).
// - Petunjuk Teknis Deputi Bidang Perkoperasian No. 15 Tahun 2021 tentang
//   Pedoman Kertas Kerja Pemeriksaan Kesehatan Koperasi (4 aspek 30/15/40/15).
return [
    'predikat' => [
        ['min' => 80.00, 'nama' => 'Sehat'],
        ['min' => 66.00, 'nama' => 'Cukup Sehat'],
        ['min' => 51.00, 'nama' => 'Dalam Pengawasan'],
        ['min' => 0.00, 'nama' => 'Dalam Pengawasan Khusus'],
    ],

    'perdep_2016' => [
        'nama' => 'Peraturan Deputi Bidang Pengawasan Kemenkop UKM No. 06/Per/Dep.6/IV/2016',
        'tanggal' => '2016-04-19',
        'status' => 'pedoman kuantitatif terakhir yang terbit lengkap; dasar hukumnya (Permenkop 15/2015) dicabut Permenkop 8/2023, praktik lapangan memakai Juknis 15/2021',
        'aspek' => [
            'permodalan' => ['label' => 'Permodalan', 'bobot' => 15],
            'kualitas_aktiva_produktif' => ['label' => 'Kualitas Aktiva Produktif', 'bobot' => 25],
            'manajemen' => ['label' => 'Manajemen', 'bobot' => 15],
            'efisiensi' => ['label' => 'Efisiensi', 'bobot' => 10],
            'likuiditas' => ['label' => 'Likuiditas', 'bobot' => 15],
            'kemandirian_pertumbuhan' => ['label' => 'Kemandirian dan Pertumbuhan', 'bobot' => 10],
            'jatidiri' => ['label' => 'Jatidiri Koperasi', 'bobot' => 10],
        ],
        // tipe 'band'  : daftar [min, max, min_inklusif, max_inklusif, nilai], dicocokkan berurutan.
        // tipe 'naik10': nilai = min(100, ceil(rasio/10)*10) untuk rasio > 0.
        // tipe 'manajemen': dinilai dari jumlah jawaban "ya" (lihat bagian manajemen).
        'komponen' => [
            '1.1' => [
                'aspek' => 'permodalan',
                'label' => 'Rasio Modal Sendiri terhadap Total Aset',
                'bobot' => 6,
                'rumus' => 'modal_sendiri / total_aset * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 0, false, true, 0],
                    [0, 20, false, true, 25],
                    [20, 40, false, true, 50],
                    [40, 60, false, true, 100],
                    [60, 80, false, true, 50],
                    [80, 100, false, true, 25],
                    [100, null, false, false, 0],
                ],
            ],
            '1.2' => [
                'aspek' => 'permodalan',
                'label' => 'Rasio Modal Sendiri terhadap Pinjaman Diberikan yang Berisiko',
                'bobot' => 6,
                'rumus' => 'modal_sendiri / pinjaman_berisiko * 100',
                'tipe' => 'naik10',
            ],
            '1.3' => [
                'aspek' => 'permodalan',
                'label' => 'Rasio Kecukupan Modal Sendiri',
                'bobot' => 3,
                'rumus' => 'modal_tertimbang / atmr * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 4, false, false, 0],
                    [4, 6, true, false, 50],
                    [6, 8, true, false, 75],
                    [8, null, true, false, 100],
                ],
            ],
            '2.1' => [
                'aspek' => 'kualitas_aktiva_produktif',
                'label' => 'Rasio Volume Pinjaman pada Anggota terhadap Volume Pinjaman',
                'bobot' => 10,
                'rumus' => 'pinjaman_anggota / volume_pinjaman * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 25, false, false, 0],
                    [25, 50, true, true, 50],
                    [50, 75, false, true, 75],
                    [75, null, false, false, 100],
                ],
            ],
            '2.2' => [
                'aspek' => 'kualitas_aktiva_produktif',
                'label' => 'Rasio Risiko Pinjaman Bermasalah terhadap Pinjaman yang Diberikan',
                'bobot' => 5,
                'rumus' => '((0,5 * pinjaman_kurang_lancar) + (0,75 * pinjaman_diragukan) + pinjaman_macet) / pinjaman_diberikan * 100',
                'tipe' => 'band',
                'band' => [
                    [45, null, true, false, 0],
                    [40, 45, true, false, 10],
                    [30, 40, true, false, 20],
                    [20, 30, true, false, 40],
                    [10, 20, true, false, 60],
                    [0, 10, false, false, 80],
                    [0, 0, true, true, 100],
                ],
            ],
            '2.3' => [
                'aspek' => 'kualitas_aktiva_produktif',
                'label' => 'Rasio Cadangan Risiko terhadap Pinjaman Bermasalah',
                'bobot' => 5,
                'rumus' => 'cadangan_risiko / pinjaman_bermasalah * 100',
                'tipe' => 'naik10',
            ],
            '2.4' => [
                'aspek' => 'kualitas_aktiva_produktif',
                'label' => 'Rasio Pinjaman yang Berisiko terhadap Pinjaman yang Diberikan',
                'bobot' => 5,
                'rumus' => 'pinjaman_berisiko_total / pinjaman_diberikan * 100',
                'tipe' => 'band',
                'band' => [
                    [30, null, false, false, 25],
                    [25, 30, false, true, 50],
                    [20, 25, false, true, 75],
                    [null, 20, false, true, 100],
                ],
            ],
            '4.1' => [
                'aspek' => 'efisiensi',
                'label' => 'Rasio Beban Operasi Anggota terhadap Partisipasi Bruto',
                'bobot' => 4,
                'rumus' => 'beban_operasi_anggota / partisipasi_bruto * 100',
                'tipe' => 'band',
                'band' => [
                    [100, null, true, false, 0],
                    [95, 100, true, false, 50],
                    [90, 95, true, false, 75],
                    [null, 90, false, false, 100],
                ],
            ],
            '4.2' => [
                'aspek' => 'efisiensi',
                'label' => 'Rasio Beban Usaha terhadap SHU Kotor',
                'bobot' => 4,
                'rumus' => 'beban_usaha / shu_kotor * 100',
                'tipe' => 'band',
                'band' => [
                    [80, null, false, false, 25],
                    [60, 80, false, true, 50],
                    [40, 60, false, true, 75],
                    [null, 40, false, true, 100],
                ],
            ],
            '4.3' => [
                'aspek' => 'efisiensi',
                'label' => 'Rasio Efisiensi Pelayanan',
                'bobot' => 2,
                'rumus' => 'biaya_karyawan / volume_pinjaman * 100',
                'tipe' => 'band',
                'band' => [
                    [15, null, false, false, 0],
                    [10, 15, true, true, 50],
                    [5, 10, true, false, 75],
                    [null, 5, false, false, 100],
                ],
            ],
            '5.1' => [
                'aspek' => 'likuiditas',
                'label' => 'Rasio Kas dan Bank terhadap Kewajiban Lancar',
                'bobot' => 10,
                'rumus' => '(kas + bank) / kewajiban_lancar * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 10, false, true, 25],
                    [10, 15, false, true, 100],
                    [15, 20, false, true, 50],
                    [20, null, false, false, 25],
                ],
            ],
            '5.2' => [
                'aspek' => 'likuiditas',
                'label' => 'Rasio Pinjaman yang Diberikan terhadap Dana yang Diterima',
                'bobot' => 5,
                'rumus' => 'pinjaman_diberikan / dana_diterima * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 60, false, false, 25],
                    [60, 70, true, false, 50],
                    [70, 80, true, false, 75],
                    [80, null, true, false, 100],
                ],
            ],
            '6.1' => [
                'aspek' => 'kemandirian_pertumbuhan',
                'label' => 'Rentabilitas Aset',
                'bobot' => 3,
                'rumus' => 'shu_sebelum_pajak / total_aset * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 5, false, false, 25],
                    [5, 7.5, true, false, 50],
                    [7.5, 10, true, false, 75],
                    [10, null, true, false, 100],
                ],
            ],
            '6.2' => [
                'aspek' => 'kemandirian_pertumbuhan',
                'label' => 'Rentabilitas Modal Sendiri',
                'bobot' => 3,
                'rumus' => 'shu_bagian_anggota / total_modal_sendiri * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 3, false, false, 25],
                    [3, 4, true, false, 50],
                    [4, 5, true, false, 75],
                    [5, null, true, false, 100],
                ],
            ],
            '6.3' => [
                'aspek' => 'kemandirian_pertumbuhan',
                'label' => 'Kemandirian Operasional Pelayanan',
                'bobot' => 4,
                'rumus' => 'partisipasi_neto / (beban_usaha + beban_perkoperasian) * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 100, false, true, 0],
                    [100, null, false, false, 100],
                ],
            ],
            '7.1' => [
                'aspek' => 'jatidiri',
                'label' => 'Rasio Partisipasi Bruto',
                'bobot' => 7,
                'rumus' => 'partisipasi_bruto / (partisipasi_bruto + pendapatan) * 100',
                'tipe' => 'band',
                'band' => [
                    [null, 25, false, false, 25],
                    [25, 50, true, false, 50],
                    [50, 75, true, false, 75],
                    [75, null, true, false, 100],
                ],
            ],
            '7.2' => [
                'aspek' => 'jatidiri',
                'label' => 'Rasio Promosi Ekonomi Anggota (PEA)',
                'bobot' => 3,
                'rumus' => 'pea / (simpanan_pokok + simpanan_wajib) * 100, pea = meppp + shu_bagian_anggota',
                'tipe' => 'band',
                'band' => [
                    [null, 5, false, false, 0],
                    [5, 7.5, true, false, 50],
                    [7.5, 10, true, false, 75],
                    [10, null, true, false, 100],
                ],
            ],
        ],
        'manajemen' => [
            'umum' => ['label' => 'Manajemen Umum', 'jumlah_pertanyaan' => 12, 'bobot' => 3],
            'kelembagaan' => ['label' => 'Kelembagaan', 'jumlah_pertanyaan' => 6, 'bobot' => 3],
            'permodalan' => ['label' => 'Manajemen Permodalan', 'jumlah_pertanyaan' => 5, 'bobot' => 3],
            'aktiva' => ['label' => 'Manajemen Aktiva', 'jumlah_pertanyaan' => 10, 'bobot' => 3],
            'likuiditas' => ['label' => 'Manajemen Likuiditas', 'jumlah_pertanyaan' => 5, 'bobot' => 3],
        ],
    ],

    'juknis_2021' => [
        'nama' => 'Petunjuk Teknis Deputi Bidang Perkoperasian No. 15 Tahun 2021 tentang Pedoman Kertas Kerja Pemeriksaan Kesehatan Koperasi',
        'tanggal' => '2021',
        'status' => 'naskah resmi di JDIH Kemenkop doc-925 (30 Jun 2021); unduhan langsung diblokir WAF 2026-12-12, ambang rasio belum diverifikasi sehingga fungsi menerima nilai 1-4',
        'aspek' => [
            'tata_kelola' => ['label' => 'Tata Kelola', 'bobot' => 30],
            'profil_risiko' => ['label' => 'Profil Risiko', 'bobot' => 15],
            'kinerja_keuangan' => ['label' => 'Kinerja Keuangan', 'bobot' => 40],
            'permodalan' => ['label' => 'Permodalan', 'bobot' => 15],
        ],
        'indikator' => [
            'tata_kelola' => [
                'Prinsip Koperasi' => [
                    'Keanggotaan bersifat sukarela dan terbuka',
                    'Pengelolaan dilakukan secara demokratis',
                    'Pembagian SHU dilakukan secara adil sesuai jasa usaha anggota',
                    'Pemberian balas jasa yang terbatas terhadap modal',
                    'Kemandirian',
                    'Pendidikan perkoperasian',
                    'Kerjasama antar koperasi',
                ],
                'Kelembagaan' => [
                    'Legalitas badan hukum koperasi',
                    'Izin usaha simpan pinjam',
                    'Anggaran dasar',
                    'Keanggotaan',
                    'Kelengkapan organisasi',
                ],
                'Manajemen' => [
                    'Manajemen umum',
                    'Manajemen kelembagaan',
                    'Manajemen permodalan',
                    'Manajemen aset',
                    'Manajemen likuiditas',
                ],
            ],
            'profil_risiko' => [
                'Risiko Inheren - Kredit' => [
                    'Aset produktif terhadap total aset',
                    'Pinjaman yang diberikan terhadap total aset produktif',
                ],
                'Risiko Inheren - Operasional' => [
                    'Skala usaha dan struktur organisasi',
                    'Keberagaman produk dan jasa',
                ],
                'Risiko Inheren - Kepatuhan' => [
                    'Jenis, signifikansi, dan frekuensi pelanggaran',
                    'Signifikansi tindak lanjut atas temuan pelanggaran',
                ],
                'Risiko Inheren - Likuiditas' => [
                    'Aset likuid terhadap total aset',
                    'Aset likuid terhadap kewajiban jangka pendek',
                    'Komitmen pendanaan koperasi ketika dibutuhkan',
                ],
                'KPMR Kredit' => [
                    'Pengawasan oleh pengurus dan pengawas',
                    'Kebijakan, prosedur, dan limit risiko',
                    'Proses dan sistem informasi manajemen risiko',
                ],
                'KPMR Operasional' => [
                    'Pengawasan oleh pengurus dan pengawas',
                    'Kebijakan, prosedur, dan limit risiko',
                    'Proses dan sistem informasi manajemen risiko',
                ],
                'KPMR Kepatuhan' => [
                    'Pengawasan oleh pengurus dan pengawas',
                    'Kebijakan, prosedur, dan limit risiko',
                    'Proses dan sistem informasi manajemen risiko',
                ],
                'KPMR Likuiditas' => [
                    'Pengawasan oleh pengurus dan pengawas',
                    'Kebijakan, prosedur, dan limit risiko',
                    'Proses dan sistem informasi manajemen risiko',
                ],
            ],
            'kinerja_keuangan' => [
                'Rentabilitas dan Kemandirian' => [
                    'Rentabilitas aset',
                    'Rentabilitas ekuitas',
                    'Kemandirian operasional',
                ],
                'Efisiensi' => [
                    'Biaya operasional terhadap pendapatan operasional',
                    'Biaya usaha terhadap SHU kotor',
                ],
                'Kualitas Aset Produktif' => [
                    'Pinjaman pada anggota terhadap total pinjaman',
                    'Pinjaman bermasalah terhadap total pinjaman',
                    'Cadangan risiko terhadap pinjaman bermasalah',
                ],
                'Likuiditas' => [
                    'Kas dan bank terhadap kewajiban lancar',
                    'Pinjaman yang diberikan terhadap dana yang diterima',
                    'Aset lancar terhadap kewajiban jangka pendek',
                ],
                'Pertumbuhan' => [
                    'Pertumbuhan aset',
                    'Pertumbuhan dana yang diterima',
                    'Pertumbuhan ekuitas',
                    'Pertumbuhan SHU bersih',
                ],
                'Aspek Jatidiri' => [
                    'Pendapatan utama terhadap total pendapatan',
                    'SHU bersih terhadap simpanan pokok dan simpanan wajib',
                    'Partisipasi simpanan anggota',
                ],
            ],
            'permodalan' => [
                'Kecukupan Permodalan' => [
                    'Ekuitas terhadap total aset',
                    'Kecukupan modal',
                ],
                'Kecukupan Pengelolaan Permodalan' => [
                    'Modal pinjaman anggota terhadap total aset',
                    'Kewajiban jangka panjang terhadap ekuitas',
                ],
            ],
        ],
        'skala_nilai' => 4,
        // Pemetaan persentase kepatuhan (kuesioner) ke nilai 1-4; 4 = sehat.
        'pemetaan_persen' => [
            [80, 4],
            [60, 3],
            [40, 2],
            [0, 1],
        ],
        'catatan' => 'Ambang rasio keuangan per indikator belum tersedia publik; fungsi menerima nilai 1-4 dari kertas kerja. Jangan mengarang ambang.',
    ],
];
