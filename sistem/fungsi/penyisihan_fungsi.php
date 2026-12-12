<?php
// [T-05] Bucket & tarif penyisihan piutang terkonfigurasi.
// Bucket/tarif koperasi adalah kebijakan internal (R-05 §2), jadi seluruhnya
// hidup di tabel parameter_penyisihan bertanggal — bukan literal di proses.
// Tabel kosong berarti kebijakan belum ada: fungsi menolak menghitung, tidak
// memakai default yang tidak disetujui.

function entitasModeSekarang() {
    if (defined('MODE_ENTITAS')) {
        return (string)MODE_ENTITAS;
    }
    $baris = query("SELECT pengaturan_value FROM pengaturan WHERE pengaturan_key = 'mode_entitas'");
    return !empty($baris) ? (string)$baris[0]['pengaturan_value'] : 'Koperasi';
}

function tanggalParameterPenyisihan($entitas, $tanggal) {
    $tanggal = substr((string)$tanggal, 0, 10);
    $baris = query(
        "SELECT MAX(tanggal_efektif) AS t FROM parameter_penyisihan
         WHERE entitas = ? AND tanggal_efektif <= ?",
        [$entitas, $tanggal]
    );
    if (!empty($baris[0]['t'])) {
        return $baris[0]['t'];
    }
    $awal = query(
        "SELECT MIN(tanggal_efektif) AS t FROM parameter_penyisihan WHERE entitas = ?",
        [$entitas]
    );
    return !empty($awal[0]['t']) ? $awal[0]['t'] : null;
}

function parameterPenyisihanBerlaku($entitas = null, $tanggal = null) {
    $entitas = $entitas ?: entitasModeSekarang();
    $tanggal = substr((string)($tanggal ?: date('Y-m-d')), 0, 10);
    $tanggalBerlaku = tanggalParameterPenyisihan($entitas, $tanggal);
    if ($tanggalBerlaku === null) {
        return [];
    }
    return query(
        "SELECT * FROM parameter_penyisihan
         WHERE entitas = ? AND tanggal_efektif = ?
         ORDER BY batas_bawah_hari ASC",
        [$entitas, $tanggalBerlaku]
    );
}

function validasiParameterPenyisihan(array $baris) {
    $galat = [];
    if (empty($baris)) {
        return ['ok' => false, 'galat' => ['tabel penyisihan kosong']];
    }
    $urut = $baris;
    usort($urut, function ($a, $b) {
        return (int)($a['batas_bawah_hari'] ?? 0) <=> (int)($b['batas_bawah_hari'] ?? 0);
    });
    $sebelumnya = null;
    foreach ($urut as $i => $row) {
        $label = trim((string)($row['label'] ?? ''));
        if ($label === '') {
            $galat[] = 'label bucket wajib diisi';
        }
        if (!isset($row['batas_bawah_hari']) || !is_numeric($row['batas_bawah_hari']) || (int)$row['batas_bawah_hari'] < 0) {
            $galat[] = 'batas_bawah_hari harus bilangan >= 0';
        }
        if (isset($row['batas_atas_hari']) && $row['batas_atas_hari'] !== null && $row['batas_atas_hari'] !== ''
            && (!is_numeric($row['batas_atas_hari']) || (int)$row['batas_atas_hari'] < (int)$row['batas_bawah_hari'])) {
            $galat[] = 'batas_atas_hari harus >= batas_bawah_hari';
        }
        if (!isset($row['tarif_persen']) || !is_numeric($row['tarif_persen']) || (float)$row['tarif_persen'] < 0 || (float)$row['tarif_persen'] > 100) {
            $galat[] = 'tarif_persen harus 0-100';
        }
        if ($i === 0 && (int)$row['batas_bawah_hari'] !== 0) {
            $galat[] = 'bucket pertama harus mulai dari hari 0';
        }
        if ($sebelumnya !== null) {
            $atasSebelumnya = $sebelumnya['batas_atas_hari'] ?? null;
            if ($atasSebelumnya === null || $atasSebelumnya === '') {
                $galat[] = 'hanya bucket terakhir yang boleh tanpa batas atas';
            } elseif ((int)$row['batas_bawah_hari'] !== (int)$atasSebelumnya + 1) {
                $galat[] = 'bucket harus bersambung tanpa celah/tumpang tindih';
            }
        }
        $sebelumnya = $row;
    }
    $terakhir = end($urut);
    if ($terakhir['batas_atas_hari'] !== null && $terakhir['batas_atas_hari'] !== '') {
        $galat[] = 'bucket terakhir harus terbuka (tanpa batas atas)';
    }
    return ['ok' => empty($galat), 'galat' => array_values(array_unique($galat))];
}

function bucketPenyisihanHari($hari, $entitas = null, $tanggal = null) {
    $hari = (int)$hari;
    if ($hari < 0) {
        throw new Exception('Hari tunggakan tidak boleh negatif.');
    }
    $baris = parameterPenyisihanBerlaku($entitas, $tanggal);
    if (empty($baris)) {
        return ['status' => 'kebijakan_belum_ada', 'bucket' => null];
    }
    foreach ($baris as $row) {
        $bawah = (int)$row['batas_bawah_hari'];
        $atas = ($row['batas_atas_hari'] === null || $row['batas_atas_hari'] === '') ? null : (int)$row['batas_atas_hari'];
        if ($hari >= $bawah && ($atas === null || $hari <= $atas)) {
            return ['status' => 'ok', 'bucket' => $row];
        }
    }
    return ['status' => 'tidak_terpetakan', 'bucket' => null];
}

