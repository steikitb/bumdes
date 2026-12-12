<?php
// [T-03 fase A] Mesin PPN + administrasi. Tarif formal, DPP nilai lain, dan
// ambang PKP dibaca dari parameter_pajak bertanggal; kode faktur dari
// konfigurasi/ppn.php (data). Tidak ada posting jurnal: akun PPN Masukan dan
// Utang PPN belum ada, menunggu G-2. Modul tetap nonaktif sampai K-3/K-4 + G-1.

function konfigurasiPpn() {
    static $konfigurasi = null;
    if ($konfigurasi === null) {
        $konfigurasi = require __DIR__ . '/../konfigurasi/ppn.php';
    }
    return $konfigurasi;
}

function tarifPpnFormal($tanggal = null) {
    return parameterPajakBerlaku('ppn_tarif', $tanggal);
}

function rasioDppNilaiLain($tanggal = null) {
    return parameterPajakBerlaku('ppn_dpp_nilai_lain', $tanggal);
}

function batasPkp($tanggal = null) {
    return parameterPajakBerlaku('ppn_batas_pkp', $tanggal);
}

function statusPkpDariOmzet($omzet, $tanggal = null) {
    $omzet = (float)$omzet;
    if ($omzet < 0) {
        throw new Exception('Omzet tidak boleh negatif.');
    }
    $batas = batasPkp($tanggal);
    $wajib = $omzet > $batas;
    $konfigurasi = konfigurasiPpn();
    return [
        'status' => $wajib ? 'wajib' : 'belum_wajib',
        'omzet' => $omzet,
        'batas' => $batas,
        'keterangan' => $wajib
            ? 'Melewati ambang: daftar PKP paling lambat ' . $konfigurasi['pkp']['pendaftaran']
                . '; PPN mulai ' . $konfigurasi['pkp']['mulai_kewajiban'] . '.'
            : 'Di bawah ambang: tidak wajib memungut PPN; pantau omzet kumulatif.',
        'dasar_hukum' => $konfigurasi['pkp']['dasar_hukum'],
    ];
}

function kodeFakturUntuk($kategori) {
    $peta = [
        'terutang' => 'dpp_nilai_lain',
        'mewah' => 'mewah',
        'dibebaskan' => 'dibebaskan',
    ];
    if (!isset($peta[$kategori])) {
        throw new Exception('Kategori PPN tidak dikenal: ' . $kategori);
    }
    $konfigurasi = konfigurasiPpn();
    return $konfigurasi['kode_faktur'][$peta[$kategori]];
}

function daftarKodeFakturPpn() {
    $konfigurasi = konfigurasiPpn();
    return array_values(array_unique([
        $konfigurasi['kode_faktur']['dpp_nilai_lain'],
        $konfigurasi['kode_faktur']['mewah'],
        $konfigurasi['kode_faktur']['dibebaskan'],
    ]));
}

