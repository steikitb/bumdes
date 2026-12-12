<?php
// [T-02 fase A] Mesin potongan PPh 21/23/26/4(2).
// Semua tarif dan ambang dibaca dari parameter_pajak bertanggal (data, bukan
// logika). Tabel TER PPh 21 dan lapisan Pasal 17 hanya berisi data resmi; bila
// belum diisi, fungsi mengembalikan status data_belum_lengkap dan tidak memotong.
// Tidak ada posting jurnal di berkas ini: akun utang PPh menunggu G-2.

function tarifTerPph21($kategori, $bruto, $tanggal = null) {
    $tanggal = substr((string)($tanggal ?: date('Y-m-d')), 0, 10);
    $bruto = (float)$bruto;
    $baris = query(
        "SELECT tarif_persen, dasar_hukum FROM tarif_ter_pph21
         WHERE kategori = ? AND berlaku_sejak <= ?
           AND batas_bawah <= ?
           AND (batas_atas IS NULL OR ? <= batas_atas)
         ORDER BY berlaku_sejak DESC,
           CASE WHEN batas_atas IS NULL THEN 1 ELSE 0 END ASC,
           batas_atas ASC, batas_bawah DESC, id DESC LIMIT 1",
        [$kategori, $tanggal, $bruto, $bruto]
    );
    if (empty($baris)) {
        return null;
    }
    return [
        'tarif_persen' => (float)$baris[0]['tarif_persen'],
        'dasar_hukum' => $baris[0]['dasar_hukum'],
    ];
}

function jumlahBarisTerPph21() {
    return (int)query("SELECT COUNT(*) AS n FROM tarif_ter_pph21")[0]['n'];
}

function hitungPph21Ter($kategori, $bruto, $tanggal = null) {
    $kategori = strtoupper(trim((string)$kategori));
    if (!in_array($kategori, ['A', 'B', 'C'], true)) {
        throw new Exception('Kategori TER tidak dikenal: ' . $kategori);
    }
    $bruto = (float)$bruto;
    if ($bruto < 0) {
        throw new Exception('Bruto tidak boleh negatif.');
    }
    $baris = tarifTerPph21($kategori, $bruto, $tanggal);
    if ($baris === null) {
        return [
            'jenis' => 'pph21',
            'status' => 'data_belum_lengkap',
            'kategori' => $kategori,
            'bruto' => $bruto,
            'dpp' => $bruto,
            'tarif_persen' => null,
            'nilai' => 0.0,
            'dasar_hukum' => 'PP 58/2023; PMK 168/2023',
            'keterangan' => 'Tabel TER PPh 21 kategori ' . $kategori . ' belum diisi untuk tanggal ini.',
        ];
    }
    return [
        'jenis' => 'pph21',
        'status' => 'ok',
        'kategori' => $kategori,
        'bruto' => $bruto,
        'dpp' => $bruto,
        'tarif_persen' => $baris['tarif_persen'],
        'nilai' => round($bruto * $baris['tarif_persen'] / 100, 2),
        'dasar_hukum' => $baris['dasar_hukum'],
        'keterangan' => 'TER kategori ' . $kategori . ' x bruto bulan.',
    ];
}

function tarifPasal17($dpp, $tanggal = null) {
    $tanggal = substr((string)($tanggal ?: date('Y-m-d')), 0, 10);
    $dpp = (float)$dpp;
    $baris = query(
        "SELECT tarif_persen, dasar_hukum FROM tarif_pph21_pasal17
         WHERE berlaku_sejak <= ?
           AND batas_bawah <= ?
           AND (batas_atas IS NULL OR ? <= batas_atas)
         ORDER BY berlaku_sejak DESC,
           CASE WHEN batas_atas IS NULL THEN 1 ELSE 0 END ASC,
           batas_atas ASC, batas_bawah DESC, id DESC LIMIT 1",
        [$tanggal, $dpp, $dpp]
    );
    if (empty($baris)) {
        return null;
    }
    return [
        'tarif_persen' => (float)$baris[0]['tarif_persen'],
        'dasar_hukum' => $baris[0]['dasar_hukum'],
    ];
}

function hitungPph21Pasal17($dpp, $tanggal = null) {
    $dpp = (float)$dpp;
    if ($dpp < 0) {
        throw new Exception('DPP tidak boleh negatif.');
    }
    $baris = tarifPasal17($dpp, $tanggal);
    if ($baris === null) {
        return [
            'jenis' => 'pph21',
            'status' => 'data_belum_lengkap',
            'dpp' => $dpp,
            'tarif_persen' => null,
            'nilai' => 0.0,
            'dasar_hukum' => 'UU PPh Pasal 17 ayat (1) huruf a',
            'keterangan' => 'Lapisan tarif Pasal 17 belum diisi untuk tanggal ini.',
        ];
    }
    return [
        'jenis' => 'pph21',
        'status' => 'ok',
        'dpp' => $dpp,
        'tarif_persen' => $baris['tarif_persen'],
        'nilai' => round($dpp * $baris['tarif_persen'] / 100, 2),
        'dasar_hukum' => $baris['dasar_hukum'],
        'keterangan' => 'Tarif Pasal 17 atas DPP.',
    ];
}

