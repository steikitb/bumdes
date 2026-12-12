<?php
// [T-06] Pos & porsi SHU terkonfigurasi.
// Komposisi SHU adalah keputusan RAT (UU 25/1992 Pasal 45; R-06), jadi seluruh
// porsi hidup di tabel pos_shu (bertanda final). Default di konfigurasi hanya
// nilai awal yang ditandai final=0; tidak ada persentase di logika.

function konfigurasiShu() {
    static $konfigurasi = null;
    if ($konfigurasi === null) {
        $konfigurasi = require __DIR__ . '/../konfigurasi/shu.php';
    }
    return $konfigurasi;
}

function daftarPosShu() {
    return query("SELECT id, nama, persen, urutan, dasar, tanggal_keputusan, final FROM pos_shu ORDER BY urutan ASC, id ASC");
}

function normalisasiPosShu(array $pos) {
    $bersih = [];
    $namaTerpakai = [];
    $urutan = 1;
    foreach ($pos as $satu) {
        $nama = trim((string)($satu['nama'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama pos SHU tidak boleh kosong.');
        }
        $kunci = strtolower($nama);
        if (isset($namaTerpakai[$kunci])) {
            throw new InvalidArgumentException('Nama pos SHU ganda: ' . $nama . '.');
        }
        $namaTerpakai[$kunci] = true;
        $persen = (float)($satu['persen'] ?? 0);
        if ($persen < 0 || $persen > 100) {
            throw new InvalidArgumentException('Porsi pos ' . $nama . ' harus 0–100%.');
        }
        $bersih[] = [
            'nama' => $nama,
            'persen' => round($persen, 2),
            'urutan' => (int)($satu['urutan'] ?? $urutan),
        ];
        $urutan++;
    }
    return $bersih;
}

function totalPersenPosShu(array $pos) {
    $total = 0.0;
    foreach ($pos as $satu) {
        $total += (float)($satu['persen'] ?? 0);
    }
    return round($total, 2);
}

function validasiPosShu(array $pos) {
    $bersih = normalisasiPosShu($pos);
    if (empty($bersih)) {
        throw new InvalidArgumentException('Daftar pos SHU kosong.');
    }
    $total = totalPersenPosShu($bersih);
    $toleransi = (float)konfigurasiShu()['toleransi_total'];
    if (abs($total - 100.0) > $toleransi) {
        throw new InvalidArgumentException('Total porsi pos SHU harus 100% (sekarang ' . number_format($total, 2, ',', '.') . '%).');
    }
    return $bersih;
}

function simpanPosShu(array $pos, $final = 0, $dasar = 'belum-diputuskan', $tanggalKeputusan = null) {
    $bersih = validasiPosShu($pos);
    $koneksi = getKoneksi();
    db_begin_transaction($koneksi);
    try {
        eksekusi("DELETE FROM pos_shu");
        $stmt = $koneksi->prepare("INSERT INTO pos_shu (nama, persen, urutan, dasar, tanggal_keputusan, final) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($bersih as $satu) {
            $stmt->execute([
                $satu['nama'],
                $satu['persen'],
                $satu['urutan'],
                (string)$dasar,
                $tanggalKeputusan,
                $final ? 1 : 0,
            ]);
        }
        db_commit($koneksi);
    } catch (Throwable $e) {
        db_rollback($koneksi);
        throw $e;
    }
    return daftarPosShu();
}

function posShuFinal() {
    return (int)(query("SELECT COUNT(*) AS n FROM pos_shu WHERE final = 1")[0]['n'] ?? 0) > 0;
}

function alokasiShu($total, ?array $pos = null) {
    $total = round((float)$total, 2);
    if ($total < 0) {
        throw new InvalidArgumentException('Total SHU tidak boleh negatif.');
    }
    if ($pos === null) {
        $pos = daftarPosShu();
    }
    $bersih = validasiPosShu($pos);
    $hasil = [];
    $terpakai = 0.0;
    $akhir = count($bersih) - 1;
    foreach ($bersih as $i => $satu) {
        if ($i === $akhir) {
            // Sisa pembulatan masuk ke pos terakhir agar jumlah tepat sama.
            $nilai = round($total - $terpakai, 2);
        } else {
            $nilai = round($total * ((float)$satu['persen'] / 100), 2);
        }
        $terpakai += $nilai;
        $hasil[] = ['nama' => $satu['nama'], 'persen' => $satu['persen'], 'jumlah' => $nilai];
    }
    return $hasil;
}

function seedPosShuDefault() {
    $jumlah = (int)(query("SELECT COUNT(*) AS n FROM pos_shu")[0]['n'] ?? 0);
    if ($jumlah > 0) {
        return 0;
    }
    $koneksi = getKoneksi();
    $stmt = $koneksi->prepare("INSERT INTO pos_shu (nama, persen, urutan, dasar, final) VALUES (?, ?, ?, ?, 0)");
    $hasil = 0;
    foreach (konfigurasiShu()['default_pos'] as $satu) {
        $stmt->execute([$satu['nama'], $satu['persen'], $satu['urutan'], 'default-form; menunggu G-3 (RAT)']);
        $hasil++;
    }
    return $hasil;
}
