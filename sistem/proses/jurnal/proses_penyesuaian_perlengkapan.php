<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('proses_penyesuaian_jurnal');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();
    $koneksi = getKoneksi();
    db_begin_transaction($koneksi);
    
    try {
        $tanggal_jurnal = $_POST['tanggal_jurnal'] ?? '';
        cekTutupBuku($tanggal_jurnal);

        $akun_perlengkapan = $_PENGATURAN['akun_map_perlengkapan'] ?? '1.1.06.01';
        $akun_beban_atk = $_PENGATURAN['akun_map_beban_atk'] ?? '6.1.02.01';

        $item_ids = $_POST['item_id'] ?? [];
        $item_fisik = $_POST['item_fisik'] ?? [];

        if (!empty($item_ids)) {
            // [PERBAIKAN D-22/A-10] Pemakaian dicatat per barang: kuantitas register berkurang
            // dan jurnal dibentuk dari nilai persediaan (kuantitas x biaya rata-rata), bukan
            // dari angka nilai yang dikirim peramban.
            $total_nilai_pemakaian = 0;
            $jumlah_barang = 0;
            $ringkasan = [];

            foreach ($item_ids as $i => $item_id) {
                $item_id = (int)$item_id;
                $fisik = filter_var($item_fisik[$i] ?? null, FILTER_VALIDATE_INT);

                $barang_q = query("SELECT id, nama_produk, satuan, stok, harga_rata_rata FROM produk WHERE id = ? AND jenis_barang = 'Perlengkapan'", [$item_id]);
                if (empty($barang_q)) {
                    throw new Exception("Barang perlengkapan tidak ditemukan.");
                }
                $barang = $barang_q[0];
                $stok_buku = (int)$barang['stok'];
                $harga_satuan = (float)$barang['harga_rata_rata'];

                if ($fisik === false || $fisik < 0) {
                    throw new Exception("Hitung fisik " . $barang['nama_produk'] . " harus bilangan bulat tidak negatif.");
                }
                if ($fisik > $stok_buku) {
                    throw new Exception("Hitung fisik " . $barang['nama_produk'] . " (" . $fisik . ") melebihi stok buku (" . $stok_buku . "). Gunakan penyesuaian stok untuk selisih lebih.");
                }

                $selisih = $stok_buku - $fisik;
                if ($selisih <= 0) {
                    continue;
                }

                $nilai = $selisih * $harga_satuan;
                eksekusi("UPDATE produk SET stok = ? WHERE id = ?", [$fisik, $item_id]);

                $total_nilai_pemakaian += $nilai;
                $jumlah_barang++;
                $ringkasan[] = $barang['nama_produk'] . ' ' . $selisih . ($barang['satuan'] ? ' ' . $barang['satuan'] : '');
            }

            if ($total_nilai_pemakaian <= 0) {
                throw new Exception("Tidak ada selisih pemakaian (hitung fisik sama dengan stok buku). Jurnal tidak perlu dibuat.");
            }

            $nomor_bukti = nomorBuktiBaru('ATK', $tanggal_jurnal, '-');
            $keterangan = "Pembebanan Pemakaian Perlengkapan: " . implode(', ', $ringkasan);

            buatJurnal($nomor_bukti, $tanggal_jurnal, $keterangan, [
                ['kode_akun' => $akun_beban_atk, 'debit' => $total_nilai_pemakaian, 'kredit' => 0],
                ['kode_akun' => $akun_perlengkapan, 'debit' => 0, 'kredit' => $total_nilai_pemakaian]
            ]);

            db_commit($koneksi);
            catatLog('Penyesuaian Perlengkapan', 'Membuat jurnal pemakaian ' . $jumlah_barang . ' jenis perlengkapan sebesar Rp ' . number_format($total_nilai_pemakaian, 0, ',', '.') . ' (' . implode(', ', $ringkasan) . ').');
            header('Location: ' . BASE_URL . 'index.php?halaman=jurnal/form_penyesuaian&status=sukses');
            exit;
        }

        // Jalur lama (nilai total) dipertahankan untuk formulir yang sudah ter-cache.
        $saldo_buku = (float)$_POST['saldo_buku'];
        $sisa_fisik = (float)str_replace('.', '', $_POST['sisa_fisik'] ?? '0');

        if ($sisa_fisik < 0) {
            throw new Exception("Sisa fisik tidak boleh bernilai negatif.");
        }
        if ($sisa_fisik > $saldo_buku) {
            throw new Exception("Sisa fisik (Rp " . number_format($sisa_fisik, 0, ',', '.') . ") tidak logis karena lebih besar dari saldo buku di sistem (Rp " . number_format($saldo_buku, 0, ',', '.') . "). Gunakan Jurnal Manual jika terjadi kesalahan input sebelumnya.");
        }

        $nilai_pemakaian = $saldo_buku - $sisa_fisik;
        if ($nilai_pemakaian <= 0) {
            throw new Exception("Tidak ada selisih pemakaian (Saldo buku dan fisik sama). Jurnal tidak perlu dibuat.");
        }

        $nomor_bukti = nomorBuktiBaru('ATK', $tanggal_jurnal, '-'); // [PERBAIKAN D-10]
        $keterangan = "Pembebanan Pemakaian Perlengkapan / ATK";

        buatJurnal($nomor_bukti, $tanggal_jurnal, $keterangan, [
            ['kode_akun' => $akun_beban_atk, 'debit' => $nilai_pemakaian, 'kredit' => 0],
            ['kode_akun' => $akun_perlengkapan, 'debit' => 0, 'kredit' => $nilai_pemakaian]
        ]);

        db_commit($koneksi);
        catatLog('Penyesuaian Perlengkapan', 'Membuat jurnal pemakaian ATK sebesar Rp ' . number_format($nilai_pemakaian, 0, ',', '.'));
        header('Location: ' . BASE_URL . 'index.php?halaman=jurnal/form_penyesuaian&status=sukses');

    } catch (Exception $e) {
        db_rollback($koneksi);
        header('Location: ' . BASE_URL . 'index.php?halaman=jurnal/form_penyesuaian&status=gagal&error=' . urlencode($e->getMessage()));
    }
    exit;
}