function hitungPph23($bruto, $punyaNpwp, $jenisPembayaran, $tanggal = null) {
    $peta = [
        'jasa' => 'pph23_jasa_persen',
        'sewa_harta' => 'pph23_sewa_harta_persen',
        'bunga_royalti' => 'pph23_bunga_royalti_persen',
        'bunga_koperasi_lain' => 'pph23_bunga_royalti_persen',
    ];
    $bruto = (float)$bruto;
    if ($bruto < 0) {
        throw new Exception('Bruto tidak boleh negatif.');
    }
    if (in_array($jenisPembayaran, ['bunga_bank', 'bunga_pembiayaan'], true)) {
        return [
            'jenis' => 'pph23',
            'status' => 'tidak_dipotong',
            'dpp' => $bruto,
            'tarif_persen' => 0.0,
            'nilai' => 0.0,
            'dasar_hukum' => 'UU PPh Pasal 23 ayat (4)',
            'keterangan' => 'Bank / badan pembiayaan tidak dipotong PPh 23.',
        ];
    }
    if (!isset($peta[$jenisPembayaran])) {
        throw new Exception('Jenis PPh 23 tidak dikenal: ' . $jenisPembayaran);
    }
    $tarif = parameterPajakBerlaku($peta[$jenisPembayaran], $tanggal);
    if (!$punyaNpwp) {
        $tarif *= parameterPajakBerlaku('pph23_tanpa_npwp_faktor', $tanggal);
    }
    return [
        'jenis' => 'pph23',
        'status' => 'ok',
        'dpp' => $bruto,
        'tarif_persen' => $tarif,
        'nilai' => round($bruto * $tarif / 100, 2),
        'dasar_hukum' => 'UU PPh Pasal 23; PMK 141/2015',
        'keterangan' => $punyaNpwp ? 'Tarif normal.' : 'Tanpa NPWP: tarif x2.',
    ];
}

function hitungPph4setorDua($jenisObjek, $bruto, $tanggal = null) {
    $bruto = (float)$bruto;
    if ($bruto < 0) {
        throw new Exception('Bruto tidak boleh negatif.');
    }
    if ($jenisObjek === 'sewa_tanah_bangunan') {
        $tarif = parameterPajakBerlaku('pph4_2_sewa_tanah_bangunan_persen', $tanggal);
        return [
            'jenis' => 'pph4_2',
            'status' => 'ok',
            'dpp' => $bruto,
            'tarif_persen' => $tarif,
            'nilai' => round($bruto * $tarif / 100, 2),
            'dasar_hukum' => 'PP 34/2017 Pasal 2',
            'bukti_diwajibkan' => true,
            'keterangan' => 'Final atas sewa tanah/bangunan termasuk service charge.',
        ];
    }
    if ($jenisObjek === 'bunga_simpanan') {
        $bebas = parameterPajakBerlaku('pph4_2_bunga_simpanan_bebas_rupiah', $tanggal);
        $tarif = $bruto <= $bebas ? 0.0 : parameterPajakBerlaku('pph4_2_bunga_simpanan_persen', $tanggal);
        return [
            'jenis' => 'pph4_2',
            'status' => 'ok',
            'dpp' => $bruto,
            'tarif_persen' => $tarif,
            'nilai' => round($bruto * $tarif / 100, 2),
            'dasar_hukum' => 'PP 15/2009 Pasal 2; PMK 112/PMK.03/2010',
            'bukti_diwajibkan' => true,
            'keterangan' => $tarif === 0.0
                ? 'Di bawah batas bebas; bukti potong 0% tetap dibuat.'
                : 'Di atas batas bebas; dipotong final.',
        ];
    }
    throw new Exception('Objek PPh 4(2) tidak dikenal: ' . $jenisObjek);
}

function hitungPph26($bruto, $tanggal = null) {
    $bruto = (float)$bruto;
    if ($bruto < 0) {
        throw new Exception('Bruto tidak boleh negatif.');
    }
    $tarif = parameterPajakBerlaku('pph26_persen', $tanggal);
    return [
        'jenis' => 'pph26',
        'status' => 'ok',
        'dpp' => $bruto,
        'tarif_persen' => $tarif,
        'nilai' => round($bruto * $tarif / 100, 2),
        'dasar_hukum' => 'UU PPh Pasal 26 ayat (1)',
        'keterangan' => 'Tarif 20% atau sesuai treaty (butuh DGT).',
    ];
}

function daftarJenisPembayaranPotongan() {
    return [
        'gaji' => 'pph21',
        'thr' => 'pph21',
        'upah_harian' => 'pph21',
        'honor_pengurus' => 'pph21',
        'honor_nonpegawai' => 'pph21',
        'jasa' => 'pph23',
        'sewa_harta' => 'pph23',
        'bunga_royalti' => 'pph23',
        'bunga_bank' => 'pph23',
        'bunga_pembiayaan' => 'pph23',
        'bunga_koperasi_lain' => 'pph23',
        'sewa_tanah_bangunan' => 'pph4_2',
        'bunga_simpanan' => 'pph4_2',
        'luar_negeri' => 'pph26',
    ];
}

