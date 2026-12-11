<?php
function konfigurasiKesehatan() {
    static $konfigurasi = null;
    if ($konfigurasi === null) {
        $konfigurasi = require __DIR__ . '/../konfigurasi/kesehatan.php';
    }
    return $konfigurasi;
}

function predikatKesehatan($skor) {
    foreach (konfigurasiKesehatan()['predikat'] as $predikat) {
        if ($skor >= $predikat['min']) {
            return $predikat['nama'];
        }
    }
    return 'Dalam Pengawasan Khusus';
}

function nilaiBandKesehatan(array $definisi, $rasio) {
    $rasio = (float)$rasio;
    if (($definisi['tipe'] ?? '') === 'naik10') {
        if ($rasio <= 0) {
            return 0;
        }
        return (int)min(100, ceil($rasio / 10) * 10);
    }
    foreach ($definisi['band'] as [$min, $max, $minInklusif, $maxInklusif, $nilai]) {
        if ($min !== null && ($minInklusif ? $rasio < $min : $rasio <= $min)) {
            continue;
        }
        if ($max !== null && ($maxInklusif ? $rasio > $max : $rasio >= $max)) {
            continue;
        }
        return (int)$nilai;
    }
    return 0;
}

function rasioPerdep2016($kode, array $input) {
    $ambil = function ($kunci) use ($input) {
        return (float)($input[$kunci] ?? 0);
    };
    $bagi = function ($pembilang, $penyebut) {
        return $penyebut == 0.0 ? 0.0 : ($pembilang / $penyebut) * 100;
    };
    switch ($kode) {
        case '1.1': return $bagi($ambil('modal_sendiri'), $ambil('total_aset'));
        case '1.2': return $bagi($ambil('modal_sendiri'), $ambil('pinjaman_berisiko'));
        case '1.3': return $bagi($ambil('modal_tertimbang'), $ambil('atmr'));
        case '2.1': return $bagi($ambil('pinjaman_anggota'), $ambil('volume_pinjaman'));
        case '2.2':
            $rpm = (0.5 * $ambil('pinjaman_kurang_lancar'))
                + (0.75 * $ambil('pinjaman_diragukan'))
                + $ambil('pinjaman_macet');
            return $bagi($rpm, $ambil('pinjaman_diberikan'));
        case '2.3': return $bagi($ambil('cadangan_risiko'), $ambil('pinjaman_bermasalah'));
        case '2.4': return $bagi($ambil('pinjaman_berisiko_total'), $ambil('pinjaman_diberikan'));
        case '4.1': return $bagi($ambil('beban_operasi_anggota'), $ambil('partisipasi_bruto'));
        case '4.2': return $bagi($ambil('beban_usaha'), $ambil('shu_kotor'));
        case '4.3': return $bagi($ambil('biaya_karyawan'), $ambil('volume_pinjaman'));
        case '5.1': return $bagi($ambil('kas') + $ambil('bank'), $ambil('kewajiban_lancar'));
        case '5.2': return $bagi($ambil('pinjaman_diberikan'), $ambil('dana_diterima'));
        case '6.1': return $bagi($ambil('shu_sebelum_pajak'), $ambil('total_aset'));
        case '6.2': return $bagi($ambil('shu_bagian_anggota'), $ambil('total_modal_sendiri'));
        case '6.3': return $bagi($ambil('partisipasi_neto'), $ambil('beban_usaha') + $ambil('beban_perkoperasian'));
        case '7.1': return $bagi($ambil('partisipasi_bruto'), $ambil('partisipasi_bruto') + $ambil('pendapatan'));
        case '7.2': return $bagi($ambil('meppp') + $ambil('shu_bagian_anggota'), $ambil('simpanan_pokok') + $ambil('simpanan_wajib'));
        default:
            throw new InvalidArgumentException('Komponen perhitungan kesehatan tidak dikenal: ' . $kode);
    }
}

