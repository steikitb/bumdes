<?php
function konfigurasiSimkopdes() {
    static $konfigurasi = null;
    if ($konfigurasi === null) {
        $konfigurasi = require __DIR__ . '/../konfigurasi/simkopdes.php';
    }
    return $konfigurasi;
}

function periodeSimkopdes($tahun, $kode) {
    $periode = konfigurasiSimkopdes()['periode'][$kode] ?? null;
    if ($periode === null) {
        throw new InvalidArgumentException('Kode periode tidak dikenal: ' . $kode);
    }
    $tahun = (int)$tahun;
    return [
        'label' => $periode['label'],
        'mulai' => $tahun . $periode['mulai'],
        'selesai' => $tahun . $periode['selesai'],
    ];
}

function csvSimkopdes(array $judul, array $baris) {
    $tulis = function ($nilai) {
        $nilai = (string)$nilai;
        if (strpbrk($nilai, ",\"\r\n") !== false) {
            return '"' . str_replace('"', '""', $nilai) . '"';
        }
        return $nilai;
    };
    $keluaran = [];
    $keluaran[] = implode(',', array_map($tulis, $judul));
    foreach ($baris as $satu) {
        $keluaran[] = implode(',', array_map($tulis, array_values($satu)));
    }
    return implode("\r\n", $keluaran) . "\r\n";
}

function angkaSimkopdes($nilai) {
    $nilai = (float)$nilai;
    if (abs($nilai) < 0.005) {
        $nilai = 0.0;
    }
    return number_format($nilai, 2, '.', '');
}

function pengaturanSimkopdes($kunci, $bawaan = '') {
    $baris = query("SELECT pengaturan_value FROM pengaturan WHERE pengaturan_key = ?", [$kunci]);
    if (empty($baris) || $baris[0]['pengaturan_value'] === null) {
        return $bawaan;
    }
    return (string)$baris[0]['pengaturan_value'];
}

function ringkasanKeuanganSimkopdes($tanggalAkhir, $tanggalMulai = null) {
    $jumlahKelompok = function ($pola, $pakaiPeriode) use ($tanggalAkhir, $tanggalMulai) {
        $total = 0.0;
        $akun = query("SELECT kode_akun, saldo_normal FROM daftar_akun WHERE kelompok_akun LIKE ?", [$pola]);
        foreach ($akun as $a) {
            $saldo = getSaldoAkun(
                $a['kode_akun'],
                $tanggalAkhir,
                $pakaiPeriode ? $tanggalMulai : null,
                null,
                $pakaiPeriode
            );
            $total += $a['saldo_normal'] === 'Debit' ? $saldo : -$saldo;
        }
        return $total;
    };

    $aset = $jumlahKelompok('Aset', false);
    $liabilitas = -$jumlahKelompok('Liabilitas', false);
    $ekuitas = -$jumlahKelompok('Ekuitas', false);
    $pendapatan = -$jumlahKelompok('Pendapatan%', true);
    $beban = $jumlahKelompok('Beban%', true);
    $shu = $pendapatan - $beban;

    $tutupBuku = $tanggalMulai === null
        ? []
        : query("SELECT id FROM histori_shu WHERE tahun = ?", [substr($tanggalAkhir, 0, 4)]);
    if ($tanggalMulai !== null && empty($tutupBuku)) {
        $ekuitas += $shu;
    }

    return [
        'aset' => round($aset, 2),
        'liabilitas' => round($liabilitas, 2),
        'ekuitas' => round($ekuitas, 2),
        'pendapatan' => round($pendapatan, 2),
        'beban' => round($beban, 2),
        'shu' => round($shu, 2),
    ];
}

