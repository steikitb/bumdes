<?php
// [T-01] Parameter pajak bertanggal efektif + kalkulator rezim PPh.
// Angka tarif/ambang hidup di tabel parameter_pajak; fungsi ini hanya membaca
// nilai yang berlaku pada tanggal peristiwa. Tidak ada posting jurnal di sini.

function parameterPajakBawaan() {
    static $baris = null;
    if ($baris !== null) {
        return $baris;
    }
    $baris = [];
    foreach (['pajak_rezim.php', 'ppn.php', 'potongan_pph.php'] as $berkas) {
        $path = __DIR__ . '/../konfigurasi/' . $berkas;
        if (!is_file($path)) {
            continue;
        }
        $data = require $path;
        if (isset($data['parameter_bawaan']) && is_array($data['parameter_bawaan'])) {
            foreach ($data['parameter_bawaan'] as $row) {
                $baris[] = $row;
            }
        }
    }
    return $baris;
}

function daftarJenisParameterPajak() {
    $jenis = [];
    foreach (parameterPajakBawaan() as $row) {
        if (isset($row['jenis'], $row['satuan'])) {
            $jenis[$row['jenis']] = $row['satuan'];
        }
    }
    return $jenis;
}

function seedParameterPajak() {
    $baris = parameterPajakBawaan();
    if (empty($baris)) {
        return;
    }
    $koneksi = getKoneksi();
    $ada = [];
    foreach ($koneksi->query("SELECT jenis, tanggal_efektif FROM parameter_pajak") as $r) {
        $ada[$r['jenis'] . '|' . $r['tanggal_efektif']] = true;
    }
    $stmt = $koneksi->prepare(
        "INSERT OR IGNORE INTO parameter_pajak
         (jenis, nilai, satuan, tanggal_efektif, dasar_hukum, catatan)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($baris as $row) {
        if (isset($ada[(string)$row['jenis'] . '|' . (string)$row['tanggal_efektif']])) {
            continue;
        }
        $stmt->execute([
            (string)$row['jenis'],
            (float)$row['nilai'],
            (string)$row['satuan'],
            (string)$row['tanggal_efektif'],
            (string)$row['dasar_hukum'],
            isset($row['catatan']) ? (string)$row['catatan'] : null,
        ]);
    }
}

function parameterPajakBerlaku($jenis, $tanggal = null) {
    $tanggal = substr((string)($tanggal ?: date('Y-m-d')), 0, 10);
    $baris = query(
        "SELECT nilai FROM parameter_pajak
         WHERE jenis = ? AND tanggal_efektif <= ?
         ORDER BY tanggal_efektif DESC, id DESC LIMIT 1",
        [$jenis, $tanggal]
    );
    if (!empty($baris)) {
        return (float)$baris[0]['nilai'];
    }
    // Tanggal sebelum baris pertama: pakai baris paling awal sebagai batas bawah.
    $awal = query(
        "SELECT nilai FROM parameter_pajak
         WHERE jenis = ?
         ORDER BY tanggal_efektif ASC, id ASC LIMIT 1",
        [$jenis]
    );
    if (!empty($awal)) {
        return (float)$awal[0]['nilai'];
    }
    throw new Exception('Parameter pajak tidak tersedia: ' . $jenis);
}

function parameterPajakSemua($tanggal = null) {
    $hasil = [];
    foreach (array_keys(daftarJenisParameterPajak()) as $jenis) {
        try {
            $hasil[$jenis] = parameterPajakBerlaku($jenis, $tanggal);
        } catch (Exception $e) {
            $hasil[$jenis] = null;
        }
    }
    return $hasil;
}

function simpanParameterPajak($jenis, $nilai, $satuan, $tanggalEfektif, $dasarHukum, $catatan = '') {
    $jenisDikenal = daftarJenisParameterPajak();
    if (!isset($jenisDikenal[$jenis])) {
        throw new Exception('Jenis parameter pajak tidak dikenal.');
    }
    $satuan = trim((string)($satuan ?: $jenisDikenal[$jenis]));
    if (!in_array($satuan, ['persen', 'rupiah', 'rasio', 'tahun'], true)) {
        throw new Exception('Satuan parameter tidak dikenal.');
    }
    $nilai = (float)$nilai;
    if ($nilai < 0) {
        throw new Exception('Nilai parameter tidak boleh negatif.');
    }
    if (in_array($satuan, ['persen', 'rasio'], true) && $nilai > 1) {
        throw new Exception('Nilai persen/rasio harus antara 0 dan 1.');
    }
    if ($satuan === 'tahun' && floor($nilai) !== $nilai) {
        throw new Exception('Nilai tahun harus bilangan bulat.');
    }
    $tanggalEfektif = trim((string)$tanggalEfektif);
    $dt = DateTime::createFromFormat('Y-m-d', $tanggalEfektif);
    if (!$dt || $dt->format('Y-m-d') !== $tanggalEfektif) {
        throw new Exception('Tanggal efektif wajib berformat tahun-bulan-tanggal.');
    }
    $dasarHukum = trim((string)$dasarHukum);
    if ($dasarHukum === '') {
        throw new Exception('Dasar hukum wajib diisi.');
    }
    eksekusi(
        "INSERT INTO parameter_pajak
         (jenis, nilai, satuan, tanggal_efektif, dasar_hukum, catatan)
         VALUES (?, ?, ?, ?, ?, ?)
         ON CONFLICT(jenis, tanggal_efektif) DO UPDATE SET
             nilai = excluded.nilai,
             satuan = excluded.satuan,
             dasar_hukum = excluded.dasar_hukum,
             catatan = excluded.catatan",
        [$jenis, $nilai, $satuan, $tanggalEfektif, $dasarHukum, trim((string)$catatan)]
    );
    return true;
}

function riwayatParameterPajak($jenis, $batas = 20) {
    return query(
        "SELECT jenis, nilai, satuan, tanggal_efektif, dasar_hukum, catatan
         FROM parameter_pajak WHERE jenis = ?
         ORDER BY tanggal_efektif DESC, id DESC LIMIT " . (int)$batas,
        [$jenis]
    );
}

function hitungPphBadan31e($peredaranBruto, $pkp, $tanggal = null) {
    $omzet = max(0.0, (float)$peredaranBruto);
    $pkp = max(0.0, (float)$pkp);
    $tarif = parameterPajakBerlaku('pph_badan_tarif', $tanggal);
    $batas = parameterPajakBerlaku('pph_31e_batas_peredaran', $tanggal);
    $bagian = parameterPajakBerlaku('pph_31e_bagian_peredaran', $tanggal);
    $pengurang = parameterPajakBerlaku('pph_31e_pengurang_tarif', $tanggal);

    if ($omzet <= 0 || $pkp <= 0) {
        return [
            'tarif' => $tarif,
            'batas' => $batas,
            'bagian' => $bagian,
            'pengurang' => $pengurang,
            'pkp_fasilitas' => 0.0,
            'pkp_tanpa_fasilitas' => 0.0,
            'pph' => 0.0,
            'memperoleh_fasilitas' => false,
        ];
    }

    if ($omzet > $batas) {
        $pkpFasilitas = 0.0;
        $pkpTanpaFasilitas = $pkp;
        $pph = $tarif * $pkp;
    } else {
        $pkpFasilitas = ($omzet <= $bagian) ? $pkp : ($bagian / $omzet) * $pkp;
        $pkpTanpaFasilitas = $pkp - $pkpFasilitas;
        $pph = ($pengurang * $tarif * $pkpFasilitas) + ($tarif * $pkpTanpaFasilitas);
    }

    return [
        'tarif' => $tarif,
        'batas' => $batas,
        'bagian' => $bagian,
        'pengurang' => $pengurang,
        'pkp_fasilitas' => $pkpFasilitas,
        'pkp_tanpa_fasilitas' => $pkpTanpaFasilitas,
        'pph' => $pph,
        'memperoleh_fasilitas' => ($omzet <= $batas),
    ];
}

function hitungPphFinalUmkm($peredaranBruto, $tanggal = null) {
    $tarif = parameterPajakBerlaku('pph_final_tarif', $tanggal);
    $omzet = max(0.0, (float)$peredaranBruto);
    return ['tarif' => $tarif, 'dpp' => $omzet, 'pph' => $tarif * $omzet];
}

function simulasiRezimPph(array $profil, $tanggal = null) {
    $tanggal = substr((string)($tanggal ?: date('Y-m-d')), 0, 10);
    $tahunPajak = (int)($profil['tahun_pajak'] ?? date('Y', strtotime($tanggal)));
    $mode = strtolower((string)($profil['mode_entitas'] ?? ''));
    $bentuk = strtolower((string)($profil['bentuk_badan'] ?? (strpos($mode, 'bumdes') !== false ? 'bumdes' : 'koperasi')));

    $tahunTerdaftar = null;
    if (!empty($profil['tahun_terdaftar'])) {
        $tahunTerdaftar = (int)$profil['tahun_terdaftar'];
    } elseif (!empty($profil['tanggal_terdaftar'])) {
        $ts = strtotime((string)$profil['tanggal_terdaftar']);
        if ($ts !== false) {
            $tahunTerdaftar = (int)date('Y', $ts);
        }
    }

    $omzetLalu = (array_key_exists('omzet_tahun_lalu', $profil) && $profil['omzet_tahun_lalu'] !== null && $profil['omzet_tahun_lalu'] !== '')
        ? (float)$profil['omzet_tahun_lalu'] : null;
    $omzetIni = (array_key_exists('omzet_tahun_ini', $profil) && $profil['omzet_tahun_ini'] !== null && $profil['omzet_tahun_ini'] !== '')
        ? (float)$profil['omzet_tahun_ini'] : null;
    $pkp = (array_key_exists('pkp', $profil) && $profil['pkp'] !== null && $profil['pkp'] !== '')
        ? (float)$profil['pkp'] : null;

    $kekurangan = [];
    if ($omzetLalu === null) { $kekurangan[] = 'omzet_tahun_lalu'; }
    if ($omzetIni === null) { $kekurangan[] = 'omzet_tahun_ini'; }
    if ($pkp === null) { $kekurangan[] = 'pkp'; }
    if ($tahunTerdaftar === null) { $kekurangan[] = 'tahun_terdaftar'; }

    $batasFinal = parameterPajakBerlaku('pph_final_batas_peredaran', $tanggal);
    $jangka = (int)parameterPajakBerlaku('pph_final_koperasi_jangka_tahun', $tanggal);
    $ppBerlaku = (int)parameterPajakBerlaku('pph_final_pp20_berlaku_tahun', $tanggal);
    $transisiMulai = (int)parameterPajakBerlaku('pph_final_transisi_mulai_tahun', $tanggal);
    $transisiAkhirMin = (int)parameterPajakBerlaku('pph_final_transisi_periode_akhir_min', $tanggal);
    $transisiSampai = (int)parameterPajakBerlaku('pph_final_transisi_koperasi_sampai', $tanggal);

    $finalLayak = false;
    $alasan = [];
    $finalSampai = null;

    if ($bentuk !== 'koperasi') {
        $alasan[] = 'bentuk badan bukan koperasi';
    } elseif ($omzetLalu === null) {
        $alasan[] = 'omzet tahun lalu belum ada';
    } elseif ($omzetLalu > $batasFinal) {
        $alasan[] = 'omzet tahun lalu melebihi batas final';
    } elseif ($tahunTerdaftar === null) {
        $alasan[] = 'tahun terdaftar belum ada';
    } else {
        $finalSampai = $tahunTerdaftar + $jangka - 1;
        $transisi = ($tahunTerdaftar < $ppBerlaku
            && $finalSampai >= $transisiAkhirMin
            && $finalSampai <= $transisiSampai
            && $tahunPajak >= $transisiMulai
            && $tahunPajak <= $transisiSampai);
        if ($transisi) {
            $finalSampai = max($finalSampai, $transisiSampai);
        }
        if ($tahunPajak > $finalSampai) {
            $alasan[] = 'masa final koperasi habis';
        } else {
            $finalLayak = true;
        }
    }

    $final = ['layak' => $finalLayak, 'alasan' => $alasan, 'pph' => null, 'dpp' => $omzetIni, 'sampai_tahun' => $finalSampai];
    if ($finalLayak && $omzetIni !== null) {
        $final = array_merge($final, hitungPphFinalUmkm($omzetIni, $tanggal));
        $final['layak'] = true;
        $final['alasan'] = $alasan;
        $final['sampai_tahun'] = $finalSampai;
    }

    $umum = hitungPphBadan31e($omzetIni ?? 0.0, $pkp ?? 0.0, $tanggal);

    $rekomendasi = 'tidak_dapat_disimpulkan';
    $selisih = null;
    if ($finalLayak && $omzetIni !== null && $pkp !== null) {
        $selisih = $umum['pph'] - $final['pph'];
        if (abs($selisih) < 0.5) {
            $rekomendasi = 'sama';
        } elseif ($selisih > 0) {
            $rekomendasi = 'final';
        } else {
            $rekomendasi = 'umum';
        }
    }
    if (!empty($kekurangan)) {
        $rekomendasi = 'tidak_dapat_disimpulkan';
        $selisih = null;
    }

    $peringatan = [];
    if ($omzetIni !== null && $omzetIni > $batasFinal) {
        $peringatan[] = 'omzet tahun ini melebihi 4,8M; berlaku final sampai akhir tahun, tahun berikutnya umum — cek G-1';
    }

    return [
        'status_data' => empty($kekurangan) ? 'lengkap' : 'kurang',
        'kekurangan' => $kekurangan,
        'tahun_pajak' => $tahunPajak,
        'bentuk_badan' => $bentuk,
        'tahun_terdaftar' => $tahunTerdaftar,
        'final' => $final,
        'umum' => ['pph' => $umum['pph'], 'rincian' => $umum],
        'rekomendasi' => $rekomendasi,
        'selisih' => $selisih,
        'peringatan' => $peringatan,
    ];
}
