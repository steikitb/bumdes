<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('kelola_produk_stok');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();
    $koneksi = getKoneksi();
    db_begin_transaction($koneksi);

    try {
        $id = (int)$_POST['id'];
        $kode = $_POST['kode_produk'];
        $barcode = trim($_POST['barcode'] ?? '');
        if ($barcode === '') { $barcode = null; }
        $nama = $_POST['nama_produk'];
        $satuan = $_POST['satuan'];
        $harga_beli = (float)str_replace('.', '', $_POST['harga_beli']);
        $harga_jual = (float)str_replace('.', '', $_POST['harga_jual'] ?? '0');
        $stok = (int)$_POST['stok'];
        $stok_minimum = (int)$_POST['stok_minimum'];
        $jenis_barang = $_POST['jenis_barang'] ?? 'Barang Dagangan';
        $id_produk_induk = !empty($_POST['id_produk_induk']) ? (int)$_POST['id_produk_induk'] : null;
        $kuantitas_konversi = !empty($_POST['kuantitas_konversi']) ? (int)$_POST['kuantitas_konversi'] : null;

        $produk_lama_q = query("SELECT harga_rata_rata FROM produk WHERE id = ?", [$id], 'i');
                $harga_rata_lama = $produk_lama_q[0]['harga_rata_rata'] ?? $harga_beli;

                // JANGAN timpa biaya rata-rata tertimbang (harga_rata_rata dibangun dari pembelian)
                // dengan harga_beli saat edit master. Harga_rata hanya berubah lewat transaksi pembelian.
                $harga_rata_rata_baru = $harga_rata_lama;

        // [PERBAIKAN D-28] Kolom stok TIDAK diperbarui dari formulir. Sebelumnya nilai stok kiriman
        // peramban (isian yang hanya dikunci di sisi tampilan) langsung menimpa stok tanpa jurnal.
        // Perubahan stok hanya melalui transaksi (pembelian, penjualan, retur, stok opname).
        if ($harga_beli < 0 || $harga_jual < 0 || $stok_minimum < 0) {
            throw new Exception("Harga dan stok minimum tidak boleh negatif.");
        }
    $sebelum_perubahan = query("SELECT * FROM produk WHERE id = ?", [$id])[0] ?? null;
        $sql = "UPDATE produk SET kode_produk = ?, barcode = ?, nama_produk = ?, satuan = ?, harga_beli = ?, harga_rata_rata = ?, harga_jual = ?, stok_minimum = ?, id_produk_induk = ?, kuantitas_konversi = ?, jenis_barang = ? WHERE id = ?";
        $affected_rows = eksekusi($sql, [$kode, $barcode, $nama, $satuan, $harga_beli, $harga_rata_rata_baru, $harga_jual, $stok_minimum, $id_produk_induk, $kuantitas_konversi, $jenis_barang, $id]);

        // [PERBAIKAN D-29] Mengubah data barang induk hanya memperbarui harga beli acuan barang
        // turunan. Biaya rata-rata turunan tidak ditimpa karena dibentuk dari transaksi.
        if ($id_produk_induk === null) {
            $produk_turunan = query("SELECT * FROM produk WHERE id_produk_induk = ?", [$id]);
            foreach ($produk_turunan as $turunan) {
                $konversi = (int)$turunan['kuantitas_konversi'];
                if ($konversi > 0) {
                    $harga_beli_turunan_baru = $harga_rata_rata_baru / $konversi;
                    eksekusi("UPDATE produk SET harga_beli = ? WHERE id = ?", [$harga_beli_turunan_baru, $turunan['id']]);
                }
            }
        }

        db_commit($koneksi);
    catatLogPerubahan('Edit produk', 'produk', $id, $sebelum_perubahan, query("SELECT * FROM produk WHERE id = ?", [$id])[0] ?? null);
        header('Location: ' . BASE_URL . 'index.php?halaman=produk_stok/lihat_stok&jenis=' . urlencode($jenis_barang) . '&status=edit_sukses');

    } catch (Exception $e) {
        db_rollback($koneksi);
        $jenis_redirect = $_POST['jenis_barang'] ?? 'Barang Dagangan';
        header('Location: ' . BASE_URL . 'index.php?halaman=produk_stok/lihat_stok&jenis=' . urlencode($jenis_redirect) . '&status=edit_gagal&error=' . urlencode($e->getMessage()));
    }
    exit;
}
