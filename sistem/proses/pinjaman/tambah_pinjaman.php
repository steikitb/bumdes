<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('kelola_pinjaman');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();
    $koneksi = getKoneksi();
    db_begin_transaction($koneksi);
    try {
        $nama = trim((string)($_POST['nama_kreditur'] ?? ''));
        $tanggal = $_POST['tanggal_pinjaman'] ?? '';
        $jumlah = (float)str_replace('.', '', $_POST['jumlah_pokok'] ?? '0');
        $keterangan = $_POST['keterangan'] ?? '';
        $nomor_kontrak = trim((string)($_POST['nomor_kontrak'] ?? ''));

        // [PERBAIKAN D-17] Validasi data pinjaman dari pihak luar
        if ($nama === '') { throw new Exception("Nama kreditur wajib diisi."); }
        if ($jumlah <= 0) { throw new Exception("Jumlah pokok pinjaman harus lebih dari nol."); }
        $dt = DateTime::createFromFormat('Y-m-d', (string)$tanggal);
        if (!$dt || $dt->format('Y-m-d') !== $tanggal) { throw new Exception("Tanggal pinjaman tidak valid."); }

        // [PERBAIKAN A-07] Kontrak wajib memuat metode bunga, jangka waktu, dan masa tenggang
        // agar jadwal angsuran serta reklasifikasi bagian lancar dapat disusun.
        $kontrak = validasiKontrakPinjaman([
            'jumlah_pokok' => $jumlah,
            'tanggal_pinjaman' => $tanggal,
            'bunga_persen_tahun' => $_POST['bunga_persen_tahun'] ?? 0,
            'jangka_waktu_bulan' => $_POST['jangka_waktu_bulan'] ?? 0,
            'metode_bunga' => $_POST['metode_bunga'] ?? 'flat',
            'grace_periode_bulan' => $_POST['grace_periode_bulan'] ?? 0,
            'biaya_admin' => str_replace('.', '', $_POST['biaya_admin'] ?? '0'),
        ]);

        $sql = "INSERT INTO pinjaman_diterima
                (nama_kreditur, tanggal_pinjaman, jumlah_pokok, keterangan, nomor_kontrak,
                 bunga_persen_tahun, jangka_waktu_bulan, metode_bunga, grace_periode_bulan, biaya_admin)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $koneksi->prepare($sql);
        $stmt->execute([
            $nama,
            $kontrak['tanggal_pinjaman'],
            $kontrak['jumlah_pokok'],
            $keterangan,
            $nomor_kontrak !== '' ? $nomor_kontrak : null,
            $kontrak['bunga_persen_tahun'],
            $kontrak['jangka_waktu_bulan'],
            $kontrak['metode_bunga'],
            $kontrak['grace_periode_bulan'],
            $kontrak['biaya_admin'],
        ]);

        $pinjaman_id = db_insert_id($koneksi);
        if (!$pinjaman_id) { throw new Exception("Gagal menyimpan data pinjaman."); }

        buatJadwalPinjaman($pinjaman_id, $kontrak);

        $akun_kas = ($_PENGATURAN['akun_map_kas'] ?? '') ?: '1.1.01.01';
        $akun_utang_bank = ($_PENGATURAN['akun_map_utang_bank'] ?? '') ?: '2.2.01.01';
        $akun_beban_admin = ($_PENGATURAN['akun_map_beban_admin_pinjaman'] ?? '') ?: '7.2.01.01';

        // Biaya administrasi mengurangi kas yang diterima dan dicatat sebagai beban,
        // sedangkan utang tetap sebesar pokok kontrak.
        $kas_diterima = round($kontrak['jumlah_pokok'] - $kontrak['biaya_admin'], 2);
        $nomor_bukti = 'PD-' . $pinjaman_id;
        $keterangan_jurnal = "Penerimaan Pinjaman dari " . $nama;
        $entri_jurnal = [
            ['kode_akun' => $akun_kas, 'debit' => $kas_diterima, 'kredit' => 0],
        ];
        if ($kontrak['biaya_admin'] > 0) {
            $entri_jurnal[] = ['kode_akun' => $akun_beban_admin, 'debit' => $kontrak['biaya_admin'], 'kredit' => 0];
        }
        $entri_jurnal[] = ['kode_akun' => $akun_utang_bank, 'debit' => 0, 'kredit' => $kontrak['jumlah_pokok']];
        buatJurnal($nomor_bukti, $kontrak['tanggal_pinjaman'], $keterangan_jurnal, $entri_jurnal);

        db_commit($koneksi);
        catatLog('Tambah Pinjaman Diterima', 'Mencatat pinjaman dari ' . $nama . ' sebesar Rp ' . number_format($kontrak['jumlah_pokok']));
        header('Location: ' . BASE_URL . 'index.php?halaman=pinjaman/lihat_pinjaman&status=sukses');
    } catch (Exception $e) {
        db_rollback($koneksi);
        header('Location: ' . BASE_URL . 'index.php?halaman=pinjaman/lihat_pinjaman&status=gagal&error=' . urlencode($e->getMessage()));
    }
    exit;
}
