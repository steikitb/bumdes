<?php
// [PERBAIKAN A-07] Master kontrak pinjaman pihak luar, jadwal angsuran, dan reklasifikasi
// bagian lancar. Nominal disimpan dua desimal; selisih pembulatan dibebankan ke angsuran
// terakhir agar total pokok jadwal selalu sama dengan pokok kontrak.

function daftarMetodeBungaPinjaman() {
    return [
        'flat' => 'Flat (bunga tetap dari pokok awal)',
        'efektif' => 'Efektif/anuitas (bunga dari sisa pokok)',
    ];
}

function tanggalJadwalBulanan($tanggalMulai, $ke) {
    $awal = DateTime::createFromFormat('Y-m-d', (string)$tanggalMulai);
    if (!$awal) {
        return null;
    }
    $tahun = (int)$awal->format('Y');
    $bulan = (int)$awal->format('n') + (int)$ke;
    $hari = (int)$awal->format('j');
    while ($bulan > 12) {
        $bulan -= 12;
        $tahun++;
    }
    $hariMaks = (int)date('t', mktime(0, 0, 0, $bulan, 1, $tahun));
    return sprintf('%04d-%02d-%02d', $tahun, $bulan, min($hari, $hariMaks));
}

function validasiKontrakPinjaman(array $data) {
    $metode = strtolower(trim((string)($data['metode_bunga'] ?? 'flat')));
    if (!array_key_exists($metode, daftarMetodeBungaPinjaman())) {
        throw new Exception('Metode bunga tidak dikenal.');
    }
    $rate = (float)($data['bunga_persen_tahun'] ?? 0);
    if (!is_finite($rate) || $rate < 0 || $rate > 100) {
        throw new Exception('Bunga kontrak harus antara 0 dan 100 persen per tahun.');
    }
    $jangka = (int)($data['jangka_waktu_bulan'] ?? 0);
    if ($jangka < 1 || $jangka > 600) {
        throw new Exception('Jangka waktu kontrak harus 1 sampai 600 bulan.');
    }
    $grace = (int)($data['grace_periode_bulan'] ?? 0);
    if ($grace < 0 || $grace >= $jangka) {
        throw new Exception('Masa tenggang harus 0 sampai ' . ($jangka - 1) . ' bulan.');
    }
    $pokok = (float)($data['jumlah_pokok'] ?? 0);
    if (!is_finite($pokok) || $pokok <= 0) {
        throw new Exception('Jumlah pokok kontrak harus lebih dari nol.');
    }
    $biaya = (float)($data['biaya_admin'] ?? 0);
    if (!is_finite($biaya) || $biaya < 0 || $biaya > $pokok) {
        throw new Exception('Biaya administrasi harus antara 0 dan jumlah pokok.');
    }
    $tanggal = trim((string)($data['tanggal_pinjaman'] ?? ''));
    $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
        throw new Exception('Tanggal pinjaman tidak valid.');
    }
    return [
        'metode_bunga' => $metode,
        'bunga_persen_tahun' => $rate,
        'jangka_waktu_bulan' => $jangka,
        'grace_periode_bulan' => $grace,
        'jumlah_pokok' => round($pokok, 2),
        'biaya_admin' => round($biaya, 2),
        'tanggal_pinjaman' => $tanggal,
    ];
}

function susunJadwalPinjaman($pokok, $bungaPersenTahun, $jangka, $metode, $grace, $tanggalMulai) {
    $pokok = round((float)$pokok, 2);
    $rate = (float)$bungaPersenTahun / 100 / 12;
    $sisa = $pokok;
    $angsuran = 0.0;
    $baris = [];

    for ($i = 1; $i <= $jangka; $i++) {
        if ($metode === 'flat') {
            $bunga = round($pokok * $rate, 2);
        } else {
            $bunga = round($sisa * $rate, 2);
        }

        if ($i <= $grace) {
            $pokokBulan = 0.0;
        } elseif ($metode === 'flat') {
            $bulanBayar = $jangka - $grace;
            $pokokBulan = $i === $jangka ? $sisa : round($pokok / $bulanBayar, 2);
        } else {
            if ($angsuran <= 0) {
                $bulanBayar = $jangka - $grace;
                $angsuran = $rate > 0
                    ? round($sisa * $rate / (1 - pow(1 + $rate, -$bulanBayar)), 2)
                    : round($sisa / $bulanBayar, 2);
            }
            $pokokBulan = $i === $jangka ? $sisa : round($angsuran - $bunga, 2);
        }

        if ($pokokBulan < 0) {
            $pokokBulan = 0.0;
        }
        if ($pokokBulan > $sisa) {
            $pokokBulan = $sisa;
        }
        $sisa = round($sisa - $pokokBulan, 2);
        $baris[] = [
            'angsuran_ke' => $i,
            'tanggal_jatuh_tempo' => tanggalJadwalBulanan($tanggalMulai, $i),
            'pokok' => round($pokokBulan, 2),
            'bunga' => $bunga,
            'total' => round($pokokBulan + $bunga, 2),
        ];
    }

    $selisih = round($pokok - array_sum(array_column($baris, 'pokok')), 2);
    if (abs($selisih) >= 0.01) {
        $akhir = count($baris) - 1;
        $baris[$akhir]['pokok'] = max(0.0, round($baris[$akhir]['pokok'] + $selisih, 2));
        $baris[$akhir]['total'] = round($baris[$akhir]['pokok'] + $baris[$akhir]['bunga'], 2);
    }
    return $baris;
}