function hitungPpnKeluaran($dasar, $tanggal = null, $kategori = 'terutang') {
    $dasar = (float)$dasar;
    if ($dasar < 0) {
        throw new Exception('Dasar pengenaan tidak boleh negatif.');
    }
    $konfigurasi = konfigurasiPpn();

    if ($kategori === 'non_pkp') {
        return [
            'status' => 'tidak_memungut',
            'kategori' => $kategori,
            'dasar' => $dasar,
            'dpp' => 0.0,
            'tarif_persen' => 0.0,
            'ppn' => 0.0,
            'kode_faktur' => null,
            'dasar_hukum' => 'K-4 default non-PKP',
            'keterangan' => 'Non-PKP: jangan memungut PPN; PM tidak dikreditkan. Aktifkan hanya setelah K-4 + G-1.',
        ];
    }
    if ($kategori === 'dibebaskan') {
        return [
            'status' => 'ok',
            'kategori' => $kategori,
            'dasar' => $dasar,
            'dpp' => $dasar,
            'tarif_persen' => 0.0,
            'ppn' => 0.0,
            'kode_faktur' => kodeFakturUntuk($kategori),
            'dasar_hukum' => 'PP 49/2022 Pasal 6-7, 10(d), 14',
            'keterangan' => 'Dibebaskan: PPN nihil, faktur kode 08, PM terkait tidak dapat dikreditkan.',
        ];
    }

    $tarif = tarifPpnFormal($tanggal);
    if ($kategori === 'mewah') {
        $dpp = $dasar;
        $dasarHukum = 'PMK 131/2024 Pasal 2 ayat (2)-(3)';
    } elseif ($kategori === 'terutang') {
        $dpp = round($dasar * rasioDppNilaiLain($tanggal), 2);
        $dasarHukum = 'PMK 131/2024 Pasal 3 ayat (3); PMK 11/2025';
    } else {
        throw new Exception('Kategori PPN tidak dikenal: ' . $kategori);
    }
    return [
        'status' => 'ok',
        'kategori' => $kategori,
        'dasar' => $dasar,
        'dpp' => $dpp,
        'tarif_persen' => $tarif,
        'ppn' => round($dpp * $tarif, 2),
        'kode_faktur' => kodeFakturUntuk($kategori),
        'dasar_hukum' => $dasarHukum,
        'keterangan' => $kategori === 'mewah'
            ? 'Barang mewah: 12% dari harga penuh.'
            : 'Non-mewah: DPP nilai lain 11/12, tarif formal 12%.',
    ];
}

function hitungPpnMasukan($dasar, $tanggal = null, $alokasi = 'toko') {
    $dasar = (float)$dasar;
    if ($dasar < 0) {
        throw new Exception('Dasar pengenaan tidak boleh negatif.');
    }
    if (!in_array($alokasi, ['toko', 'usp', 'campuran'], true)) {
        throw new Exception('Alokasi PPN Masukan tidak dikenal: ' . $alokasi);
    }
    $tarif = tarifPpnFormal($tanggal);
    $dpp = round($dasar * rasioDppNilaiLain($tanggal), 2);
    return [
        'status' => 'ok',
        'dasar' => $dasar,
        'dpp' => $dpp,
        'tarif_persen' => $tarif,
        'ppn' => round($dpp * $tarif, 2),
        'dapat_dikreditkan' => $alokasi === 'toko',
        'alokasi' => $alokasi,
        'status_akun' => 'blocked',
        'keterangan' => 'Perhitungan benar; jurnal PPN Masukan belum dibuat. Akun 1.1.08.01/2.1.02.02 menunggu G-2. Alokasi campuran memakai PMK 186/2022 (belum dihitung).',
    ];
}

function nomorFakturPajakStandar($nomor) {
    return (bool)preg_match('/^\d{3}\.\d{3}-\d{2}\.\d{8}$/', (string)$nomor);
}

function validasiFakturPajak(array $row) {
    $galat = [];
    $peringatan = [];
    $jenis = (string)($row['jenis'] ?? '');
    if (!in_array($jenis, ['keluaran', 'masukan'], true)) {
        $galat[] = 'jenis faktur harus keluaran atau masukan';
    }
    if (trim((string)($row['nomor'] ?? '')) === '') {
        $galat[] = 'nomor faktur wajib diisi';
    } elseif (!nomorFakturPajakStandar($row['nomor'])) {
        $peringatan[] = 'nomor faktur tidak berformat e-Faktur (000.000-00.00000000)';
    }
    if (!preg_match('/^\d{4}-\d{2}$/', (string)($row['masa_pajak'] ?? ''))) {
        $galat[] = 'masa_pajak harus berformat YYYY-MM';
    }
    if (trim((string)($row['lawan_nama'] ?? '')) === '') {
        $galat[] = 'lawan_nama wajib diisi';
    }
    foreach (['dpp', 'ppn'] as $kunci) {
        if (!isset($row[$kunci]) || !is_numeric($row[$kunci]) || (float)$row[$kunci] < 0) {
            $galat[] = $kunci . ' harus angka >= 0';
        }
    }
    if (isset($row['kode_faktur']) && !in_array((string)$row['kode_faktur'], daftarKodeFakturPpn(), true)) {
        $galat[] = 'kode_faktur tidak dikenal';
    }
    if (trim((string)($row['lawan_npwp'] ?? '')) === '') {
        $peringatan[] = 'NPWP lawan kosong';
    }
    if (isset($row['kode_faktur'], $row['ppn']) && (string)$row['kode_faktur'] === konfigurasiPpn()['kode_faktur']['dibebaskan'] && (float)$row['ppn'] > 0) {
        $peringatan[] = 'kode 08 biasanya PPN 0; periksa kembali';
    }
    return ['ok' => empty($galat), 'galat' => $galat, 'peringatan' => $peringatan];
}