function saldoSimpananSimkopdes($tanggalAkhir) {
    $hasil = ['simpanan_pokok' => 0.0, 'simpanan_wajib' => 0.0, 'simpanan_sukarela' => 0.0];
    $baris = query(
        "SELECT jenis_simpanan, COALESCE(SUM(jumlah), 0) AS total
         FROM simpanan WHERE tanggal_setor <= ? GROUP BY jenis_simpanan",
        [$tanggalAkhir]
    );
    foreach ($baris as $r) {
        $jenis = strtolower((string)$r['jenis_simpanan']);
        if (strpos($jenis, 'pokok') !== false) {
            $hasil['simpanan_pokok'] += (float)$r['total'];
        } elseif (strpos($jenis, 'wajib') !== false) {
            $hasil['simpanan_wajib'] += (float)$r['total'];
        } elseif (strpos($jenis, 'sukarela') !== false) {
            $hasil['simpanan_sukarela'] += (float)$r['total'];
        }
    }
    $sukarela = query(
        "SELECT COALESCE(SUM(CASE WHEN jenis_transaksi = 'Setor' THEN jumlah ELSE -jumlah END), 0) AS total
         FROM simpanan_sukarela_transaksi WHERE tanggal_transaksi <= ?",
        [$tanggalAkhir]
    );
    $hasil['simpanan_sukarela'] += (float)($sukarela[0]['total'] ?? 0);
    return array_map(fn($v) => round($v, 2), $hasil);
}

function keragaanSimkopdes($mulai, $akhir) {
    $anggotaAktif = query("SELECT COUNT(*) AS total FROM anggota WHERE status_keanggotaan = 'Aktif' AND (tanggal_keluar IS NULL OR tanggal_keluar = '' OR tanggal_keluar > ?)", [$akhir]);
    $anggotaBaru = query("SELECT COUNT(*) AS total FROM anggota WHERE tanggal_bergabung >= ? AND tanggal_bergabung <= ?", [$mulai, $akhir]);
    $pinjamanBaru = query("SELECT COALESCE(SUM(jumlah_pokok), 0) AS total FROM pinjaman_anggota WHERE tanggal_pinjaman >= ? AND tanggal_pinjaman <= ?", [$mulai, $akhir]);
    $pokokDibayar = query("SELECT COALESCE(SUM(pokok_dibayar), 0) AS total FROM pembayaran_angsuran WHERE tanggal_bayar >= ? AND tanggal_bayar <= ?", [$mulai, $akhir]);
    $totalPinjaman = query("SELECT COALESCE(SUM(jumlah_pokok), 0) AS total FROM pinjaman_anggota WHERE tanggal_pinjaman <= ?", [$akhir]);
    $totalDibayar = query("SELECT COALESCE(SUM(pokok_dibayar), 0) AS total FROM pembayaran_angsuran WHERE tanggal_bayar <= ?", [$akhir]);
    $keuangan = ringkasanKeuanganSimkopdes($akhir, $mulai);
    $simpanan = saldoSimpananSimkopdes($akhir);

    return [
        'periode_mulai' => $mulai,
        'periode_selesai' => $akhir,
        'anggota_aktif' => (int)$anggotaAktif[0]['total'],
        'anggota_baru' => (int)$anggotaBaru[0]['total'],
        'simpanan_pokok' => $simpanan['simpanan_pokok'],
        'simpanan_wajib' => $simpanan['simpanan_wajib'],
        'simpanan_sukarela' => $simpanan['simpanan_sukarela'],
        'pinjaman_diberikan' => round((float)$pinjamanBaru[0]['total'], 2),
        'pinjaman_dibayar' => round((float)$pokokDibayar[0]['total'], 2),
        'pinjaman_outstanding' => round((float)$totalPinjaman[0]['total'] - (float)$totalDibayar[0]['total'], 2),
        'aset' => $keuangan['aset'],
        'liabilitas' => $keuangan['liabilitas'],
        'ekuitas' => $keuangan['ekuitas'],
        'pendapatan' => $keuangan['pendapatan'],
        'beban' => $keuangan['beban'],
        'shu' => $keuangan['shu'],
    ];
}

