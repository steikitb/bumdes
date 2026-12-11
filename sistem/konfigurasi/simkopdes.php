<?php
// Pemetaan ekspor generik untuk SIMKOPDES/ODS. Format impor resmi SIMKOPDES
// tidak dipublikasikan; berkas ini mendefinisikan kolom yang bisa diisi aplikasi
// dan periode pelaporan, bukan menggantikan formulir Dinas.
return [
    'catatan' => 'Format resmi belum publik; minta skema impor ke Dinas/Helpdesk SIMKOPDES sebelum memakai sebagai lampiran resmi.',
    'profil' => [
        ['kolom' => 'nama_koperasi', 'label' => 'Nama Koperasi'],
        ['kolom' => 'nomor_badan_hukum', 'label' => 'Nomor Badan Hukum'],
        ['kolom' => 'alamat', 'label' => 'Alamat'],
        ['kolom' => 'mode_entitas', 'label' => 'Mode Entitas'],
        ['kolom' => 'jumlah_anggota_aktif', 'label' => 'Jumlah Anggota Aktif'],
        ['kolom' => 'jumlah_pengurus', 'label' => 'Jumlah Pengurus'],
        ['kolom' => 'jumlah_pengawas', 'label' => 'Jumlah Pengawas'],
        ['kolom' => 'jumlah_unit_usaha', 'label' => 'Jumlah Unit Usaha'],
        ['kolom' => 'aset', 'label' => 'Aset'],
        ['kolom' => 'liabilitas', 'label' => 'Liabilitas'],
        ['kolom' => 'ekuitas', 'label' => 'Ekuitas'],
        ['kolom' => 'volume_usaha', 'label' => 'Volume Usaha (Pendapatan)'],
        ['kolom' => 'shu', 'label' => 'Sisa Hasil Usaha'],
    ],
    'keragaan' => [
        ['kolom' => 'periode_mulai', 'label' => 'Periode Mulai'],
        ['kolom' => 'periode_selesai', 'label' => 'Periode Selesai'],
        ['kolom' => 'anggota_aktif', 'label' => 'Anggota Aktif'],
        ['kolom' => 'anggota_baru', 'label' => 'Anggota Baru'],
        ['kolom' => 'simpanan_pokok', 'label' => 'Simpanan Pokok'],
        ['kolom' => 'simpanan_wajib', 'label' => 'Simpanan Wajib'],
        ['kolom' => 'simpanan_sukarela', 'label' => 'Simpanan Sukarela'],
        ['kolom' => 'pinjaman_diberikan', 'label' => 'Pinjaman Diberikan (Periode)'],
        ['kolom' => 'pinjaman_dibayar', 'label' => 'Pokok Pinjaman Dibayar (Periode)'],
        ['kolom' => 'pinjaman_outstanding', 'label' => 'Pinjaman Outstanding'],
        ['kolom' => 'aset', 'label' => 'Aset'],
        ['kolom' => 'liabilitas', 'label' => 'Liabilitas'],
        ['kolom' => 'ekuitas', 'label' => 'Ekuitas'],
        ['kolom' => 'pendapatan', 'label' => 'Pendapatan (Periode)'],
        ['kolom' => 'beban', 'label' => 'Beban (Periode)'],
        ['kolom' => 'shu', 'label' => 'SHU (Periode)'],
    ],
    'periode' => [
        'TW1' => ['label' => 'Triwulan I', 'mulai' => '-01-01', 'selesai' => '-03-31'],
        'TW2' => ['label' => 'Triwulan II', 'mulai' => '-04-01', 'selesai' => '-06-30'],
        'TW3' => ['label' => 'Triwulan III', 'mulai' => '-07-01', 'selesai' => '-09-30'],
        'TW4' => ['label' => 'Triwulan IV', 'mulai' => '-10-01', 'selesai' => '-12-31'],
        'SEM1' => ['label' => 'Semester I', 'mulai' => '-01-01', 'selesai' => '-06-30'],
        'SEM2' => ['label' => 'Semester II', 'mulai' => '-07-01', 'selesai' => '-12-31'],
        'TAHUN' => ['label' => 'Tahun Buku', 'mulai' => '-01-01', 'selesai' => '-12-31'],
    ],
];