function simpanFakturPajak(array $row) {
    if ((string)($row['jenis'] ?? '') !== 'keluaran') {
        throw new Exception('faktur_pajak hanya untuk keluaran; PPN Masukan memakai simpanPpnMasukan().');
    }
    $periksa = validasiFakturPajak($row);
    if (!$periksa['ok']) {
        throw new Exception('Faktur pajak tidak valid: ' . implode('; ', $periksa['galat']));
    }
    eksekusi(
        "INSERT INTO faktur_pajak
         (jenis, nomor, tanggal, masa_pajak, lawan_nama, lawan_npwp, dpp, tarif_persen, ppn, kode_faktur, status, referensi, keterangan)
         VALUES ('keluaran', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            trim((string)$row['nomor']),
            substr((string)($row['tanggal'] ?? date('Y-m-d')), 0, 10),
            (string)$row['masa_pajak'],
            trim((string)$row['lawan_nama']),
            trim((string)($row['lawan_npwp'] ?? '')),
            (float)$row['dpp'],
            (float)($row['tarif_persen'] ?? 0),
            (float)$row['ppn'],
            (string)($row['kode_faktur'] ?? ''),
            (string)($row['status'] ?? 'normal'),
            isset($row['referensi']) ? trim((string)$row['referensi']) : null,
            isset($row['keterangan']) ? trim((string)$row['keterangan']) : null,
        ]
    );
    return (int)getKoneksi()->lastInsertId();
}

function simpanPpnMasukan(array $row) {
    $row['jenis'] = 'masukan';
    $periksa = validasiFakturPajak($row);
    if (!$periksa['ok']) {
        throw new Exception('PPN Masukan tidak valid: ' . implode('; ', $periksa['galat']));
    }
    eksekusi(
        "INSERT INTO ppn_masukan
         (nomor, tanggal, masa_pajak, lawan_nama, lawan_npwp, dpp, tarif_persen, ppn, dapat_dikreditkan, alokasi, status_kredit, keterangan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            trim((string)$row['nomor']),
            substr((string)($row['tanggal'] ?? date('Y-m-d')), 0, 10),
            (string)$row['masa_pajak'],
            trim((string)$row['lawan_nama']),
            trim((string)($row['lawan_npwp'] ?? '')),
            (float)$row['dpp'],
            (float)($row['tarif_persen'] ?? 0),
            (float)$row['ppn'],
            !empty($row['dapat_dikreditkan']) ? 1 : 0,
            (string)($row['alokasi'] ?? 'toko'),
            (string)($row['status_kredit'] ?? 'blocked_g2'),
            isset($row['keterangan']) ? trim((string)$row['keterangan']) : null,
        ]
    );
    return (int)getKoneksi()->lastInsertId();
}