function skorKesehatanPerdep2016(array $input, array $jawabanManajemen = []) {
    $konfigurasi = konfigurasiKesehatan()['perdep_2016'];
    $detailKomponen = [];
    $skorAspek = [];
    foreach ($konfigurasi['aspek'] as $kodeAspek => $aspek) {
        $skorAspek[$kodeAspek] = [
            'label' => $aspek['label'],
            'skor' => 0.0,
            'maks' => (float)$aspek['bobot'],
        ];
    }

    foreach ($konfigurasi['komponen'] as $kode => $komponen) {
        $rasio = rasioPerdep2016($kode, $input);
        $nilai = nilaiBandKesehatan($komponen, $rasio);
        $skor = $nilai * $komponen['bobot'] / 100;
        $detailKomponen[$kode] = [
            'label' => $komponen['label'],
            'bobot' => (float)$komponen['bobot'],
            'rasio' => round($rasio, 2),
            'nilai' => $nilai,
            'skor' => round($skor, 2),
        ];
        $skorAspek[$komponen['aspek']]['skor'] += $skor;
    }

    $detailManajemen = [];
    foreach ($konfigurasi['manajemen'] as $kode => $bagian) {
        $jumlahYa = (int)($jawabanManajemen[$kode] ?? 0);
        if ($jumlahYa < 0 || $jumlahYa > $bagian['jumlah_pertanyaan']) {
            throw new InvalidArgumentException('Jumlah jawaban "ya" di luar rentang untuk ' . $bagian['label']);
        }
        $skor = $jumlahYa * ($bagian['bobot'] / $bagian['jumlah_pertanyaan']);
        $detailManajemen[$kode] = [
            'label' => $bagian['label'],
            'jumlah_pertanyaan' => $bagian['jumlah_pertanyaan'],
            'jumlah_ya' => $jumlahYa,
            'skor' => round($skor, 2),
        ];
        $skorAspek['manajemen']['skor'] += $skor;
    }

    $total = 0.0;
    foreach ($skorAspek as $kode => $aspek) {
        $skorAspek[$kode]['skor'] = round($aspek['skor'], 2);
        $total += $aspek['skor'];
    }
    $total = round($total, 2);

    return [
        'skor' => $total,
        'predikat' => predikatKesehatan($total),
        'aspek' => $skorAspek,
        'komponen' => $detailKomponen,
        'manajemen' => $detailManajemen,
    ];
}

function nilaiKepatuhanKeSkala4($persen) {
    $persen = (float)$persen;
    foreach (konfigurasiKesehatan()['juknis_2021']['pemetaan_persen'] as [$batas, $nilai]) {
        if ($persen >= $batas) {
            return (int)$nilai;
        }
    }
    return 1;
}

function skorKesehatanJuknis2021(array $nilaiIndikator) {
    $konfigurasi = konfigurasiKesehatan()['juknis_2021'];
    $skala = (int)$konfigurasi['skala_nilai'];
    $hasilAspek = [];
    $total = 0.0;

    foreach ($konfigurasi['aspek'] as $kodeAspek => $aspek) {
        $jumlah = 0;
        foreach ($konfigurasi['indikator'][$kodeAspek] as $daftar) {
            $jumlah += count($daftar);
        }
        $nilai = $nilaiIndikator[$kodeAspek] ?? null;
        if (!is_array($nilai) || count($nilai) !== $jumlah) {
            throw new InvalidArgumentException(
                sprintf('Aspek %s butuh %d nilai indikator, diterima %s.', $aspek['label'], $jumlah, is_array($nilai) ? count($nilai) : '0')
            );
        }
        $rataRata = 0.0;
        foreach ($nilai as $satu) {
            $satu = (int)$satu;
            if ($satu < 1 || $satu > $skala) {
                throw new InvalidArgumentException('Nilai indikator harus 1 sampai ' . $skala . '.');
            }
            $rataRata += $satu;
        }
        $skorAspek = round($rataRata / ($skala * $jumlah) * 100, 2);
        $kontribusi = $skorAspek * $aspek['bobot'] / 100;
        $hasilAspek[$kodeAspek] = [
            'label' => $aspek['label'],
            'bobot' => (float)$aspek['bobot'],
            'jumlah_indikator' => $jumlah,
            'skor' => $skorAspek,
            'kontribusi' => round($kontribusi, 2),
        ];
        $total += $kontribusi;
    }

    $total = round($total, 2);
    return [
        'skor' => $total,
        'predikat' => predikatKesehatan($total),
        'aspek' => $hasilAspek,
    ];
}