function hitungPenyisihanDariUmur(array $piutang, $entitas = null, $tanggal = null) {
    $entitas = $entitas ?: entitasModeSekarang();
    $tanggal = substr((string)($tanggal ?: date('Y-m-d')), 0, 10);
    $baris = parameterPenyisihanBerlaku($entitas, $tanggal);
    if (empty($baris)) {
        return [
            'status' => 'kebijakan_belum_ada',
            'entitas' => $entitas,
            'kelompok' => [],
            'total_saldo' => 0.0,
            'total_penyisihan' => 0.0,
            'keterangan' => 'Bucket/tarif penyisihan belum disetujui; isi parameter_penyisihan dulu.',
        ];
    }
    $periksa = validasiParameterPenyisihan($baris);
    if (!$periksa['ok']) {
        return [
            'status' => 'konfigurasi_tidak_valid',
            'entitas' => $entitas,
            'kelompok' => [],
            'total_saldo' => 0.0,
            'total_penyisihan' => 0.0,
            'galat' => $periksa['galat'],
        ];
    }

    $kelompok = [];
    foreach ($baris as $row) {
        $kelompok[(int)$row['batas_bawah_hari']] = [
            'label' => (string)$row['label'],
            'batas_bawah_hari' => (int)$row['batas_bawah_hari'],
            'batas_atas_hari' => ($row['batas_atas_hari'] === null || $row['batas_atas_hari'] === '') ? null : (int)$row['batas_atas_hari'],
            'tarif_persen' => (float)$row['tarif_persen'],
            'saldo' => 0.0,
            'penyisihan' => 0.0,
        ];
    }

    foreach ($piutang as $item) {
        $saldo = (float)($item['saldo'] ?? 0);
        if ($saldo < 0) {
            throw new Exception('Saldo piutang tidak boleh negatif.');
        }
        if ($saldo == 0.0) {
            continue;
        }
        $hasilBucket = bucketPenyisihanHari((int)($item['hari_tunggak'] ?? 0), $entitas, $tanggal);
        if ($hasilBucket['status'] !== 'ok') {
            return [
                'status' => 'tidak_terpetakan',
                'entitas' => $entitas,
                'kelompok' => [],
                'total_saldo' => 0.0,
                'total_penyisihan' => 0.0,
                'keterangan' => 'Ada hari tunggakan yang tidak masuk bucket mana pun.',
            ];
        }
        $kunci = (int)$hasilBucket['bucket']['batas_bawah_hari'];
        $kelompok[$kunci]['saldo'] = round($kelompok[$kunci]['saldo'] + $saldo, 2);
    }

    $totalSaldo = 0.0;
    $totalPenyisihan = 0.0;
    foreach ($kelompok as $kunci => $row) {
        $nilai = round($row['saldo'] * $row['tarif_persen'] / 100, 2);
        $kelompok[$kunci]['penyisihan'] = $nilai;
        $totalSaldo += $row['saldo'];
        $totalPenyisihan += $nilai;
    }

    return [
        'status' => 'ok',
        'entitas' => $entitas,
        'tanggal' => $tanggal,
        'dasar' => (string)($baris[0]['dasar'] ?? 'kebijakan'),
        'kelompok' => array_values($kelompok),
        'total_saldo' => round($totalSaldo, 2),
        'total_penyisihan' => round($totalPenyisihan, 2),
    ];
}

function simpanParameterPenyisihan($entitas, $tanggalEfektif, array $baris, $dasar = 'kebijakan', $dasarHukum = null) {
    $entitas = trim((string)$entitas);
    if ($entitas === '') {
        throw new Exception('Entitas wajib diisi.');
    }
    $tanggalEfektif = trim((string)$tanggalEfektif);
    $dt = DateTime::createFromFormat('Y-m-d', $tanggalEfektif);
    if (!$dt || $dt->format('Y-m-d') !== $tanggalEfektif) {
        throw new Exception('Tanggal efektif wajib berformat tahun-bulan-tanggal.');
    }
    if (!in_array($dasar, ['kebijakan', 'diatur'], true)) {
        throw new Exception('Dasar penyisihan harus kebijakan atau diatur.');
    }
    $periksa = validasiParameterPenyisihan($baris);
    if (!$periksa['ok']) {
        throw new Exception('Parameter penyisihan tidak valid: ' . implode('; ', $periksa['galat']));
    }

    usort($baris, function ($a, $b) {
        return (int)$a['batas_bawah_hari'] <=> (int)$b['batas_bawah_hari'];
    });

    $koneksi = getKoneksi();
    db_begin_transaction($koneksi);
    try {
        eksekusi(
            "DELETE FROM parameter_penyisihan WHERE entitas = ? AND tanggal_efektif = ?",
            [$entitas, $tanggalEfektif]
        );
        foreach ($baris as $row) {
            eksekusi(
                "INSERT INTO parameter_penyisihan
                 (entitas, label, batas_bawah_hari, batas_atas_hari, tarif_persen, tanggal_efektif, dasar, dasar_hukum, keterangan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $entitas,
                    trim((string)$row['label']),
                    (int)$row['batas_bawah_hari'],
                    ($row['batas_atas_hari'] === null || $row['batas_atas_hari'] === '') ? null : (int)$row['batas_atas_hari'],
                    (float)$row['tarif_persen'],
                    $tanggalEfektif,
                    $dasar,
                    $dasarHukum,
                    isset($row['keterangan']) ? (string)$row['keterangan'] : null,
                ]
            );
        }
        db_commit($koneksi);
    } catch (Exception $e) {
        db_rollback($koneksi);
        throw $e;
    }
    return count($baris);
}