function daftarFakturPajak(array $filter = []) {
    $sql = "SELECT * FROM faktur_pajak WHERE jenis = 'keluaran'";
    $parameter = [];
    if (isset($filter['masa_pajak']) && $filter['masa_pajak'] !== '') {
        $sql .= " AND masa_pajak = ?";
        $parameter[] = $filter['masa_pajak'];
    }
    if (isset($filter['status']) && $filter['status'] !== '') {
        $sql .= " AND status = ?";
        $parameter[] = $filter['status'];
    }
    $batas = isset($filter['limit']) ? (int)$filter['limit'] : 50;
    $sql .= " ORDER BY tanggal DESC, id DESC LIMIT " . max(1, $batas);
    return query($sql, $parameter);
}

function daftarPpnMasukan(array $filter = []) {
    $sql = "SELECT * FROM ppn_masukan WHERE 1 = 1";
    $parameter = [];
    if (isset($filter['masa_pajak']) && $filter['masa_pajak'] !== '') {
        $sql .= " AND masa_pajak = ?";
        $parameter[] = $filter['masa_pajak'];
    }
    $batas = isset($filter['limit']) ? (int)$filter['limit'] : 50;
    $sql .= " ORDER BY tanggal DESC, id DESC LIMIT " . max(1, $batas);
    return query($sql, $parameter);
}

function hitungRekapPpn($masaPajak) {
    $keluaran = query(
        "SELECT COALESCE(SUM(ppn), 0) AS total FROM faktur_pajak
         WHERE jenis = 'keluaran' AND masa_pajak = ? AND status <> 'batal'",
        [$masaPajak]
    );
    $masukan = query(
        "SELECT COALESCE(SUM(ppn), 0) AS total FROM ppn_masukan
         WHERE masa_pajak = ? AND dapat_dikreditkan = 1",
        [$masaPajak]
    );
    $ppnKeluaran = (float)$keluaran[0]['total'];
    $ppnMasukan = (float)$masukan[0]['total'];
    $selisih = round($ppnKeluaran - $ppnMasukan, 2);
    return [
        'masa_pajak' => (string)$masaPajak,
        'ppn_keluaran' => round($ppnKeluaran, 2),
        'ppn_masukan_kredit' => round($ppnMasukan, 2),
        'kurang_lebih_bayar' => $selisih,
        'status' => $selisih > 0 ? 'kurang_bayar' : ($selisih < 0 ? 'lebih_bayar' : 'nihil'),
        'keterangan' => 'Masukan non-kredit dan alokasi campuran belum diperhitungkan (PMK 186/2022).',
    ];
}

function simpanRekapPpnMasa($masaPajak, array $tambahan = []) {
    $rekap = hitungRekapPpn($masaPajak);
    eksekusi(
        "INSERT INTO rekap_ppn_masa
         (masa_pajak, ppn_keluaran, ppn_masukan_kredit, kurang_lebih_bayar, ntpn, tanggal_setor, tanggal_lapor, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON CONFLICT(masa_pajak) DO UPDATE SET
           ppn_keluaran = excluded.ppn_keluaran,
           ppn_masukan_kredit = excluded.ppn_masukan_kredit,
           kurang_lebih_bayar = excluded.kurang_lebih_bayar,
           ntpn = excluded.ntpn,
           tanggal_setor = excluded.tanggal_setor,
           tanggal_lapor = excluded.tanggal_lapor,
           status = excluded.status",
        [
            $rekap['masa_pajak'],
            $rekap['ppn_keluaran'],
            $rekap['ppn_masukan_kredit'],
            $rekap['kurang_lebih_bayar'],
            isset($tambahan['ntpn']) ? trim((string)$tambahan['ntpn']) : null,
            isset($tambahan['tanggal_setor']) ? trim((string)$tambahan['tanggal_setor']) : null,
            isset($tambahan['tanggal_lapor']) ? trim((string)$tambahan['tanggal_lapor']) : null,
            (string)($tambahan['status'] ?? $rekap['status']),
        ]
    );
    return $rekap;
}

function tenggatPpn() {
    $konfigurasi = konfigurasiPpn();
    return $konfigurasi['batas_waktu'];
}