function buatJadwalPinjaman($pinjamanId, array $kontrak) {
    $pinjamanId = (int)$pinjamanId;
    if ($pinjamanId <= 0) {
        throw new Exception('Pinjaman tidak valid.');
    }
    $kontrak = validasiKontrakPinjaman($kontrak);

    $dibayar = query(
        "SELECT COALESCE(SUM(pokok_dibayar), 0) AS total FROM pembayaran_pinjaman WHERE pinjaman_id = ?",
        [$pinjamanId]
    );
    if ((float)($dibayar[0]['total'] ?? 0) > 0) {
        throw new Exception('Jadwal tidak dapat disusun ulang karena sudah ada pembayaran pokok.');
    }

    $baris = susunJadwalPinjaman(
        $kontrak['jumlah_pokok'],
        $kontrak['bunga_persen_tahun'],
        $kontrak['jangka_waktu_bulan'],
        $kontrak['metode_bunga'],
        $kontrak['grace_periode_bulan'],
        $kontrak['tanggal_pinjaman']
    );

    eksekusi("DELETE FROM jadwal_angsuran_pinjaman WHERE pinjaman_id = ?", [$pinjamanId]);
    $stmt = getKoneksi()->prepare(
        "INSERT INTO jadwal_angsuran_pinjaman (pinjaman_id, angsuran_ke, tanggal_jatuh_tempo, pokok, bunga, total)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($baris as $r) {
        $stmt->execute([$pinjamanId, $r['angsuran_ke'], $r['tanggal_jatuh_tempo'], $r['pokok'], $r['bunga'], $r['total']]);
    }
    return $baris;
}

function ambilJadwalPinjaman($pinjamanId) {
    return query(
        "SELECT * FROM jadwal_angsuran_pinjaman WHERE pinjaman_id = ? ORDER BY angsuran_ke",
        [(int)$pinjamanId]
    );
}

// Pembayaran pokok dialokasikan berurutan ke angsuran paling awal (FIFO). Hasilnya dipakai
// untuk sisa pokok per angsuran dan pemisahan bagian lancar tanpa mengubah data pembayaran.
function alokasiPokokJadwal($pinjamanId) {
    $baris = ambilJadwalPinjaman($pinjamanId);
    if (empty($baris)) {
        return [];
    }
    $total = query(
        "SELECT COALESCE(SUM(pokok_dibayar), 0) AS total FROM pembayaran_pinjaman WHERE pinjaman_id = ?",
        [(int)$pinjamanId]
    );
    $sisaAlokasi = (float)($total[0]['total'] ?? 0);

    foreach ($baris as &$r) {
        $pakai = min((float)$r['pokok'], max(0.0, $sisaAlokasi));
        $pakai = round($pakai, 2);
        $r['pokok_dibayar'] = $pakai;
        $r['sisa_pokok'] = round((float)$r['pokok'] - $pakai, 2);
        $sisaAlokasi = round($sisaAlokasi - $pakai, 2);
    }
    unset($r);
    return $baris;
}

function ringkasanReklasifikasiPinjaman($pinjamanId, $perTanggal = null) {
    $perTanggal = $perTanggal ?: date('Y-m-d');
    $batas = date('Y-m-d', strtotime($perTanggal . ' +12 months'));
    $lancar = 0.0;
    $panjang = 0.0;

    foreach (alokasiPokokJadwal($pinjamanId) as $r) {
        $sisa = (float)$r['sisa_pokok'];
        if ($sisa <= 0) {
            continue;
        }
        if ($r['tanggal_jatuh_tempo'] <= $batas) {
            $lancar += $sisa;
        } else {
            $panjang += $sisa;
        }
    }
    return [
        'batas' => $batas,
        'bagian_lancar' => round($lancar, 2),
        'bagian_jangka_panjang' => round($panjang, 2),
        'total' => round($lancar + $panjang, 2),
    ];
}

function angsuranBerikutnya($pinjamanId) {
    foreach (alokasiPokokJadwal($pinjamanId) as $r) {
        if ((float)$r['sisa_pokok'] > 0) {
            return $r;
        }
    }
    return null;
}
