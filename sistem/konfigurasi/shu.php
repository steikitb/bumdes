<?php
// [T-06] Parameter pos & porsi SHU. Komposisi SHU adalah keputusan RAT
// (UU 25/1992 Pasal 45); nilai di bawah hanya default form yang ditandai
// final=0 sampai G-3. Angka tidak boleh hidup di logika.
return [
    'default_pos' => [
        ['nama' => 'Cadangan', 'persen' => 25.0, 'urutan' => 1],
        ['nama' => 'Dana Pengurus', 'persen' => 10.0, 'urutan' => 2],
        ['nama' => 'Dana Sosial', 'persen' => 25.0, 'urutan' => 3],
        ['nama' => 'Jasa Anggota', 'persen' => 40.0, 'urutan' => 4],
    ],
    'toleransi_total' => 0.005,
    'catatan' => 'Default form 25/10/25/40 (R-06); belum final, menunggu keputusan RAT (G-3).',
];
