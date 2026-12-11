<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('kelola_produk_stok');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();
    $kode = trim($_POST['kode_produk']);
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

    if (empty($kode)) {
        $kode = 'ITM-' . strtoupper(substr(uniqid(), -5));
    }

    // [PERBAIKAN D-16] Stok awal tidak membentuk jurnal, sehingga hanya diizinkan pada tahap
    // penyiapan (belum ada jurnal operasional selain SALDO-AWAL). Nilainya kemudian wajib
    // sama dengan saldo persediaan pada Migrasi Saldo Awal (diperiksa di proses_migrasi.php).
    // Setelah aplikasi dipakai bertransaksi, stok bertambah hanya melalui pembelian.
    $tahap_penyiapan = empty(query("SELECT 1 FROM jurnal_umum WHERE nomor_bukti <> 'SALDO-AWAL' LIMIT 1"));
    $galat = '';
    if (trim((string)$nama) === '') {
        $galat = 'Nama barang wajib diisi.';
    } elseif ($stok < 0) {
        $galat = 'Stok awal tidak boleh negatif.';
    } elseif ($stok > 0 && !$tahap_penyiapan) {
        $galat = 'Stok awal hanya dapat diisi pada tahap penyiapan (sebelum ada transaksi). Tambahkan stok melalui transaksi pembelian agar jurnal persediaan terbentuk.';
    } elseif ($harga_beli < 0 || $harga_jual < 0 || $stok_minimum < 0) {
        $galat = 'Harga dan stok minimum tidak boleh negatif.';
    } elseif (!in_array($jenis_barang, ['Barang Dagangan', 'Perlengkapan'], true)) {
        $galat = 'Jenis barang tidak dikenal.';
    } elseif ($id_produk_induk !== null && (int)$kuantitas_konversi <= 0) {
        $galat = 'Isi konversi dari barang induk wajib lebih dari nol.';
    } elseif (!empty(query("SELECT 1 FROM produk WHERE kode_produk = ? LIMIT 1", [$kode]))) {
        $galat = 'Kode barang ' . $kode . ' sudah dipakai.';
    }
    if ($galat !== '') {
        header('Location: ' . BASE_URL . 'index.php?halaman=produk_stok/form_produk&jenis=' . urlencode($jenis_barang) . '&status=gagal&error=' . urlencode($galat));
        exit;
    }

    $sql = "INSERT INTO produk (kode_produk, barcode, nama_produk, satuan, harga_beli, harga_rata_rata, harga_jual, stok, stok_minimum, id_produk_induk, kuantitas_konversi, jenis_barang) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $affected_rows = eksekusi($sql, [$kode, $barcode, $nama, $satuan, $harga_beli, $harga_beli, $harga_jual, $stok, $stok_minimum, $id_produk_induk, $kuantitas_konversi, $jenis_barang], 'ssssdddiiiis');
    
    if ($affected_rows > 0) {
        $produk_id = (int)db_insert_id(getKoneksi());
catatLogPerubahan('Tambah barang', 'produk', $produk_id, null, query("SELECT * FROM produk WHERE id = ?", [$produk_id])[0] ?? null);
        header('Location: ' . BASE_URL . 'index.php?halaman=produk_stok/lihat_stok&jenis=' . urlencode($jenis_barang) . '&status=sukses');
    } else {
        header('Location: ' . BASE_URL . 'index.php?halaman=produk_stok/lihat_stok&jenis=' . urlencode($jenis_barang) . '&status=gagal');
    }
    exit;
}