function hitungPotonganPembayaran(array $data, $tanggal = null) {
    $jenisPembayaran = (string)($data['jenis_pembayaran'] ?? '');
    $peta = daftarJenisPembayaranPotongan();
    if (!isset($peta[$jenisPembayaran])) {
        throw new Exception('Jenis pembayaran tidak dikenal: ' . $jenisPembayaran);
    }
    $bruto = (float)($data['bruto'] ?? 0);

    if ($peta[$jenisPembayaran] === 'pph21') {
        if ($jenisPembayaran === 'honor_nonpegawai') {
            $rasio = parameterPajakBerlaku('pph21_nonpegawai_dpp_rasio', $tanggal);
            $hasil = hitungPph21Pasal17($bruto * $rasio, $tanggal);
        } else {
            $hasil = hitungPph21Ter($data['ter_kategori'] ?? 'A', $bruto, $tanggal);
        }
    } elseif ($peta[$jenisPembayaran] === 'pph23') {
        $punyaNpwp = (bool)($data['punya_npwp'] ?? true);
        $hasil = hitungPph23($bruto, $punyaNpwp, $jenisPembayaran, $tanggal);
    } elseif ($peta[$jenisPembayaran] === 'pph4_2') {
        $hasil = hitungPph4setorDua($jenisPembayaran, $bruto, $tanggal);
    } else {
        $hasil = hitungPph26($bruto, $tanggal);
    }

    $hasil['jenis_pembayaran'] = $jenisPembayaran;
    $hasil['bruto'] = $bruto;
    $hasil['bukti_diwajibkan'] = $hasil['status'] === 'ok' || isset($hasil['bukti_diwajibkan']);
    return $hasil;
}

function validasiBuktiPotong(array $row) {
    $galat = [];
    $peringatan = [];

    if (!in_array($row['jenis'] ?? '', ['pph21', 'pph23', 'pph26', 'pph4_2'], true)) {
        $galat[] = 'jenis bukti potong tidak dikenal';
    }
    if (!preg_match('/^\d{4}-\d{2}$/', (string)($row['masa_pajak'] ?? ''))) {
        $galat[] = 'masa_pajak harus berformat YYYY-MM';
    }
    if (trim((string)($row['lawan_nama'] ?? '')) === '') {
        $galat[] = 'lawan_nama wajib diisi';
    }
    foreach (['dpp', 'tarif_persen', 'nilai'] as $kunci) {
        if (!isset($row[$kunci]) || !is_numeric($row[$kunci]) || (float)$row[$kunci] < 0) {
            $galat[] = $kunci . ' harus angka >= 0';
        }
    }
    if (trim((string)($row['lawan_npwp'] ?? '')) === '') {
        $peringatan[] = 'NPWP lawan kosong';
    }
    if ((string)($row['jenis'] ?? '') === 'pph23' && trim((string)($row['lawan_npwp'] ?? '')) === '') {
        $peringatan[] = 'PPh 23 tanpa NPWP: tarif x2 harus sudah diterapkan';
    }
    return ['ok' => empty($galat), 'galat' => $galat, 'peringatan' => $peringatan];
}

function simpanBuktiPotong(array $row) {
    $periksa = validasiBuktiPotong($row);
    if (!$periksa['ok']) {
        throw new Exception('Bukti potong tidak valid: ' . implode('; ', $periksa['galat']));
    }
    eksekusi(
        "INSERT INTO bukti_potong
         (jenis, masa_pajak, tanggal, lawan_nama, lawan_npwp, dpp, tarif_persen, nilai, nomor, referensi, keterangan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            (string)$row['jenis'],
            (string)$row['masa_pajak'],
            substr((string)($row['tanggal'] ?? date('Y-m-d')), 0, 10),
            trim((string)$row['lawan_nama']),
            trim((string)($row['lawan_npwp'] ?? '')),
            (float)$row['dpp'],
            (float)$row['tarif_persen'],
            (float)$row['nilai'],
            isset($row['nomor']) ? trim((string)$row['nomor']) : null,
            isset($row['referensi']) ? trim((string)$row['referensi']) : null,
            isset($row['keterangan']) ? trim((string)$row['keterangan']) : null,
        ]
    );
    return (int)getKoneksi()->lastInsertId();
}

function daftarBuktiPotong(array $filter = []) {
    $sql = "SELECT * FROM bukti_potong WHERE 1 = 1";
    $parameter = [];
    if (isset($filter['jenis']) && $filter['jenis'] !== '') {
        $sql .= " AND jenis = ?";
        $parameter[] = $filter['jenis'];
    }
    if (isset($filter['masa_pajak']) && $filter['masa_pajak'] !== '') {
        $sql .= " AND masa_pajak = ?";
        $parameter[] = $filter['masa_pajak'];
    }
    $batas = isset($filter['limit']) ? (int)$filter['limit'] : 50;
    $sql .= " ORDER BY tanggal DESC, id DESC LIMIT " . max(1, $batas);
    return query($sql, $parameter);
}