function profilSimkopdes($tanggalAkhir) {
    $anggota = query("SELECT COUNT(*) AS total FROM anggota WHERE status_keanggotaan = 'Aktif' AND (tanggal_keluar IS NULL OR tanggal_keluar = '' OR tanggal_keluar > ?)", [$tanggalAkhir]);
    $pengurus = query("SELECT COUNT(*) AS total FROM pengguna WHERE role = 'pengurus'");
    $pengawas = query("SELECT COUNT(*) AS total FROM pengguna WHERE role = 'pengawas'");
    $unit = query("SELECT COUNT(DISTINCT unit_usaha) AS total FROM daftar_akun WHERE unit_usaha IS NOT NULL AND unit_usaha <> '' AND unit_usaha <> 'Konsolidasi'");
    $keuangan = ringkasanKeuanganSimkopdes($tanggalAkhir, substr($tanggalAkhir, 0, 4) . '-01-01');

    return [
        'nama_koperasi' => pengaturanSimkopdes('nama_koperasi'),
        'nomor_badan_hukum' => pengaturanSimkopdes('nomor_badan_hukum'),
        'alamat' => pengaturanSimkopdes('alamat_koperasi'),
        'mode_entitas' => pengaturanSimkopdes('mode_entitas', defined('MODE_ENTITAS') ? MODE_ENTITAS : 'Koperasi'),
        'jumlah_anggota_aktif' => (int)$anggota[0]['total'],
        'jumlah_pengurus' => (int)$pengurus[0]['total'],
        'jumlah_pengawas' => (int)$pengawas[0]['total'],
        'jumlah_unit_usaha' => (int)$unit[0]['total'],
        'aset' => $keuangan['aset'],
        'liabilitas' => $keuangan['liabilitas'],
        'ekuitas' => $keuangan['ekuitas'],
        'volume_usaha' => $keuangan['pendapatan'],
        'shu' => $keuangan['shu'],
    ];
}

function tulisEksporSimkopdes($direktori, $tahun, $kodePeriode) {
    if (!is_dir($direktori) && !mkdir($direktori, 0775, true) && !is_dir($direktori)) {
        throw new RuntimeException('Direktori keluaran tidak dapat dibuat: ' . $direktori);
    }
    $konfigurasi = konfigurasiSimkopdes();
    $periode = periodeSimkopdes($tahun, $kodePeriode);

    $profil = profilSimkopdes($periode['selesai']);
    $kolomUang = ['aset', 'liabilitas', 'ekuitas', 'volume_usaha', 'shu'];
    $kolomHitung = ['jumlah_anggota_aktif', 'jumlah_pengurus', 'jumlah_pengawas', 'jumlah_unit_usaha'];
    foreach ($profil as $kunci => $nilai) {
        if (in_array($kunci, $kolomUang, true)) {
            $profil[$kunci] = angkaSimkopdes($nilai);
        } elseif (in_array($kunci, $kolomHitung, true)) {
            $profil[$kunci] = (string)(int)$nilai;
        }
    }
    $barisProfil = [array_map(fn($k) => $profil[$k], array_column($konfigurasi['profil'], 'kolom'))];
    $profilCsv = csvSimkopdes(array_column($konfigurasi['profil'], 'label'), $barisProfil);

    $keragaan = keragaanSimkopdes($periode['mulai'], $periode['selesai']);
    foreach ($keragaan as $kunci => $nilai) {
        if (in_array($kunci, ['periode_mulai', 'periode_selesai', 'anggota_aktif', 'anggota_baru'], true)) {
            continue;
        }
        $keragaan[$kunci] = angkaSimkopdes($nilai);
    }
    $keragaan['anggota_aktif'] = (string)$keragaan['anggota_aktif'];
    $keragaan['anggota_baru'] = (string)$keragaan['anggota_baru'];
    $barisKeragaan = [array_map(fn($k) => $keragaan[$k], array_column($konfigurasi['keragaan'], 'kolom'))];
    $keragaanCsv = csvSimkopdes(array_column($konfigurasi['keragaan'], 'label'), $barisKeragaan);

    $berkasProfil = rtrim($direktori, '/') . '/simkopdes_profil_' . (int)$tahun . '.csv';
    $berkasKeragaan = rtrim($direktori, '/') . '/simkopdes_keragaan_' . (int)$tahun . '_' . $kodePeriode . '.csv';
    file_put_contents($berkasProfil, "\xEF\xBB\xBF" . $profilCsv);
    file_put_contents($berkasKeragaan, "\xEF\xBB\xBF" . $keragaanCsv);

    return ['profil' => $berkasProfil, 'keragaan' => $berkasKeragaan, 'periode' => $periode];
}
