<?php
// [PERBAIKAN A-06] Parameter bunga/imbalan bertanggal efektif.
// Nilai yang dipakai adalah baris terbaru dengan tanggal_efektif <= tanggal peristiwa,
// sehingga transaksi lama tetap memakai tarif yang berlaku saat itu.
function parameterBungaBerlaku($jenis, $tanggal = null) {
    $tanggal = substr((string)($tanggal ?: date('Y-m-d')), 0, 10);
    $baris = query(
        "SELECT nilai_persen FROM parameter_bunga
         WHERE jenis = ? AND tanggal_efektif <= ?
         ORDER BY tanggal_efektif DESC, id DESC LIMIT 1",
        [$jenis, $tanggal]
    );
    if (!empty($baris)) {
        return (float)$baris[0]['nilai_persen'];
    }
    $peta = [
        'bunga_pinjaman_anggota' => ['batas_bunga_pinjaman_persen', 24.0],
        'imbalan_simpanan' => ['batas_imbalan_simpanan_persen', 9.0],
    ];
    if (!isset($peta[$jenis])) {
        throw new Exception('Jenis parameter bunga tidak dikenal.');
    }
    [$kunci, $bawaan] = $peta[$jenis];
    $aturan = query("SELECT pengaturan_value FROM pengaturan WHERE pengaturan_key = ?", [$kunci]);
    if (!empty($aturan) && $aturan[0]['pengaturan_value'] !== '') {
        return (float)$aturan[0]['pengaturan_value'];
    }
    return (float)$bawaan;
}

function simpanParameterBunga($jenis, $nilai, $tanggalEfektif, $keterangan = '') {
    if (!in_array($jenis, ['bunga_pinjaman_anggota', 'imbalan_simpanan'], true)) {
        throw new Exception('Jenis parameter tidak dikenal.');
    }
    $nilai = (float)$nilai;
    if ($nilai < 0 || $nilai > 100) {
        throw new Exception('Nilai persen harus antara 0 dan 100.');
    }
    $tanggalEfektif = trim((string)$tanggalEfektif);
    $dt = DateTime::createFromFormat('Y-m-d', $tanggalEfektif);
    if (!$dt || $dt->format('Y-m-d') !== $tanggalEfektif) {
        throw new Exception('Tanggal efektif wajib berformat tahun-bulan-tanggal.');
    }
    eksekusi(
        "INSERT INTO parameter_bunga (jenis, nilai_persen, tanggal_efektif, keterangan)
         VALUES (?, ?, ?, ?)
         ON CONFLICT(jenis, tanggal_efektif) DO UPDATE SET
             nilai_persen = excluded.nilai_persen,
             keterangan = excluded.keterangan",
        [$jenis, $nilai, $tanggalEfektif, trim((string)$keterangan)]
    );
    return true;
}

function riwayatParameterBunga($jenis, $batas = 12) {
    return query(
        "SELECT nilai_persen, tanggal_efektif, keterangan
         FROM parameter_bunga WHERE jenis = ?
         ORDER BY tanggal_efektif DESC, id DESC LIMIT " . (int)$batas,
        [$jenis]
    );
}
